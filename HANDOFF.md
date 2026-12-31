# Handoff (free plugin)

Updated: 27 December 2026. Working branch: `hk-gutenbarg` (spelled this way), code up to 25f489e. Not merged to `main`, not released. Later commits are handoff notes.

## Done on this branch

- Blocks: package catalog, a package, its separate parts (hotels, prices, days, included, inquiry form, terms) and the office contact. Code: `app/Blocks/`, `assets/js/blocks.js`, `templates/package/`.
- Design library in the editor ("Hejazer designs" button) with 18 designs in `patterns/`. Add-ons add more through `pothik_register_designs`.
- "Hejazer Kafela: blank page" page template (`templates/canvas.php`).
- Clearer fields and dropdowns in blocks and templates (`assets/css/blocks.css`). Shortcode pages keep their look.
- Package links: Settings > Public page has "Package links open on", to send them to the user's own page with the Package details block. If the plugin's page is still a draft, publishing such a page in the block editor picks it by itself.
- Tested on WordPress 7.2, 6.5 and a classic theme. Plugin Check was clean apart from development files that do not ship.

- Data safety: deleted packages, inquiries and receipts go to a trash for 30 days (`app/Trash.php`, own table, `DB_VERSION` 1.4.0). Two people saving at once no longer lose a package, and an editor form opened before somebody else's save asks first (`PackageStore::change()` and `save()`). Settings > Data has a backup of packages and settings (`app/Backup.php`), one person's data by phone number, and automatic deletion of old inquiries, off by default (`app/Privacy.php`).
- Package page: cover and hotel pictures, flight, map links, questions and answers, Umrah/Hajj kind, an A4 flyer (`?flyer=1`, `templates/flyer.php`), and "Departed" for packages whose month is over (Settings > Data can hide them). Each package has its own address under the package page (`PackagePage::route()`, no rewrite rules); `?package=` links still work. Sharing tags and SEO plugin values are in `app/Front/Share.php`; not tried with Yoast, Rank Math or SEOPress installed. Pictures are not in the backup file. `tests/package-page-wp-test.php`.
- Hooks for add-ons: `pothik_trash_row`, `pothik_item_restored`, `pothik_inquiry_expires`, `pothik_import_package`. The delete hooks fire when an item goes to the trash. Pro does not use the new ones yet, so its lead notes do not come back with a restored inquiry.
- Tests: `wp eval-file tests/data-wp-test.php --user=1` on a local site. GitHub runs them on every pull request (`.github/workflows/tests.yml`).

Older features are in readme.txt.

## Next

1. Manzur finishes testing the blocks and designs on a local site.
2. Fix what comes up.
3. Release only when Manzur says all work is finished:
   - Version 1.2.1 is on WordPress.org (31 December 2026, fixes only) without the blocks, and this code still says 1.2.0. Its fixes are in this code; its changelog entry still has to be added to readme.txt. This code needs a higher number (1.3.0 is suggested) in the plugin header, `POTHIK_VERSION` and Stable tag.
   - Move the block and design library lines in readme.txt from the 1.2.0 changelog to the new version.
   - Run Plugin Check and phpcs, test an update from 1.2.1, then merge to `main`.

## Later

Ideas in docs/FREE-RELEASE-PLAN.md: gettext translation, right-to-left languages, next departure date and seats left, inquiry status. Its order is a guide; its dates no longer apply.

## Setup on a new PC

In `wp-content/plugins` of a local WordPress site (6.5 or newer, PHP 8.1 or newer):
`git clone -b hk-gutenbarg https://github.com/itsmanzur/hejazer-kafela.git`
Already cloned: `git fetch origin`, `git switch hk-gutenbarg`, `git pull --ff-only`. No build step is needed.

## Log

- 31 Dec 2026: package page (pictures, own address, sharing, flight, questions, flyer).
- 31 Dec 2026: data safety (trash, saving at the same time, backup, personal data, old inquiries) and automatic tests.
- 30 Dec 2026: tested the blocks, designs, full page template and fields; fixed dead package links and the 404 after an inquiry when the package page is a draft, referral codes on block pages, and phone layout of the header, Compare box and price box.
- 27 Dec 2026: added these notes and the `finish-work` skill. No plugin code changed.
- 24 Dec 2026: blocks, design library, field polish.
