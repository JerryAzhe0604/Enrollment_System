<?php

namespace App\Strategies;

class PracticalScheduleStrategy implements ScheduleStrategy {

    public function getDuration(): int {
        return 2;
    }
}
