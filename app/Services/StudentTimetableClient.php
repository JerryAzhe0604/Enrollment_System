<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StudentTimetableClient
{
    public function forStudent(User $actor, User $student, array $enrollments): array
    {
        abort_unless($actor->isAdmin(), 403);
        abort_unless($student->role === 'student', 422);

        if (($enrollments['state'] ?? '') !== 'available') {
            return $this->result('unavailable', 'The enrollment service is unavailable or not configured. The timetable cannot be retrieved.');
        }

        $confirmed = array_values(array_filter(
            $enrollments['records'],
            fn(array $row) => strtolower($row['status']) === 'confirmed'
        ));

        if (!$confirmed) {
            return $this->result(
                'available',
                'No confirmed enrollments were returned by the service.',
                [],
                $enrollments['partial'] ?? false
            );
        }

        $settings = config('user_management_services.schedules', []);
        $base = rtrim((string) ($settings['url'] ?? ''), '/');
        $token = (string) ($settings['token'] ?? '');
        $parts = parse_url($base);

        if (
            !filter_var($base, FILTER_VALIDATE_URL)
            || !$parts
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || strlen($token) < 32
        ) {
            return $this->result('not_configured', 'Configure the Class Schedule service URL and token to display timetable times and classrooms.');
        }

        $requestID = (string) Str::uuid();

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->withHeaders(['X-Request-ID' => $requestID])
                ->connectTimeout(2)
                ->timeout(4)
                ->withOptions(['allow_redirects' => false])
                ->get($base . '/api/class-schedules', [
                    'status' => 'Active',
                    'requestID' => $requestID,
                ]);

            if (!$response->successful() || strlen($response->body()) > 2097152) {
                return $this->unavailable();
            }

            $payload = $response->json();

            if (!is_array($payload) || !is_array($payload['data'] ?? null) || !array_is_list($payload['data'])) {
                return $this->unavailable();
            }

            if (array_key_exists('status', $payload)) {
                $contract = Validator::make($payload, [
                    'status' => ['required', 'in:S'],
                    'timeStamp' => ['required', 'date_format:Y-m-d H:i:s'],
                    'requestID' => ['required', 'uuid'],
                ]);

                if ($contract->fails() || strtolower($payload['requestID']) !== strtolower($requestID)) {
                    return $this->unavailable();
                }
            } else {
                // The current Class Schedule provider returns correlation in its response header.
                if (strtolower((string) $response->header('X-Request-ID')) !== strtolower($requestID)) {
                    return $this->unavailable();
                }
            }

            $classIds = array_fill_keys(array_column($confirmed, 'class_id'), true);
            $schedules = [];

            foreach ($payload['data'] as $schedule) {
                if (!is_array($schedule)) {
                    return $this->unavailable();
                }

                $classId = filter_var($schedule['class_id'] ?? null, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);

                if ($classId === false) {
                    return $this->unavailable();
                }

                if (!isset($classIds[$classId])) {
                    continue;
                }

                $validation = Validator::make($schedule, [
                    'schedule_id' => ['required', 'integer', 'min:1'],
                    'class_id' => ['required', 'integer', 'min:1'],
                    'class_name' => ['nullable', 'string', 'max:500'],
                    'section' => ['required', 'in:Lecture,Practical,Tutorial'],
                    'lecturer_name' => ['nullable', 'string', 'max:255'],
                    'day' => ['required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
                    'start_time' => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/'],
                    'start_date' => ['nullable', 'date'],
                    'classroom' => ['required', 'string', 'max:100'],
                    'status' => ['required', 'in:Active,Inactive'],
                ]);

                if ($validation->fails()) {
                    return $this->unavailable();
                }

                if ($schedule['status'] === 'Active') {
                    $schedules[$classId][(int) $schedule['schedule_id']] = $schedule;
                }
            }

            $rows = [];
            $missing = 0;
            $seen = [];

            foreach ($confirmed as $enrollment) {
                $validEnrollment = Validator::make($enrollment, [
                    'class_id' => ['required', 'integer', 'min:1'],
                    'study_year' => ['required', 'integer', 'between:1,3'],
                    'semester' => ['required', 'integer', 'between:1,3'],
                    'section' => ['required', 'in:Lecture,Practical,Tutorial'],
                ]);

                if ($validEnrollment->fails()) {
                    return $this->unavailable();
                }

                $matches = $schedules[$enrollment['class_id']] ?? [];
                if (!$matches) {
                    $missing++;
                    $matches = [null];
                }

                foreach ($matches as $schedule) {
                    if ($schedule && $schedule['section'] !== $enrollment['section']) {
                        return $this->unavailable();
                    }

                    $key = implode(':', [
                        $enrollment['study_year'], $enrollment['semester'],
                        $enrollment['class_id'], $schedule['schedule_id'] ?? 'missing',
                    ]);
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;

                    $rows[] = [
                        'class_id' => $enrollment['class_id'],
                        'class_name' => $schedule['class_name'] ?? 'Class #' . $enrollment['class_id'],
                        'section' => $enrollment['section'],
                        'study_year' => $enrollment['study_year'],
                        'semester' => $enrollment['semester'],
                        'day' => $schedule['day'] ?? 'Not available',
                        'start_time' => isset($schedule['start_time'])
                            ? Carbon::parse($schedule['start_time'])->format('g:i A') : '—',
                        'sort_time' => $schedule['start_time'] ?? '99:99',
                        'start_date' => !empty($schedule['start_date'])
                            ? Carbon::parse($schedule['start_date'])->format('d M Y') : '—',
                        'lecturer_name' => $schedule['lecturer_name'] ?? '—',
                        'classroom' => $schedule['classroom'] ?? '—',
                    ];
                }
            }

            $days = array_flip(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
            usort($rows, fn(array $a, array $b) =>
                [-$a['study_year'], -$a['semester'], $days[$a['day']] ?? 7, $a['sort_time'], $a['class_id']]
                <=> [-$b['study_year'], -$b['semester'], $days[$b['day']] ?? 7, $b['sort_time'], $b['class_id']]
            );

            return $this->result(
                'available',
                $missing ? 'Some enrolled classes have no active schedule available.' : 'Student timetable retrieved.',
                $rows,
                $missing > 0 || ($enrollments['partial'] ?? false)
            ) + ['requestID' => $requestID, 'enrollment_requestID' => $enrollments['requestID'] ?? null];
        } catch (ConnectionException|\JsonException $exception) {
            return $this->unavailable();
        }
    }

    private function result(string $state, string $message, array $rows = [], bool $partial = false): array
    {
        return compact('state', 'message', 'rows', 'partial');
    }

    private function unavailable(): array
    {
        return $this->result('unavailable', 'The Class Schedule service could not supply a valid timetable. Try again later.');
    }
}
