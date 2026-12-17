# Vendored third-party assets — zidan-form

These files are vendored from the **zidan-select** project (MIT license) and
shipped inside the plugin so the plugin makes **no outbound HTTP request** to
a CDN at runtime, in keeping with the project rule:

> No cron jobs, no external requests, no tracking.

## Source

- Repository: https://github.com/akhtar1985/zidan-select
- Release: 2.6.2 (pinned)
- License: MIT — see `LICENSE` in the upstream repository
- Fetched: 2026-12-15 from `main` (commit `a8c96f5deb54413f4016e6b81a96ea30cabf4ff4`)

## Files

| File | Purpose | Raw size |
| --- | --- | --- |
| `plugin-core.css` | Structure only (layout, positioning, native-input handling). No colors. | 47 kB |
| `plugin-theme.css` | Tokens, colors, states, presets, layout skins. | 55 kB |
| `zidan-form.js` | Full classic-script bundle: select, checkbox, switch, radio, file, text, validation, auto-init. | 300 kB |

`plugin-core.css` MUST be enqueued before `plugin-theme.css`. A local bridge
stylesheet (`../css/zidan-bridge.css`) loads after both and maps the library's
tokens onto the wp-admin palette so the controls read as native WordPress.

## Why the full bundle

The settings screen mixes control families (select, checkbox, switch, file
upload, text, textarea, number), so the per-control subset builds are not
enough. The full bundle is the documented choice for a page that mixes
families; loading a subset alongside the full bundle is explicitly forbidden
by the upstream README ("Each build owns its own runtime and registry, so
loading more than one is additive, not deduplicated").

## Upgrade path

To upgrade, replace these three files with the matching files from a newer
release of `zidan-select`, run `node --check zidan-form.js`, and re-run the
settings screen in a browser. The bridge stylesheet may need token name
updates if a release renames its CSS custom properties.
