<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Two-step confirmation and pending approvals.
 *
 * First request: a summary and a confirmation code (valid 5 minutes) are returned and nothing runs.
 * Second request: the same request with the code runs the action. The code is bound to the user, the action and the
 * exact parameters, and can be used once.
 *
 * In "approval" mode the code only works after an administrator approved it in the Joomla admin (Pending approvals).
 */
class Confirmations
{
    public const TTL = 300;

    public function __construct(private readonly DatabaseInterface $db, private readonly string $mode = 'code', private readonly int $approvalHours = 24)
    {
    }

    /**
     * Canonical hash of the parameters (confirm and dry_run excluded).
     *
     * @param  array<string, mixed>  $params
     */
    public static function paramsHash(string $action, array $params): string
    {
        unset($params['confirm'], $params['dry_run']);

        return hash('sha256', $action . '|' . json_encode(self::sortRecursive($params), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function sortRecursive(mixed $value): mixed
    {
        if (!\is_array($value)) {
            // Types are kept: "", false, null and 0 must not stand in for each other
            return $value;
        }

        if (!array_is_list($value)) {
            ksort($value);
        }

        return array_map([self::class, 'sortRecursive'], $value);
    }

    /**
     * Create a confirmation request and return the exception that tells the client what to do.
     *
     * @param  array<string, mixed>  $params
     */
    public function create(Context $ctx, string $action, array $params, string $summary): ApiException
    {
        $code     = strtoupper(substr(bin2hex(random_bytes(8)), 0, 4) . '-' . substr(bin2hex(random_bytes(8)), 0, 4) . '-' . substr(bin2hex(random_bytes(8)), 0, 4));
        $approval = $this->mode === 'approval';
        $expires  = Clock::now() + ($approval ? $this->approvalHours * 3600 : self::TTL);

        $request = $params;
        unset($request['confirm'], $request['dry_run']);

        // Large contents are not stored, only their size and hash
        array_walk_recursive($request, static function (&$v): void {
            if (\is_string($v) && \strlen($v) > 2000) {
                $v = '[' . \strlen($v) . ' bytes, sha256 ' . substr(hash('sha256', $v), 0, 16) . ']';
            }
        });

        $row = (object) [
            'code_hash'      => hash('sha256', $code),
            'user_id'        => $ctx->userId,
            'action'         => $action,
            'params_hash'    => self::paramsHash($action, $params),
            'summary'        => mb_substr($summary, 0, 60000),
            'request'        => (string) json_encode(['ip' => $ctx->ip, 'username' => $ctx->username, 'params' => $request], JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
            'created'        => Clock::sql(),
            'expires'        => Clock::sql($expires),
            'status'         => 'pending',
            'needs_approval' => $approval ? 1 : 0,
            'decided_by'     => 0,
        ];

        $this->db->insertObject('#__sitemanager_confirmations', $row, 'id');

        $details = [
            'confirmation_required' => true,
            'confirm_code'          => $code,
            'expires_at'            => gmdate('c', $expires),
            'summary'               => $summary,
            'needs_admin_approval'  => $approval,
            'approval_id'           => (int) $row->id,
            'how_to_confirm'        => $approval
                ? Lang::t('COM_SITEMANAGER_CONFIRM_HOW_APPROVAL')
                : Lang::t('COM_SITEMANAGER_CONFIRM_HOW_CODE'),
        ];

        return new ApiException($approval ? 202 : 409, $approval ? 'approval_required' : 'confirmation_required', Lang::t('COM_SITEMANAGER_CONFIRM_REQUIRED'), $details);
    }

    /**
     * Check a code. On success the code is used up.
     *
     * @param  array<string, mixed>  $params
     */
    public function consume(Context $ctx, string $action, array $params, string $code): int
    {
        $hash  = hash('sha256', strtoupper(trim($code)));
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_confirmations'))
            ->where($this->db->quoteName('code_hash') . ' = :hash')
            ->bind(':hash', $hash);
        $row = $this->db->setQuery($query)->loadObject();

        if (!$row || (int) $row->user_id !== $ctx->userId || $row->action !== $action) {
            throw new ApiException(409, 'confirmation_invalid', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_INVALID'));
        }

        if (!hash_equals((string) $row->params_hash, self::paramsHash($action, $params))) {
            throw new ApiException(409, 'confirmation_mismatch', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_MISMATCH'));
        }

        if ($row->status === 'used') {
            throw new ApiException(409, 'confirmation_used', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_USED'));
        }

        if ($row->status === 'rejected') {
            throw new ApiException(403, 'approval_rejected', Lang::t('COM_SITEMANAGER_ERR_APPROVAL_REJECTED'));
        }

        if (Clock::fromSql((string) $row->expires) < Clock::now()) {
            throw new ApiException(409, 'confirmation_expired', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_EXPIRED'));
        }

        if ((int) $row->needs_approval === 1 && $row->status !== 'approved') {
            throw new ApiException(423, 'approval_pending', Lang::t('COM_SITEMANAGER_ERR_APPROVAL_PENDING'), ['approval_id' => (int) $row->id]);
        }

        // Use it up (only if still unused: protects against two parallel requests)
        $id    = (int) $row->id;
        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_confirmations'))
            ->set($this->db->quoteName('status') . ' = ' . $this->db->quote('used'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('status') . ' = :status')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':status', $row->status);
        $this->db->setQuery($query)->execute();

        if ($this->db->getAffectedRows() < 1) {
            throw new ApiException(409, 'confirmation_used', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_USED'));
        }

        return (int) $row->id;
    }

    /**
     * @return list<object>
     */
    public function pending(): array
    {
        $now   = Clock::sql();
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_confirmations'))
            ->where($this->db->quoteName('needs_approval') . ' = 1')
            ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('pending'))
            ->where($this->db->quoteName('expires') . ' > :now')
            ->bind(':now', $now)
            ->order($this->db->quoteName('id') . ' DESC');

        return $this->db->setQuery($query)->loadObjectList();
    }

    /**
     * @return list<object>
     */
    public function recent(int $limit = 50): array
    {
        $query = $this->db->createQuery()
            ->select('*')
            ->from($this->db->quoteName('#__sitemanager_confirmations'))
            ->where($this->db->quoteName('needs_approval') . ' = 1')
            ->order($this->db->quoteName('id') . ' DESC');

        return $this->db->setQuery($query, 0, $limit)->loadObjectList();
    }

    public function decide(int $id, bool $approve, int $adminId): bool
    {
        $status = $approve ? 'approved' : 'rejected';
        $now    = Clock::sql();
        $query  = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_confirmations'))
            ->set($this->db->quoteName('status') . ' = :status')
            ->set($this->db->quoteName('decided_by') . ' = :admin')
            ->set($this->db->quoteName('decided') . ' = :now')
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('pending'))
            ->bind(':status', $status)
            ->bind(':admin', $adminId, ParameterType::INTEGER)
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();

        return $this->db->getAffectedRows() > 0;
    }

    public function purge(): void
    {
        $limit = Clock::sql(Clock::now() - 30 * 86400);
        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName('#__sitemanager_confirmations'))
                ->where($this->db->quoteName('expires') . ' < ' . $this->db->quote($limit))
        )->execute();
    }
}
