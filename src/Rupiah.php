<?php

declare(strict_types=1);

namespace IndraSetya\IndoValidator;

/**
 * Indonesian Rupiah formatting, parsing, and terbilang (number-to-words) utilities.
 */
final class Rupiah
{
    private const WORDS = [
        '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima',
        'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas',
    ];

    public static function format(int|float $amount, bool $withSymbol = true, int $decimals = 0): string
    {
        $negative = $amount < 0;
        $formatted = number_format(abs($amount), $decimals, ',', '.');
        $prefix = $withSymbol ? 'Rp ' : '';
        return ($negative ? '-' : '') . $prefix . $formatted;
    }

    /**
     * Parse formatted Rupiah strings like "Rp 1.250.000,50" into a float.
     */
    public static function parse(string $formatted): float
    {
        $trimmed = trim($formatted);
        $negative = str_starts_with($trimmed, '-');
        $cleaned = preg_replace('/[^0-9,]/', '', $trimmed) ?? '0';
        $normalized = str_replace(',', '.', $cleaned);
        $value = (float) $normalized;
        return $negative ? -$value : $value;
    }

    /**
     * Convert an integer amount into Bahasa Indonesia words (terbilang).
     */
    public static function terbilang(int $number, bool $withRupiah = true): string
    {
        if ($number === 0) {
            return $withRupiah ? 'Nol Rupiah' : 'Nol';
        }

        $prefix = '';
        if ($number < 0) {
            $prefix = 'Minus ';
            $number = abs($number);
        }

        $words = trim(preg_replace('/\s+/', ' ', self::convertChunk($number)) ?? '');
        return $prefix . $words . ($withRupiah ? ' Rupiah' : '');
    }

    private static function convertChunk(int $n): string
    {
        if ($n < 12) {
            return self::WORDS[$n];
        }
        if ($n < 20) {
            return self::WORDS[$n - 10] . ' Belas';
        }
        if ($n < 100) {
            return self::WORDS[intdiv($n, 10)] . ' Puluh ' . self::convertChunk($n % 10);
        }
        if ($n < 200) {
            return 'Seratus ' . self::convertChunk($n - 100);
        }
        if ($n < 1000) {
            return self::WORDS[intdiv($n, 100)] . ' Ratus ' . self::convertChunk($n % 100);
        }
        if ($n < 2000) {
            return 'Seribu ' . self::convertChunk($n - 1000);
        }
        if ($n < 1_000_000) {
            return self::convertChunk(intdiv($n, 1000)) . ' Ribu ' . self::convertChunk($n % 1000);
        }
        if ($n < 1_000_000_000) {
            return self::convertChunk(intdiv($n, 1_000_000)) . ' Juta ' . self::convertChunk($n % 1_000_000);
        }
        if ($n < 1_000_000_000_000) {
            return self::convertChunk(intdiv($n, 1_000_000_000)) . ' Miliar ' . self::convertChunk($n % 1_000_000_000);
        }
        return self::convertChunk(intdiv($n, 1_000_000_000_000)) . ' Triliun ' . self::convertChunk($n % 1_000_000_000_000);
    }
}
