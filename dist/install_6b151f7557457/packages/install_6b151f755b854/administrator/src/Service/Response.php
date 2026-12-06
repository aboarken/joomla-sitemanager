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
 * The answer of the service layer, independent of the transport (REST or MCP).
 */
final class Response
{
    /**
     * @param  array<string, mixed>|BinaryResult  $body
     * @param  array<string, string>  $headers
     */
    public function __construct(public readonly int $status, public readonly array|BinaryResult $body, public readonly array $headers = [])
    {
    }

    public function isError(): bool
    {
        return $this->status >= 400 || ($this->body['ok'] ?? true) === false;
    }
}
