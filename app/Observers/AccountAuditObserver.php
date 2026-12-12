<?php

namespace App\Observers;

use App\Models\User;
use App\Models\AccountChangeLog;
use App\Services\UserManagement;
use SplObserver;
use SplSubject;

class AccountAuditObserver implements SplObserver {

    private const FIELDS = [
        'name',
        'email',
        'university_id',
        'phone',
        'role',
        'account_status',
        'enrollment_eligible',
        'eligibility_reason',
        'student_year',
        'student_semester',
    ];
    private const ACTIONS = [
        'createAccount' => 'account.created',
        'updateAccount' => 'account.updated',
        'changeAccountStatus' => 'account.status_changed',
        'updateProfile' => 'profile.updated',
    ];

    public function update(SplSubject $subject): void {
        if (!$subject instanceof UserManagement) {
            throw new \InvalidArgumentException('Unsupported subject.');
        }
        $event = $subject->event();
        $action = self::ACTIONS[$event['action'] ?? ''] ?? null;
        if (!$action) {
            return;
        }
        if ($event['phase'] === 'before') {
            $subject->updateEvent(['before' => $event['target'] instanceof User ? $this->snapshot($event['target']) : []]);
            return;
        }
        if ($event['phase'] !== 'after' || !$event['target'] instanceof User) {
            return;
        }
        $target = $event['target'];
        $before = $event['before'];
        $after = $this->snapshot($target);
        $old = [];
        $new = [];
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $before) || $before[$field] !== $after[$field]) {
                $old[$field] = $before[$field] ?? null;
                $new[$field] = $after[$field];
            }
        }
        if (!$new) {
            return;
        }
        $actor = $event['actor'];
        AccountChangeLog::create([
            'actor_id' => $actor?->id,
            'subject_user_id' => $target->id,
            'actor_name' => $actor?->name ?? 'System',
            'subject_name' => $target->name,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => mb_substr(
                    trim($event['reason']),
                    0,
                    500,
            ),
            'created_at' => now(),
        ]);
    }

    private function snapshot(User $user): array {
        return array_combine(self::FIELDS, array_map(fn($field) => $user->getAttribute($field), self::FIELDS));
    }
}
