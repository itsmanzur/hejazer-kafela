<?php
/**
 * Design: all packages with search and filters.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('All packages with search', 'খোঁজার সুবিধাসহ সব প্যাকেজ'),
    'categories' => ['hejazer-kafela-packages'],
    'keywords' => ['packages', 'search', 'filter', 'প্যাকেজ'],
    'content' => M::band(
        M::heading(M::tr('Find the package that fits', 'আপনার জন্য মানানসই প্যাকেজ খুঁজুন'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::dynamic('hejazer-kafela/catalog'),
        ['background' => '#f7f3ec'],
        M::tr('Packages', 'প্যাকেজ')
    ),
];
