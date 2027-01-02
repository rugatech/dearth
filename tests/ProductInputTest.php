<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\ProductInput;

final class ProductInputTest extends TestCase
{
    private const VALID_INPUT = [
        'product_name' => ' Example Product ',
        'manufacturer' => '1',
        'use_code' => '0',
        'no_msds' => '0',
        'non_hazardous' => 'N',
        'msds_found' => 'N',
        'sds_found' => 'Y',
    ];

    public function testValidProductPreservesZeroCodes(): void
    {
        $record = ProductInput::validate(self::VALID_INPUT);
        self::assertSame('Example Product', $record['product_name']);
        self::assertSame(0, $record['use_code']);
        self::assertSame(0, $record['no_msds']);
        self::assertNull($record['msds_update_year']);
    }

    public function testEmptyNameIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ProductInput::validate(array_replace(self::VALID_INPUT, ['product_name' => ' ']));
    }

    public function testInvalidManufacturerIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ProductInput::validate(array_replace(self::VALID_INPUT, ['manufacturer' => '-1']));
    }

    public function testInvalidStatusIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ProductInput::validate(array_replace(self::VALID_INPUT, ['non_hazardous' => 'X']));
    }

    public function testInvalidReasonIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ProductInput::validate(array_replace(self::VALID_INPUT, ['no_msds' => '256']));
    }
}
