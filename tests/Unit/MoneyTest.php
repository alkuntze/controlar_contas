<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MoneyTest extends TestCase
{
    #[DataProvider('maskedValues')]
    public function test_parse_converts_pt_br_mask_to_float(string $masked, float $expected): void
    {
        $this->assertSame($expected, Money::parse($masked));
    }

    public static function maskedValues(): array
    {
        return [
            ['5.725,01', 5725.01],
            ['0,00', 0.0],
            ['1.700,00', 1700.0],
            ['85,25', 85.25],
            ['1.234.567,89', 1234567.89],
        ];
    }

    public function test_parse_returns_null_for_empty_value(): void
    {
        $this->assertNull(Money::parse(null));
        $this->assertNull(Money::parse(''));
    }

    public function test_format_converts_float_to_pt_br_mask(): void
    {
        $this->assertSame('5.725,01', Money::format(5725.01));
        $this->assertSame('1.700,00', Money::format(1700));
        $this->assertSame('', Money::format(null));
    }
}
