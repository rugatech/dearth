<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\OrganizationInput;

final class OrganizationInputTest extends TestCase
{
    public function testOptionalFieldsAndZeroCountsArePreserved(): void
    {
        $record = OrganizationInput::validate([
            'organization_name' => ' Example Organization ',
            'rtk_type' => 'Public',
            'facility_count' => '0',
            'contact_email' => 'contact@example.com',
        ]);

        self::assertSame('Example Organization', $record['organization_name']);
        self::assertSame('Public', $record['rtk_type']);
        self::assertSame(0, $record['facility_count']);
        self::assertNull($record['average_employees']);
        self::assertNull($record['comments']);
        self::assertSame('contact@example.com', $record['contact_email']);
    }

    public function testInvalidContactEmailIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OrganizationInput::validate(['organization_name' => 'Example', 'rtk_type' => 'Public', 'contact_email' => 'invalid']);
    }

    public function testInvalidRtkTypeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OrganizationInput::validate(['organization_name' => 'Example', 'rtk_type' => 'Unknown']);
    }

    public function testNegativeEmployeeCountsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OrganizationInput::validate(['organization_name' => 'Example', 'rtk_type' => 'Private', 'exposed_employees' => '-1']);
    }

    public function testOrganizationNameIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OrganizationInput::validate(['organization_name' => '  ', 'rtk_type' => 'Private']);
    }
}
