<?php
/**
 * Design: agency, licence and contact.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('Footer with licence and contact', 'লাইসেন্স আর যোগাযোগসহ ফুটার'),
    'categories' => ['hejazer-kafela-frame'],
    'blockTypes' => ['core/template-part/footer'],
    'keywords' => ['footer', 'ফুটার'],
    'content' => M::band(
        M::columns([
            [M::dynamic('hejazer-kafela/office', ['show' => 'brand', 'style' => ['color' => ['text' => '#ffffff']]])
                . M::text(M::tr('Hajj and Umrah services', 'হজ ও উমরাহ সেবা'), ['color' => ['text' => '#b7d9c6'], 'typography' => ['fontSize' => '16px']]), '60%'],
            [M::dynamic('hejazer-kafela/office', ['show' => 'details', 'style' => ['color' => ['text' => '#d5e3da']]]), '40%'],
        ], '36px'),
        ['background' => '#0b201a'],
        M::tr('Footer', 'ফুটার'),
        '1140px',
        '56px'
    ),
];
