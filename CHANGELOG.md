# Changelog

Five Point Tools is a WordPress plugin from Five Point Web Solutions (a must-use plugin before 1.4.0). Newest release first. Dates are when the release was approved and installed on the Starter site (5pws.dev).

## 1.5.1 — 2026-12-15
- Schema tab: the Logo row now says whether Slim SEO has no logo to use (no custom logo or site icon set) or skips the one that's set (its `is_int()` check). 1.5.0 blamed the `is_int()` check in both cases. Status text only; the structured data is unchanged. Found in the 1.5.0 live check on 5pws.dev.

## 1.5.0 — 2026-12-15
**Schema Extras** (new module, `includes/schema-extras.php`, switch on the Overview tab, on by default)
- Adds what Slim SEO free leaves out of its structured data: Organization description, slogan, email, founding date, area served, social profiles, founder and parent company; the founder as a Person (same `@id` Slim SEO gives that user, so posts and pages point at one person); the real author name on posts, with the display name kept as `alternateName` (the byline doesn't change); a Service with monthly and annual Offers on one pricing page; FAQPage built from the rendered Details blocks of listed pages, synced patterns included.
- Organization logo fallback: Slim SEO 4.11.8 skips the logo unless the saved ID is an integer, and WordPress returns it as a string, so most sites have no logo. The module adds the configured logo only when Slim SEO's Organization has none, so it goes idle by itself once Slim SEO fixes this.
- Settings live in the `fp_schema_extras` option, set by Five Point (Novamira) for now. The **Schema** tab is read-only: what's set, whether the logo comes from Slim SEO or the fallback, and test links for each configured page.
- Does nothing without Slim SEO, while Slim SEO Pro is active (its own schema settings take over), while Slim SEO's Schema feature is off, or while the option is empty. Each piece does nothing without its own settings.
- From the spec's reference code: FAQPage `isPartOf` now uses Slim SEO's own WebPage `@id` (built from its canonical URL) instead of rebuilding it from the permalink.
- Known limit: a Details block inside an FAQ answer cuts that answer short.

**Dependency review** (checked for this release, on 5pws.dev and cleverclutch.com): Slim SEO 4.11.8 (newest; filters, `@id` formats and the graph keyed by context as above; the `is_int()` logo check is unchanged and no changelog entry mentions it), Fluent Forms 7.0.0 and Fluent Forms Pro 7.0.0/7.0.1 (Pro 7.0.1 is a compatibility update for Fluent Forms 7.0.1, which no site runs yet, and doesn't touch the radio and checkbox filters; recheck the accessibility fix when 7.0.1 lands), Blocksy 2.1.65 (unchanged since 1.4.3), MB User Avatar 1.0.2 (unchanged), WordPress 7.2 (unchanged), Nginx Helper 9.9.10 (unchanged).

## 1.4.4 — 2026-12-12
- Fix: Fluent Forms radio groups got `role="group"` instead of `role="radiogroup"`. Fluent Forms 7.0 passes the field's markup instead of its data to `fluentform/rendering_field_html_input_radio`, so the type is now read from the markup (radio inputs make a radio group). The question was already announced; screen readers now also say it's a radio group. Found checking 1.4.3 on cleverclutch.com.

## 1.4.3 — 2026-12-12
**Accessibility fixes** (new `includes/accessibility.php`; no settings or screen)
- Fluent Forms radio and checkbox groups get a name: the wrapper holding the choices gets `role="radiogroup"` (radio) or `role="group"` (checkbox) and `aria-labelledby` pointing at the question, which Fluent prints as a label tied to nothing. Where the question is hidden, the field's label text is used as `aria-label`. Markup that doesn't match Fluent's shape is left unchanged. Checked against Fluent Forms 7.0.0, where the group markup is still commented out in Fluent's own code. WCAG 1.3.1.
- Blocksy bylines read the author's name once: the avatar link, which Blocksy already keeps out of the tab order, gets `aria-hidden="true"` and its image empty alt. The alt is never emptied without hiding the link.
- Each fix runs only through Fluent Forms' or Blocksy's own filter. Turn one off with `fpt_a11y_form_groups` or `fpt_a11y_byline_avatar` (return false).
- Autocomplete on name and email fields isn't in the plugin: Fluent Forms 7.0 has its own Autocomplete setting per field.

**Dependency review** (checked for this release): Fluent Forms 7.0.0 (no group naming of its own; autocomplete is now a native setting), Blocksy 2.1.65 (byline unchanged), MB User Avatar 1.0.2 (still only `pre_get_avatar`, so Avatars stays), WordPress 7.2 (still no folder registration, so Icons stays; its cleaner now keeps `<rect>` and `<circle>`), Nginx Helper 9.9.10 (unchanged).

**Icons**
- The Icons tab no longer assumes WordPress keeps only `<path>` and `<polygon>`. WordPress 7.2 also keeps `<rect>` and `<circle>`, so the tab now names the shapes WordPress kept in each file and checks those for removed settings and fixed colors too.

## 1.4.2 — 2026-12-12
- Added `readme.txt` (requires WordPress 6.7 and PHP 8.2, tested up to 7.2), so the Updates screen no longer says "Compatibility: Not tested". `Tested up to` added to the plugin header too.
- The Updates screen shows the Five Point star (`assets/`) instead of the grey plug icon.

## 1.4.1 — 2026-12-12
- The Support link on the Overview tab opens in the same tab (accessibility baseline: nothing opens in a new tab).
- First release delivered through the plugin's own update check.

## 1.4.0 — 2026-12-12
**Now a regular plugin with updates**
- Installs in `wp-content/plugins/five-point-tools/` and updates from this repo's GitHub releases, so updates show in WordPress and MainWP like any other plugin. Uses the bundled Plugin Update Checker 5.7 (MIT) and installs the `five-point-tools-X.Y.Z.zip` attached to each release.
- The module files moved from `five-point-tools/` to `includes/`. The editor script for the Site Info blocks now loads from the plugin's own URL (it pointed at `mu-plugins`).
- Plugin header: requires WordPress 6.7 and PHP 8.2; `Update URI` set so a wordpress.org plugin of the same name can't replace it. The description warns that deactivating it stops Site Info, cache rules and icons.
- If an older copy is still loaded from `mu-plugins`, this plugin stays idle and shows an admin notice until the old copy is moved out, so both can sit side by side during the move.
- Overview tab: "Installed as" updated.

## 1.3.1 — 2026-12-11
**Custom avatars by URL**
- New `five-point-tools/avatars.php`: one `pre_get_avatar_data` filter. When a user has an MB User Avatar picture (user meta `mbua_avatar`), anything that asks WordPress for the avatar URL (`get_avatar_url()`, the REST API's `avatar_urls`, Blocksy's byline) gets that picture at the `thumbnail` size instead of the Gravatar. Works out the user from an ID, user, post, comment or email.
- Acts only while MB User Avatar is running. Steps aside when another filter already set a URL, the default avatar is forced, the user has no picture or its file is gone. A site can force it on or off with the `fpt_custom_avatars` filter.
- No settings, screen or module switch.
- Limits: sizes larger than the thumbnail still get the thumbnail; MB User Avatar's own `get_avatar()` tag still loads the full-size upload.

## 1.3.0 — 2026-12-04
**Icons module**
- New `five-point-tools/icons.php` ("Icons", admins, on by default). Registers a **Site Icons** collection (`fp`) and every `.svg` in `wp-content/uploads/fp-icons/` as `fp/<file name>` for the core Icon block, using `wp_register_icon_collection()` and `wp_register_icon()`. Needs WordPress 7.1; does nothing while the folder is empty.
- The Icons tab previews each icon, flags files WordPress would change and lists file names it refuses.
- Icons are single-color and fill-only (WordPress keeps only `<svg>`, `<path>` and `<polygon>`); color, size, border and padding come from the Icon block. Prep stroke icons with `fp-icon-prep.py` first.

## 1.2.1 — 2026-12-04
- Fix: `[fp_copyright]` (shortcode and block) printed two periods when the legal name ends in one ("Inc..").

## 1.2.0 — 2026-10-05
- New `[fp_stat]` shortcode (by position `n="2"` or `label="…"`; `show="label"` prints the label) and a **Single Stat** block variation. Plain text, so it fits inside sentences and custom stat cards.
- This is the code first imported to this repo. It was briefly labeled 0.12.0 (2026-11-23); numbering went back to 1.x with 1.2.1.

## 1.1.1 — 2026-10-05
- `[fp_address]` (Google Maps) and `[fp_gbp]` links no longer open in a new tab (accessibility).

## 1.1.0 — 2026-10-05
- Site Info blocks: a "Five Point Tools" inserter section with one block per output (Phone, Phone 2, Email, Address, Mailing Address, Hours, Legal Name, Service Area, Licenses, Years in Business, Copyright, Primary and Secondary Button, Google Business Profile, Stats, Announcement). Server-rendered with a live editor preview.
- Primary button output also carries `wp-element-button`.

## 1.0.0 — 2026-10-05
- First release, replacing the Meta Box settings pages and MB Views on the Starter. Admin screen with Overview, Site Info and Cache Exclusions tabs; per-module switches; shortcode reference.
- **Site Info:** business details in the `site_info` option, output with `[fp_…]` shortcodes.
- **Cache Exclusions:** sends GridPane's `do-not-cache: true` header for chosen pages, URL paths and pages with a Fluent Form (plus a Gravity Forms switch and an "Other shortcodes" list); clears the page cache when settings change; cache status, clear-cache button and "Check a page" tool.
