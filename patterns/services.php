<?php
/**
 * Design: what the agency arranges.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_items = [
    [M::tr('Visa and papers', 'ভিসা আর কাগজপত্র'), M::tr('We check every passport and photo before we apply, so nothing comes back at the last minute.', 'আবেদনের আগে প্রতিটি পাসপোর্ট আর ছবি আমরা দেখে নিই, যাতে শেষ মুহূর্তে কিছু ফেরত না আসে।')],
    [M::tr('Hotels near the Haram', 'হারামের কাছে হোটেল'), M::tr('The walking distance is written on every package, in metres.', 'প্রতিটি প্যাকেজে হাঁটার দূরত্ব মিটারে লেখা থাকে।')],
    [M::tr('A guide with the group', 'দলের সাথে গাইড'), M::tr('Someone who knows the rites and the roads travels with you.', 'নিয়মকানুন আর পথঘাট চেনেন, এমন একজন আপনাদের সাথে থাকেন।')],
];
$pothik_columns = [];
foreach ($pothik_items as [$pothik_title, $pothik_text]) {
    $pothik_columns[] = [M::group(
        M::heading($pothik_title, 3, ['color' => ['text' => '#1b4336'], 'typography' => ['fontSize' => '22px', 'fontWeight' => '700']])
        . M::text($pothik_text, ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '17px', 'lineHeight' => '1.65']]),
        ['border' => ['top' => ['color' => '#d4a64a', 'style' => 'solid', 'width' => '3px']], 'spacing' => ['padding' => ['top' => '22px'], 'blockGap' => '10px']]
    )];
}

return [
    'title' => M::tr('What we arrange', 'আমরা যা যা করি'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['services', 'about', 'সেবা'],
    'content' => M::band(
        M::heading(M::tr('What we take care of', 'যেসব দায়িত্ব আমাদের'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::columns($pothik_columns, '36px', '', '36px'),
        ['background' => '#fffdf8'],
        M::tr('Services', 'সেবা')
    ),
];
