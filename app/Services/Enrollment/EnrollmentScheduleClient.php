<?php

namespace App\Services\Enrollment;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use JsonException;

class EnrollmentScheduleClient {

    //web service get class schedule
    public function __construct(private Request $request) {
        
    }

    public function active(): Collection {
        $cacheKey = 'enrollment.active_schedules';
        $cached = $this->request->attributes->get($cacheKey);

        if ($cached instanceof Collection) {
            return $cached;
        }

        abort_if(
                DB::transactionLevel() > 0,
                503,
                'Schedule details could not be verified. '
                . 'Reload enrollment.'
        );

        $base = rtrim(
                (string) config(
                        'enrollment_services.schedule_service.url'
                ),
                '/'
        );

        $token = (string) config(
                        'enrollment_services.schedule_service.token'
                );

        $parts = parse_url($base);

        abort_unless(
                filter_var($base, FILTER_VALIDATE_URL) && is_array($parts) && in_array(
                        $parts['scheme'] ?? '',
                        ['http', 'https'],
                        true
                ) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment']) && strlen($token) >= 32,
                503,
                'The schedule information service is not configured.'
        );

        $requestId = (string) Str::uuid();

        try {
            $response = Http::acceptJson()
                    ->withToken($token)
                    ->withHeaders([
                        'X-Request-ID' => $requestId,
                    ])
                    ->connectTimeout(2)
                    ->timeout(5)
                    ->withOptions([
                        'allow_redirects' => false,
                    ])
                    ->get($base . '/api/class-schedules', [
                        'status' => 'Active',
                        'requestID' => $requestId,
            ]);
        } catch (ConnectionException $exception) {
            abort(
                    503,
                    'Schedule information is temporarily unavailable.'
            );
        }

        abort_unless(
                $response->successful(),
                503,
                'Schedule information could not be retrieved.'
        );

        try {
            $payload = json_decode(
                    $response->body(),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            abort(
                    503,
                    'The schedule service returned an invalid response.'
            );
        }

        abort_unless(
                is_array($payload),
                503,
                'Invalid schedule service response.'
        );

        $validator = Validator::make($payload, [
            'status' => ['required', 'in:S'],
            'requestID' => ['required', 'uuid'],
            'timeStamp' => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],
            'data' => ['present', 'array'],
            'data.*' => ['array'],
            'data.*.schedule_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'data.*.class_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'data.*.course_id' => [
                'required', 'integer', 'min:1',
            ],
            'data.*.course_code' => [
                'required', 'string', 'max:20',
            ],
            'data.*.course_name' => [
                'required', 'string', 'max:100',
            ],
            'data.*.section' => [
                'required', 'in:Lecture,Practical,Tutorial',
            ],
            'data.*.class_group' => [
                'required', 'string', 'max:10',
            ],
            'data.*.capacity' => [
                'required', 'integer', 'min:1',
            ],
            'data.*.duration_hours' => [
                'required', 'integer', 'in:1,2',
            ],
            'data.*.class_status' => [
                'required', 'in:Active,Inactive,Cancelled',
            ],
            'data.*.lecturer_id' => [
                'required', 'integer', 'min:1',
            ],
            'data.*.lecturer_name' => [
                'required', 'string', 'max:255',
            ],
            'data.*.lecturer_role' => [
                'required', 'in:admin,lecturer,student',
            ],
            'data.*.lecturer_status' => [
                'required', 'in:active,inactive',
            ],
            'data.*.start_date' => [
                'required', 'date_format:Y-m-d',
            ],
            'data.*.day' => [
                'required',
                'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            ],
            'data.*.start_time' => [
                'required', 'date_format:H:i:s',
            ],
            'data.*.classroom' => [
                'required', 'string', 'max:30',
            ],
            'data.*.status' => [
                'required', 'in:Active',
            ],
        ]);

        abort_if(
                $validator->fails(),
                503,
                'The schedule service returned incomplete '
                . 'or invalid schedule details.'
        );

        abort_unless(
                array_is_list($payload['data']) && hash_equals(
                        strtolower($requestId),
                        strtolower($payload['requestID'])
                ),
                503,
                'The schedule service response did not match the request.'
        );

        $schedules = collect($payload['data'])->map(
                fn($row) => (object) [
                    'schedule_id' => (int) $row['schedule_id'],
                    'class_id' => (int) $row['class_id'],
                    'start_date' => $row['start_date'],
                    'day' => $row['day'],
                    'start_time' => $row['start_time'],
                    'classroom' => $row['classroom'],
                    'status' => $row['status'],
                    'classInfo' => (object) [
                        'class_id' => (int) $row['class_id'],
                        'course_id' => (int) $row['course_id'],
                        'section' => $row['section'],
                        'class_group' => $row['class_group'],
                        'capacity' => (int) $row['capacity'],
                        'duration' => (int) $row['duration_hours'],
                        'status' => $row['class_status'],
                        'course' => (object) [
                            'course_id' => (int) $row['course_id'],
                            'course_code' => $row['course_code'],
                            'course_name' => $row['course_name'],
                        ],
                        'lecturer' => (object) [
                            'id' => (int) $row['lecturer_id'],
                            'name' => $row['lecturer_name'],
                            'role' => $row['lecturer_role'],
                            'account_status' => $row['lecturer_status'],
                        ],
                    ],
                ]
        );

        $this->request->attributes->set(
                $cacheKey,
                $schedules
        );

        return $schedules;
    }
}
