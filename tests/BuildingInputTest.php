<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\BuildingInput;

final class BuildingInputTest extends TestCase
{
    public function testOptionalDetailsAndZeroCountArePreserved(): void
    {
        $record = BuildingInput::validate([
            'building_name' => ' Example Building ',
            'exposed_employees' => '0',
            'operations' => 'Example operations',
        ]);
        self::assertSame('Example Building', $record['building_name']);
        self::assertSame(0, $record['exposed_employees']);
        self::assertNull($record['average_employees']);
        self::assertSame('Example operations', $record['operations']);
    }

    public function testBuildingNameIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BuildingInput::validate(['building_name' => '']);
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BuildingInput::validate(['building_name' => 'Example', 'contact_email' => 'invalid']);
    }
}
