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
 * An error that is returned to the API client as JSON with an HTTP status code.
 *
 * The message must never contain secrets or full server paths.
 */
class ApiException extends \RuntimeException
{
    /**
     * @param  int                   $status   HTTP status code (400, 401, 403, 404, 409, 413, 415, 422, 423, 429, 500...)
     * @param  string                $errorCode  Machine readable error code, e.g. feature_off
     * @param  string                $message  Human readable message (already translated)
     * @param  array<string, mixed>  $details  Extra information for the client
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function make(int $status, string $code, string $langKey, mixed ...$args): self
    {
        return new self($status, $code, Lang::t($langKey, ...$args));
    }

    public static function badRequest(string $langKey, mixed ...$args): self
    {
        return self::make(400, 'bad_request', $langKey, ...$args);
    }

    public static function forbidden(string $code, string $langKey, mixed ...$args): self
    {
        return self::make(403, $code, $langKey, ...$args);
    }

    public static function notFound(string $langKey = 'COM_SITEMANAGER_ERR_NOT_FOUND', mixed ...$args): self
    {
        return self::make(404, 'not_found', $langKey, ...$args);
    }

    public static function conflict(string $code, string $langKey, mixed ...$args): self
    {
        return self::make(409, $code, $langKey, ...$args);
    }

    public static function invalid(string $langKey, mixed ...$args): self
    {
        return self::make(422, 'invalid', $langKey, ...$args);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $error = ['status' => $this->status, 'code' => $this->errorCode, 'message' => $this->getMessage()];

        if ($this->details) {
            $error['details'] = $this->details;
        }

        return $error;
    }
}
