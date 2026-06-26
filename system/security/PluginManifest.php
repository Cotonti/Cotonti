<?php
/**
 * Plugin security manifest helpers
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

defined('COT_CODE') or die('Wrong URL.');

class PluginManifest
{
    /**
     * Required keys in [BEGIN_COT_EXT] for security review
     */
    public const REQUIRED_KEYS = ['Name', 'Version', 'Hooks'];

    /**
     * Hooks that require explicit security review before install
     */
    public const SENSITIVE_HOOKS = [
        'global',
        'input',
        'users.auth.check.query',
        'forums.posts.rights',
        'admin.rights.update',
    ];

    public static function hasSensitiveHooks(string $hooksLine): bool
    {
        foreach (self::SENSITIVE_HOOKS as $hook) {
            if (stripos($hooksLine, $hook) !== false) {
                return true;
            }
        }

        return false;
    }
}
