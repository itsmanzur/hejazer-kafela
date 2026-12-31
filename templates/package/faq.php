<?php
/**
 * Package page: questions and answers.
 *
 * @var array<string, mixed> $package
 *
 * @package Pothik
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template variables are local to the function that includes this file.

declare(strict_types=1);

use Pothik\Front\Catalog;
use Pothik\I18n;

if (!defined('ABSPATH')) {
    exit;
}

$questions = Catalog::questions($package);
?>
<?php if ($questions !== []) : ?>
    <section class="pk-faq" id="questions">
        <h2><?php echo esc_html(I18n::t('Questions and answers')); ?></h2>
        <?php foreach ($questions as $question) : ?>
            <details>
                <summary><?php echo esc_html($question['question']); ?></summary>
                <p><?php echo nl2br(esc_html($question['answer'])); ?></p>
            </details>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
