<?php

/**
 * @package     Site Manager
 * @copyright   (C) 2026 Site Manager contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Aboarken\Component\Sitemanager\Administrator\Service\Security;

\defined('_JEXEC') or die;
use Aboarken\Component\Sitemanager\Administrator\Service\ApiException;
use Aboarken\Component\Sitemanager\Administrator\Service\Lang;

/**
 * The Joomla console commands (cli/joomla.php) Site Manager can run, with an allowlist of arguments and options for
 * each. Commands that write configuration.php settings freely, change users, install/remove extensions or update
 * Joomla are deliberately not in this list: they have their own features with their own safety checks.
 */
final class ConsoleCommands
{
    private const INT  = '/^\d{1,10}$/D';
    private const FLAG = true;

    /**
     * command => [write, arguments (name => regex, in order), options (name => regex|true for flags), options that make it a write]
     *
     * @var array<string, array{write: bool, args: array<string, string>, options: array<string, string|bool>, write_options?: list<string>, undo?: string}>
     */
    public const COMMANDS = [
        'cache:clean'             => ['write' => true, 'args' => ['expired' => '/^expired$/D'], 'options' => []],
        'extension:list'          => ['write' => false, 'args' => [], 'options' => ['type' => '/^(component|module|plugin|template|language|library|file|package)$/D']],
        'extension:discover'      => ['write' => true, 'args' => [], 'options' => []],
        'extension:discover:list' => ['write' => false, 'args' => [], 'options' => []],
        'core:update:check'       => ['write' => false, 'args' => [], 'options' => []],
        'update:extensions:check' => ['write' => false, 'args' => [], 'options' => []],
        'site:down'               => ['write' => true, 'args' => [], 'options' => [], 'undo' => 'site:up'],
        'site:up'                 => ['write' => true, 'args' => [], 'options' => [], 'undo' => 'site:down'],
        'scheduler:list'          => ['write' => false, 'args' => [], 'options' => []],
        'scheduler:run'           => ['write' => true, 'args' => [], 'options' => ['id' => self::INT, 'all' => self::FLAG]],
        'scheduler:state'         => ['write' => true, 'args' => [], 'options' => ['id' => self::INT, 'state' => '/^(1|0|-2|enable|disable|trash)$/D']],
        'session:gc'              => ['write' => true, 'args' => [], 'options' => ['application' => '/^(site|administrator)$/D']],
        'session:metadata:gc'     => ['write' => true, 'args' => [], 'options' => []],
        'finder:index'            => ['write' => true, 'args' => ['purge' => '/^purge$/D'], 'options' => ['minproctime' => self::INT, 'pause' => '/^(division|\d{1,4})$/D', 'divisor' => self::INT]],
        'maintenance:database'    => ['write' => false, 'args' => [], 'options' => ['fix' => self::FLAG], 'write_options' => ['fix']],
        'user:list'               => ['write' => false, 'args' => [], 'options' => []],
    ];

    public static function exists(string $command): bool
    {
        return isset(self::COMMANDS[$command]);
    }

    /**
     * Does running this command with these options change anything?
     *
     * @param  array<string, mixed>  $options
     */
    public static function isWrite(string $command, array $options = []): bool
    {
        $def = self::COMMANDS[$command] ?? null;

        if ($def === null) {
            return true;
        }

        if ($def['write']) {
            return true;
        }

        foreach ($def['write_options'] ?? [] as $o) {
            if (\array_key_exists($o, $options) && $options[$o] !== false && $options[$o] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build the argument list after the command name. Throws on anything not in the allowlist.
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $options
     *
     * @return list<string>
     */
    public static function buildArgs(string $command, array $arguments, array $options): array
    {
        $def = self::COMMANDS[$command] ?? null;

        if ($def === null) {
            throw new ApiException(403, 'command_not_allowed', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_NOT_ALLOWED', $command));
        }

        $argv = [];

        foreach ($arguments as $name => $value) {
            if (!isset($def['args'][$name])) {
                throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_ARG', (string) $name));
            }
        }

        foreach ($def['args'] as $name => $regex) {
            if (!\array_key_exists($name, $arguments) || $arguments[$name] === null || $arguments[$name] === '' || $arguments[$name] === false) {
                continue;
            }

            $value = $arguments[$name] === true ? $name : (string) $arguments[$name];

            if (!preg_match($regex, $value)) {
                throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_ARG', (string) $name));
            }

            $argv[] = $value;
        }

        foreach ($options as $name => $value) {
            $name = (string) $name;

            if (!isset($def['options'][$name])) {
                throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_ARG', $name));
            }

            $rule = $def['options'][$name];

            if ($rule === true) {
                if ($value === true || $value === 1 || $value === '1' || $value === 'true') {
                    $argv[] = '--' . $name;
                } elseif (!\in_array($value, [false, 0, '0', 'false', null], true)) {
                    throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_ARG', $name));
                }

                continue;
            }

            if (!\is_scalar($value) || !preg_match((string) $rule, (string) $value)) {
                throw new ApiException(400, 'invalid_parameter', Lang::t('COM_SITEMANAGER_ERR_CONSOLE_ARG', $name));
            }

            $argv[] = '--' . $name . '=' . $value;
        }

        return $argv;
    }
}
