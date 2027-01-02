<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use InvalidArgumentException;

final class OrganizationInput
{
    public const TEXT_LIMITS = [
        'organization_name' => 255,
        'contact_fname' => 100,
        'contact_lname' => 100,
        'contact_email' => 50,
        'contact_phone' => 50,
        'contact_title' => 50,
        'city' => 100,
        'state' => 2,
        'zip' => 15,
        'fax' => 50,
        'njein' => 12,
        'siccode' => 8,
        'naics' => 8,
        'county_code' => 6,
        'emergency_phone' => 50,
        'operations' => 255,
    ];
    public const NUMBER_FIELDS = ['exposed_employees', 'average_employees', 'facility_count'];

    public static function validate(array $input): array
    {
        $record = [];
        foreach (self::TEXT_LIMITS as $field => $limit) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen(trim($value), 'UTF-8') > $limit) {
                throw new InvalidArgumentException('One or more organization details are invalid or too long.');
            }
            $value = trim($value);
            $record[$field] = $value === '' ? null : $value;
        }

        if ($record['organization_name'] === null) {
            throw new InvalidArgumentException('Enter an organization name.');
        }
        if ($record['contact_email'] !== null && !filter_var($record['contact_email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid contact email address.');
        }

        foreach (['address', 'comments'] as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || strlen($value) > 65535) {
                throw new InvalidArgumentException('Address or comments are invalid or too long.');
            }
            $value = trim($value);
            $record[$field] = $value === '' ? null : $value;
        }

        foreach (self::NUMBER_FIELDS as $field) {
            $value = $input[$field] ?? '';
            if ($value === '') {
                $record[$field] = null;
                continue;
            }
            $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]);
            if ($number === false) {
                throw new InvalidArgumentException('Employee and facility counts must be non-negative whole numbers.');
            }
            $record[$field] = $number;
        }

        $type = $input['rtk_type'] ?? null;
        if (!in_array($type, ['Public', 'Private'], true)) {
            throw new InvalidArgumentException('Select a valid RTK type.');
        }
        $record['rtk_type'] = $type;

        return $record;
    }
}
