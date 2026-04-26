<?php

declare(strict_types=1);

namespace IndraSetya\IndoValidator;

/**
 * Indonesian mobile phone number normalizer, validator, and carrier detector.
 */
final class PhoneNormalizer
{
    /** @var array<string, list<string>> */
    private const CARRIER_PREFIXES = [
        'Telkomsel' => ['0811', '0812', '0813', '0821', '0822', '0823', '0852', '0853'],
        'By.U' => ['0851'],
        'Indosat Ooredoo' => ['0814', '0815', '0816', '0855', '0856', '0857', '0858'],
        'XL Axiata' => ['0817', '0818', '0819', '0859', '0877', '0878'],
        'Axis' => ['0831', '0832', '0833', '0838'],
        'Tri (3)' => ['0895', '0896', '0897', '0898', '0899'],
        'Smartfren' => ['0881', '0882', '0883', '0884', '0885', '0886', '0887', '0888', '0889'],
    ];

    /**
     * Normalize Indonesian phone number to 'e164' (+628...), 'local' (08...), or 'whatsapp' (628...).
     */
    public static function normalize(string $phone, string $format = 'e164'): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $local = '0' . substr($digits, 2);
        } elseif (str_starts_with($digits, '8')) {
            $local = '0' . $digits;
        } elseif (str_starts_with($digits, '0')) {
            $local = $digits;
        } else {
            return null;
        }

        if (!str_starts_with($local, '08')) {
            return null;
        }

        $len = strlen($local);
        if ($len < 10 || $len > 14) {
            return null;
        }

        return match ($format) {
            'local' => $local,
            'whatsapp' => '62' . substr($local, 1),
            'e164' => '+62' . substr($local, 1),
            default => throw new \InvalidArgumentException("Unsupported format: {$format}"),
        };
    }

    public static function isValid(string $phone): bool
    {
        return self::normalize($phone, 'local') !== null;
    }

    public static function detectCarrier(string $phone): ?string
    {
        $local = self::normalize($phone, 'local');
        if ($local === null) {
            return null;
        }
        $prefix = substr($local, 0, 4);
        foreach (self::CARRIER_PREFIXES as $carrier => $prefixes) {
            if (in_array($prefix, $prefixes, true)) {
                return $carrier;
            }
        }
        return 'Unknown';
    }
}
