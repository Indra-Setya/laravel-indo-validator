# laravel-indo-validator

Zero-dependency **Indonesian data validation, parsing & formatting toolkit** for PHP 8.1+ and Laravel applications (HRIS, fintech, e-commerce, ERP, and government integrations).

## Features

- **NIK / KTP Parser (`NikParser`)** — Validates 16-digit Indonesian NIK across all **38 official Kemendagri provinces** (including Papua pemekaran `91`–`96`), extracts gender (`+40` day rule), birth date, regency/district codes, and serial.
- **NPWP 15 & 16-Digit (`NpwpValidator`)** — Validates and formats both legacy 15-digit NPWP (`XX.XXX.XXX.X-XXX.XXX`) and PMK 112/2022 16-digit NIK/NPWP format, plus `to16Digit()` migration helper.
- **Indonesian Phone & Carrier (`PhoneNormalizer`)** — Normalizes any mobile input (`08...`, `628...`, `+62 8...`) into E.164 (`+628...`), local (`08...`), or WhatsApp (`628...`) format and detects the mobile carrier (`Telkomsel`, `By.U`, `Indosat Ooredoo`, `XL Axiata`, `Axis`, `Tri (3)`, `Smartfren`).
- **Rupiah & Terbilang (`Rupiah`)** — Formats currency (`Rp 1.250.000`), parses formatted strings back to floats, and generates Bahasa Indonesia `terbilang()` words up to trillions for invoices & receipts.
- **Laravel Closure Validation Rules (`IndoRules`)** — Drop-in validation rules for `$request->validate([...])` without extra framework boilerplate.

## Installation

```bash
composer require indra-setya/laravel-indo-validator
```

## Usage

### Laravel Request Validation

```php
use IndraSetya\IndoValidator\IndoRules;

$validated = $request->validate([
    'nik'         => ['required', IndoRules::nik()],
    'npwp'        => ['nullable', IndoRules::npwp()],
    'phone'       => ['required', IndoRules::phone()],
    'postal_code' => ['required', IndoRules::postalCode()],
]);
```

### Parsing NIK / KTP

```php
use IndraSetya\IndoValidator\NikParser;

$info = NikParser::parse('3404071508020001');
/*
[
  'nik'           => '3404071508020001',
  'province_code' => '34',
  'province_name' => 'DI Yogyakarta',
  'regency_code'  => '3404',
  'district_code' => '340407',
  'gender'        => 'male',
  'birth_date'    => '2002-08-15',
  'serial'        => '0001',
]
*/
```

### Phone Normalization & Carrier Detection

```php
use IndraSetya\IndoValidator\PhoneNormalizer;

PhoneNormalizer::normalize('0812-3456-7890', 'e164');     // "+6281234567890"
PhoneNormalizer::normalize('+62 812 3456 7890', 'whatsapp'); // "6281234567890"
PhoneNormalizer::detectCarrier('085711223344');           // "Indosat Ooredoo"
```

### Rupiah & Terbilang (Invoices / Kwitansi)

```php
use IndraSetya\IndoValidator\Rupiah;

Rupiah::format(1250000);    // "Rp 1.250.000"
Rupiah::terbilang(1250000); // "Satu Juta Dua Ratus Lima Puluh Ribu Rupiah"
```

## Running Tests

```bash
php tests/run.php
```

## License

MIT © 2026 Indra Setya Ari Irawan
