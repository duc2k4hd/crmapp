<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AppFormatter
{
    /**
     * Format decimal or integer money string without float arithmetic.
     */
    public static function money(int|string|null $amount, ?string $currencyCode = null, bool $withSymbol = true): string
    {
        if ($amount === null || $amount === '') {
            $amount = '0';
        }

        $currency = $currencyCode ?? (string) config('crm.currency.code', 'VND');
        $raw = trim((string) $amount);
        $isNegative = str_starts_with($raw, '-');
        if ($isNegative) {
            $raw = substr($raw, 1);
        }

        $parts = explode('.', $raw, 2);
        $integerPart = preg_replace('/\D/', '', $parts[0] ?? '0') ?: '0';
        $integerPart = ltrim($integerPart, '0') ?: '0';

        $thousandsSep = (string) config('crm.currency.thousands_separator', '.');
        $decimalSep = (string) config('crm.currency.decimal_separator', ',');
        $decimals = $currency === 'VND' ? (int) config('crm.currency.decimal_places', 0) : 2;

        $formattedInt = self::insertThousandsSeparator($integerPart, $thousandsSep);
        $result = $formattedInt;

        if ($decimals > 0) {
            $fraction = substr(str_pad(preg_replace('/\D/', '', $parts[1] ?? ''), $decimals, '0'), 0, $decimals);
            $result .= $decimalSep.$fraction;
        }

        if ($isNegative && $integerPart !== '0') {
            $result = '-'.$result;
        }

        if (! $withSymbol) {
            return $result;
        }

        $symbol = $currency === 'VND' ? (string) config('crm.currency.symbol', '₫') : $currency;

        return $result.' '.$symbol;
    }

    public static function date(DateTimeInterface|string|null $value): string
    {
        $carbon = self::toBusinessTimezone($value);

        return $carbon?->format((string) config('crm.formats.date', 'd/m/Y')) ?? '—';
    }

    public static function time(DateTimeInterface|string|null $value): string
    {
        $carbon = self::toBusinessTimezone($value);

        return $carbon?->format((string) config('crm.formats.time', 'H:i')) ?? '—';
    }

    public static function datetime(DateTimeInterface|string|null $value): string
    {
        $carbon = self::toBusinessTimezone($value);

        return $carbon?->format((string) config('crm.formats.datetime', 'd/m/Y H:i')) ?? '—';
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '84') && strlen($digits) >= 10) {
            $digits = '0'.substr($digits, 2);
        }

        return $digits;
    }

    public static function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $trimmed = mb_strtolower(trim($email));

        return $trimmed === '' ? null : $trimmed;
    }

    public static function toAsciiSearchText(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        return mb_strtolower(Str::ascii(trim($text)));
    }

    private static function toBusinessTimezone(DateTimeInterface|string|null $value): ?CarbonInterface
    {
        if ($value === null || $value === '') {
            return null;
        }

        $tz = (string) config('crm.business_timezone', 'Asia/Ho_Chi_Minh');

        if ($value instanceof CarbonInterface) {
            return $value->copy()->setTimezone($tz);
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->setTimezone($tz);
        }

        return Carbon::parse($value, 'UTC')->setTimezone($tz);
    }

    private static function insertThousandsSeparator(string $digits, string $separator): string
    {
        $reversed = strrev($digits);
        $chunks = str_split($reversed, 3);

        return strrev(implode($separator, $chunks));
    }
}
