<?php

namespace App\Enums;

enum OcrConfidence: string
{
    case HIGH = 'high';
    case MEDIUM = 'medium';
    case LOW = 'low';
    case FAILED = 'failed';

    public function threshold(): int
    {
        return match($this) {
            self::HIGH => 80,
            self::MEDIUM => 60,
            self::LOW => 0,
            self::FAILED => 0,
        };
    }

    public function color(): string
    {
        return match($this) {
            self::HIGH => 'green',
            self::MEDIUM => 'yellow',
            self::LOW => 'orange',
            self::FAILED => 'red',
        };
    }

    public static function fromScore(float $score): self
    {
        if ($score >= 80) {
            return self::HIGH;
        } elseif ($score >= 60) {
            return self::MEDIUM;
        } elseif ($score > 0) {
            return self::LOW;
        }
        return self::FAILED;
    }

    public function needsReview(): bool
    {
        return in_array($this, [self::MEDIUM, self::LOW, self::FAILED]);
    }
}
