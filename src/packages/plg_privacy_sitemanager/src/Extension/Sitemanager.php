<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Plugin\Privacy\Sitemanager\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Privacy\Administrator\Export\Domain;
use Joomla\Component\Privacy\Administrator\Export\Field;
use Joomla\Component\Privacy\Administrator\Export\Item;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\SubscriberInterface;

/**
 * What Site Manager keeps about a person, for Joomla's privacy tools (Users > Privacy): the entries of its activity
 * log and the requests that waited for an approval carry the user's id, user name and IP address.
 *
 * An export request gets those records. A removal request takes the user name and the IP address out of them: the
 * record of what was changed on the site stays, without saying who it was.
 */
final class Sitemanager extends CMSPlugin implements SubscriberInterface
{
    /** The most records of one kind in an export */
    private const LIMIT = 5000;

    public static function getSubscribedEvents(): array
    {
        return [
            'onPrivacyExportRequest' => 'onPrivacyExportRequest',
            'onPrivacyRemoveData'    => 'onPrivacyRemoveData',
        ];
    }

    /**
     * @param  \Joomla\Event\Event  $event  Joomla 5.3 and later: an ExportRequestEvent. Before: a plain event with the request and the user.
     */
    public function onPrivacyExportRequest($event): void
    {
        $user = self::user($event);

        if (!$user || (int) $user->id <= 0) {
            return;
        }

        $id      = (int) $user->id;
        $db      = $this->db();
        $domains = [];

        foreach (
            [
            'sitemanager_log'           => ['#__sitemanager_log', 'Site Manager: activity log', ['id', 'created', 'username', 'ip', 'transport', 'feature', 'action', 'target', 'result', 'status', 'error']],
            'sitemanager_confirmations' => ['#__sitemanager_confirmations', 'Site Manager: requests that waited for a confirmation or an approval', ['id', 'created', 'expires', 'action', 'status', 'summary', 'request']],
            ] as $name => [$table, $description, $columns]
        ) {
            try {
                $rows = $db->setQuery(
                    $db->createQuery()->select($db->quoteName($columns))->from($db->quoteName($table))
                        ->where($db->quoteName('user_id') . ' = ' . $id)->order($db->quoteName('id') . ' ASC'),
                    0,
                    self::LIMIT
                )->loadAssocList();
            } catch (\Throwable) {
                // The table is not there (the component was removed): nothing to export
                continue;
            }

            $domain              = new Domain();
            $domain->name        = $name;
            $domain->description = $description;

            foreach ($rows as $row) {
                $item     = new Item();
                $item->id = (int) $row['id'];

                foreach ($row as $key => $value) {
                    $field        = new Field();
                    $field->name  = (string) $key;
                    $field->value = (string) $value;
                    $item->addField($field);
                }

                $domain->addItem($item);
            }

            $domains[] = $domain;
        }

        if (method_exists($event, 'addResult')) {
            $event->addResult($domains);

            return;
        }

        $results   = (array) ($event->getArgument('result') ?? []);
        $results[] = $domains;
        $event->setArgument('result', $results);
    }

    /**
     * @param  \Joomla\Event\Event  $event  Joomla 5.3 and later: a RemoveDataEvent. Before: a plain event with the request and the user.
     */
    public function onPrivacyRemoveData($event): void
    {
        $user = self::user($event);

        if (!$user || (int) $user->id <= 0) {
            return;
        }

        $id = (int) $user->id;
        $db = $this->db();

        try {
            $db->setQuery(
                $db->createQuery()->update($db->quoteName('#__sitemanager_log'))
                    ->set($db->quoteName('username') . ' = ' . $db->quote(''))
                    ->set($db->quoteName('ip') . ' = ' . $db->quote(''))
                    ->where($db->quoteName('user_id') . ' = ' . $id)
            )->execute();

            // A request that waited for an approval holds the user name and the address in its text. One that was
            // decided or used stays as a record of what was approved, without those; the others go.
            $db->setQuery(
                $db->createQuery()->update($db->quoteName('#__sitemanager_confirmations'))
                    ->set($db->quoteName('request') . ' = ' . $db->quote('{}'))
                    ->where($db->quoteName('user_id') . ' = ' . $id)
                    ->where($db->quoteName('status') . ' IN (' . implode(',', array_map([$db, 'quote'], ['approved', 'used', 'rejected', 'revoked'])) . ')')
            )->execute();
            $db->setQuery(
                $db->createQuery()->delete($db->quoteName('#__sitemanager_confirmations'))->where($db->quoteName('user_id') . ' = ' . $id)
                    ->where($db->quoteName('status') . ' NOT IN (' . implode(',', array_map([$db, 'quote'], ['approved', 'used', 'rejected', 'revoked'])) . ')')
            )->execute();
        } catch (\Throwable) {
            // The tables are not there
        }
    }

    private function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * @param  \Joomla\Event\Event  $event
     */
    private static function user($event): ?object
    {
        $user = method_exists($event, 'getUser') ? $event->getUser() : ($event->getArgument('user') ?? $event->getArgument(1));

        return \is_object($user) ? $user : null;
    }
}
