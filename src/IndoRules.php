<?php

declare(strict_types=1);

namespace IndraSetya\IndoValidator;

use Closure;

/**
 * Laravel-compatible closure validation rules for Indonesian identity and contact fields.
 *
 * Example in a Laravel Controller:
 *   $request->validate([
 *       'nik'         => ['required', IndoRules::nik()],
 *       'npwp'        => ['nullable', IndoRules::npwp()],
 *       'phone'       => ['required', IndoRules::phone()],
 *       'postal_code' => ['required', IndoRules::postalCode()],
 *   ]);
 */
final class IndoRules
{
    public static function nik(?string $message = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            if (!is_string($value) || !NikParser::isValid($value)) {
                $fail($message ?? "Field {$attribute} harus berupa NIK 16 digit Indonesia yang valid.");
            }
        };
    }

    public static function npwp(?string $message = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            if (!is_string($value) || !NpwpValidator::isValid($value)) {
                $fail($message ?? "Field {$attribute} harus berupa NPWP 15 atau 16 digit yang valid.");
            }
        };
    }

    public static function phone(?string $message = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            if (!is_string($value) || !PhoneNormalizer::isValid($value)) {
                $fail($message ?? "Field {$attribute} harus berupa nomor HP Indonesia yang valid.");
            }
        };
    }

    public static function postalCode(?string $message = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($message): void {
            $str = is_scalar($value) ? trim((string) $value) : '';
            // Indonesian postal codes are 5 digits ranging 10110 - 99976
            $valid = preg_match('/^[1-9][0-9]{4}$/', $str) === 1;
            if (!$valid) {
                $fail($message ?? "Field {$attribute} harus berupa kode pos Indonesia 5 digit yang valid.");
            }
        };
    }
}
