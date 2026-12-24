<?php
/**
 * Design: office details beside opening hours.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_title = ['color' => ['text' => '#1b4336'], 'typography' => ['fontSize' => '22px', 'fontWeight' => '700']];
$pothik_text = ['color' => ['text' => '#3b362f'], 'typography' => ['fontSize' => '18px', 'lineHeight' => '1.7']];

return [
    'title' => M::tr('Office details and hours', 'অফিসের ঠিকানা আর সময়'),
    'categories' => ['hejazer-kafela-contact'],
    'keywords' => ['contact', 'address', 'hours', 'ঠিকানা'],
    'content' => M::band(
        M::heading(M::tr('Visit or call us', 'আসুন অথবা ফোন করুন'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::columns([
            [M::heading(M::tr('Phone', 'ফোন'), 3, $pothik_title) . M::dynamic('hejazer-kafela/office', ['show' => 'details', 'style' => ['color' => ['text' => '#3b362f']]])],
            [M::heading(M::tr('Address', 'ঠিকানা'), 3, $pothik_title) . M::text(M::tr('Write your office address here', 'এখানে অফিসের ঠিকানা লিখুন'), $pothik_text)],
            [M::heading(M::tr('Open', 'খোলা থাকে'), 3, $pothik_title) . M::text(M::tr('Write your opening days and hours here', 'এখানে খোলার দিন আর সময় লিখুন'), $pothik_text)],
        ], '36px', '', '32px'),
        ['background' => '#f7f3ec'],
        M::tr('Office details', 'অফিসের তথ্য')
    ),
];
