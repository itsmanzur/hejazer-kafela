<?php
/**
 * Design: packages page.
 *
 * @package Pothik
 */

declare(strict_types=1);

use Pothik\Blocks\Markup as M;

if (!defined('ABSPATH')) {
    exit;
}

return [
    'title' => M::tr('Packages page', 'প্যাকেজের পেজ'),
    'categories' => ['hejazer-kafela-pages'],
    'blockTypes' => ['core/post-content'],
    'postTypes' => ['page'],
    'keywords' => ['packages', 'প্যাকেজ'],
    // This block shows all packages, and one package's details when a visitor opens its link.
    'content' => M::band(M::dynamic('hejazer-kafela/package'), ['background' => '#f7f3ec'], M::tr('Packages', 'প্যাকেজ'), '1200px', '56px'),
];
