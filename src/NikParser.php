<?php

declare(strict_types=1);

namespace IndraSetya\IndoValidator;

use DateTimeImmutable;

/**
 * Indonesian NIK (Nomor Induk Kependudukan / 16-digit KTP) parser and validator.
 */
final class NikParser
{
    /** @var array<string, string> Official Kemendagri 2-digit province codes (including 38 provinces) */
    public const PROVINCES = [
        '11' => 'Aceh',
        '12' => 'Sumatera Utara',
        '13' => 'Sumatera Barat',
        '14' => 'Riau',
        '15' => 'Jambi',
        '16' => 'Sumatera Selatan',
        '17' => 'Bengkulu',
        '18' => 'Lampung',
        '19' => 'Kepulauan Bangka Belitung',
        '21' => 'Kepulauan Riau',
        '31' => 'DKI Jakarta',
        '32' => 'Jawa Barat',
        '33' => 'Jawa Tengah',
        '34' => 'DI Yogyakarta',
        '35' => 'Jawa Timur',
        '36' => 'Banten',
        '51' => 'Bali',
        '52' => 'Nusa Tenggara Barat',
        '53' => 'Nusa Tenggara Timur',
        '61' => 'Kalimantan Barat',
        '62' => 'Kalimantan Tengah',
        '63' => 'Kalimantan Selatan',
        '64' => 'Kalimantan Timur',
        '65' => 'Kalimantan Utara',
        '71' => 'Sulawesi Utara',
        '72' => 'Sulawesi Tengah',
        '73' => 'Sulawesi Selatan',
        '74' => 'Sulawesi Tenggara',
        '75' => 'Gorontalo',
        '76' => 'Sulawesi Barat',
        '81' => 'Maluku',
        '82' => 'Maluku Utara',
        '91' => 'Papua',
        '92' => 'Papua Barat',
        '93' => 'Papua Selatan',
        '94' => 'Papua Tengah',
        '95' => 'Papua Pegunungan',
        '96' => 'Papua Barat Daya',
    ];

    /**
     * Validate a 16-digit Indonesian NIK.
     */
    public static function isValid(string $nik): bool
    {
        return self::parse($nik) !== null;
    }

    /**
     * Parse NIK into structured demographic fields, or return null if invalid.
     *
     * @return array{
     *   nik: string,
     *   province_code: string,
     *   province_name: string,
     *   regency_code: string,
     *   district_code: string,
     *   gender: string,
     *   birth_date: string,
     *   serial: string
     * }|null
     */
    public static function parse(string $nik, ?DateTimeImmutable $referenceDate = null): ?array
    {
        $digits = preg_replace('/\D+/', '', $nik) ?? '';
        if (strlen($digits) !== 16) {
            return null;
        }

        $provCode = substr($digits, 0, 2);
        if (!isset(self::PROVINCES[$provCode])) {
            return null;
        }

        $regencyCode = substr($digits, 0, 4);
        $districtCode = substr($digits, 0, 6);
        $rawDay = (int) substr($digits, 6, 2);
        $month = (int) substr($digits, 8, 2);
        $yy = (int) substr($digits, 10, 2);
        $serial = substr($digits, 12, 4);

        if ($serial === '0000') {
            return null;
        }

        $gender = $rawDay > 40 ? 'female' : 'male';
        $day = $rawDay > 40 ? $rawDay - 40 : $rawDay;

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        $ref = $referenceDate ?? new DateTimeImmutable('now');
        $currentTwoDigitYear = (int) $ref->format('y');
        $year = ($yy <= $currentTwoDigitYear) ? (2000 + $yy) : (1900 + $yy);

        if (!checkdate($month, $day, $year)) {
            return null;
        }

        return [
            'nik' => $digits,
            'province_code' => $provCode,
            'province_name' => self::PROVINCES[$provCode],
            'regency_code' => $regencyCode,
            'district_code' => $districtCode,
            'gender' => $gender,
            'birth_date' => sprintf('%04d-%02d-%02d', $year, $month, $day),
            'serial' => $serial,
        ];
    }
}
