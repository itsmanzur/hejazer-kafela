=== Hejazer Kafela – Umrah & Hajj Package Manager ===
Contributors: itsmanzur
Tags: umrah, hajj, travel agency, package, inquiry
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create Umrah and Hajj package landing pages, collect pilgrim inquiries with WhatsApp integration, and print payment receipts.

== Description ==

**Hejazer Kafela** is a lightweight, purpose-built WordPress plugin for Umrah and Hajj travel agencies in any country.

**Your country, your currency:** pick your country in Settings and the currency, number grouping, payment channels, dialling code and departure city follow. Presets for Bangladesh, Pakistan, India, Indonesia, Malaysia, the United Kingdom and the United States, or set your own.

**Made with Bangladeshi agencies in mind:** the whole site and dashboard switch between Bengali and English, prices default to taka (BDT) with lakh grouping, and receipts cover bKash, Nagad and Rocket.

**বাংলাদেশি হজ ও উমরাহ এজেন্সির জন্য:** পুরো সাইট আর ড্যাশবোর্ড বাংলা ও ইংরেজিতে, দাম টাকায়, আর bKash, Nagad, Rocket-এর রসিদ।

Publish beautiful, high-converting package landing pages in minutes, collect pilgrim inquiries directly into your WordPress dashboard, receive instant email notifications, and connect with prospective pilgrims on WhatsApp with one click.

An optional add-on plugin, Hejazer Kafela Pro, is available separately. Everything described here works in this plugin on its own.

### Key Features

* **Package Landing Pages**: Showcase days, Makkah & Madinah hotels, walking distance in meters to the Haram and the Prophet's Mosque, star ratings, flight routes, and detailed Quad/Triple/Double/Single pricing in your currency.
* **Instant WhatsApp Integration**: Visitors can inquire and immediately tap "Chat with the office on WhatsApp" with pre-filled details (name, package, room share, and number of pilgrims).
* **Reliable Lead Capture**: No lost leads. Uses custom database tables (`{$wpdb->prefix}pothik_inquiries`) with pagination and one-click UTF-8 CSV export for Excel.
* **Smart Spam Protection**: A nonce-protected, cache-friendly inquiry form with a honeypot, a signed time-trap and configurable IP rate limiting.
* **Instant Email Notifications**: Get notified via `wp_mail` the moment a pilgrim sends an inquiry, complete with a direct one-tap WhatsApp link to reply immediately.
* **Licence and Membership**: Show your Hajj & Umrah licence number and association membership (such as HAAB or ATAB) on every package and catalog page.
* **Country Presets**: Currency code and symbol, lakh or thousand grouping, payment channels, dialling code, amount in words and departure city for your country. Every value can be changed.
* **Payment Receipt Slips**: Generate, print, or copy branded payment proof slips with your own payment channels (bKash, Nagad, Rocket, JazzCash, UPI, bank, card, cash…). Every receipt you save is kept in a list you can open, edit, print or delete.
* **Bilingual English & Bengali (বাংলা)**: Seamless native language toggle with full translation coverage.
* **Self-Hosted Typography**: Includes subsetted WOFF2 fonts (Noto Sans Bengali and Source Sans 3) for lightning-fast, privacy-friendly page loads without external Google Fonts dependencies.
* **Blocks and a Design Library**: Build your pages in the WordPress editor. The "Hejazer designs" button opens ready sections and pages (banners, packages, booking steps, services, team, photos, questions, contact, header and footer). Pick one, then change every word, colour and picture in the editor.
* **Package Parts as Blocks**: Show a whole package, or place its hotels, prices, day list and inquiry form as separate blocks in your own order.
* **Shortcodes Included**: Easily embed packages anywhere with `[hejazer_kafela_package id="..."]` or show your entire package offering with `[hejazer_kafela_catalog]`. The older `[pothik_package]`, `[pothik_catalog]` and `[pothik]` shortcodes keep working.

== Installation ==

