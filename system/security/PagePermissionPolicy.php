<?php
/**
 * Page permission policy
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;

defined('COT_CODE') or die('Wrong URL.');

class PagePermissionPolicy extends PermissionPolicy
{
    public static function canReadPage(array $page): bool
    {
        if (empty($page['page_cat'])) {
            return false;
        }
        [$read] = cot_auth('page', $page['page_cat'], 'R');
        return (bool) $read;
    }

    public static function requireReadPage(array $page): void
    {
        if (!self::canReadPage($page)) {
            self::deny('Page policy: read denied', 'page');
        }
    }

    public static function canWriteInCategory(string $categoryCode): bool
    {
        if ($categoryCode === '' || !isset(Cot::$structure['page'][$categoryCode])) {
            return false;
        }
        [, $write] = cot_auth('page', $categoryCode, 'RW');
        return (bool) $write;
    }

    public static function requireWriteInCategory(string $categoryCode): void
    {
        if (!self::canWriteInCategory($categoryCode)) {
            self::deny("Page policy: no write in category $categoryCode", 'page');
        }
    }

    public static function canEditPage(array $page): bool
    {
        if (empty($page['page_cat'])) {
            return false;
        }
        [, $write, $isAdmin] = cot_auth('page', $page['page_cat'], 'RWA');
        return $isAdmin || ($write && (int) $page['page_ownerid'] === Cot::$usr['id']);
    }

    public static function requireEditPage(array $page): void
    {
        if (!self::canEditPage($page)) {
            self::deny('Page policy: edit denied', 'page');
        }
    }

    public static function canDeletePage(array $page): bool
    {
        return self::canEditPage($page);
    }

    public static function requireDeletePage(array $page): void
    {
        self::requireEditPage($page);
    }

    public static function requireCategoryChange(array $page, string $targetCategory): void
    {
        if ($targetCategory === $page['page_cat']) {
            return;
        }
        self::requireWriteInCategory($targetCategory);
        [, , $isAdmin] = cot_auth('page', $targetCategory, 'RWA');
        if (!$isAdmin && !empty(Cot::$structure['page'][$targetCategory]['locked'])) {
            self::deny('Page policy: target category locked', 'page');
        }
    }
}
