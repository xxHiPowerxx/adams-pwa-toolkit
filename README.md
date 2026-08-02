# Adams PWA Toolkit

Turn any WordPress site into an installable Progressive Web App.

Serves a web app manifest from a dynamic endpoint, emits the head tags browsers
read when deciding whether a site is installable, and ships an install-button
shortcode. No build step, no dependencies, no generated files.

- **Version:** 1.0.0 (Phase 1)
- **Requires:** WordPress 5.6+, PHP 7.4+
- **Text domain:** `adams-pwa-toolkit`

---

## Install

Standard WordPress plugin. Drop it in `wp-content/plugins/adams-pwa-toolkit/`
and activate, or add it as a git submodule:

```bash
git submodule add https://github.com/xxHiPowerxx/adams-pwa-toolkit.git \
  wp-content/plugins/adams-pwa-toolkit
```

Nothing depends on the activation hook firing. Sites deployed by file sync,
where activation hooks are unreliable, work the same as sites installed through
wp-admin: every setting has a default and the manifest endpoint needs no
rewrite rules.

Configure at **PWA Toolkit → Settings**.

---

## How the manifest is served

The manifest is served at:

```
https://example.com/?adams_pwa=manifest
```

with `Content-Type: application/manifest+json`, an `ETag` derived from the
settings, and `Cache-Control: max-age=3600`. The `<link rel="manifest">` tag
carries a `v=` fingerprint of the same settings, so a settings save propagates
immediately even through an aggressive page cache.

Two deliberate consequences:

1. **Nothing is written to disk, ever.** There is no generated file, so there is
   no change-detection comparison that can be wrong, and no on-disk artifact
   that can drift from what the settings say or be stomped by a deploy.
2. **A query var needs no rewrite rules**, so the manifest cannot 404 because a
   permalink flush was missed. That is the most common failure mode for plugins
   that serve the manifest from a pretty URL.

---

## Settings

| Section | Field | Notes |
|---|---|---|
| Identity | App name, Short name, Description | Short name is the home screen label; keep it near 12 characters |
| Appearance | Theme color, Background color, Display mode, Orientation | Orientation defaults to `any` |
| Behavior | Start URL, App ID, Install button text | See the App ID warning below |
| Icons | Repeater: image, sizes, type, purpose | Add a `maskable` entry for edge-to-edge Android icons |
| | Apple touch icon | iOS ignores manifest icons and uses this |
| Screenshots | Repeater: image, sizes, type, form factor, label | Optional; unlocks the richer install dialog |

### App ID is the install identity

`id` is what a browser uses to decide whether a manifest describes an app it
already has installed. **Once anyone has installed the app, changing this value
forks every existing install into a separate app.** Leave it empty to mirror the
start URL, or set it explicitly and then leave it alone.

If you are migrating from another mechanism that already served a manifest, set
App ID to whatever that manifest's `id` was, verbatim, before anyone reinstalls.

### Icons: declared vs. actual

The `sizes` and `type` you enter are served as authored. They are prefilled from
the file when you pick one from the media library, but they are not forced to
match it, and they are not silently rewritten on save.

That is intentional: correcting a manifest that installed clients are already
using is a migration decision, not something a plugin update should make on a
site owner's behalf. It does mean a wrong declaration stays wrong until someone
fixes it. Declaring one 512 pixel file as both `512x512` and `192x192` will
install, but it degrades installability audits and can render blurry.

Screenshots must be real raster images (PNG, JPEG or WebP, 320 to 3840 pixels
per side). A vector file will not render in the install dialog regardless of the
type it is declared as.

---

## Install button

```
[adams_pwa_install_button]
```

Attributes: `text` (defaults to the setting), `class` (extra CSS classes).

The button renders with the `hidden` attribute and is only revealed once the
browser fires `beforeinstallprompt`. That event is Chromium only: Chrome, Edge
and Samsung Internet implement it, Firefox and Safari (including iOS) do not.
On those browsers the button correctly stays hidden rather than presenting a
control that cannot do anything.

On iOS the only install path is the manual Share menu. An instruction fallback
for that is a later phase.

Style `.adams-pwa-install-button` from your theme. The plugin ships almost no
styling of its own on purpose.

---

## Share button

```
[adams_pwa_share_button]
```

