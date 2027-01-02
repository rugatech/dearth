<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\RolePermissions;

final class RolePermissionsTest extends TestCase
{
    public function testNumericIdsAreAddedAndRemoved(): void
    {
        $stored = RolePermissions::decode('[1, 2, 9]');
        self::assertSame([2, 9, 3], RolePermissions::update($stored, [1, 2, 3], ['2', '3', '3']));
        self::assertSame([9], RolePermissions::update($stored, [1, 2, 3], []));
    }

    public function testExistingStringIdsRetainTheirType(): void
    {
        $stored = RolePermissions::decode('["1", "2"]');
        self::assertSame(['2', '3'], RolePermissions::update($stored, [1, 2, 3], ['2', '3']));
    }

    public function testUnknownPermissionCannotBeSubmitted(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RolePermissions::update([], [1, 2], ['3']);
    }

    public function testUncheckingEveryVisiblePermissionProducesEmptyJsonArray(): void
    {
        self::assertSame('[]', json_encode(RolePermissions::update([1, 2], [1, 2], []), JSON_THROW_ON_ERROR));
    }

    public function testMalformedSubmittedPermissionsAreRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RolePermissions::update([1], [1, 2], ['1' => ['2']]);
    }

    public function testUnexpectedStoredStructureIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RolePermissions::decode('{"1": true}');
    }
}
