<?php

namespace App\Commands;

use App\Models\ClassModel;

class DeleteClassCommand
{
    private int $classId;

    public function __construct(int $classId)
    {
        $this->classId = $classId;
    }

    public function execute()
    {
        $class = ClassModel::findOrFail($this->classId);

        return $class->delete();
    }
}