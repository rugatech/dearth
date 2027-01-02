<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use InvalidArgumentException;

final class UserInput
{
    public static function profile(array $input): array
    {
        $profile = [];
        $limits = ['netid' => 25, 'fname' => 100, 'lname' => 100, 'email' => 244, 'contact_us' => 255];
        foreach ($limits as $field => $limit) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen(trim($value), 'UTF-8') > $limit) {
                throw new InvalidArgumentException('One or more user details are invalid or too long.');
            }
            $value = trim($value);
            $profile[$field] = $value === '' ? null : $value;
        }

        if ($profile['netid'] === null || preg_match('/[\x00-\x1f\x7f]/', $profile['netid'])) {
            throw new InvalidArgumentException('Enter a valid NetID.');
        }
        if ($profile['email'] !== null && !filter_var($profile['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }

        $comments = $input['comments'] ?? '';
        if (!is_string($comments) || !mb_check_encoding($comments, 'UTF-8') || strlen($comments) > 65535) {
            throw new InvalidArgumentException('Comments are invalid or too long.');
        }
        $profile['comments'] = trim($comments) === '' ? null : trim($comments);

        foreach (['role', 'organization'] as $field) {
            $id = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 4294967295],
            ]);
            if ($id === false) {
                throw new InvalidArgumentException('Select a valid role and organization.');
            }
            $profile[$field] = $id;
        }

        return $profile;
    }

    public static function passwordHash(mixed $password, mixed $confirmation, bool $isNew): ?string
    {
        if (!is_string($password) || !is_string($confirmation) || $password !== $confirmation) {
            throw new InvalidArgumentException('The password and confirmation must match.');
        }
        if (!$isNew && $password === '') {
            return null;
        }
        if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Enter a nonempty password of at most 72 bytes, without null characters.');
        }
        if (!mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') < 8
            || !preg_match('/[0-9]/', $password) || !preg_match('/[A-Z]/', $password)
            || !preg_match('/[a-z]/', $password)) {
            throw new InvalidArgumentException('Password must contain at least 8 characters, including a number, an uppercase letter and a lowercase letter.');
        }

        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function apiToken(mixed $token): ?string
    {
        if ($token === '') {
            return null;
        }
        if (!is_string($token) || !preg_match('/^[A-Za-z0-9]{32}$/D', $token)) {
            throw new InvalidArgumentException('API token must contain exactly 32 letters or numbers.');
        }

        return $token;
    }
}
