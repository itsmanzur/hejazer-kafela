<?php
/**
 * Design: contact page.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_content = '';
foreach (['contact-details', 'questions', 'contact-band'] as $pothik_section) {
    $pothik_file = __DIR__ . '/' . $pothik_section . '.php';
    $pothik_content .= (string) (include $pothik_file)['content'];
}

return [
    'title' => M::tr('Contact page', 'যোগাযোগের পেজ'),
    'categories' => ['hejazer-kafela-pages'],
    'blockTypes' => ['core/post-content'],
    'postTypes' => ['page'],
    'keywords' => ['contact', 'যোগাযোগ'],
    'content' => $pothik_content,
];
