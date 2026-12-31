<?php
/**
 * What a package looks like to search engines and when its link is shared on WhatsApp or Facebook.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Front;

use Pothik\Format;
use Pothik\I18n;
use Pothik\PackageStore;

if (!defined('ABSPATH')) {
    exit;
}

final class Share
{
    /**
     * An SEO plugin writes the tags itself, but knows only the page. Give it the package's own values.
     */
    public static function register(): void
    {
        $values = [
            'title' => ['wpseo_title', 'wpseo_opengraph_title', 'rank_math/frontend/title', 'seopress_titles_title'],
            'description' => ['wpseo_metadesc', 'wpseo_opengraph_desc', 'rank_math/frontend/description', 'seopress_titles_desc'],
            'url' => ['wpseo_canonical', 'wpseo_opengraph_url', 'rank_math/frontend/canonical'],
        ];
        foreach ($values as $key => $filters) {
            foreach ($filters as $filter) {
                add_filter($filter, static function (mixed $value) use ($key): mixed {
                    $page_id = (int) get_option('pothik_page_id');
                    $package = $page_id > 0 && is_page($page_id) ? PackagePage::resolve('')['package'] : null;

                    return $package === null ? $value : self::values($package)[$key];
                });
            }
        }
    }

    /**
     * @param array<string, mixed> $package
     * @return array{title: string, description: string, url: string}
     */
    public static function values(array $package): array
    {
        $contact = PackageStore::contact($package);
        $name = I18n::field($package, 'title');
        $parts = [];
        $days = (int) ($package['days'] ?? 0);
        if ($days > 0) {
            $parts[] = sprintf(I18n::t('%s days'), (string) $days);
        }
        foreach (['makkah' => 'Makkah', 'madinah' => 'Madinah'] as $key => $city) {
            $hotel = I18n::field($package, $key . '_hotel');
            $meters = (int) ($package[$key . '_meters'] ?? 0);
            if ($hotel !== '') {
                $parts[] = I18n::t($city) . ': ' . $hotel . ($meters > 0 ? ' (' . $meters . ' m)' : '');
            }
        }
        $prices = array_filter(array_intersect_key((array) ($package['prices'] ?? []), ['quad' => 0, 'triple' => 0, 'double' => 0, 'single' => 0]));
        if ($prices !== []) {
            $parts[] = sprintf(I18n::t('From %s per person'), Format::money((int) min($prices)));
        }
        $depart = Catalog::depart_label($package);
        if ($depart !== '' && !Catalog::is_past($package)) {
            $parts[] = $depart;
        }

        return [
            'title' => ($name !== '' ? $name : I18n::t('Packages')) . ' — ' . ($contact['agency'] !== '' ? $contact['agency'] : 'Hejazer Kafela'),
            'description' => implode(' · ', $parts),
            'url' => PackagePage::url((string) $package['id']),
        ];
    }

    /**
     * The cover, else the first hotel picture.
     *
     * @param array<string, mixed> $package
     */
    public static function picture(array $package): int
    {
        foreach (PackageStore::PICTURES as $key) {
            $ids = PackagePage::photos($package, $key);
            if ($ids !== []) {
                return $ids[0];
            }
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $package
     */
    public static function tags(array $package): void
    {
        if (($package['status'] ?? 'draft') !== 'published') {
            return;
        }
        $values = self::values($package);
        $tags = ['og:type' => 'website', 'og:title' => $values['title'], 'og:url' => $values['url']];
        if ($values['description'] !== '') {
            echo '<meta name="description" content="' . esc_attr($values['description']) . '">' . "\n";
            $tags['og:description'] = $values['description'];
        }
        $picture = self::picture($package);
        $image = $picture > 0 ? wp_get_attachment_image_src($picture, 'large') : false;
        if (is_array($image)) {
            $tags += ['og:image' => $image[0], 'og:image:width' => (string) $image[1], 'og:image:height' => (string) $image[2]];
            echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        } else {
            $logo = PackageStore::contact($package)['logo_url'];
            if ($logo !== '') {
                $tags['og:image'] = $logo;
            }
        }
        foreach ($tags as $name => $value) {
            echo '<meta property="' . esc_attr($name) . '" content="' . esc_attr($value) . '">' . "\n";
        }
    }
}
