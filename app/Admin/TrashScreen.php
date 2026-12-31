<?php
/**
 * The trash of one list: packages, inquiries or receipts.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik\Admin;

use Pothik\Access;
use Pothik\Format;
use Pothik\I18n;
use Pothik\InquiryRepository;
use Pothik\Trash;

if (!defined('ABSPATH')) {
    exit;
}

final class TrashScreen
{
    private const LABELS = [
        'package' => 'Deleted packages',
        'inquiry' => 'Deleted inquiries',
        'receipt' => 'Deleted receipts',
    ];

    public static function wanted(): bool
    {
        return View::arg('view') === 'trash';
    }

    /**
     * Link to the trash, shown only while there is something in it.
     */
    public static function link(string $kind): string
    {
        $count = Trash::count($kind);
        if ($count === 0) {
            return '';
        }

        return '<a class="btn pk-btn btn-ghost pk-btn-ghost btn-sm" href="' . esc_url(View::url(Trash::KINDS[$kind]['page'], ['view' => 'trash'])) . '">'
            . esc_html(I18n::t('Trash')) . ' <b>' . esc_html((string) $count) . '</b></a>';
    }

    public static function render(string $kind): void
    {
        $total = Trash::count($kind);
        $pages = max(1, (int) ceil($total / Trash::PER_PAGE));
        $page = min($pages, max(1, absint(View::arg('paged'))));
        $can_edit = Access::can(Trash::KINDS[$kind]['area'], 'edit');
        $page_slug = Trash::KINDS[$kind]['page'];

        Chrome::open(self::LABELS[$kind], sprintf(I18n::t('Kept for %d days, then deleted for good.'), Trash::DAYS));
        Chrome::saved();

        echo '<section class="screen" data-screen="trash">';
        echo '<div class="toolbar pk-toolbar"><a class="btn pk-btn btn-ghost pk-btn-ghost btn-sm" href="' . esc_url(admin_url('admin.php?page=' . $page_slug)) . '">' . esc_html(I18n::t('Back to the list')) . '</a><span class="spacer"></span>';
        if ($can_edit && $total > 0) {
            self::form($kind, 'empty', 0, 'Empty trash', 'Delete everything in the trash for good?');
        }
        echo '</div>';

        echo '<div class="card pk-card">';
        if ($total === 0) {
            echo '<div class="empty pk-empty"><b>' . esc_html(I18n::t('The trash is empty.')) . '</b></div>';
        } else {
            echo '<div class="tbl-wrap pk-tbl-wrap"><table class="tbl pk-tbl"><thead><tr>';
            echo '<th>' . esc_html(I18n::t('Name')) . '</th><th>' . esc_html(I18n::t('Details')) . '</th><th>' . esc_html(I18n::t('Deleted')) . '</th><th></th>';
            echo '</tr></thead><tbody>';
            foreach (Trash::items($kind, $page) as $item) {
                echo '<tr><td><b>' . esc_html($item['title'] !== '' ? $item['title'] : I18n::t('Untitled package')) . '</b></td>';
                echo '<td>' . esc_html(self::detail($kind, $item['row'])) . '</td>';
                echo '<td>' . esc_html(InquiryRepository::format_local_datetime($item['deleted_gmt'])) . '</td>';
                echo '<td class="nowrap-cell">';
                if ($can_edit) {
                    self::form($kind, 'restore', $item['id'], 'Restore');
                    echo ' ';
                    self::form($kind, 'purge', $item['id'], 'Delete for good', 'Delete this for good? It cannot be brought back.');
                }
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        if ($pages > 1) {
            echo '<div class="pager pk-pager"><div class="pager-nav pk-pager-nav">';
            for ($i = 1; $i <= $pages; $i++) {
                echo '<a class="btn pk-btn btn-sm ' . ($i === $page ? 'btn-primary pk-btn-primary' : 'btn-ghost pk-btn-ghost') . '" href="' . esc_url(View::url($page_slug, ['view' => 'trash', 'paged' => $i])) . '">' . esc_html((string) $i) . '</a> ';
            }
            echo '</div></div>';
        }
        echo '</div></section>';

        Chrome::close();
    }

    private static function form(string $kind, string $op, int $id, string $label, string $confirm = ''): void
    {
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="inline-form"' . ($confirm !== '' ? ' data-pk-confirm="' . esc_attr(I18n::t($confirm)) . '"' : '') . '>';
        wp_nonce_field('pothik_trash');
        echo '<input type="hidden" name="action" value="pothik_trash">';
        echo '<input type="hidden" name="kind" value="' . esc_attr($kind) . '">';
        echo '<input type="hidden" name="op" value="' . esc_attr($op) . '">';
        echo '<input type="hidden" name="trash_id" value="' . esc_attr((string) $id) . '">';
        echo '<button type="submit" class="btn pk-btn btn-ghost pk-btn-ghost btn-sm">' . esc_html(I18n::t($label)) . '</button>';
        echo '</form>';
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function detail(string $kind, array $row): string
    {
        $parts = match ($kind) {
            'package' => [I18n::field($row, 'makkah_hotel'), I18n::field($row, 'madinah_hotel')],
            'inquiry' => [(string) ($row['phone'] ?? ''), (string) ($row['package_title'] ?? '')],
            'receipt' => [Format::money((int) ($row['amount'] ?? 0)), (string) ($row['trx'] ?? '')],
            default => [],
        };

        return implode(' · ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }
}
