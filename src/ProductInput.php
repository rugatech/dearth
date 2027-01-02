<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use InvalidArgumentException;

final class ProductInput
{
    public const TEXT_FIELDS = ['product_name', 'msds', 'sds'];
    public const FLAG_FIELDS = ['non_hazardous', 'msds_found', 'sds_found'];

    public static function validate(array $input): array
    {
        $record = [];
        foreach (self::TEXT_FIELDS as $field) {
            $value = $input[$field] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen(trim($value), 'UTF-8') > 255) {
                throw new InvalidArgumentException('Product names and document references must be valid text of up to 255 characters.');
            }
            $record[$field] = trim($value);
        }
        if ($record['product_name'] === '') {
            throw new InvalidArgumentException('Enter a product name.');
        }
        foreach (['manufacturer' => [1, 4294967295], 'use_code' => [0, 4294967295], 'no_msds' => [0, 255]] as $field => [$min, $max]) {
            $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
            if ($value === false) {
                throw new InvalidArgumentException('Select a manufacturer, use code and MSDS reason.');
            }
            $record[$field] = $value;
        }
        foreach (self::FLAG_FIELDS as $field) {
            $value = $input[$field] ?? null;
            if (!in_array($value, ['Y', 'N'], true)) {
                throw new InvalidArgumentException('Select Yes or No for each product status.');
            }
            $record[$field] = $value;
        }
        $year = $input['msds_update_year'] ?? '';
        $record['msds_update_year'] = $year === '' ? null : filter_var($year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 16777215]]);
        if ($record['msds_update_year'] === false) {
            throw new InvalidArgumentException('Enter a valid MSDS update year.');
        }
        return $record;
    }
}
