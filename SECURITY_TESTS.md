# Security Test Matrix

Manual and automated checks for the secure fork. Run only on **local/staging**.

## Forum — newpost write permission

| Role | Section perm | Topic state | POST `a=newpost` | Expected |
|------|--------------|-------------|------------------|----------|
| member_readonly | R | open | yes | **403** |
| member_writer | R+W | open | yes | 200, post saved |
| member_writer | R+W | locked | yes | **403** (ft_state) |
| guest | R | open | yes | depends on config |

**URL:** `POST /index.php?e=forums&m=posts&a=newpost&s={section}&q={topic_id}`  
**Body:** `x={token}&rmsgtext=Test message long enough for minpostlength`

## Forum — edit/delete others

| Role | Target post | Action | Expected |
|------|-------------|--------|----------|
| member | other's post | editpost | 403 |
| member | own post, timeout expired | update | 403 |
| moderator | other's post in section | delete | 200 |
| member | other's post | delete | 403 |

## Forum — cross-section moderator

| Role | Topic in section B | URL `s` = section A | Action lock/delete | Expected |
|------|-------------------|---------------------|-------------------|----------|
| mod of A only | yes | A | lock | **403** |

## Page — clone IDOR

| Role | Source page cat | Action | Expected |
|------|-----------------|--------|----------|
| writer in cat X | cat Y (no read) | `?m=add&clone={id}` | **403**, no content leak |

## Page — category change

| Role | Own page in A | POST `rpagecat=B` (no W in B) | Expected |
|------|---------------|-------------------------------|----------|
| writer in A only | yes | update | **403** |

## Page — CSRF

| Action | Method | Token | Expected |
|--------|--------|-------|----------|
| edit update | POST | missing `x` | 950 |
| edit delete | POST | missing `x` | 950 |

## Page — open redirect

| page_text prefix | Value | Expected |
|------------------|-------|----------|
| redir: | `//evil.example` | blocked / safe fallback |
| redir: | `/local/path` | same-site redirect OK |

## Privilege escalation (negative)

| Attack | Expected |
|--------|----------|
| POST `rusermaingrp=5` to users.edit as member | 403 |
| POST to admin.php?m=rights | 403 |
| Hook self-registration | impossible (DB admin only) |

## Auth

| Check | Expected |
|-------|----------|
| New password storage | argon2id or bcrypt |
| Login with old sha256 hash | success + rehash |
| Guest CSRF token | not predictable crc32 |

## Automated smoke test

```bash
php tests/SecurityPolicyTest.php
```
