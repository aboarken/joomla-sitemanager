<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
/**
 * Small helpers to write JSON schemas for action parameters.
 */
final class Schema
{
    public static function str(string $description, array $extra = []): array
    {
        return ['type' => 'string', 'description' => $description] + $extra;
    }

    public static function int(string $description, array $extra = []): array
    {
        return ['type' => 'integer', 'description' => $description] + $extra;
    }

    public static function num(string $description): array
    {
        return ['type' => 'number', 'description' => $description];
    }

    public static function bool(string $description): array
    {
        return ['type' => 'boolean', 'description' => $description];
    }

    /**
     * @param  list<string|int>  $values
     */
    public static function enum(string $description, array $values, string $type = 'string'): array
    {
        return ['type' => $type, 'description' => $description, 'enum' => $values];
    }

    public static function obj(string $description, array $properties = []): array
    {
        $s = ['type' => 'object', 'description' => $description];

        if ($properties) {
            $s['properties'] = $properties;
        }

        return $s;
    }

    public static function arr(string $description, array $items = ['type' => 'string']): array
    {
        return ['type' => 'array', 'description' => $description, 'items' => $items];
    }

    /** limit and offset for lists */
    public static function paging(): array
    {
        return [
            'limit'  => self::int('Maximum number of items (default 20, maximum 500).'),
            'offset' => self::int('Number of items to skip (default 0).'),
        ];
    }

    public static function id(string $what = 'item'): array
    {
        return ['id' => self::int('ID of the ' . $what . '.')];
    }
}
