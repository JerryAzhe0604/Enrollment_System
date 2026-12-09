<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClassModel extends Model {

    protected $table = 'classes';
    protected $primaryKey = 'class_id';
    public $timestamps = false;
    protected $fillable = [
        'course_code',
        'class_name',
        'section',
        'capacity',
        'lecturer_id',
        'status'
    ];
}
