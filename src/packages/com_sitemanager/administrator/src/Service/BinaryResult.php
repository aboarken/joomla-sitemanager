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
 * A binary answer (file or zip download). REST sends the bytes; MCP sends base64.
 */
final class BinaryResult
{
    public function __construct(
        public readonly string $filename,
        public readonly string $mime,
        public readonly ?string $file = null,
        public readonly ?string $data = null,
        public readonly bool $deleteAfter = false
    ) {
    }

    public function size(): int
    {
        return $this->file !== null ? (int) filesize($this->file) : \strlen((string) $this->data);
    }

    public function bytes(): string
    {
        return $this->file !== null ? (string) file_get_contents($this->file) : (string) $this->data;
    }

    public function cleanup(): void
    {
        if ($this->deleteAfter && $this->file !== null && is_file($this->file)) {
            @unlink($this->file);
        }
    }
}
