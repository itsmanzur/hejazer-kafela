<?php
/**
 * Design: dark banner with the Makkah skyline.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;
use Pothik\Front\PackagePage;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_solid = ['color' => ['background' => '#d4a64a', 'text' => '#2b1d02'], 'border' => ['radius' => '12px'], 'spacing' => ['padding' => ['top' => '14px', 'right' => '24px', 'bottom' => '14px', 'left' => '24px']]];

$pothik_copy = M::heading(M::tr('Your Umrah, planned with care from the first call', 'প্রথম ফোন থেকেই যত্নে সাজানো আপনার উমরাহ'), 1, ['color' => ['text' => '#ffffff'], 'typography' => ['fontSize' => 'clamp(34px, 5vw, 60px)', 'fontWeight' => '700', 'lineHeight' => '1.12']], 'center')
    . M::text(M::tr('Compare hotels, walking distance to the Haram and prices for every room share. Then talk to our office before you decide.', 'হোটেল, হারাম থেকে হাঁটার দূরত্ব আর প্রতিটি রুমের দাম মিলিয়ে দেখুন। তারপর সিদ্ধান্তের আগে আমাদের অফিসে কথা বলুন।'), ['color' => ['text' => '#d5e3da'], 'typography' => ['fontSize' => '19px', 'lineHeight' => '1.6']], 'center')
    . M::buttons([[M::tr('See the packages', 'প্যাকেজ দেখুন'), PackagePage::url(), $pothik_solid]], 'center')
    . M::dynamic('hejazer-kafela/office', ['show' => 'licence', 'justify' => 'center', 'style' => ['color' => ['text' => '#d5e3da']]]);

return [
    'title' => M::tr('Night banner with Makkah skyline', 'মক্কার দৃশ্যসহ রাতের ব্যানার'),
    'categories' => ['hejazer-kafela-hero'],
    'keywords' => ['hero', 'banner', 'umrah', 'ব্যানার'],
    'content' => M::group(
        M::group($pothik_copy, ['spacing' => ['padding' => ['top' => '96px', 'right' => '24px', 'bottom' => '40px', 'left' => '24px'], 'blockGap' => '24px']], ['layout' => ['type' => 'constrained', 'contentSize' => '760px']])
        . M::image(POTHIK_URL . 'assets/img/makkah-skyline.svg', '', 'full'),
        ['color' => ['gradient' => 'linear-gradient(180deg,#071812 0%,#0f2a21 55%,#1b4336 100%)'], 'spacing' => ['padding' => ['top' => '0', 'bottom' => '0'], 'margin' => ['top' => '0', 'bottom' => '0'], 'blockGap' => '0']],
        ['align' => 'full', 'className' => 'hk-scene', 'metadata' => ['name' => M::tr('Banner', 'ব্যানার')]]
    ),
];
