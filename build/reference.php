<?php

/**
 * Developer tool: turns the catalog dump (build/catalog.php) into docs/REFERENCE.md.
 *
 * Usage: php build/catalog.php /path/to/joomla > /tmp/catalog.json && php build/reference.php /tmp/catalog.json > docs/REFERENCE.md
 *
 * @copyright   (C) 2026 Abo Arken
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

$actions = json_decode((string) file_get_contents($argv[1] ?? 'php://stdin'), true);

$features = [
    'system' => ['Always available (while the master switch is on)', '-'],
    'siteinfo' => ['1. Site information', 'Low'], 'health' => ['2. Health check', 'Low'], 'cache' => ['3. Cache', 'Low'],
    'files' => ['4. Media and files', 'Medium'], 'templates' => ['5. Templates', 'Medium'], 'content' => ['6. Content', 'Medium'],
    'menus' => ['7. Menus', 'Medium'], 'modules' => ['8. Modules', 'Medium'], 'pages' => ['9. Page builders', 'Medium'],
    'extensions' => ['10. Extension settings', 'Medium'], 'overrides' => ['11. Language overrides', 'Medium'],
    'redirects' => ['12. Redirects', 'Medium'], 'tasks' => ['13. Scheduled tasks', 'Medium'], 'users' => ['14. Users and groups', 'High'],
    'config' => ['15. Global configuration', 'High'], 'maintenance' => ['16. Maintenance mode', 'High'],
    'updates' => ['17. Extension updates', 'High'], 'installer' => ['18. Install and uninstall extensions', 'High'],
    'coreupdate' => ['19. Joomla core update', 'High'], 'php' => ['20. PHP files', 'Critical'],
    'wholesite' => ['21. Whole-site file access', 'Critical'], 'database' => ['22. Database', 'Critical'],
    'console' => ['23. Joomla console commands', 'Critical'],
];

function example(string $name, array $schema): mixed
{
    $type = $schema['type'] ?? 'string';
    $type = is_array($type) ? $type[0] : $type;

    if (isset($schema['enum'])) {
        return $schema['enum'][0];
    }

    return match (true) {
        $type === 'integer'                     => $name === 'limit' ? 20 : 1,
        $type === 'number'                      => 1,
        $type === 'boolean'                     => true,
        $type === 'array'                       => [],
        $type === 'object'                      => $name === 'data' ? ['title' => 'Example'] : new stdClass(),
        $name === 'path'                        => 'images/example.txt',
        $name === 'to'                          => 'images/example-copy.txt',
        $name === 'content'                     => 'Hello',
        $name === 'sql'                         => 'SELECT id, title FROM #__content',
        $name === 'builder'                     => 'sppagebuilder',
        $name === 'url'                         => 'https://example.org/extension.zip',
        $name === 'text'                        => 'search text',
        default                                 => $name,
    };
}

$byFeature = [];

foreach ($actions as $a) {
    $byFeature[$a['feature']][] = $a;
}

echo "# REST and MCP reference\n\n";
echo "Generated from the action catalog. Every REST endpoint is also an MCP tool with the same name and parameters.\n\n";
echo "* REST base URL: `https://example.com/api/index.php/v1/sitemanager/`\n";
echo "* MCP endpoint: `https://example.com/api/index.php/v1/sitemanager/mcp` (call `tools/call` with the tool name)\n";
echo "* Authentication: `Authorization: Bearer YOUR_TOKEN` (or `X-Joomla-Token: YOUR_TOKEN`)\n";
echo "* Parameters: query string or JSON body (REST), `arguments` (MCP). Path variables are shown as `:name`.\n";
echo "* Every write accepts `dry_run` (REST `?dry_run=1`, MCP `\"dry_run\": true`) and `confirm` (two-step confirmation code).\n\n";
echo "Answer: `{\"ok\": true, \"action\": \"…\", \"data\": …, \"log_id\": 12}`; writes add `dry_run` and `backup_ids`.\n";
echo "Errors: `{\"ok\": false, \"error\": {\"status\": 403, \"code\": \"feature_off\", \"message\": \"…\"}}`.\n\n";
echo "**Positions.** Each permission is *Off*, *Read*, *Write* or *Modify* per user group. The *Position* column says what a tool needs:\n\n";
echo "* **Read**: lists and reads.\n";
echo "* **Write**: adds and changes; nothing is deleted or trashed. An update that sets a record's state to trashed needs *Modify*, whichever tool sends it.\n";
echo "* **Modify**: deletes or trashes. A user on *Write* gets `403 feature_no_delete` (or `item_no_delete` for a limited item).\n";
echo "* **Write, or Modify to trash/delete**: *Write* for ordinary changes; *Modify* when the call trashes or deletes (a state change to trashed, a workflow transition that trashes, an SQL `DELETE`, an SQL `UPDATE` that sets `state` or `published` to -2).\n\n";
echo "Two more rules: an Undo (`log_restore`) that removes what the change created needs *Modify* on that permission, and deleting a menu also needs *Modify* on Modules for the menu modules that show it. A change to an item that someone else has open is refused with `409 checked_out`.\n\n";
echo "*Confirmation* means two-step confirmation or approval by default; per user group and permission this can be widened to every change or, except for the permissions that always need it, turned off.\n\n";
echo "An approval or a code is for that one request: other parameters are refused with `409 confirmation_mismatch`, and a zip file or package that changed since it was described with `409 source_changed`.\n\n";
echo "**Who may call.** Under the master switch each user group has its own switch, and a group is off until an administrator turns it on. A user whose groups are all off gets `403 group_off`; a user none of whose groups has a permission gets `403 group_not_allowed`. A permission can be limited to chosen tools, within what its position allows: a tool that is not among them answers `403 action_not_allowed` and is not in the MCP tool list. For tools of other permissions (a file tool that writes a PHP file, Undo, a console command) such a permission counts as the highest of its chosen tools. A permission can also have a time limit; `describe_site` shows it as `on_until` (UTC), and after it the permission is off.\n\n";
echo "An administrator can take back an approval that was not used yet: its code then answers `403 approval_revoked`, and the request has to be made again.\n\n";
echo "**Values.** Send numbers and names plainly (`7`, not `\"&#55;\"` or `\"0.7e1\"`), and an id or a switch as a whole number: a value that Joomla would save as something else is refused with 422. Text must be valid UTF-8 (`400 invalid_parameter`).\n\n";
echo "**Files.** `.xml` files count as PHP files (Joomla's forms are XML): they need the *PHP files* permission. HTML pages and JavaScript files are written in template folders only (`415 type_area`).\n\n";
echo "## Contents\n\n";

foreach ($features as $key => [$label, $risk]) {
    if (!empty($byFeature[$key])) {
        echo '* [' . $label . '](#' . preg_replace('/[^a-z0-9 -]/', '', strtolower(str_replace(' ', '-', $label))) . ') (' . count($byFeature[$key]) . " tools)\n";
    }
}

echo "\n";

foreach ($features as $key => [$label, $risk]) {
    if (empty($byFeature[$key])) {
        if ($key === 'wholesite') {
            echo "## $label\n\nRisk: **$risk**. No tools of its own: when it is on, the *Media and files* tools (and the PHP files tools) also reach every folder of the Joomla site. *Read* allows reading, *Write* allows writing and *Modify* also deleting (always with two-step confirmation). `configuration.php` stays read-only with its secrets masked.\n\n";
        }

        continue;
    }

    echo "## $label\n\n";

    if ($risk !== '-') {
        echo "Risk: **$risk**.\n\n";
    }

    echo "| Tool | REST | Position | Description |\n|---|---|---|---|\n";

    foreach ($byFeature[$key] as $a) {
        $position = ['read' => 'Read', 'write' => 'Write', 'modify' => 'Modify', 'write_or_modify' => 'Write, or Modify to trash/delete'][$a['position'] ?? ($a['write'] ? 'write' : 'read')];
        $access   = $position . ($a['write'] ? ($a['confirm'] === true || $risk === 'Critical' ? ', confirmation' : ($a['confirm'] === 'depends' ? ', confirmation in some cases' : '')) : '');
        echo '| `' . $a['name'] . '` | `' . $a['method'] . ' ' . $a['path'] . '` | ' . $access . ' | ' . str_replace('|', '\\|', $a['description']) . " |\n";
    }

    echo "\n";

    foreach ($byFeature[$key] as $a) {
        echo '### `' . $a['name'] . "`\n\n" . $a['description'] . "\n\n";

        if ($a['params']) {
            echo "| Parameter | Type | Required | Description |\n|---|---|---|---|\n";

            foreach ($a['params'] as $p => $s) {
                $t = $s['type'] ?? '';
                $t = is_array($t) ? implode('\\|', $t) : $t;

                if (isset($s['enum'])) {
                    $t .= ' (' . implode(', ', $s['enum']) . ')';
                }

                echo '| `' . $p . '` | ' . $t . ' | ' . (in_array($p, $a['required'], true) ? 'yes' : '') . ' | ' . str_replace('|', '\\|', (string) ($s['description'] ?? '')) . " |\n";
            }

            echo "\n";
        }

        // Example values for required params (and path vars)
        $args = [];

        foreach ($a['required'] as $p) {
            $args[$p] = example($p, $a['params'][$p] ?? []);
        }

        $path  = $a['path'];
        $query = [];
        $body  = [];

        foreach ($args as $k => $v) {
            if (str_contains($path, ':' . $k)) {
                $path = str_replace(':' . $k, (string) $v, $path);
            } elseif ($a['method'] === 'GET' || $a['method'] === 'DELETE' || (!is_array($v) && !is_object($v) && in_array($k, ['path'], true))) {
                $query[$k] = $v;
            } else {
                $body[$k] = $v;
            }
        }

        $url = 'https://example.com/api/index.php/v1/sitemanager/' . $path . ($query ? '?' . http_build_query($query) : '');
        $curl = 'curl -X ' . $a['method'] . ' "' . $url . '" \\' . "\n  -H \"Authorization: Bearer \$TOKEN\"";

        if ($body) {
            $curl .= " \\\n  -H \"Content-Type: application/json\" \\\n  -d '" . json_encode($body, JSON_UNESCAPED_SLASHES) . "'";
        }

        echo "```bash\n" . $curl . "\n```\n\n";
        echo "MCP:\n\n```json\n" . json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $a['name'], 'arguments' => (object) $args]], JSON_UNESCAPED_SLASHES) . "\n```\n\n";
    }
}
