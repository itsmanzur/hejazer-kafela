<?php
/**
 * Design: how booking works in four steps.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_steps = [
    [M::tr('Choose a package', 'প্যাকেজ বাছুন'), M::tr('Compare days, hotels and price.', 'দিন, হোটেল আর দাম মিলিয়ে দেখুন।')],
    [M::tr('Send an inquiry', 'ইনকোয়ারি পাঠান'), M::tr('Name, phone and room share are enough.', 'নাম, ফোন আর কেমন রুম চান, এটুকুই যথেষ্ট।')],
    [M::tr('Talk to the office', 'অফিসে কথা বলুন'), M::tr('We call or reply on WhatsApp.', 'আমরা ফোনে বা WhatsApp-এ উত্তর দিই।')],
    [M::tr('Confirm your seat', 'সিট নিশ্চিত করুন'), M::tr('Pay the deposit and hand in your passport.', 'অগ্রিম দিন আর পাসপোর্ট জমা দিন।')],
];
$pothik_columns = [];
foreach ($pothik_steps as $pothik_index => [$pothik_title, $pothik_text]) {
    $pothik_columns[] = [
        M::text((string) ($pothik_index + 1), ['color' => ['text' => '#d4a64a'], 'typography' => ['fontSize' => '44px', 'fontWeight' => '700', 'lineHeight' => '1']])
        . M::heading($pothik_title, 3, ['color' => ['text' => '#ffffff'], 'typography' => ['fontSize' => '21px', 'fontWeight' => '700']])
        . M::text($pothik_text, ['color' => ['text' => '#d5e3da'], 'typography' => ['fontSize' => '16px', 'lineHeight' => '1.6']]),
    ];
}

return [
    'title' => M::tr('Booking in four steps', 'চার ধাপে বুকিং'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['steps', 'booking', 'ধাপ', 'বুকিং'],
    'content' => M::band(
        M::heading(M::tr('How booking works', 'বুকিং যেভাবে হয়'), 2, ['color' => ['text' => '#ffffff'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::columns($pothik_columns, '32px', '', '40px'),
        ['background' => '#0f2a21'],
        M::tr('Booking steps', 'বুকিংয়ের ধাপ')
    ),
];
