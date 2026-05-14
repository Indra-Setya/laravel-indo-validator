<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/NikParser.php';
require_once __DIR__ . '/../src/NpwpValidator.php';
require_once __DIR__ . '/../src/PhoneNormalizer.php';
require_once __DIR__ . '/../src/Rupiah.php';
require_once __DIR__ . '/../src/IndoRules.php';

use IndraSetya\IndoValidator\IndoRules;
use IndraSetya\IndoValidator\NikParser;
use IndraSetya\IndoValidator\NpwpValidator;
use IndraSetya\IndoValidator\PhoneNormalizer;
use IndraSetya\IndoValidator\Rupiah;

$passed = 0;
$failed = 0;

function assertEq(mixed $actual, mixed $expected, string $label): void
{
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
    }
}

echo "Running laravel-indo-validator test suite...\n";

// 1. NIK Parser Tests
$ref = new DateTimeImmutable('2026-05-01');
$maleNik = NikParser::parse('3404071508020001', $ref);
assertEq($maleNik !== null, true, 'Valid male NIK (DI Yogyakarta) parses');
assertEq($maleNik['province_name'] ?? null, 'DI Yogyakarta', 'Province 34 maps to DI Yogyakarta');
assertEq($maleNik['gender'] ?? null, 'male', 'Day 15 detects male');
assertEq($maleNik['birth_date'] ?? null, '2002-08-15', 'Birth date parsed accurately');

$femaleNik = NikParser::parse('3171025703990004', $ref);
assertEq($femaleNik !== null, true, 'Valid female NIK (DKI Jakarta) parses');
assertEq($femaleNik['province_name'] ?? null, 'DKI Jakarta', 'Province 31 maps to DKI Jakarta');
assertEq($femaleNik['gender'] ?? null, 'female', 'Day 57 (17+40) detects female');
assertEq($femaleNik['birth_date'] ?? null, '1999-03-17', 'Female birth date subtracts 40');

assertEq(NikParser::isValid('9904071508020001'), false, 'Invalid province code 99 rejected');
assertEq(NikParser::isValid('3404073102020001'), false, 'Impossible calendar date Feb 31 rejected');
assertEq(NikParser::isValid('3404071508020000'), false, 'Serial 0000 rejected');

// 2. NPWP Tests
assertEq(NpwpValidator::isValid('01.234.567.8-901.000'), true, 'Legacy 15-digit NPWP accepted');
assertEq(NpwpValidator::format('012345678901000'), '01.234.567.8-901.000', '15-digit NPWP formatted');
assertEq(NpwpValidator::to16Digit('01.234.567.8-901.000'), '0012345678901000', '15-digit converts to 16-digit');
assertEq(NpwpValidator::isValid('3404071508020001'), true, '16-digit NIK-based NPWP accepted');
assertEq(NpwpValidator::format('3404071508020001'), '3404 0715 0802 0001', '16-digit NPWP formatted in 4-digit groups');
assertEq(NpwpValidator::isValid('000000000000000'), false, 'All-zero NPWP rejected');

// 3. Phone Normalizer Tests
assertEq(PhoneNormalizer::normalize('0812-3456-7890', 'e164'), '+6281234567890', 'Normalize local to E.164');
assertEq(PhoneNormalizer::normalize('+62 857 1122 3344', 'local'), '085711223344', 'Normalize E.164 to local');
assertEq(PhoneNormalizer::normalize('0878 9988 7766', 'whatsapp'), '6287899887766', 'Normalize to WhatsApp format');
assertEq(PhoneNormalizer::detectCarrier('081234567890'), 'Telkomsel', 'Detect Telkomsel prefix');
assertEq(PhoneNormalizer::detectCarrier('+6285711223344'), 'Indosat Ooredoo', 'Detect Indosat prefix');
assertEq(PhoneNormalizer::detectCarrier('087899887766'), 'XL Axiata', 'Detect XL Axiata prefix');
assertEq(PhoneNormalizer::isValid('0215551234'), false, 'Landline rejected by mobile validator');

// 4. Rupiah & Terbilang Tests
assertEq(Rupiah::format(1250000), 'Rp 1.250.000', 'Rupiah format integer');
assertEq(Rupiah::format(-50000.5, true, 2), '-Rp 50.000,50', 'Rupiah format negative with decimals');
assertEq(Rupiah::parse('Rp 1.250.000,50'), 1250000.5, 'Rupiah parse formatted string');
assertEq(Rupiah::terbilang(1250000), 'Satu Juta Dua Ratus Lima Puluh Ribu Rupiah', 'Terbilang 1.250.000');
assertEq(Rupiah::terbilang(11500, false), 'Sebelas Ribu Lima Ratus', 'Terbilang without currency suffix');
assertEq(Rupiah::terbilang(0), 'Nol Rupiah', 'Terbilang zero');

// 5. Laravel Closure Rules Tests
$errors = [];
$fail = static function (string $msg) use (&$errors): void {
    $errors[] = $msg;
};
IndoRules::nik()('nik', '3404071508020001', $fail);
IndoRules::postalCode()('postal_code', '55281', $fail);
assertEq(count($errors), 0, 'Valid NIK and postal code pass Laravel closure rules');

IndoRules::nik()('nik', '12345', $fail);
IndoRules::postalCode()('postal_code', '00123', $fail);
assertEq(count($errors), 2, 'Invalid NIK and postal code trigger failure callbacks');

echo "\nResults: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
