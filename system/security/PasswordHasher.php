<?php
/**
 * Modern password hashing (Argon2id / bcrypt) with legacy verification
 *
 * @package Cotonti
 * @license BSD-3-Clause
 */

declare(strict_types=1);

namespace cot\security;

defined('COT_CODE') or die('Wrong URL.');

class PasswordHasher
{
    public const MODERN_ALGO = 'argon2id';

    public static function hash(string $password): array
    {
        $algo = self::preferredAlgorithm();
        $hash = password_hash($password, $algo);

        return [
            'user_password' => $hash,
            'user_passfunc' => self::algoName($algo),
            'user_passsalt' => '',
        ];
    }

    public static function verify(string $password, string $storedHash, string $algo, string $salt): bool
    {
        if (self::isModernAlgo($algo)) {
            return password_verify($password, $storedHash);
        }

        return hash_equals(cot_hash($password, $salt, $algo), $storedHash);
    }

    public static function needsRehash(string $storedHash, string $algo): bool
    {
        if (!self::isModernAlgo($algo)) {
            return true;
        }
        $phpAlgo = self::phpAlgorithmConstant($algo);

        return $phpAlgo !== null && password_needs_rehash($storedHash, $phpAlgo);
    }

    /**
     * @return int|string PHP password algorithm constant
     */
    public static function preferredAlgorithm()
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return PASSWORD_ARGON2ID;
        }

        return PASSWORD_BCRYPT;
    }

    private static function isModernAlgo(string $algo): bool
    {
        return in_array($algo, ['argon2id', 'argon2i', 'bcrypt'], true);
    }

    /**
     * @param int|string $phpAlgo
     */
    private static function algoName($phpAlgo): string
    {
        if ($phpAlgo === PASSWORD_BCRYPT || $phpAlgo === 'bcrypt') {
            return 'bcrypt';
        }
        if ((defined('PASSWORD_ARGON2ID') && $phpAlgo === PASSWORD_ARGON2ID) || $phpAlgo === 'argon2id') {
            return 'argon2id';
        }
        if ((defined('PASSWORD_ARGON2I') && $phpAlgo === PASSWORD_ARGON2I) || $phpAlgo === 'argon2i') {
            return 'argon2i';
        }

        return 'bcrypt';
    }

    /**
     * @return int|string|null
     */
    private static function phpAlgorithmConstant(string $algo)
    {
        switch ($algo) {
            case 'bcrypt':
                return PASSWORD_BCRYPT;
            case 'argon2id':
                return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : null;
            case 'argon2i':
                return defined('PASSWORD_ARGON2I') ? PASSWORD_ARGON2I : null;
            default:
                return null;
        }
    }
}
