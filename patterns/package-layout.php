<?php
/**
 * Design: package page in separate blocks.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_part = static fn (string $pothik_name): string => M::dynamic('hejazer-kafela/package-part', ['part' => $pothik_name]);

return [
    'title' => M::tr('Package page in separate blocks', 'আলাদা ব্লকে প্যাকেজের পেজ'),
    'categories' => ['hejazer-kafela-packages'],
    'keywords' => ['package', 'prices', 'inquiry', 'প্যাকেজ'],
    // Shows all packages until a visitor opens one; then these parts, in this order.
    'content' => M::band(
        M::wrap_block('hejazer-kafela/package', [], M::columns([[$pothik_part('title') . $pothik_part('hotels'), '62%'], [$pothik_part('prices'), '38%']], '32px')
            . M::columns([[$pothik_part('days')], [$pothik_part('included')]], '32px')
            . $pothik_part('inquiry')
            . $pothik_part('terms')),
        ['background' => '#f7f3ec'],
        M::tr('Package', 'প্যাকেজ'),
        '1160px',
        '56px'
    ),
];
