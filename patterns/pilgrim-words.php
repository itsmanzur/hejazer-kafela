<?php
/**
 * Design: what pilgrims say.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_columns = [];
// Prompts, not made-up praise: the agency pastes what its own pilgrims said.
for ($pothik_i = 0; $pothik_i < 3; $pothik_i++) {
    $pothik_columns[] = [M::group(
        M::text(M::tr('Paste here what a pilgrim told you, in their own words and with their permission.', 'একজন যাত্রী যা বলেছেন, তাঁর অনুমতি নিয়ে তাঁর ভাষাতেই এখানে লিখুন।'), ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => '19px', 'lineHeight' => '1.65']])
        . M::text(M::tr('Name, city and year of travel', 'নাম, শহর আর কোন বছর গিয়েছেন'), ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '16px', 'lineHeight' => '1.65']]),
        ['color' => ['background' => '#fffdf8'], 'border' => ['radius' => '18px'], 'spacing' => ['padding' => ['top' => '30px', 'right' => '28px', 'bottom' => '30px', 'left' => '28px'], 'blockGap' => '18px']]
    )];
}

return [
    'title' => M::tr('What pilgrims say', 'যাত্রীদের কথা'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['testimonial', 'review', 'মতামত'],
    'content' => M::band(
        M::heading(M::tr('In our pilgrims\' words', 'যাত্রীদের মুখে'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.8vw, 46px)', 'fontWeight' => '700', 'lineHeight' => '1.18']])
        . M::columns($pothik_columns, '24px', '', '36px'),
        ['background' => '#f7f3ec'],
        M::tr('Pilgrims\' words', 'যাত্রীদের কথা'),
        '1160px',
        '104px'
    ),
];
