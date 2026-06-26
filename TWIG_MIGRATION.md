# Twig Migration Strategy (Secure Fork)

## Current State

- Engine: CoTemplate (`system/cotemplate.php`) — imperative `assign()` / `parse()` / `out()`
- ~101 `.tpl` files across core, modules, plugins, themes
- Arbitrary PHP callbacks in templates: `{VAR|func()}`

## Phased Approach

### Phase 1 (done in secure fork)

- `cot_e()` and `TemplateSecurity` helpers for consistent escaping
- Audit and escape user-controlled template variables in forums/page modules

### Phase 2 (planned)

- Add optional Twig via Composer (`twig/twig`)
- Loader selects engine by extension: `.tpl` → CoTemplate, `.twig` → Twig
- Register Twig extensions: `cot_url`, `cot_e`, `nf`, date helpers

### Phase 3

- New modules/themes use Twig only
- Migrate core header/footer/admin templates
- Deprecation notice for `{PHP|...}` callbacks in new code

## Syntax Mapping

| CoTemplate | Twig |
|------------|------|
| `{VAR}` | `{{ var\|e }}` |
| `{PHP.cfg.x}` | `{{ cfg.x }}` |
| `<!-- IF -->` | `{% if %}` |
| `<!-- FOR -->` | `{% for %}` |
| `{FILE "x"}` | `{% include 'x' %}` |

## Blocker

Push-model `parse()` loops cannot be auto-converted; PHP controllers must collect data into context arrays first.
