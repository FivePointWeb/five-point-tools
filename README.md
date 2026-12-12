# Five Point Tools

Must-use WordPress plugin from [Five Point Web Solutions](https://fivepointweb.com). It ships on the Five Point Starter site (5pws.dev), so every site cloned from it has it. Private; not for distribution.

## Modules

Manage under **Five Point Tools** in the admin menu. Each module except Avatars has an on/off switch on the Overview tab; a module that's off keeps its settings.

| Module | What it does |
| --- | --- |
| **Site Info** | Business details (phone, address, hours, stats, CTAs, announcement…) entered once and output with `[fp_…]` shortcodes or blocks under **Five Point Tools** in the inserter. Editors can edit. |
| **Cache Exclusions** | Sends GridPane's `do-not-cache: true` header on form pages, picked pages and URL paths; clears the page cache on save; "Check a page" tool. |
| **Icons** | Registers every `.svg` in `wp-content/uploads/fp-icons/` as a **Site Icons** collection for the core Icon block. Needs WordPress 7.1+. |
| **Avatars** | On sites with MB User Avatar, gives URL-based avatars (Blocksy bylines, REST API) the user's custom picture. No settings. |

Full reference: `05-starter-site-spec.md` §4 in the Five Point Site Builds project.

## Requirements

- WordPress 7.1 or later (the Icons module does nothing on older versions)
- PHP 8.2 or later
- No plugin dependencies

## Install or update

1. Download `five-point-tools-X.Y.Z.zip` from the [latest release](../../releases/latest) (the attached file, not "Source code").
2. Unzip it into `wp-content/mu-plugins/`, so you have `mu-plugins/five-point-tools.php` and `mu-plugins/five-point-tools/`.
3. Updating: move the old files to `mu-plugins/_to_delete/fpt-<old version>/` first, then copy in the new ones.

Must-use plugins load on every request and can't be turned off from the Plugins screen, so test every change on 5pws.dev before it goes anywhere else.

## Releasing

1. Work on a branch. Bump the version in **both** places in `five-point-tools.php` (the `Version:` header and `FPT_VERSION`) and add an entry at the top of `CHANGELOG.md`.
2. Test on 5pws.dev.
3. Open a pull request. The **Checks** job lints every PHP file and confirms the three version numbers match.
4. Merge with **Create a merge commit**.
5. Publish a release tagged `vX.Y.Z` (Release label: Latest). GitHub builds the install zip and attaches it to the release.
6. Save that zip to iCloud `Claude/Five Point Site Builds/Five Point Tools/releases/` and lock it in Finder.
7. Log the install in `07-starter-changelog.md`.

Versions follow `MAJOR.MINOR.PATCH`: patch for fixes, minor for new features or modules.