1. Upload the `hejazer-kafela` directory to your `/wp-content/plugins/` directory, or install it directly through the WordPress plugin directory.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Go to **Hejazer Kafela → Settings** to set your agency name, office phone, WhatsApp number, and notification email.
4. Go to **Hejazer Kafela → Packages** to create and publish your first Umrah package.

== Frequently Asked Questions ==

= Does Hejazer Kafela work with full-page caching plugins? =
Yes. The public inquiry form is protected by a WordPress nonce that the page fetches fresh when the visitor starts typing, so a cached page never serves an expired one. A honeypot field, a signed time-trap and IP-based rate limiting add to that. It works alongside WP Rocket, LiteSpeed Cache, Super Cache, Cloudflare, and server-side Nginx caching.

= How do inquiries reach our office? =
Inquiries are saved directly to your WordPress database table with pagination and CSV export. Simultaneously, an email notification is dispatched to your configured notification email(s) with an instant WhatsApp link to reply to the pilgrim.

= Can I customize the office phone and WhatsApp for individual packages? =
Yes. By default, packages inherit the agency phone and WhatsApp numbers defined in **Hejazer Kafela → Settings**. However, each package can optionally specify its own contact details to override global settings.

= Can I build my pages with blocks? =
Yes. Open a page in the WordPress editor and press **Hejazer designs** to add a ready section or a whole page. The blocks are also in the block inserter under Hejazer Kafela.

= Can I use shortcodes? =
Yes. Use `[hejazer_kafela_package id="package_id"]` to embed a single package or `[hejazer_kafela_catalog]` to display your package catalog on any post, page, or block layout.

== Screenshots ==

1. Public Umrah package landing page with pricing, hotel distances, and WhatsApp CTA.
2. Admin Desk overview showing inquiries count, last payment receipt, and quick actions.
3. Inquiries management table with status filters, phone/WhatsApp quick links, and CSV export.
4. Package editor with hotels, distances, pricing tiers, inclusions, exclusions, and itinerary.
5. Receipt generator with print and WhatsApp copy buttons, and the list of all saved receipts.
6. Settings screen with agency details, logo picker, and notification setup.

== Credits ==

