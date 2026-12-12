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

class EnrollmentCourseClient {

    public function __construct(private Request $request) {
        
    }

    public function forTerm(int $year, int $semester): Collection {
        abort_unless(
                in_array($year, [1, 2, 3], true) && in_array($semester, [1, 2, 3], true),
                422,
                'Invalid academic term.'
        );

        $cacheKey = 'enrollment.courses.'
                . $year . '.' . $semester;

        $cached = $this->request->attributes->get($cacheKey);

        if ($cached instanceof Collection) {
            return $cached;
        }

        abort_if(
                DB::transactionLevel() > 0,
                503,
                'Course details could not be verified. Reload enrollment.'
        );

        $base = rtrim(
                (string) config('enrollment_services.course_service.url'),
                '/'
        );

        $token = (string) config(
                        'enrollment_services.course_service.token'
                );

        $parts = parse_url($base);

        abort_unless(
                filter_var($base, FILTER_VALIDATE_URL) && is_array($parts) && in_array(
                        $parts['scheme'] ?? '',
                        ['http', 'https'],
                        true
                ) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment']) && strlen($token) >= 32,
                503,
                'The course information service is not configured.'
        );

        $requestId = (string) Str::uuid();
        $yearCode = 'Y' . $year;
        $semesterCode = 'S' . $semester;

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
                    ->get($base . '/api/courses', [
                        'year' => $yearCode,
                        'semester' => $semesterCode,
                        'requestID' => $requestId,
            ]);
        } catch (ConnectionException $exception) {
            abort(
                    503,
                    'Course information is temporarily unavailable.'
            );
        }

        abort_unless(
                $response->successful(),
                503,
                'Course information could not be retrieved.'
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
                    'The course service returned an invalid response.'
            );
        }

        abort_unless(
                is_array($payload),
                503,
                'Invalid course service response.'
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
            'data.*.course_id' => [
                'required', 'integer', 'min:1', 'distinct',
            ],
            'data.*.course_code' => [
                'required', 'string', 'max:20', 'distinct',
            ],
            'data.*.course_name' => [
                'required', 'string', 'max:100',
            ],
            'data.*.course_type' => [
                'required', 'in:Main Course,Elective',
            ],
            'data.*.credit_hour' => [
                'required', 'integer', 'min:1',
            ],
            'data.*.year' => [
                'required', 'in:' . $yearCode,
            ],
            'data.*.semester' => [
                'required', 'in:' . $semesterCode,
            ],
        ]);

        abort_if(
                $validator->fails(),
                503,
                'The course service returned incomplete '
                . 'or invalid course details.'
        );

        abort_unless(
                array_is_list($payload['data']) && hash_equals(
                        strtolower($requestId),
                        strtolower($payload['requestID'])
                ),
                503,
                'The course service response did not match the request.'
        );

        // Display objects compatible with the existing views.
        $courses = collect($payload['data'])->map(
                fn($row) => (object) [
                    'course_id' => (int) $row['course_id'],
                    'course_code' => $row['course_code'],
                    'course_name' => $row['course_name'],
                    'course_type' => $row['course_type'],
                    'credit_hour' => (int) $row['credit_hour'],
                    'year' => $row['year'],
                    'semester' => $row['semester'],
                ]
        );

        $this->request->attributes->set(
                $cacheKey,
                $courses
        );

        return $courses;
    }
}
