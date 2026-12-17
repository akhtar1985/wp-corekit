# Local development: running the harnesses

The harnesses in `tests/` are plain PHP scripts. Each one loads the local
WordPress through `wp-load.php`, so it needs a PHP binary with `mysqli`,
`mbstring` and `curl` loaded.

## The one rule

Use the Local (Lightning Services) PHP binary **with an ini whose
`extension_dir` points at that same binary's `ext` folder**:

```powershell
$php = "$env:APPDATA\Local\lightning-services\php-8.2.29+0\bin\win64\php.exe"
$fix = "$env:TEMP\wpck-fix.ini"
$src = "$env:APPDATA\Local\run\<site-id>\conf\php\php.ini"
(Get-Content $src) -replace 'extension_dir="[^"]*"',
  ('extension_dir="' + ($php -replace 'php\.exe$','') . 'ext"') | Set-Content $fix -Encoding ASCII

& $php -c $fix tests\upgrade-tests.php
```

If the harness prints an HTML page titled **"Requirements Not Met ... missing
the MySQL extension"**, the PHP you ran cannot reach its own extensions. That
is a setup problem, not a plugin failure. Check it first:

```powershell
& $php -c $fix -r 'echo extension_loaded("mysqli") ? "ok" : "no mysqli";'
```

`ok` means the binary is usable. `no mysqli` means stop and fix the command
before reading any test result.

## Why this is needed

- On this machine `php.exe` on `PATH` resolves to a different PHP whose ini
  loads none of the extensions WordPress needs.
- The Local site ini is shared between the site's PHP builds, so its
  `extension_dir` may point at another version's `ext` folder. Every module
  then fails with `Module compiled with module API=...` warnings.
- A `php.ini` that is missing or points elsewhere silently loads zero
  extensions; WordPress then dies with "Requirements Not Met".

The `php_imagick.dll` load warning that remains is harmless: the extension is
not shipped with the Local build and no code path needs it.

## Not part of the harnesses

Nothing in the plugin changes how PHP is started. These notes exist so a run
that prints the WordPress error page is never mistaken for a plugin defect.

## Running everything at once

`tests/run-tests.ps1` is the entry point. It lints every plugin file with
`php -l`, checks every script with `node --check`, runs every `*-tests.php`, and
then runs PHPCS if the machine has it:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File tests\run-tests.ps1
```

It is PowerShell and not a PHP loop because spawning child PHP through a cmd
shell deadlocks on this Windows host: the parent waits on a pipe the child never
closes. `tests/run-all.php` still works on machines where that is not true.

Two things the runner depends on, both easy to get wrong:

- `WPCK_DIR` should point at `plugin\wp-corekit`. Without it the harnesses load
  the classes from the **installed copy** in `wp-content\plugins`, and a source
  edit appears to have no effect.
- `opcache.enable_cli` must be off. With it on, a file edited between two runs
  can still execute its previous version, which looks exactly like a test that
  refuses to notice the fix. The runner passes `-d opcache.enable_cli=0`; a
  hand-typed `php tests\some-tests.php` does not.

## PHPCS on this machine

`phpcs` is **not installed here**: nothing on `PATH`, no `composer`, no cached
`.phar`. The runner reports `BLOCKED: phpcs is not on PATH` and stops, because a
missing tool must not be read as a passing standard. To put it back:

```powershell
composer global require squizlabs/php_codesniffer `
  wp-coding-standards/WordPress-Coding-Standards `
  phpcompatibility/php-compatibility `
  phpcompatibility/phpcompatibility-wp

phpcs --standard=WordPress-Core --extensions=php plugin\wp-corekit
phpcs --standard=PHPCompatibilityWP --runtime-php-versions=7.4- --extensions=php plugin\wp-corekit
```

Until then `tests/static-rules-tests.php` holds the rules this project states in
words (no outbound HTTP, no cron, one writer of the settings row, no
`eval`/`unserialize`/`extract`/`@`, no PHP 8 syntax, nonce plus capability in
every file that writes content, one text domain, registry and module files in
parity). It is a substitute for a missing tool, not a replacement for WPCS: it
will not see spacing, naming or docblock style, and no test row claims otherwise.

## The `skills/` folder

`skills/` at the repository root is documentation for whoever is editing this
plugin, not code the plugin reads. Nothing loads it automatically: an agent or a
person has to open `skills\wp-corekit-dev\SKILL.md` and
`skills\wp-plugin-ui-and-testing\SKILL.md` on purpose. If a rule matters to the
build, it belongs in `docs\` as well, which is where the harnesses and the
release checks point.
