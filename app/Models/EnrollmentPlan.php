<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EnrollmentPlan extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_CONFIRMED = 'confirmed';

    protected $fillable = [
        'student_id',
        'study_year',
        'semester',
        'status',
        'expires_at',
        'confirmed_at',
        'timetable_snapshot',
        'confirmed_credit_hours',
    ];

    protected function casts(): array
    {
        return [
            'study_year' => 'integer',
            'semester' => 'integer',
            'expires_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'timetable_snapshot' => 'array',
            'confirmed_credit_hours' => 'integer',
        ];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function selections()
    {
        return $this->hasMany(
            EnrollmentSelection::class,
            'enrollment_plan_id'
        );
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_DRAFT
            && $this->expires_at !== null
            && $this->expires_at->lessThanOrEqualTo(now());
    }

    /**
     * Plans whose selections currently occupy seats.
     */
    public function scopeHoldingSeats(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', self::STATUS_CONFIRMED)
                ->orWhere(function (Builder $query) {
                    $query->where('status', self::STATUS_DRAFT)
                        ->where('expires_at', '>', now());
                });
        });
    }
}