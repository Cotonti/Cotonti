<?php
/**
 * Forum permission policy
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

use Cot;
use cot\modules\forums\inc\ForumsPostsService;

defined('COT_CODE') or die('Wrong URL.');

class ForumsPermissionPolicy extends PermissionPolicy
{
    public static function canReply(string $sectionCode, array $topic): bool
    {
        if (empty($sectionCode) || !isset(Cot::$structure['forums'][$sectionCode])) {
            return false;
        }
        if (!empty($topic['ft_state'])) {
            return false;
        }
        [$read, $write] = cot_auth('forums', $sectionCode, 'RW');
        return $read && $write && Cot::$usr['id'] > 0;
    }

    public static function requireReply(string $sectionCode, array $topic): void
    {
        if (!self::canReply($sectionCode, $topic)) {
            self::deny('Forums policy: reply denied', 'forums');
        }
    }

    public static function canEditPost(array $postData, bool $isSectionAdmin = false): bool
    {
        return ForumsPostsService::getInstance()->canEdit($postData, $isSectionAdmin);
    }

    public static function requireEditPost(array $postData, string $sectionCode): void
    {
        [, , $isAdmin] = cot_auth('forums', $sectionCode, 'RWA');
        if (!self::canEditPost($postData, $isAdmin)) {
            self::deny('Forums policy: edit post denied', 'forums');
        }
    }

    /**
     * Topic must belong to the section claimed in the URL
     */
    public static function assertTopicInSection(int $topicId, string $sectionCode): void
    {
        $cat = Cot::$db->query(
            'SELECT ft_cat FROM ' . Cot::$db->forum_topics . ' WHERE ft_id = ?',
            $topicId
        )->fetchColumn();

        if ($cat === false || $cat !== $sectionCode) {
            self::deny(
                "Forums policy: topic #$topicId not in section $sectionCode",
                'forums'
            );
        }
    }

    public static function requireSectionAdmin(string $sectionCode): void
    {
        [, , $isAdmin] = cot_auth('forums', $sectionCode, 'RWA');
        if (!$isAdmin) {
            self::deny('Forums policy: section admin required', 'forums');
        }
    }

    public static function requireDeletePost(array $postData, string $sectionCode): void
    {
        [, , $isAdmin] = cot_auth('forums', $sectionCode, 'RWA');
        if (!self::canEditPost($postData, $isAdmin)) {
            self::deny('Forums policy: delete post denied', 'forums');
        }
    }
}
