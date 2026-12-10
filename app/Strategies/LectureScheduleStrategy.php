<?php

namespace App\Strategies;

class LectureScheduleStrategy implements ScheduleStrategy {

    public function getDuration(): int {
        return 2;
    }
}
