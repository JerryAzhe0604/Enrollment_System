<?php

namespace App\Commands;

use App\Models\ClassModel;

class CreateClassCommand
{
    private array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function execute()
    {
        return ClassModel::create($this->data);
    }
}