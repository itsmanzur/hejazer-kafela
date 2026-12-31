<?php
/**
 * Package page: the values every part needs.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\Format;
use Pothik\Front\PackagePage;
use Pothik\I18n;
use Pothik\PackageStore;

if (!defined('ABSPATH')) {
    exit;
}

$prices = is_array($package['prices'] ?? null) ? $package['prices'] : [];
$price_rows = [
    'quad' => ['Quad', 'Four sharing a room'],
    'triple' => ['Triple', 'Three sharing a room'],
    'double' => ['Double', 'Two sharing a room'],
    'single' => ['Single', 'One person, one room'],
    'child_bed' => ['Child with bed', 'Agency age band'],
    'child_nobed' => ['Child without bed', 'Agency age band'],
    'infant' => ['Infant', 'On a lap'],
];
$contact = PackageStore::contact($package);
$phone = $contact['phone'];
$phone_href = $contact['phone_href'];
$page_title = I18n::field($package, 'title');
$wa_href = Format::whatsapp_href(
    $contact['whatsapp'],
    sprintf(I18n::t('I want to ask about %s.'), $page_title !== '' ? $page_title : 'Umrah')
);
$page_url = PackagePage::url((string) ($package['id'] ?? ''));
$catalog_url = PackagePage::url();
$many = count(PackageStore::all()) > 1;
$share_href = $page_url === '' ? '' : 'https://wa.me/?text=' . rawurlencode(trim($page_title . "\n" . $page_url));
$price_map = [];
foreach (array_keys($price_rows) as $price_key) {
    $price_map[$price_key] = (int) ($prices[$price_key] ?? 0);
}
$pickable = ['quad' => true, 'triple' => true, 'double' => true, 'single' => true];
$schema = [];
if (empty($is_preview) && ($package['status'] ?? 'draft') === 'published' && $page_title !== '') {
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'TouristTrip',
        'name' => $page_title,
        'url' => $page_url,
    ];
    $schema_picture = \Pothik\Front\Share::picture($package);
    if ($schema_picture > 0) {
        $schema['image'] = (string) wp_get_attachment_image_url($schema_picture, 'large');
    }
    $schema_description = I18n::field($package, 'route');
    if ($schema_description === '') {
        $schema_description = I18n::field($package, 'kicker');
    }
    if ($schema_description !== '') {
        $schema['description'] = $schema_description;
    }
    $share_prices = array_values(array_filter(
        [$price_map['quad'], $price_map['triple'], $price_map['double'], $price_map['single']],
        static fn (int $amount): bool => $amount > 0
    ));
    if (count($share_prices) === 1) {
        $schema['offers'] = [
            '@type' => 'Offer',
            'price' => $share_prices[0],
            'priceCurrency' => Format::currency(),
            'url' => $page_url,
        ];
    } elseif (count($share_prices) > 1) {
        $schema['offers'] = [
            '@type' => 'AggregateOffer',
            'lowPrice' => min($share_prices),
            'highPrice' => max($share_prices),
            'offerCount' => count($share_prices),
            'priceCurrency' => Format::currency(),
            'url' => $page_url,
        ];
    }
    if ($contact['agency'] !== '') {
        $provider = [
            '@type' => 'TravelAgency',
            'name' => $contact['agency'],
        ];
        if ($phone !== '') {
            $provider['telephone'] = $phone;
        }
        if ($contact['logo_url'] !== '') {
            $provider['logo'] = $contact['logo_url'];
        }
        $schema['provider'] = $provider;
    }
}
$agency_line = array_filter([
    $contact['license'] !== '' ? sprintf(I18n::t('Hajj & Umrah licence %s'), $contact['license']) : '',
    (string) ($contact['membership'] ?? ''),
]);
$facts = array_filter([
    ((int) ($package['days'] ?? 0)) > 0 ? sprintf(I18n::t('%s days'), (string) (int) $package['days']) : '',
    ((int) ($package['nights_makkah'] ?? 0)) > 0 ? sprintf(I18n::t('%s nights in Makkah'), (string) (int) $package['nights_makkah']) : '',
    ((int) ($package['nights_madinah'] ?? 0)) > 0 ? sprintf(I18n::t('%s nights in Madinah'), (string) (int) $package['nights_madinah']) : '',
    I18n::field($package, 'route'),
    I18n::field($package, 'group_note'),
]);
