# Five Point Tools

WordPress plugin from [Five Point Web Solutions](https://fivepointweb.com) for the sites we build and manage. It ships on the Five Point Starter site, so every site cloned from it has it. The code is public so sites can fetch updates; it isn't meant for use outside Five Point sites, and we don't offer support for it elsewhere.

## Modules

Manage under **Five Point Tools** in the admin menu. Each module except Avatars and the accessibility fixes has an on/off switch on the Overview tab; a module that's off keeps its settings.

| Module | What it does |
| --- | --- |
| **Site Info** | Business details (phone, address, hours, stats, CTAs, announcement…) entered once and output with `[fp_…]` shortcodes or blocks under **Five Point Tools** in the inserter. Editors can edit. |
| **Cache Exclusions** | Sends GridPane's `do-not-cache: true` header on form pages, picked pages and URL paths; clears the page cache on save; "Check a page" tool. |
| **Icons** | Registers every `.svg` in `wp-content/uploads/fp-icons/` as a **Site Icons** collection for the core Icon block. Needs WordPress 7.1+. |
| **Schema Extras** | Adds what Slim SEO free leaves out of its structured data: a fuller Organization (with the logo Slim SEO skips on most sites), the founder as a Person, the real author name on posts, Service and Offers on a pricing page, FAQPage from Details blocks. Settings in the `fp_schema_extras` option (set by Five Point); the **Schema** tab shows what's set. Idle without Slim SEO, with Slim SEO Pro, or with no settings. |
| **Avatars** | On sites with MB User Avatar, gives URL-based avatars (Blocksy bylines, REST API) the user's custom picture. No settings. |
| **Accessibility fixes** | Names Fluent Forms radio and checkbox groups for screen readers, and stops Blocksy bylines reading the author's name twice. No settings; turn either off with the `fpt_a11y_form_groups` or `fpt_a11y_byline_avatar` filter. |

Full reference: `05-starter-site-spec.md` §4 in the Five Point Site Builds project.

## Requirements

- WordPress 7.1 or later (the Icons module does nothing on older versions)
- PHP 8.2 or later
- No required plugins. Schema Extras works with Slim SEO (free) and does nothing without it. Bundles [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker), MIT, in `vendor/`

## Install

Download `five-point-tools-X.Y.Z.zip` from the [latest release](../../releases/latest) (the attached file, not "Source code"), upload it under **Plugins → Add New → Upload Plugin** and activate it.

## Updates

Each site checks this repo's releases and shows an update like any other plugin, so updates run from **Dashboard → Updates** or MainWP. Don't deactivate the plugin to switch something off: use the module switches on the Overview tab.

**Moving from the old must-use copy (1.3.1 and earlier):** install and activate 1.4.0 first (it stays idle and shows a notice while the old copy is loaded), then move `mu-plugins/five-point-tools.php` and `mu-plugins/five-point-tools/` to `mu-plugins/_to_delete/`. Settings are kept.

## Releasing

Every release starts with a dependency review. We lean toward the plugins and themes we build on: when one of them gains a feature that does what our code does, our code comes out.

| Our code | Depends on | Check each release |
| --- | --- | --- |
| Cache Exclusions | GridPane, Nginx Helper | still the `do-not-cache` header and the purge action; any native per-page exclusion |
| Icons | WordPress icon registry (7.1+) | which SVG shapes the registry keeps; whether core registers a folder or adds an upload screen |
| Avatars | MB User Avatar | whether it now filters `pre_get_avatar_data` itself |
| Accessibility fixes | Fluent Forms, Blocksy | whether Fluent names radio and checkbox groups itself (its fieldset markup was commented out in 7.0.0); whether Blocksy's byline hides the avatar link |
| Schema Extras | Slim SEO (free) | still the `slim_seo_schema_organization`, `slim_seo_schema_author` and `slim_seo_schema_graph` filters, the Organization and Person `@id` formats, and the graph keyed by context; whether `Manager::add_logo_schema()` still needs an integer ID (once fixed, our logo fallback goes idle by itself and can be removed); whether free now outputs any of these pieces |
| Site Info | Blocksy, WordPress | whether Blocksy Dynamic Data or core can read and print these fields |

Record what was checked, and the versions, in the CHANGELOG entry.

1. Work on a branch. Bump the version in **both** places in `five-point-tools.php` (the `Version:` header and `FPT_VERSION`), set `Stable tag` in `readme.txt`, and add an entry at the top of `CHANGELOG.md`. After a new WordPress release, update `Tested up to` in both the header and `readme.txt`.
2. Test on 5pws.dev.
3. Open a pull request. The **Checks** job lints every PHP file and confirms the three version numbers match.
4. Merge with **Create a merge commit**.
5. Publish a release tagged `vX.Y.Z` (Release label: Latest). GitHub builds the install zip and attaches it to the release; within about 12 hours every site shows the update (sooner with **Check for updates** on the Plugins screen).
6. Save that zip to iCloud `Claude/Five Point Site Builds/Five Point Tools/releases/` and lock it in Finder.
7. Update 5pws.dev first, then the client sites through MainWP. Log it in `07-starter-changelog.md`.

Versions follow `MAJOR.MINOR.PATCH`: patch for fixes, minor for new features or modules.
