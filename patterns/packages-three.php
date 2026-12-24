<?php
/**
 * Design: three latest packages.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('Three packages', 'তিনটি প্যাকেজ'),
    'categories' => ['hejazer-kafela-packages'],
    'keywords' => ['packages', 'prices', 'প্যাকেজ', 'দাম'],
    'content' => M::band(
        M::heading(M::tr('Packages open for booking', 'যে প্যাকেজগুলোতে বুকিং চলছে'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::text(M::tr('Every card shows the hotel, the distance to the Haram and the price per person.', 'প্রতিটি কার্ডে হোটেল, হারাম থেকে দূরত্ব আর জনপ্রতি দাম দেওয়া আছে।'), ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '18px', 'lineHeight' => '1.6']])
        . M::dynamic('hejazer-kafela/catalog', ['finder' => false, 'limit' => 3]),
        ['background' => '#f7f3ec'],
        M::tr('Packages', 'প্যাকেজ')
    ),
];
