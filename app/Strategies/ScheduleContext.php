<?php

namespace App\Strategies;

use InvalidArgumentException;

class ScheduleContext {

    private ScheduleStrategy $strategy;

    public function setStrategyBySection(string $section): void {
        $this->strategy = match ($section) {
            'Lecture' => new LectureScheduleStrategy(),
            'Practical' => new PracticalScheduleStrategy(),
            'Tutorial' => new TutorialScheduleStrategy(),
            default => throw new InvalidArgumentException(
                    'Invalid class section.'
            ),
        };
    }

    public function getDuration(): int {
        return $this->strategy->getDuration();
    }
}
