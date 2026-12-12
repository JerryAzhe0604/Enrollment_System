<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CourseModel extends Model {

    protected $table = 'courses';
    protected $primaryKey = 'course_id';
    public $timestamps = false;
    protected $fillable = [
        'course_code',
        'course_name',
        'course_type',
        'credit_hour',
        'year',
        'semester',
    ];

    public function classes() {
        return $this->hasMany(
                        ClassModel::class,
                        'course_id',
                        'course_id'
                );
    }

    public function scopeForAcademicTerm(
            Builder $query,
            int $year,
            int $semester
    ): Builder {
        return $query
                        ->whereRaw('CAST(year AS CHAR) IN (?, ?)', [
                            'Y' . $year,
                            (string) $year,
                        ])
                        ->whereRaw('CAST(semester AS CHAR) IN (?, ?)', [
                            'S' . $semester,
                            (string) $semester,
        ]);
    }
}
