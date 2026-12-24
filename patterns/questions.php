<?php
/**
 * Design: common questions.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_line = ['border' => ['top' => ['style' => 'none', 'width' => '0px'], 'bottom' => ['color' => '#e3dacb', 'style' => 'solid', 'width' => '1px']], 'color' => ['text' => '#1c1916'], 'spacing' => ['padding' => ['top' => '18px', 'bottom' => '18px']], 'typography' => ['fontSize' => '18px']];

return [
    'title' => M::tr('Common questions', 'সাধারণ প্রশ্ন'),
    'categories' => ['hejazer-kafela-content'],
    'keywords' => ['faq', 'questions', 'প্রশ্ন'],
    'content' => M::band(
        M::heading(M::tr('Questions people ask us', 'যে প্রশ্নগুলো বেশি আসে'), 2, ['color' => ['text' => '#1c1916'], 'typography' => ['fontSize' => 'clamp(28px, 3.4vw, 40px)', 'fontWeight' => '700', 'lineHeight' => '1.2']])
        . M::question(M::tr('What papers do I need for Umrah?', 'উমরাহর জন্য কী কী কাগজ লাগে?'), M::tr('Write your own list here: passport validity, photos and anything else your office asks for.', 'এখানে আপনার অফিসের তালিকা লিখুন: পাসপোর্টের মেয়াদ, ছবি আর যা যা লাগে।'), $pothik_line)
        . M::question(M::tr('Is the hotel fixed when I book?', 'বুকিংয়ের সময়ই কি হোটেল ঠিক হয়ে যায়?'), M::tr('Write how your office confirms hotels, and what happens if one changes.', 'হোটেল কীভাবে নিশ্চিত করেন আর বদলালে কী হয়, তা লিখুন।'), $pothik_line)
        . M::question(M::tr('Can I pay in instalments?', 'কিস্তিতে টাকা দেওয়া যাবে?'), M::tr('Write your deposit and the dates for the rest.', 'অগ্রিম কত আর বাকি টাকা কবে দিতে হবে, লিখুন।'), $pothik_line)
        . M::question(M::tr('What if I have to cancel?', 'যেতে না পারলে কী হবে?'), M::tr('Write your cancellation and refund rules in plain words.', 'বাতিল আর টাকা ফেরতের নিয়ম সহজ ভাষায় লিখুন।'), $pothik_line),
        ['background' => '#fffdf8'],
        M::tr('Questions', 'প্রশ্ন'),
        '780px'
    ),
];
