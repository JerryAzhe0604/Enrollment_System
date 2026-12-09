<?php

namespace App\Commands;

use App\Models\ClassModel;

class UpdateClassCommand
{
    private int $classId;
    private array $data;

    public function __construct(int $classId, array $data)
    {
        $this->classId = $classId;
        $this->data = $data;
    }

    public function execute()
    {
        $class = ClassModel::findOrFail($this->classId);

        $class->update($this->data);

        return $class;
    }
}