<?php
/**
 * Standalone security policy smoke tests (no full bootstrap required for class checks)
 *
 * Run: php tests/SecurityPolicyTest.php
 */

declare(strict_types=1);

$root = dirname(__DIR__);

if (!defined('COT_CODE')) {
    define('COT_CODE', true);
}
if (!defined('COT_ABSOLUTE_URL')) {
    define('COT_ABSOLUTE_URL', 'https://example.gov.tr/');
}

require_once $root . '/lib/vendor/autoload.php';

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "OK   $label\n";
    } else {
        $failed++;
        echo "FAIL $label\n";
    }
}

// Class autoload
assert_true(class_exists('cot\\security\\PasswordHasher'), 'PasswordHasher loads');
assert_true(class_exists('cot\\security\\TemplateSecurity'), 'TemplateSecurity loads');
assert_true(class_exists('cot\\security\\PluginManifest'), 'PluginManifest loads');
assert_true(class_exists('cot\\security\\AuditLog'), 'AuditLog loads');
assert_true(class_exists('cot\\security\\SecurityHeaders'), 'SecurityHeaders loads');

// TemplateSecurity URL
$urlExternal = \cot\security\TemplateSecurity::safeUrl('//evil.example/phish');
assert_true($urlExternal === '', 'Blocks protocol-relative external URL');

$urlLocal = \cot\security\TemplateSecurity::safeUrl('/forum');
assert_true(strpos($urlLocal, 'example.gov.tr') !== false, 'Allows same-site relative path');

$escaped = \cot\security\TemplateSecurity::e('<script>alert(1)</script>');
assert_true(strpos($escaped, '<script>') === false, 'HTML escape works');

assert_true(
    \cot\security\PluginManifest::hasSensitiveHooks('Hooks=global'),
    'Detects sensitive global hook'
);

$hashData = \cot\security\PasswordHasher::hash('test-password-123');
assert_true(strpos($hashData['user_password'], '$') === 0, 'Modern password hash format');
assert_true(
    \cot\security\PasswordHasher::verify(
        'test-password-123',
        $hashData['user_password'],
        $hashData['user_passfunc'],
        ''
    ),
    'Modern password verify works'
);
assert_true(
    \cot\security\PasswordHasher::needsRehash('legacy', 'sha256'),
    'Legacy hash flagged for rehash'
);

echo "\n";
echo "Passed: $passed, Failed: $failed\n";
exit($failed > 0 ? 1 : 0);
