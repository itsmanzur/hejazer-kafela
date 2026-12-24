<?php
/**
 * Design: agency name and phone.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('Header with name and phone', 'নাম আর ফোনসহ হেডার'),
    'categories' => ['hejazer-kafela-frame'],
    'blockTypes' => ['core/template-part/header'],
    'keywords' => ['header', 'হেডার'],
    'content' => M::group(
        M::group(
            M::dynamic('hejazer-kafela/office', ['show' => 'brand', 'style' => ['color' => ['text' => '#ffffff']]])
            . M::dynamic('hejazer-kafela/office', ['show' => 'buttons', 'justify' => 'right', 'style' => ['color' => ['text' => '#ffffff']]]),
            [],
            ['layout' => ['type' => 'flex', 'justifyContent' => 'space-between', 'flexWrap' => 'wrap']]
        ),
        ['color' => ['background' => '#0f2a21'], 'spacing' => ['padding' => ['top' => '14px', 'right' => '24px', 'bottom' => '14px', 'left' => '24px'], 'margin' => ['top' => '0', 'bottom' => '0']]],
        ['align' => 'full', 'metadata' => ['name' => M::tr('Header', 'হেডার')], 'layout' => ['type' => 'constrained', 'contentSize' => '1140px']]
    ),
];
