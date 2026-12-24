<?php
/**
 * Design: three pictures to replace.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_columns = [];
foreach (['dawn', 'day', 'night'] as $pothik_time) {
    $pothik_columns[] = [M::image(POTHIK_URL . 'assets/img/scene-' . $pothik_time . '.svg')];
}

return [
    'title' => M::tr('Photos from the journey', 'সফরের ছবি'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['gallery', 'photo', 'ছবি', 'গ্যালারি'],
    'content' => M::band(
        M::heading(M::tr('Photos from our groups', 'আমাদের দলের ছবি'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.8vw, 46px)', 'fontWeight' => '700', 'lineHeight' => '1.18']])
        . M::text(M::tr('Click a picture and choose Replace to use your own photos.', 'ছবিতে ক্লিক করে Replace চাপলে নিজের ছবি বসাতে পারবেন।'), ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '18px', 'lineHeight' => '1.65']])
        . M::columns($pothik_columns, '20px', '', '32px'),
        ['background' => '#fffdf8'],
        M::tr('Photos', 'ছবি'),
        '1160px',
        '104px'
    ),
];
