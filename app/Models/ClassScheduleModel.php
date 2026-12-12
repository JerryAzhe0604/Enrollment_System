<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassScheduleModel extends Model {

    protected $table = 'class_schedules';
    protected $primaryKey = 'schedule_id';
    public $timestamps = false;
    protected $fillable = [
        'class_id',
        'start_date',
        'day',
        'start_time',
        'classroom',
        'status'
    ];

    public function classInfo() {
        return $this->belongsTo(
                        ClassModel::class,
                        'class_id',
                        'class_id'
                );
    }

    public function enrollments() {
        return $this->hasMany(
                        EnrollmentSelection::class,
                        'class_id',
                        'class_id'
                );
    }
}
