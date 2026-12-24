<?php
/**
 * Design: call and WhatsApp band.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('Call or WhatsApp', 'ফোন বা WhatsApp'),
    'categories' => ['hejazer-kafela-contact'],
    'keywords' => ['contact', 'whatsapp', 'phone', 'যোগাযোগ', 'ফোন'],
    'content' => M::band(
        M::heading(M::tr('Not sure which package suits your family?', 'কোন প্যাকেজ আপনার পরিবারের জন্য ভালো, বুঝতে পারছেন না?'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(26px, 3.2vw, 38px)', 'fontWeight' => '700', 'lineHeight' => '1.25']], 'center')
        . M::text(M::tr('Tell the office your dates and budget. They will suggest one.', 'আপনার তারিখ আর বাজেট অফিসকে জানান। তাঁরা একটা বলে দেবেন।'), ['color' => ['text' => '#4a3a12'], 'typography' => ['fontSize' => '18px']], 'center')
        . M::dynamic('hejazer-kafela/office', ['show' => 'buttons', 'justify' => 'center']),
        ['background' => '#ecd9a8'],
        M::tr('Contact', 'যোগাযোগ'),
        '760px',
        '72px'
    ),
];
