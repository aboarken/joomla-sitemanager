<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * Gives a user a Joomla API token and prints it. Usage: php token.php <site folder> <user id>
 * Used by the integration tests only: it writes straight to the test site's database.
 */

[, $root, $userId] = $argv;

require $root . '/configuration.php';

$c    = new JConfig();
$dsn  = str_starts_with($c->host, '/') || str_contains($c->host, '.sock')
    ? 'mysql:unix_socket=' . $c->host . ';dbname=' . $c->db
    : 'mysql:host=' . explode(':', $c->host)[0] . (str_contains($c->host, ':') ? ';port=' . explode(':', $c->host)[1] : '') . ';dbname=' . $c->db;
$pdo  = new PDO($dsn, $c->user, $c->password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$t    = $c->dbprefix . 'user_profiles';
$seed = base64_encode(random_bytes(32));

$pdo->prepare("DELETE FROM $t WHERE user_id = ? AND profile_key LIKE 'joomlatoken.%'")->execute([$userId]);
$ins = $pdo->prepare("INSERT INTO $t (user_id, profile_key, profile_value, ordering) VALUES (?, ?, ?, 0)");
$ins->execute([$userId, 'joomlatoken.token', $seed]);
$ins->execute([$userId, 'joomlatoken.enabled', '1']);

echo base64_encode("sha256:$userId:" . hash_hmac('sha256', base64_decode($seed), $c->secret)), "\n";
