<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service;

\defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

/**
 * E-mail alerts to the Super Users (setting, default on).
 * Mail goes through the site's own Joomla mailer; nothing is sent anywhere else.
 */
class Alerts
{
    public function __construct(private readonly DatabaseInterface $db, private readonly bool $enabled)
    {
    }

    public function send(string $subjectKey, string $bodyKey, mixed ...$args): void
    {
        if (!$this->enabled) {
            return;
        }

        try {
            $app      = Factory::getApplication();
            $siteName = (string) $app->get('sitename');
            $subject  = Lang::t($subjectKey, $siteName);
            $body     = Lang::t($bodyKey, ...$args) . "\n\n" . Lang::t('COM_SITEMANAGER_ALERT_FOOTER', $siteName, Uri::root());

            $query = $this->db->createQuery()
                ->select('DISTINCT ' . $this->db->quoteName('u.email'))
                ->from($this->db->quoteName('#__users', 'u'))
                ->join('INNER', $this->db->quoteName('#__user_usergroup_map', 'm'), $this->db->quoteName('m.user_id') . ' = ' . $this->db->quoteName('u.id'))
                ->where($this->db->quoteName('m.group_id') . ' = 8')
                ->where($this->db->quoteName('u.block') . ' = 0')
                ->where($this->db->quoteName('u.sendEmail') . ' = 1');
            $emails = $this->db->setQuery($query)->loadColumn();

            if (!$emails) {
                return;
            }

            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mailer->setSender([(string) $app->get('mailfrom'), (string) $app->get('fromname')]);
            $mailer->setSubject($subject);
            $mailer->setBody($body);

            foreach ($emails as $email) {
                $mailer->addBcc($email);
            }

            $mailer->send();
        } catch (\Throwable) {
            // Mail problems must never break the API or the admin
        }
    }
}
