<?php
/**
 * Template output escaping helpers
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

defined('COT_CODE') or die('Wrong URL.');

class TemplateSecurity
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function eAttr(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^(https?|ftp)s?://#i', $url)) {
            $host = parse_url($url, PHP_URL_HOST);
            $siteHost = parse_url(COT_ABSOLUTE_URL, PHP_URL_HOST);
            if ($host && $siteHost && strcasecmp($host, $siteHost) === 0) {
                return $url;
            }

            return '';
        }
        if (strpos($url, '//') === 0) {
            return '';
        }
        if ($url[0] === '/') {
            return COT_ABSOLUTE_URL . ltrim($url, '/');
        }

        return COT_ABSOLUTE_URL . $url;
    }

    /**
     * Twig migration note: map {VAR} -> {{ var|e }}, BLOCK loops -> {% for %}
     */
    public static function twigMigrationGuide(): array
    {
        return [
            '{VAR}' => '{{ var|e }}',
            '{PHP.cfg.x}' => '{{ cfg.x }}',
            '<!-- IF -->' => '{% if %}',
            '<!-- FOR -->' => '{% for %}',
            '{FILE "x.tpl"}' => '{% include "x.tpl" %}',
        ];
    }
}
