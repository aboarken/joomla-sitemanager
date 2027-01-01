<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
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
 * In "approval" mode the code only works after an administrator approved it in the Joomla admin (Approvals).
 */
class Confirmations
{
    public const TTL = 300;

    /** Longest description kept and shown (characters) */
    public const MAX_SUMMARY = 60000;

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

        return hash('sha256', $action . '|' . json_encode(self::sortRecursive($params), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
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

        // Whoever approves must know that part of the text is missing: said first, where nothing can push it away
        if (mb_strlen($summary) > self::MAX_SUMMARY) {
            $summary = Lang::t('COM_SITEMANAGER_CONFIRM_SUMMARY_CUT', mb_strlen($summary) - self::MAX_SUMMARY) . "\n\n" . mb_substr($summary, 0, self::MAX_SUMMARY);
        }

        // The parameters themselves are not stored: they can hold passwords and other secrets, and a confirmation is
        // matched by their hash. What the administrator sees is the (masked) summary.

        $row = (object) [
            'code_hash'      => hash('sha256', $code),
            'user_id'        => $ctx->userId,
            'action'         => $action,
            'params_hash'    => self::paramsHash($action, $params),
            'summary'        => $summary,
            'request'        => (string) json_encode(['ip' => $ctx->ip, 'username' => $ctx->username] + ($ctx->sources ? ['sources' => $ctx->sources] : []), JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR),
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
        $hash  = hash('sha256', strtoupper(trim($code, " \f\n\r\t\v\0")));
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

        if ($row->status === 'revoked') {
            throw new ApiException(403, 'approval_revoked', Lang::t('COM_SITEMANAGER_ERR_APPROVAL_REVOKED'));
        }

        if (Clock::fromSql((string) $row->expires) < Clock::now()) {
            throw new ApiException(409, 'confirmation_expired', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_EXPIRED'));
        }

        if ((int) $row->needs_approval === 1 && $row->status !== 'approved') {
            throw new ApiException(423, 'approval_pending', Lang::t('COM_SITEMANAGER_ERR_APPROVAL_PENDING'), ['approval_id' => (int) $row->id]);
        }

        // Use it up (only if still unused: protects against two parallel requests)
        $id     = (int) $row->id;
        $usedAt = Clock::sql();
        $query  = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_confirmations'))
            ->set($this->db->quoteName('status') . ' = ' . $this->db->quote('used'))
            ->set($this->db->quoteName('used') . ' = :used')
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('status') . ' = :status')
            ->bind(':used', $usedAt)
            ->bind(':id', $id, ParameterType::INTEGER)
            ->bind(':status', $row->status);
        $this->db->setQuery($query)->execute();

        if ($this->db->getAffectedRows() < 1) {
            throw new ApiException(409, 'confirmation_used', Lang::t('COM_SITEMANAGER_ERR_CONFIRM_USED'));
        }

        // What the request points at must still be what was described
        $request       = json_decode((string) $row->request, true);
        $ctx->approved = \is_array($request) ? array_map('strval', (array) ($request['sources'] ?? [])) : [];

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
     * Requests that need no decision any more: decided ones, and pending ones that expired. Each row also carries
     * log_result, the result of the log entry of the request that used it ('' when there is none).
     *
     * @return list<object>
     */
    public function recent(int $limit = 50): array
    {
        $now   = Clock::sql();
        $query = $this->db->createQuery()
            ->select('c.*')
            ->select('COALESCE(' . $this->db->quoteName('l.result') . ', ' . $this->db->quote('') . ') AS ' . $this->db->quoteName('log_result'))
            ->from($this->db->quoteName('#__sitemanager_confirmations', 'c'))
            ->join('LEFT', $this->db->quoteName('#__sitemanager_log', 'l'), $this->db->quoteName('l.id') . ' = ' . $this->db->quoteName('c.log_id'))
            ->where($this->db->quoteName('c.needs_approval') . ' = 1')
            ->where('(' . $this->db->quoteName('c.status') . ' <> ' . $this->db->quote('pending') . ' OR ' . $this->db->quoteName('c.expires') . ' <= :now)')
            ->bind(':now', $now)
            ->order($this->db->quoteName('c.id') . ' DESC');

        return $this->db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /**
     * Records the log entry of the request that used a confirmation, so the admin can see what happened.
     */
    public function linkToLog(int $id, int $logId): void
    {
        if ($id < 1 || $logId < 1) {
            return;
        }

        $this->db->setQuery(
            $this->db->createQuery()
                ->update($this->db->quoteName('#__sitemanager_confirmations'))
                ->set($this->db->quoteName('log_id') . ' = :log')
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':log', $logId, ParameterType::INTEGER)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }

    /**
     * Where a request stands, in two parts:
     *  - decision: pending, approved, rejected, or expired (nobody decided in time);
     *  - applied:  applied (the assistant used it and it worked), failed (used, but the action ended in an error),
     *              waiting (approved, not used yet), not_applied (approved, expired unused), or none.
     *
     * @return array{decision: string, applied: string}
     */
    public static function state(object $row, ?int $now = null): array
    {
        $now     = $now ?? Clock::now();
        $status  = (string) $row->status;
        $expired = Clock::fromSql((string) $row->expires) <= $now;
        $result  = (string) ($row->log_result ?? '');

        return match ($status) {
            'used'     => ['decision' => 'approved', 'applied' => \in_array($result, ['error', 'refused'], true) ? 'failed' : 'applied'],
            'approved' => ['decision' => 'approved', 'applied' => $expired ? 'not_applied' : 'waiting'],
            'rejected' => ['decision' => 'rejected', 'applied' => 'none'],
            'revoked'  => ['decision' => 'revoked', 'applied' => 'none'],
            default    => ['decision' => $expired ? 'expired' : 'pending', 'applied' => 'none'],
        };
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
            // Only a request that waits for an approval and has not run out of time
            ->where($this->db->quoteName('needs_approval') . ' = 1')
            ->where($this->db->quoteName('expires') . ' >= ' . $this->db->quote($now))
            ->bind(':status', $status)
            ->bind(':admin', $adminId, ParameterType::INTEGER)
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();

        return $this->db->getAffectedRows() > 0;
    }

    /**
     * @param  int  $days  How long a request is kept after it ran out (they hold a user name and an address, like the log)
     */
    /**
     * Take back an approval that the assistant has not used yet. One statement: when the assistant uses the approval
     * at the same moment, either the change runs or the approval is revoked, never both.
     */
    public function revoke(int $id, int $adminId): bool
    {
        $now   = Clock::sql();
        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__sitemanager_confirmations'))
            ->set($this->db->quoteName('status') . ' = ' . $this->db->quote('revoked'))
            ->set($this->db->quoteName('decided_by') . ' = :admin')
            ->set($this->db->quoteName('decided') . ' = :now')
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('approved'))
            ->bind(':admin', $adminId, ParameterType::INTEGER)
            ->bind(':now', $now)
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();

        return $this->db->getAffectedRows() > 0;
    }

    public function purge(int $days = 30): void
    {
        $limit = Clock::sql(Clock::now() - max(1, $days) * 86400);
        $this->db->setQuery(
            $this->db->createQuery()->delete($this->db->quoteName('#__sitemanager_confirmations'))
                ->where($this->db->quoteName('expires') . ' < ' . $this->db->quote($limit))
        )->execute();
    }
}
