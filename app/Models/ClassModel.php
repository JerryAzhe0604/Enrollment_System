<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassModel extends Model {

    protected $table = 'classes';
    protected $primaryKey = 'class_id';
    public $timestamps = false;
    protected $fillable = [
        'course_id',
        'section',
        'class_group',
        'capacity',
        'lecturer_id',
        'status'
    ];

    public function course() {
        return $this->belongsTo(
                        CourseModel::class,
                        'course_id',
                        'course_id'
                );
    }

    public function getDurationAttribute() {
        return match ($this->section) {
            'Tutorial' => 1,
            'Lecture' => 2,
            'Practical' => 2,
            default => 0,
        };
    }

    public function lecturer() {
        return $this->belongsTo(User::class, 'lecturer_id', 'id');
    }

    public function schedules() {
        return $this->hasMany(
                        ClassScheduleModel::class,
                        'class_id',
                        'class_id'
                );
    }
}
