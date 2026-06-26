<?php
/**
 * HTTP security headers
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;

defined('COT_CODE') or die('Wrong URL.');

class SecurityHeaders
{
    public static function apply(): void
    {
        if (headers_sent() || defined('COT_INSTALL')) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        if (!empty(Cot::$sys['secure'])) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        $csp = Cot::$cfg['security_csp'] ?? self::defaultCsp();
        if (!empty($csp)) {
            header('Content-Security-Policy: ' . $csp);
        }
    }

    public static function defaultCsp(): string
    {
        return "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data: https:; font-src 'self' data:; frame-ancestors 'self'; "
            . "base-uri 'self'; form-action 'self'";
    }
}
