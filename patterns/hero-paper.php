<?php
/**
 * Design: light banner beside an office card.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;
use Pothik\Front\PackagePage;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_solid = ['color' => ['background' => '#1b4336', 'text' => '#ffffff'], 'border' => ['radius' => '12px'], 'spacing' => ['padding' => ['top' => '14px', 'right' => '24px', 'bottom' => '14px', 'left' => '24px']]];

$pothik_left = M::heading(M::tr('Umrah for the whole family, with people you can call', 'পুরো পরিবারের উমরাহ, পাশে থাকবে চেনা মানুষ'), 1, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(32px, 4.4vw, 54px)', 'fontWeight' => '700', 'lineHeight' => '1.14']])
    . M::text(M::tr('We arrange the visa, flights, hotels and ziyarah, and stay reachable until you are home.', 'ভিসা, ফ্লাইট, হোটেল আর জিয়ারতের ব্যবস্থা আমরা করি, আর আপনি বাড়ি ফেরা পর্যন্ত পাশে থাকি।'), ['color' => ['text' => '#5e584e'], 'typography' => ['fontSize' => '19px', 'lineHeight' => '1.6']])
    . M::buttons([[M::tr('See the packages', 'প্যাকেজ দেখুন'), PackagePage::url(), $pothik_solid]]);
$pothik_card = M::group(
    M::heading(M::tr('Talk to the office', 'অফিসে কথা বলুন'), 2, ['color' => ['text' => '#ffffff'], 'typography' => ['fontSize' => '26px', 'fontWeight' => '700']])
    . M::text(M::tr('Tell us your dates, how many people are going and your budget. We will suggest a package.', 'কবে যেতে চান, কতজন যাবেন আর বাজেট কত, জানান। আমরা মানানসই প্যাকেজ বলে দেব।'), ['color' => ['text' => '#d5e3da'], 'typography' => ['fontSize' => '17px', 'lineHeight' => '1.6']])
    . M::dynamic('hejazer-kafela/office', ['show' => 'buttons', 'style' => ['color' => ['text' => '#ffffff']]])
    . M::dynamic('hejazer-kafela/office', ['show' => 'licence', 'style' => ['color' => ['text' => '#d5e3da']]]),
    ['color' => ['background' => '#1b4336'], 'border' => ['radius' => '24px'], 'spacing' => ['padding' => ['top' => '40px', 'right' => '36px', 'bottom' => '40px', 'left' => '36px'], 'blockGap' => '20px']]
);

return [
    'title' => M::tr('Light banner with office card', 'অফিসের কার্ডসহ হালকা ব্যানার'),
    'categories' => ['hejazer-kafela-hero'],
    'keywords' => ['hero', 'banner', 'ব্যানার'],
    'content' => M::band(M::columns([[$pothik_left, '58%'], [$pothik_card, '42%']], '56px', 'center'), ['background' => '#f7f3ec'], M::tr('Banner', 'ব্যানার')),
];
