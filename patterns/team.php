<?php
/**
 * Design: people of the agency.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_rows = '';
foreach ([
    [M::tr('Name of the owner', 'মালিকের নাম'), M::tr('Runs the agency. Write one line about their experience.', 'এজেন্সি চালান। অভিজ্ঞতা নিয়ে এক লাইন লিখুন।')],
    [M::tr('Name of the group guide', 'দলের গাইডের নাম'), M::tr('Travels with the groups. Write how many times and which languages.', 'দলের সাথে যান। কতবার গিয়েছেন আর কোন কোন ভাষা জানেন, লিখুন।')],
    [M::tr('Name of the visa officer', 'ভিসার দায়িত্বে যিনি আছেন তাঁর নাম'), M::tr('Checks passports and papers. Write the hours to reach them.', 'পাসপোর্ট আর কাগজ দেখেন। কখন পাওয়া যাবে, লিখুন।')],
] as [$pothik_name, $pothik_text]) {
    $pothik_rows .= M::group(
        M::heading($pothik_name, 3, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => '22px', 'fontWeight' => '700', 'lineHeight' => '1.3']]) . M::text($pothik_text, ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '17px', 'lineHeight' => '1.65']]),
        ['border' => ['bottom' => ['color' => '#e3dacb', 'style' => 'solid', 'width' => '1px']], 'spacing' => ['padding' => ['bottom' => '22px'], 'blockGap' => '6px']]
    );
}

return [
    'title' => M::tr('Our team', 'আমাদের টিম'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['team', 'people', 'guide', 'টিম'],
    'content' => M::band(
        M::columns([
            [M::heading(M::tr('The people you will deal with', 'যাঁদের সাথে আপনার কথা হবে'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.8vw, 46px)', 'fontWeight' => '700', 'lineHeight' => '1.18']]), '38%'],
            [$pothik_rows, '62%'],
        ], '56px'),
        ['background' => '#fffdf8'],
        M::tr('Team', 'টিম'),
        '1160px',
        '104px'
    ),
];
