<?php
/**
 * Base permission policy helpers
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;

defined('COT_CODE') or die('Wrong URL.');

abstract class PermissionPolicy
{
    /**
     * Deny with standard 403 flow
     */
    public static function deny(string $logMessage = '', string $area = 'sec'): void
    {
        if ($logMessage !== '') {
            cot_log($logMessage, $area, 'policy', 'error');
        }
        cot_die_message(403, true);
    }

    /**
     * Require bitmask permission on area/option
     */
    public static function requireAuth(string $area, string $option, string $mask): void
    {
        if (!cot_auth($area, $option, $mask)) {
            self::deny("Policy denied: $area.$option.$mask");
        }
    }

    public static function canAuth(string $area, string $option, string $mask): bool
    {
        return (bool) cot_auth($area, $option, $mask);
    }
}
