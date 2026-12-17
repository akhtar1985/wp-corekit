# Adding a Module

Follow these steps in order. Each step is small, so you can stop after any one and still have a working plugin.

## 1. Decide whether it belongs

Before writing code, answer these questions. If any answer is no, stop and record the idea in `ROADMAP.md`.

- Does it work on shared hosting with no cron and no outbound request? A new custom table needs a decision recorded in `ROADMAP.md` first; the activity log's table is the only one allowed today.
- Is it OFF by default?
- Does it avoid front-end CSS and JavaScript? If not, is that unavoidable, and is the asset loaded only when needed?
- Can it be turned off cleanly, so the site returns to its previous state?

## 2. Register it

Add an entry to `WPCK_Registry::all()` in `includes/class-wpck-registry.php`.

```php
'my_module' => array(
    'file'   => 'modules/class-wpck-module-my-module.php',
    'class'  => 'WPCK_Module_My_Module',
    'fields' => array(
        'my_number' => array(
            'type'    => 'int',
            'default' => 5,
            'min'     => 1,
            'max'     => 20,
        ),
    ),
),
```

Field types: `bool` (checkbox), `int` (clamped to `min` and `max`), `roles` (array of role slugs), `text` (optional `'sanitize' => 'slug'`), `select` (with a `'options'` array) and `textarea` (optional `'sanitize' => 'css'` or `'js'`). Add a type only with a matching branch in `WPCK_Settings::cast()`.

The enable key `enable_my_module` is created automatically.

## 3. Write the class

Create `modules/class-wpck-module-my-module.php`:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class WPCK_Module_My_Module {

    /**
     * @param array<string, int> $settings Current settings.
     * @return void
     */
    public static function boot( array $settings ) {
        // Add hooks here. Nothing runs at file load time.
    }
}
```

Rules:

- One public static `boot()`. No constructor, no instance state.
- Hooks are added only inside `boot()`.
- Use `is_admin()` to split admin and front-end work.
- No `$_GET`, `$_POST` or `$_REQUEST` unless the handler checks a nonce and a capability first.
- No writes to the options table. Settings change only through the Settings screen.

## 4. Add its labels

In `WPCK_Admin::copy()`, add:

- an entry under the module ID with `title`, `desc`, `group` and a Dashicons class in `icon`. Groups are Content, Performance, Admin experience, Security and Tools.
- an entry for each field key; `enable` is already shared. Field labels come from this array, so keep them translatable.

The card grid, group tabs, search and save bar are generated from this metadata. Do not add markup to a module for the settings screen.

Every user-facing string uses a literal `__()` with the `wp-corekit` text domain.

## 5. Check it

Work through this list before you call the module done:

- [ ] `php -l` passes on every changed file
- [ ] Module is OFF after a fresh activation
- [ ] Turning it on and saving changes the site as described
- [ ] Turning it off returns the site to its previous state
- [ ] Settings stay within range when values are out of bounds
- [ ] `debug.log` has no new notices or warnings
- [ ] No front-end assets added unless the feature needs them (check page source); any public CSS/JS must be opt-in and escaped
- [ ] Every check in `SECURITY.md` that applies to the module has been run and recorded

## 6. Record it

- Add a line to `CHANGELOG.md`.
- Add the module to `readme.txt` (Description and Changelog).
- Move the entry in `ROADMAP.md` from planned to done.
- Record the test results in `TESTING.md`.
