<?php

namespace App\Http\Resources;

use DateTimeInterface;

trait FormatsResourceDate
{
    protected function formatDate(mixed $date): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return (string) $date;
    }

    protected function formatTime(mixed $time): ?string
    {
        if ($time === null) {
            return null;
        }

        if ($time instanceof DateTimeInterface) {
            return $time->format('H:i');
        }

        $value = substr((string) $time, 0, 5);

        return $value !== '' ? $value : null;
    }
}
