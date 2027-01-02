<?php

declare(strict_types=1);

namespace Rugatech\Dearth\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rugatech\Dearth\UserInput;

final class UserInputTest extends TestCase
{
    public function testProfileNormalizesOptionalFields(): void
    {
        self::assertSame([
            'netid' => 'newuser',
            'fname' => 'Alex',
            'lname' => null,
            'email' => 'alex@example.com',
            'contact_us' => null,
            'comments' => null,
            'role' => 2,
            'organization' => 3,
        ], UserInput::profile([
            'netid' => ' newuser ', 'fname' => 'Alex', 'email' => 'alex@example.com',
            'role' => '2', 'organization' => '3',
        ]));
    }

    public function testInvalidRoleIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserInput::profile(['netid' => 'newuser', 'role' => ['1'], 'organization' => '3']);
    }

    public function testApiTokenAllowsBlankAndValidToken(): void
    {
        self::assertNull(UserInput::apiToken(''));
        $token = str_repeat('a', 32);
        self::assertSame($token, UserInput::apiToken($token));
    }

    public function testInvalidApiTokenIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserInput::apiToken('short');
    }

    public function testApiTokenRejectsSymbols(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserInput::apiToken(str_repeat('a', 31) . '!');
    }

    public function testMalformedEmailAddressesAreRejected(): void
    {
        foreach (['missing-at.example.com', 'person@', '@example.com', 'person@example..com', 'person@example.com, other@example.com'] as $email) {
            try {
                UserInput::profile(['netid' => 'newuser', 'email' => $email, 'role' => '2', 'organization' => '3']);
                self::fail('Malformed email was accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Enter a valid email address.', $exception->getMessage());
            }
        }
    }

    public function testOptionalEmailAllowsBlankAndValidAddress(): void
    {
        $input = ['netid' => 'newuser', 'role' => '2', 'organization' => '3'];
        self::assertNull(UserInput::profile($input + ['email' => ''])['email']);
        self::assertSame('person+tag@example.com', UserInput::profile($input + ['email' => ' person+tag@example.com '])['email']);
    }

    public function testNewPasswordUsesCompatibleHash(): void
    {
        $hash = UserInput::passwordHash('TestPassword1', 'TestPassword1', true);
        self::assertTrue(password_verify('TestPassword1', $hash));
    }

    public function testBlankEditPasswordPreservesExistingHash(): void
    {
        self::assertNull(UserInput::passwordHash('', '', false));
    }

    public function testNewUserRequiresPassword(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserInput::passwordHash('', '', true);
    }

    public function testPasswordConfirmationIsRequired(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UserInput::passwordHash('test-password', 'different-password', true);
    }

    public function testPasswordRequirementsApplyToCreationAndUpdates(): void
    {
        foreach (['Abc1234', 'abcdefg1', 'ABCDEFG1', 'Password'] as $password) {
            foreach ([true, false] as $isNew) {
                try {
                    UserInput::passwordHash($password, $password, $isNew);
                    self::fail('Invalid password was accepted.');
                } catch (InvalidArgumentException $exception) {
                    self::assertStringContainsString('at least 8 characters', $exception->getMessage());
                }
            }
        }
    }
}