Attributes: `text` (default "Share"), `class` (extra CSS classes), `copied`
(confirmation text after a clipboard copy, default "Link copied").

An installed PWA has no address bar, so a visitor running the site as an app
has no browser-provided way to share the page they are on. This button fills
that gap by handing the page to the operating system's own share sheet via
`navigator.share()`.

It is deliberately invisible in an ordinary browser tab, where the address bar
already does this job. The button renders hidden and is revealed only when the
app is running in `standalone` or `minimal-ui` display mode (or iOS Safari's
`navigator.standalone`) **and** a share path actually exists. Where
`navigator.share` is missing but the clipboard API is available, clicking
copies the link and briefly swaps the label for the confirmation text. Where
neither exists, nothing is ever revealed.

The shared URL is the page's **canonical** URL, resolved server-side and
written into `data-share-url`, never `location.href`. An installed app launches
at `start_url`, which usually carries a source parameter, so sharing the live
location would push install-private and campaign parameters out to whoever
receives the link.

Style `.adams-pwa-share-button` from your theme.

---

## Calling the buttons from a template

Both buttons expose a public static `render()` as their canonical entry point.
The shortcodes are thin wrappers over the same method, so there is one
implementation behind two entry points and no reason for a theme to reach a
button through `do_shortcode()`.

```php
use AdamsPWAToolkit\Adams_PWA_Share_UI;

if ( method_exists( 'AdamsPWAToolkit\Adams_PWA_Share_UI', 'render' ) ) :
	echo Adams_PWA_Share_UI::render();
endif;
```

`render()` returns the markup string; echoing is the caller's job. It is safe
to call unconditionally: it returns an empty string when the button should not
exist, and enqueues its own script and style when it should, so a caller never
duplicates the feature detection or has to remember an enqueue. Guard on
`method_exists()` so a deactivated plugin degrades to nothing rather than a
fatal.

`Adams_PWA_Install_UI::render()` follows the same shape and accepts `text` and
`class`.

---

## Hooks

### Filters

| Hook | Type | Purpose |
|---|---|---|
| `adams_pwa_manifest` | array | Final manifest array before encoding. Add `shortcuts`, `share_target`, and so on |
| `adams_pwa_settings_defaults` | array | Pre-seed defaults before a site's first save |
| `adams_pwa_head_output` | string | Last-chance filter on the emitted head markup |
| `adams_pwa_install_ui_enabled` | bool | Suppress the install button for a request, for example on checkout |
| `adams_pwa_share_ui_enabled` | bool | Suppress the share button for a request |
| `adams_pwa_share_url` | string | The canonical URL handed to the share sheet |
| `adams_pwa_share_title` | string | The title handed to the share sheet |
| `adams_pwa_ios_status_bar_style` | string | iOS status bar style |

### Actions

| Hook | Purpose |
|---|---|
| `adams_pwa_manifest_served` | Fires before the manifest body is emitted |
| `adams_pwa_settings_saved` | Fires after settings are saved. Useful for purging a page cache |

### DOM events

| Event | Fired when |
|---|---|
| `adams-pwa:install-available` | The browser has offered an install prompt |
| `adams-pwa:installed` | The app was installed |
| `adams-pwa:share-available` | The share button has been revealed inside an installed app |

---

## Multisite

Settings live in a normal per-site option, so each site in a network gets its
own PWA identity with no extra configuration. Multiple distinct PWA identities
on a single site are out of scope: one manifest, one identity per site is what
every browser install pipeline assumes.

---

## Roadmap

- **Phase 1:** dynamic manifest, head output, settings screen, install-button
  shortcode.
- **1.1 (this release):** share button for installed apps, plus a public static
  `render()` on both button classes so a theme can call them directly.
- **Phase 2:** service worker with a network-first HTML strategy, offline
  fallback page, versioned cache invalidation.
- **Phase 3:** full install UI: floating banner, dismiss and defer handling, iOS
  Add to Home Screen instruction sheet.
- **Phase 4:** i18n pass, escaping audit to WordPress.org standard, multisite QA,
  settings import and export.

---

## Uninstall

Deletes its single option (`adams_pwa_options`) on every site in the network.
No tables, no post types, no scheduled events.

---

## License

GPL-2.0+
