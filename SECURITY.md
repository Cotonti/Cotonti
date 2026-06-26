# Cotonti Secure Fork — Security Policy

This fork hardens Cotonti for public CMS / institutional deployment. Report issues privately to your security team before public disclosure.

## Supported Versions

| Version | Supported |
|---------|-----------|
| secure-fork (this tree) | Yes |
| upstream Cotonti without patches | No |

## Threat Model

- Public internet-facing CMS with authenticated editors and moderators
- Untrusted registered members (read-only and write-capable)
- No trust in client-side UI; all authorization is server-side
- Plugins are trusted only when installed by administrators

## Security Architecture

- **PermissionPolicy** (`system/security/`) — centralized authorization for forums and pages
- **PasswordHasher** — Argon2id/bcrypt with legacy SHA rehash on login
- **SecurityHeaders** — CSP, X-Frame-Options, nosniff, Referrer-Policy, HSTS (HTTPS)
- **HookSecurity** — blocks rights hooks from elevating privileges for non-admins
- **AuditLog** — admin actions, group changes, sensitive extension installs

## Test Roles

Create these users in staging before release:

| Role | Group | Forum | Page |
|------|-------|-------|------|
| guest | 1 | R on public sections | R |
| member_readonly | custom | R only | R |
| member_writer | 4 | R+W | R+W own |
| moderator | 6 | R+W+A section | category admin |
| admin | 5 | full | full |

See [SECURITY_TESTS.md](SECURITY_TESTS.md) for the permission matrix and manual test URLs.

## Reporting

1. Reproduce on latest `security-fork` branch
2. Document role, URL, POST body, expected vs actual
3. Do not test on third-party production sites without permission

## Hardening Checklist (Production)

- [ ] `install.php` removed or blocked at web server
- [ ] `debug_mode` = false, `display_errors` = off
- [ ] HTTPS enforced, HSTS enabled
- [ ] `datas/` and upload dirs: no PHP execution
- [ ] Strong `secret_key` in `datas/config.php`
- [ ] Admin 2FA (when enabled in config)
- [ ] Regular dependency and pentest review
