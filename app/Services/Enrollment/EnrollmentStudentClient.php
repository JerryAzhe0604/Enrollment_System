<?php

namespace App\Services\Enrollment;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use JsonException;

class EnrollmentStudentClient {

    private const CACHE_KEY = 'enrollment.student_profile';

    public function __construct(private Request $request) {
        
    }

    public function current(): array {
        $student = $this->request->user();

        abort_unless($student instanceof User, 403);

        return $this->forStudent($student);
    }

    public function forStudent(User $student): array {
        abort_unless(
                $student->role === 'student' && $student->account_status === 'active',
                403,
                'Only active student accounts can access enrollment.'
        );

        $cached = $this->request->attributes->get(self::CACHE_KEY);

        if (
                is_array($cached) && $cached['id'] === (int) $student->id
        ) {
            return $cached;
        }

        // Never begin an HTTP request while holding database locks.
        abort_if(
                DB::transactionLevel() > 0,
                503,
                'Student details could not be verified. '
                . 'Please reload enrollment.'
        );

        $base = rtrim(
                (string) config('enrollment_services.user_service.url'),
                '/'
        );

        $token = (string) config(
                        'enrollment_services.user_service.token'
                );

        $parts = parse_url($base);

        abort_unless(
                filter_var($base, FILTER_VALIDATE_URL) && is_array($parts) && in_array(
                        $parts['scheme'] ?? '',
                        ['http', 'https'],
                        true
                ) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['query']) && !isset($parts['fragment']) && strlen($token) >= 32,
                503,
                'The student information service is not configured.'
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
                    ->get(
                            $base . '/api/users/' . (int) $student->id,
                            ['requestID' => $requestId]
                    );
        } catch (ConnectionException $exception) {
            abort(
                    503,
                    'Student information is temporarily unavailable.'
            );
        }

        abort_unless(
                $response->successful(),
                503,
                'Student information could not be retrieved.'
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
                    'The student service returned an invalid response.'
            );
        }

        abort_unless(
                is_array($payload),
                503,
                'Invalid student service response.'
        );

        $validator = Validator::make($payload, [
            'status' => ['required', 'in:S'],
            'requestID' => ['required', 'uuid'],
            'timeStamp' => [
                'required',
                'date_format:Y-m-d H:i:s',
            ],
            'data' => ['required', 'array'],
            'data.id' => ['required', 'integer', 'min:1'],
            'data.name' => ['required', 'string', 'max:255'],
            'data.role' => ['required', 'in:student'],
            'data.account_status' => [
                'required',
                'in:active,inactive',
            ],
            'data.enrollment_eligible' => [
                'required',
                'boolean',
            ],
            'data.student_year' => [
                'required',
                'integer',
                'between:1,3',
            ],
            'data.student_semester' => [
                'required',
                'integer',
                'between:1,3',
            ],
        ]);

        abort_if(
                $validator->fails(),
                503,
                'The student service returned incomplete '
                . 'or invalid student details.'
        );

        abort_unless(
                hash_equals(
                        strtolower($requestId),
                        strtolower($payload['requestID'])
                ) && (int) $payload['data']['id'] === (int) $student->id,
                503,
                'The student service response did not match the request.'
        );

        $data = $payload['data'];

        abort_unless(
                $data['account_status'] === 'active',
                403,
                'Your student account is inactive.'
        );

        $profile = [
            'id' => (int) $data['id'],
            'name' => $data['name'],
            'role' => $data['role'],
            'account_status' => $data['account_status'],
            'enrollment_eligible' =>
            (bool) $data['enrollment_eligible'],
            'student_year' => (int) $data['student_year'],
            'student_semester' => (int) $data['student_semester'],
        ];

        // Shared only within this request, not across page requests.
        $this->request->attributes->set(
                self::CACHE_KEY,
                $profile
        );

        return $profile;
    }
}
