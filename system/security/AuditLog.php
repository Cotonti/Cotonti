<?php
/**
 * Security audit logging for admin and policy events
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;

defined('COT_CODE') or die('Wrong URL.');

class AuditLog
{
    public static function security(string $event, string $detail = ''): void
    {
        $message = 'SEC: ' . $event;
        if ($detail !== '') {
            $message .= ' — ' . $detail;
        }
        cot_log($message, 'sec', 'audit', 'warning');
    }

    public static function adminAction(string $action, string $detail = ''): void
    {
        $actor = Cot::$usr['id'] ?? 0;
        $message = "ADMIN[$actor]: $action";
        if ($detail !== '') {
            $message .= ' — ' . $detail;
        }
        cot_log($message, 'adm', 'audit', 'done');
    }

    public static function configChange(string $key, string $oldValue, string $newValue): void
    {
        self::adminAction(
            'config_change',
            "$key: " . self::redact($oldValue) . ' -> ' . self::redact($newValue)
        );
    }

    public static function extensionEvent(string $code, string $action): void
    {
        self::adminAction('extension_' . $action, $code);
    }

    private static function redact(string $value): string
    {
        if (stripos($value, 'pass') !== false || strlen($value) > 40) {
            return '[redacted]';
        }

        return $value;
    }
}
