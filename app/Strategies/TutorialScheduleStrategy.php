<?php

namespace App\Strategies;

class TutorialScheduleStrategy implements ScheduleStrategy {

    public function getDuration(): int {
        return 1;
    }
}
