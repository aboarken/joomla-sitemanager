<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\PageBuilder;

\defined('_JEXEC') or die;
/**
 * One adapter per page builder. Adapters store pages in the builder's own format, so pages stay editable in it.
 *
 * To add a builder: implement this interface (see Adapter/SpPageBuilderAdapter.php), and register the class in
 * AdapterRegistry::ADAPTERS, or add it from a plugin through AdapterRegistry::register().
 */
interface PageBuilderAdapterInterface
{
    /** Short id used in URLs and tools, e.g. "sppagebuilder" */
    public function id(): string;

    /** Name shown to people, e.g. "SP Page Builder" */
    public function name(): string;

    /** Whether the builder is installed and enabled on this site */
    public function detect(): bool;

    /** Installed version, or '' */
    public function version(): string;

    /**
     * @param  array<string, mixed>  $filters  search, published, language
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function list(array $filters, int $limit, int $offset): array;

    /**
     * One page, with its content in the builder's own format.
     *
     * @return array<string, mixed>|null
     */
    public function get(int $id): ?array;

    /**
     * Create a page. Returns the new id.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): int;

    /**
     * Update a page.
     *
     * @param  array<string, mixed>  $data  Only the fields to change
     */
    public function update(int $id, array $data): void;

    public function delete(int $id): void;

    /**
     * Clear the builder's own caches (generated CSS, page cache...). Returns what was cleared.
     *
     * @return list<string>
     */
    public function clearCache(): array;

    /**
     * Database table and key that hold a page, for automatic backups and Undo.
     *
     * @return array{table: string, key: string}
     */
    public function storage(): array;

    /**
     * Check data before create/update (throw ApiException 422 on problems).
     *
     * @param  array<string, mixed>  $data
     */
    public function validate(array $data, bool $create): void;
}
