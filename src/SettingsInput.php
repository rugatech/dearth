<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use InvalidArgumentException;

final class SettingsInput
{
    public const TEXT_LIMITS = [
        'contact_name' => 75,
        'contact_phone' => 50,
        'contact_email' => 75,
        'state_rtk_user' => 15,
    ];

    public static function validate(array $input): array
    {
        $record = [];
        foreach (self::TEXT_LIMITS as $field => $limit) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen(trim($value), 'UTF-8') > $limit) {
                throw new InvalidArgumentException('One or more settings are invalid or too long.');
            }
            $record[$field] = trim($value) === '' ? null : trim($value);
        }
        if ($record['contact_email'] !== null && !filter_var($record['contact_email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid contact email address.');
        }

        foreach (['doh_start_date', 'doh_end_date'] as $field) {
            $value = $input[$field] ?? '';
            if ($value === '') {
                $record[$field] = null;
                continue;
            }
            if (!is_string($value) || !preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
                || (int) $parts[1] < 1000 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                throw new InvalidArgumentException('Enter valid DOH dates.');
            }
            $record[$field] = $value;
        }
        if ($record['doh_start_date'] !== null && $record['doh_end_date'] !== null
            && $record['doh_start_date'] > $record['doh_end_date']) {
            throw new InvalidArgumentException('The DOH end date must be on or after the start date.');
        }

        $year = $input['state_rtk_year'] ?? '';
        $record['state_rtk_year'] = $year === '' ? null : filter_var($year, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1000, 'max_range' => 9999],
        ]);
        if ($record['state_rtk_year'] === false) {
            throw new InvalidArgumentException('Enter a four-digit State RTK year.');
        }

        $password = $input['state_rtk_password'] ?? '';
        if (!is_string($password) || !mb_check_encoding($password, 'UTF-8') || mb_strlen($password, 'UTF-8') > 50) {
            throw new InvalidArgumentException('The State RTK password is invalid or too long.');
        }
        $record['state_rtk_password'] = $password === '' ? null : $password;

        return $record;
    }
}
