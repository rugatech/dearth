<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\SettingsInput;

final class SettingsInputTest extends TestCase
{
    public function testValidSettingsAndBlankPassword(): void
    {
        $record = SettingsInput::validate([
            'contact_name' => ' Example Contact ',
            'contact_email' => 'example@example.com',
            'doh_start_date' => '2027-01-01',
            'doh_end_date' => '2027-12-31',
            'state_rtk_year' => '2027',
        ]);
        self::assertSame('Example Contact', $record['contact_name']);
        self::assertSame(2027, $record['state_rtk_year']);
        self::assertNull($record['state_rtk_password']);
    }

    public function testInvalidEmailIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SettingsInput::validate(['contact_email' => 'invalid']);
    }

    public function testInvalidDateIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SettingsInput::validate(['doh_start_date' => '2027-02-30']);
    }

    public function testReversedDatesAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SettingsInput::validate(['doh_start_date' => '2027-12-31', 'doh_end_date' => '2027-01-01']);
    }

    public function testInvalidYearIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SettingsInput::validate(['state_rtk_year' => '10000']);
    }

    public function testOversizedPasswordIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SettingsInput::validate(['state_rtk_password' => str_repeat('x', 51)]);
    }
}
