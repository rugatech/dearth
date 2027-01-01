<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use PHPUnit\Framework\TestCase;
use PDO;
use PDOStatement;
use ReflectionProperty;
use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Config;
use Rugatech\Dearth\Database;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testCsrfTokenIsStableAndValidated(): void
    {
        $token = Auth::csrfToken();

        self::assertSame(64, strlen($token));
        self::assertSame($token, Auth::csrfToken());
        self::assertTrue(Auth::validCsrfToken($token));
        self::assertFalse(Auth::validCsrfToken('incorrect'));
        self::assertFalse(Auth::validCsrfToken([$token]));
        self::assertFalse(Auth::validCsrfToken(null));
    }

    public function testMissingSessionDoesNotAuthenticate(): void
    {
        self::assertNull(Auth::currentUser());
    }

    public function testRoleCheckRequiresExactRole(): void
    {
        self::assertTrue(Auth::hasRole(['role' => 1], 1));
        self::assertTrue(Auth::hasRole(['role' => '1'], 1));
        self::assertFalse(Auth::hasRole(['role' => 2], 1));
        self::assertFalse(Auth::hasRole(['role' => true], 1));
        self::assertFalse(Auth::hasRole([], 1));
    }

    public function testMissingOrInactiveAccountCannotSignIn(): void
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')
            ->with(['netid' => 'inactive-user'])->willReturn(true);
        $statement->expects(self::once())->method('fetch')->willReturn(false);
        $statement->expects(self::once())->method('closeCursor')->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::callback(
            static fn(string $sql): bool => str_contains($sql, '`u`.`deleted_at` IS NULL')
                && str_contains($sql, '`o`.`deleted_at` IS NULL')
        ))->willReturn($statement);

        $connection = new ReflectionProperty(Database::class, 'connection');
        $connection->setValue(null, $pdo);
        try {
            self::assertFalse(Auth::login('inactive-user', 'test-password'));
            self::assertSame([], $_SESSION);
        } finally {
            $connection->setValue(null, null);
        }
    }

    public function testActiveSessionUsesCurrentAccountAndOrganization(): void
    {
        Config::load(dirname(__DIR__) . '/config');
        $_SESSION = [
            'netid' => 'test-user',
            'pid' => '0123456789',
            'authenticated_at' => time(),
            'last_activity' => time() - 10,
        ];

        $record = ['netid' => 'test-user', 'role_name' => 'Test'];
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects(self::once())->method('execute')
            ->with(['netid' => 'test-user', 'pid' => '0123456789'])->willReturn(true);
        $statement->expects(self::once())->method('fetch')->willReturn($record);
        $statement->expects(self::once())->method('closeCursor')->willReturn(true);

        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('prepare')->with(self::callback(
            static fn(string $sql): bool => str_contains($sql, '`u`.`deleted_at` IS NULL')
                && str_contains($sql, '`o`.`deleted_at` IS NULL')
        ))->willReturn($statement);

        $connection = new ReflectionProperty(Database::class, 'connection');
        $connection->setValue(null, $pdo);
        try {
            self::assertSame($record, Auth::currentUser());
            self::assertGreaterThanOrEqual(time() - 1, $_SESSION['last_activity']);
        } finally {
            $connection->setValue(null, null);
        }
    }
}
