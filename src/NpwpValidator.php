<?php

declare(strict_types=1);

namespace IndraSetya\IndoValidator;

/**
 * Indonesian NPWP (Nomor Pokok Wajib Pajak) validator and formatter
 * supporting both legacy 15-digit NPWP and PMK 112/2022 16-digit NPWP/NIK format.
 */
final class NpwpValidator
{
    public static function clean(string $npwp): string
    {
        return preg_replace('/\D+/', '', $npwp) ?? '';
    }

    public static function isValid(string $npwp): bool
    {
        $digits = self::clean($npwp);
        $len = strlen($digits);

        if ($len === 15) {
            // Reject all-zero or obviously dummy sequences
            if (preg_match('/^0+$/', $digits) === 1) {
                return false;
            }
            $taxpayerType = substr($digits, 0, 2);
            return $taxpayerType !== '00';
        }

        if ($len === 16) {
            // 16-digit NPWP is either 0 + 15-digit NPWP (corporate/branch) or a valid 16-digit NIK (individual)
            if ($digits[0] === '0') {
                return self::isValid(substr($digits, 1));
            }
            return NikParser::isValid($digits);
        }

        return false;
    }

    /**
     * Format a valid 15-digit or 16-digit NPWP into its standard display string.
     */
    public static function format(string $npwp): ?string
    {
        $digits = self::clean($npwp);
        if (!self::isValid($digits)) {
            return null;
        }

        if (strlen($digits) === 15) {
            return sprintf(
                '%s.%s.%s.%s-%s.%s',
                substr($digits, 0, 2),
                substr($digits, 2, 3),
                substr($digits, 5, 3),
                substr($digits, 8, 1),
                substr($digits, 9, 3),
                substr($digits, 12, 3)
            );
        }

        return implode(' ', str_split($digits, 4));
    }

    /**
     * Convert legacy 15-digit corporate NPWP to 16-digit format by prepending '0'.
     */
    public static function to16Digit(string $npwp): ?string
    {
        $digits = self::clean($npwp);
        if (!self::isValid($digits)) {
            return null;
        }
        return strlen($digits) === 15 ? '0' . $digits : $digits;
    }
}
