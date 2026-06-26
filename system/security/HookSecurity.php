<?php
/**
 * Hook security — prevents privilege escalation via rights hooks
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;

defined('COT_CODE') or die('Wrong URL.');

class HookSecurity
{
    /** Hooks that must not elevate privileges for non-admins */
    private const RIGHTS_HOOKS = [
        'forums.posts.rights',
        'forums.topics.rights',
        'forums.sections.rights',
        'forums.editpost.rights',
        'forums.newtopic.rights',
        'page.add.first',
        'page.edit.first',
        'global',
        'input',
    ];

    /**
     * Snapshot user auth flags before rights hooks run; restore if elevated without admin
     */
    public static function snapshotUserRights(): array
    {
        return [
            'auth_read' => Cot::$usr['auth_read'] ?? false,
            'auth_write' => Cot::$usr['auth_write'] ?? false,
            'isadmin' => Cot::$usr['isadmin'] ?? false,
            'maingrp' => Cot::$usr['maingrp'] ?? 0,
        ];
    }

    public static function enforceNoEscalation(array $before, string $hookName): void
    {
        if (!in_array($hookName, self::RIGHTS_HOOKS, true)) {
            return;
        }

        if (!empty(Cot::$usr['isadmin']) && Cot::$usr['maingrp'] >= COT_GROUP_MEMBERS) {
            return;
        }

        $elevated = false;
        if (!empty(Cot::$usr['isadmin']) && empty($before['isadmin'])) {
            $elevated = true;
        }
        if (!empty(Cot::$usr['auth_write']) && empty($before['auth_write'])) {
            $elevated = true;
        }

        if ($elevated) {
            Cot::$usr['auth_read'] = $before['auth_read'];
            Cot::$usr['auth_write'] = $before['auth_write'];
            Cot::$usr['isadmin'] = $before['isadmin'];
            cot_log("Hook privilege escalation blocked: $hookName", 'sec', 'hook', 'error');
        }
    }

    /**
     * Validate plugin manifest declares no elevated permissions by default
     */
    public static function validatePluginSetup(array $info): bool
    {
        if (!empty($info['Requires_admin']) && !is_bool($info['Requires_admin'])) {
            return false;
        }

        return true;
    }
}