* Noto Sans Bengali - SIL Open Font License 1.1 (https://scripts.sil.org/OFL)
* Source Sans 3 - SIL Open Font License 1.1 (https://scripts.sil.org/OFL)
* Amiri Bold (subset) - SIL Open Font License 1.1 (https://scripts.sil.org/OFL)

== Hooks ==

Add-ons extend Hejazer Kafela through these hooks. The free plugin does not ship add-on behaviour.

* `pothik_admin_header_tools` — actions inside the admin header, before search. Argument: the current page slug.
* `pothik_admin_sidebar_before_pro` — markup directly under the Add-ons label in the sidebar. Argument: the current page slug. Give the wrapper the class `pk-side-slot` so mini mode hides its text.
* `pothik_admin_before_content` — markup after the header, before the page body. Argument: the current page slug.
* `pothik_seat_line` — the seat sentence on a package page. Arguments: the current line, then the package array. A callback registered with one argument still receives only the line.
* `pothik_package_card_badges` — extra pills on a catalog card. Arguments: an array of pills, then the package. Each pill is `['label' => string, 'class' => string]`.
* `pothik_inquiry_actions` — inside the inquiry drawer footer. Argument: the inquiry row when the drawer was built for one row. The shared drawer passes an empty array because the open row is chosen in the browser.
* `pothik_inquiries_before_table` — above the inquiries toolbar. Argument: the status counts (`all`, `waiting`, `replied`).
* `pothik_inquiries_show_status_chips` — whether the Waiting and Replied chips show. Default true. Return false when the toolbar is replaced.
* `pothik_inquiry_columns` — the inquiries table columns. Argument: an array of column key to label. The free keys are `cb`, `pilgrim`, `phone`, `city`, `share`, `people`, `status`, `received` and `actions`.
* `pothik_inquiry_cell` — HTML for a column key the free plugin does not draw. Arguments: an empty string, the column key, the inquiry row. Return escaped HTML.
* `pothik_inquiry_row_actions` — extra buttons in the actions cell. Arguments: the call and WhatsApp HTML, then the inquiry row.
* `pothik_inquiries_query_args` — the list query. Argument: `page`, `per_page`, `status`, `search` and `share`. Add `include_ids` or `exclude_ids` (arrays of inquiry ids). An empty `include_ids` list matches no rows.
* `pothik_inquiry_drawer_top` — after the inquiry drawer header. Argument: the inquiry row when the drawer was built for one row. The shared drawer passes an empty array.
* `pothik_inquiries_bulk_actions` — extra controls inside the bulk bar. No arguments. The form posts `ids[]` with nonce `pothik_bulk_inquiries`.
* `pothik_desk_cards` — extra cards on the Desk. Argument: an array of HTML strings. Callbacks return escaped HTML.
* `pothik_can` — whether a user may view or edit an area. Arguments: the default (false for anyone who is not a WordPress administrator), the area name, the level (`view` or `edit`), and the user id. WordPress administrators are always allowed before this filter runs. Return true only when that user may do that level of that area.
* `pothik_package_saved` — after a package is saved. Arguments: package id, the row before the save, the row after the save.
* `pothik_package_created` — after a package is created or copied. Arguments: package id, the new row.
* `pothik_package_deleted` — after a package is deleted. Arguments: package id, the row before it was deleted.
* `pothik_package_status_changed` — after a package is published or unpublished. Arguments: package id, the old status, the new status.
* `pothik_inquiry_reply_toggled` — after one inquiry is marked replied or waiting. Arguments: inquiry id, true when it is now replied.
* `pothik_inquiry_deleted` — after one inquiry is deleted. Arguments: inquiry id, the row before it was deleted.
* `pothik_inquiries_bulk` — after a bulk reply or delete. Arguments: `reply` or `delete`, then the number of rows. One action for the whole bulk, not one per row.
* `pothik_inquiries_exported` — after an inquiry CSV is built. Argument: the number of rows.
* `pothik_receipt_saved` — after a receipt is saved. Arguments: the receipt row before the save (empty for a new one), the receipt after the save.
* `pothik_receipt_deleted` — after a receipt is deleted. Arguments: receipt id, the receipt row before it was deleted.
* `pothik_settings_saved` — after settings are saved. Arguments: the option before, the option after.
* `pothik_settings_data` — inside the Data pane of the settings form. No arguments. Printed fields are saved with the rest of the form.
* `pothik_inquiry_created` — after a public inquiry is saved. Arguments: the inquiry id, then the saved row.
* `pothik_referral_cookie` — whether to store a referral code in the `pothik_ref` cookie. Default true. Return false to leave the cookie unset. The form still keeps a `ref` field for the same visit.
* `pothik_demo_data` — after demo data is loaded or removed. Argument: `loaded` or `removed`.
* `pothik_notify_email` — the new-inquiry email before it is sent. Argument: an array with `to`, `subject`, `message`, `headers` and `inquiry`. Return false to send nothing.
* `pothik_register_designs` — add designs to the design library. No arguments. Runs once, after the built-in designs are registered.
* `pothik_trusted_proxy_headers` — server headers to trust for the visitor address used by the rate limit, for example `HTTP_X_FORWARDED_FOR`. Argument: an array of header names. Default: empty.

== External services ==

Hejazer Kafela makes no request to any outside server by itself. It does build links to **WhatsApp** (wa.me, operated by WhatsApp LLC / Meta), and the visitor or the office staff opens them by clicking:

* The "Chat with the office on WhatsApp" and share buttons on package and catalog pages open `https://wa.me/` with a message that holds the package name and room share, and the visitor's name and pilgrim counts after they send an inquiry. The data goes to WhatsApp only when the visitor taps the button.
* The new-inquiry email and the inquiries screen contain a `https://wa.me/<number>` reply link for the office. The pilgrim's number and a greeting are in that link. It is sent only when staff click it.

WhatsApp terms: https://www.whatsapp.com/legal/terms-of-service. Privacy policy: https://www.whatsapp.com/legal/privacy-policy

== Privacy ==

Hejazer Kafela stores the following. Its text is also added to the site's privacy policy guide (Settings → Privacy).

* **Inquiries.** The name, phone, WhatsApp number, city, room share, pilgrim counts, note and referral code that a visitor sends are saved in the `pothik_inquiries` table and emailed to the office. A counter per visitor address (the address is hashed) lives for one hour to limit spam.
* **Receipts.** The name, amount, channel, transaction ID, date and note that staff type into a payment receipt are saved in the `pothik_receipts` table until staff delete them.
* **Cookie `pothik_ref`.** A package or catalog page that is opened with `?ref=` followed by 2–10 letters or digits stores that code in a first-party cookie for 30 days (path `/`, SameSite=Lax). The cookie holds only that code. It is not HttpOnly, so the inquiry form can fill itself on a cached page. No name, phone, or other personal data is stored in it. Return false from `pothik_referral_cookie` to disable the cookie. The inquiry row stores the same code and shows it as “Ref: …” in the inquiry drawer and in the CSV export.
* **Cookie `pothik_lang`.** When a visitor picks English or Bengali, the choice (`en` or `bn`) is stored in a first-party cookie (set by a small script, SameSite=Lax) for one year. For a signed-in user it is also saved in their profile as the user meta `pothik_lang`.

== Changelog ==

= 1.2.0 =
* New: blocks for the package catalog, a package, each part of a package (hotels, prices, days, included, inquiry form, terms) and the office contact.
* New: a design library inside the editor, with ready sections and pages in English and Bengali.
* New: "Hejazer Kafela: blank page" page template for pages built from the header, sections and footer designs.
* Pages that use the shortcodes look the same as before.
* New: country presets. Pick Bangladesh, Pakistan, India, Indonesia, Malaysia, the United Kingdom, the United States or Other in Settings → Agency → Country & money.
* Currency symbol and code, number grouping (1,45,000 or 145,000), thousands separator, payment channels, dialling code and departure city follow the country, and each can be set by hand.
* Prices, receipts, amount in words, structured data, the catalog heading and the demo data use the site's country.
* Sites updating from an earlier version stay on Bangladesh, so nothing they see changes.
* Fixed: the Bengali amount in words on the receipt preview was one number off from 80 to 99.
* Prices and receipt amounts accept any thousands separator.

= 1.1.0 =
* Package pages now carry TouristTrip structured data (share prices in BDT and the agency), so search engines can show the price.
* New "Association membership" setting (for example HAAB or ATAB). It shows next to the licence on package and catalog pages.
* Package pages show the agency licence and membership at the bottom.

= 1.0.1 =
* A package page without a logo now shows the agency name in large type.
* Fixed: the "no access" admin screen appeared without its styles.
* Fixed: the package editor showed "Unsaved changes" as soon as it opened.
* Fixed: the arrow on the "All packages" link pointed the wrong way.
* Fixed: admin screens on phones no longer spill off the side, and the screen header scrolls away.
* Fixed: the top bar of a package page on phones no longer cuts off the WhatsApp button.

= 1.0.0 =
* First public release.
* Package landing pages with Makkah and Madinah hotels, distances, flight route and Quad, Triple, Double and Single prices. No limit on the number of packages.
* Inquiry form with honeypot, signed time-trap and IP rate limit. Inquiries are saved in a custom table, with search, filters, bulk actions and a UTF-8 CSV export.
* Email notification and one-tap WhatsApp reply link for every new inquiry.
* Payment receipt slips with English and Bengali amount in words. Every receipt is kept in a list.
* Analytics, shortcodes `[hejazer_kafela_package]` and `[hejazer_kafela_catalog]`, and a referral code kept in a first-party cookie.
* English and Bengali (বাংলা) interface with self-hosted fonts.
* Cookies and inquiry data are added to the site's privacy policy guide.
