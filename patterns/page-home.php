<?php
/**
 * Design: home page made of the sections.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

$pothik_content = '';
foreach (['hero-night', 'packages-three', 'services', 'booking-steps', 'questions', 'contact-band'] as $pothik_section) {
    $pothik_file = __DIR__ . '/' . $pothik_section . '.php';
    $pothik_content .= (string) (include $pothik_file)['content'];
}

return [
    'title' => M::tr('Home page', 'হোম পেজ'),
    'categories' => ['hejazer-kafela-pages'],
    'blockTypes' => ['core/post-content'],
    'postTypes' => ['page'],
    'keywords' => ['home', 'landing', 'হোম'],
    'content' => $pothik_content,
];
