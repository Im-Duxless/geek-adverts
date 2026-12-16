<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

final class Display
{
    public static function normalizePhone(string $value): ?string
    {
        if (! preg_match('/^[+0-9\s().-]+$/u', $value)) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $value);

        return match (true) {
            strlen($digits) === 10 => '7'.$digits,
            (bool) preg_match('/^[78][0-9]{10}$/', $digits) => '7'.substr($digits, 1),
            default => null,
        };
    }

    public static function phone(string $phone): string
    {
        return sprintf('+7 (%s) %s-%s-%s', substr($phone, 1, 3), substr($phone, 4, 3), substr($phone, 7, 2), substr($phone, 9, 2));
    }

    public static function date(?DateTimeInterface $value, string $format = 'd.m.Y H:i'): string
    {
        return $value ? Carbon::instance($value)->setTimezone(config('geek.timezone'))->format($format) : '';
    }
}
