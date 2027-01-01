<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use InvalidArgumentException;

final class RolePermissions
{
    public static function decode(string $json): array
    {
        $ids = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        if (!is_array($ids)) {
            throw new InvalidArgumentException('Expected an array of permission IDs.');
        }

        foreach ($ids as $id) {
            if ((!is_int($id) && !is_string($id))
                || filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]) === false) {
                throw new InvalidArgumentException('Invalid stored permission ID.');
            }
        }

        return $ids;
    }

    public static function update(array $stored, array $available, mixed $submitted): array
    {
        if (!is_array($submitted) || !array_is_list($submitted)) {
            throw new InvalidArgumentException('Invalid permission selection.');
        }

        $available = array_map('strval', $available);
        foreach ($submitted as $id) {
            if (!is_string($id) || !in_array($id, $available, true)) {
                throw new InvalidArgumentException('Unknown permission selected.');
            }
        }

        $selected = [];
        foreach ($stored as $id) {
            if (!in_array((string) $id, $available, true) || in_array((string) $id, $submitted, true)) {
                $selected[] = $id;
            }
        }

        $selectedIds = array_map('strval', $selected);
        foreach (array_unique($submitted) as $id) {
            if (!in_array($id, $selectedIds, true)) {
                $selected[] = is_string($stored[0] ?? null) ? $id : (int) $id;
            }
        }

        return $selected;
    }
}
