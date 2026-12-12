<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EnrollmentSelection extends Model {

    protected $fillable = [
        'enrollment_plan_id',
        'course_id',
        'class_id',
        'section',
    ];

    public function plan() {
        return $this->belongsTo(
                        EnrollmentPlan::class,
                        'enrollment_plan_id'
                );
    }

    public function course() {
        return $this->belongsTo(
                        CourseModel::class,
                        'course_id',
                        'course_id'
                );
    }

    public function classInfo() {
        return $this->belongsTo(
                        ClassModel::class,
                        'class_id',
                        'class_id'
                );
    }

    public function scopeHoldingSeats(Builder $query): Builder {
        return $query->whereHas('plan', function (Builder $query) {
                    $query->holdingSeats();
                });
    }
}
