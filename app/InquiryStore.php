<?php
/**
 * Public inquiries handling and store proxy.
 *
 * @package Pothik
 */

declare(strict_types=1);

namespace Pothik;

use Pothik\Admin\Settings;
use Pothik\Front\PackagePage;

if (!defined('ABSPATH')) {
    exit;
}

final class InquiryStore
{
    /**
     * Sample inquiry used during initial setup/demo.
     *
     * @return array<string, string>
     */
    public static function sample(): array
    {
        return [
            'id' => 'sample-1',
            'name' => 'মেহজাবিন চৌধুরী',
            'phone' => '01819-111111',
            'whatsapp' => '01819-111111',
            'city' => 'Dhaka',
            'share' => 'quad',
            'adults' => '2',
            'children' => '1',
            'infants' => '0',
            'trip' => 'group',
            'note' => 'March group. Two adults and one child.',
            'created' => '2026-10-24 10:15',
        ];
    }

    /**
     * Retrieve all inquiries via the repository.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return InquiryRepository::all();
    }

    /**
     * Generate a signed time-trap token for public inquiry forms.
     */
    public static function generate_time_trap(): string
    {
        $ts = time();
        $hash = wp_hash('pothik_time_trap_' . $ts);

        return $ts . '.' . $hash;
    }

    /**
     * Fresh nonce and time-trap for the public form, fetched by public.js so cached pages stay valid.
     */
    public static function ajax_fresh_nonce(): void
    {
        nocache_headers();
        wp_send_json_success([
            'nonce' => wp_create_nonce('pothik_inquiry'),
            'trap' => self::generate_time_trap(),
        ]);
    }

    /**
     * Handle public form submission from website visitors.
     */
    public static function handle_public(): void
    {
        // The nonce is fetched by public.js when the visitor starts typing, so cached pages keep working.
        // Nothing else in the request is read, and nothing is stored, until it has been verified.
        $nonce = isset($_POST['pothik_inquiry_nonce']) ? sanitize_text_field(wp_unslash((string) $_POST['pothik_inquiry_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'pothik_inquiry')) {
            self::redirect_back('nonce');
        }

        $post = [];
        foreach (['package_id', 'name', 'phone', 'whatsapp', 'city', 'share', 'trip', 'ref', 'pothik_trap', 'company_website'] as $field) {
            $post[$field] = isset($_POST[$field]) ? sanitize_text_field(wp_unslash((string) $_POST[$field])) : '';
        }
        foreach (['adults', 'children', 'infants'] as $field) {
            $post[$field] = isset($_POST[$field]) ? absint(wp_unslash($_POST[$field])) : 0;
        }
        $post['note'] = isset($_POST['note']) ? sanitize_textarea_field(wp_unslash((string) $_POST['note'])) : '';
        $package_id = sanitize_key($post['package_id']);

        // Honeypot check: reject silently if bot filled hidden field.
        if ($post['company_website'] !== '') {
            self::redirect('sent', [], $package_id);
        }

        // Time-trap: a token that is present but forged or submitted in under 3 s is dropped silently.
        $trap = $post['pothik_trap'];
        if ($trap !== '') {
            $parts = explode('.', $trap);
            $ts = count($parts) === 2 ? (int) $parts[0] : 0;
            if ($ts === 0 || !hash_equals(wp_hash('pothik_time_trap_' . $ts), (string) $parts[1])) {
                self::redirect('sent', [], $package_id);
            }
            $elapsed = time() - $ts;
            if ($elapsed > DAY_IN_SECONDS) {
                // A page cached for over a day: ask the visitor to send again instead of losing the inquiry.
                self::redirect('nonce', [], $package_id);
            }
            if ($elapsed < 3) {
                self::redirect('sent', [], $package_id);
            }
        }

        // Configurable rate limit using client IP.
        $ip = Request::ip();
        $settings = get_option('pothik_settings', []);
        $limit = (is_array($settings) && isset($settings['rate_limit']) && is_numeric($settings['rate_limit']))
            ? (int) $settings['rate_limit']
            : 5;
        if ($limit < 1) {
            $limit = 5;
        }

        $rate_key = 'pothik_inq_' . md5(Request::network($ip));
        $current_count = (int) get_transient($rate_key);
        if ($current_count >= $limit) {
            self::redirect_with_state('limit', $post, $package_id);
        }
        set_transient($rate_key, $current_count + 1, HOUR_IN_SECONDS);

        // Input validation.
        $name = isset($post['name']) ? sanitize_text_field((string) $post['name']) : '';
        $phone = isset($post['phone']) ? sanitize_text_field((string) $post['phone']) : '';
        if ($name === '' || $phone === '') {
            self::redirect_with_state('missing', $post, $package_id);
        }

        $share = I18n::canonical('share', isset($post['share']) ? sanitize_text_field((string) $post['share']) : '');
        $trip = I18n::canonical('trip', isset($post['trip']) ? sanitize_text_field((string) $post['trip']) : '');
        if (!isset(['quad' => 1, 'triple' => 1, 'double' => 1, 'single' => 1][$share])) {
            $share = 'quad';
        }
        if ($trip !== 'group' && $trip !== 'private') {
            $trip = 'group';
        }

        $package_title = '';
        if ($package_id !== '') {
            $found = PackageStore::find($package_id);
            if (is_array($found) && (($found['status'] ?? 'draft') === 'published' || Access::can('packages', 'view'))) {
                $package_title = mb_substr(I18n::field($found, 'title'), 0, 120);
            }
        }

        $inquiry_data = [
            'name' => mb_substr($name, 0, 80),
            'phone' => mb_substr($phone, 0, 40),
            'whatsapp' => mb_substr(isset($post['whatsapp']) ? sanitize_text_field((string) $post['whatsapp']) : '', 0, 40),
            'city' => mb_substr(isset($post['city']) ? sanitize_text_field((string) $post['city']) : '', 0, 40),
            'share' => $share,
            'adults' => min(30, max(1, absint($post['adults'] ?? 1))),
            'children' => min(20, absint($post['children'] ?? 0)),
            'infants' => min(10, absint($post['infants'] ?? 0)),
            'trip' => $trip,
            'note' => mb_substr(isset($post['note']) ? sanitize_textarea_field((string) $post['note']) : '', 0, 300),
            'package_id' => $package_id,
            'package_title' => $package_title,
            'status' => 'new',
            'replied' => 0,
            'ref' => Referral::sanitize(isset($post['ref']) ? (string) $post['ref'] : ''),
        ];

        $inquiry_id = InquiryRepository::insert($inquiry_data);
        if ($inquiry_id !== '') {
            $saved = InquiryRepository::find($inquiry_id);
            do_action('pothik_inquiry_created', $inquiry_id, is_array($saved) ? $saved : $inquiry_data);
        }

        // Send notification email to admin(s)
        self::send_notification_email($inquiry_data);

        // Save submitted inquiry data for WhatsApp CTA button on success redirect
        // Lower case, because read_state() reads it back with sanitize_key().
        $token = strtolower(wp_generate_password(20, false));
        set_transient('pothik_sent_' . $token, [
            'name' => $inquiry_data['name'],
            'package_title' => $package_title,
            'share' => $share,
            'adults' => $inquiry_data['adults'],
            'children' => $inquiry_data['children'],
            'infants' => $inquiry_data['infants'],
        ], 15 * MINUTE_IN_SECONDS);

        self::redirect('sent', ['ptk' => $token], $package_id);
    }

    public static function handle_delete(): void
    {
        if (!Access::can('inquiries', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_delete_inquiry');
        $id = isset($_POST['id']) ? sanitize_text_field(wp_unslash((string) $_POST['id'])) : '';
        if ($id !== '') {
            InquiryRepository::delete_by_id($id);
        }
        wp_safe_redirect(Admin\View::url('pothik-inquiries', ['updated' => 1]));
        exit;
    }

    public static function handle_reply(): void
    {
        if (!Access::can('inquiries', 'edit')) {
            wp_die(esc_html(I18n::t('You do not have permission to view this screen.')));
        }
        check_admin_referer('pothik_reply_inquiry');
        $id = isset($_POST['id']) ? sanitize_text_field(wp_unslash((string) $_POST['id'])) : '';
        if ($id !== '') {
            InquiryRepository::toggle_reply($id);
        }
        $back = isset($_POST['back']) ? sanitize_key(wp_unslash((string) $_POST['back'])) : '';
        if ($back !== 'pothik') {
            $back = 'pothik-inquiries';
        }
        wp_safe_redirect(admin_url('admin.php?page=' . $back . '&updated=1'));
        exit;
    }

    /**
     * Send email notification on new public inquiry.
     *
     * @param array<string, mixed> $row
     */
    private static function send_notification_email(array $row): void
    {
        try {
            $settings = Settings::get_all();
            $raw_emails = (string) ($settings['notification_emails'] ?? '');
            $recipients = array_filter(
                array_map('trim', explode(',', str_replace(["\r", "\n", ';'], ',', $raw_emails))),
                static fn (string $e): bool => (bool) is_email($e)
            );
            if ($recipients === []) {
                $admin_email = get_option('admin_email');
                if (is_string($admin_email) && is_email($admin_email)) {
                    $recipients = [$admin_email];
                }
            }
            if ($recipients === []) {
                return;
            }

            $name = (string) ($row['name'] ?? '');
            $share = (string) ($row['share'] ?? 'quad');
            $subject = sprintf('New Umrah inquiry — %s (%s)', $name, $share);

            $visitor_phone = (string) ($row['phone'] ?? '');
            $visitor_wa = (string) ($row['whatsapp'] ?? '');
            $target_wa = $visitor_wa !== '' ? $visitor_wa : $visitor_phone;
            $wa_link = '';
            if ($target_wa !== '') {
                $package_title = (string) ($row['package_title'] ?? '');
                $greeting = sprintf('Salam %s, office reply regarding your Umrah inquiry (%s).', $name, $package_title !== '' ? $package_title : 'Umrah');
                $wa_link = Format::whatsapp_href($target_wa, $greeting);
            }

            $site_name = wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES);
            $body_lines = [
                sprintf("New Umrah inquiry on %s:\n", $site_name),
                sprintf("Package:       %s", (string) ($row['package_title'] ?? 'General')),
                sprintf("Name:          %s", $name),
                sprintf("Phone:         %s", $visitor_phone),
                sprintf("WhatsApp:      %s", $visitor_wa),
                sprintf("City:          %s", (string) ($row['city'] ?? '')),
                sprintf("Room Share:    %s", $share),
                sprintf("Trip Type:     %s", (string) ($row['trip'] ?? 'group')),
                sprintf("Pilgrims:      %d Adult(s), %d Child(ren), %d Infant(s)", (int) ($row['adults'] ?? 1), (int) ($row['children'] ?? 0), (int) ($row['infants'] ?? 0)),
                sprintf("Note:          %s", (string) ($row['note'] ?? '')),
            ];
            if ($wa_link !== '') {
                $body_lines[] = "\nQuick WhatsApp reply link:";
                $body_lines[] = $wa_link;
            }
            $body_lines[] = "\nView in admin:";
            $body_lines[] = admin_url('admin.php?page=pothik-inquiries');

            $message = implode("\n", $body_lines);

            $headers = [];
            if (!empty($row['email']) && is_email((string) $row['email'])) {
                $headers[] = 'Reply-To: ' . sanitize_email((string) $row['email']);
            }

            $mail_args = [
                'to' => $recipients,
                'subject' => $subject,
                'message' => $message,
                'headers' => $headers,
                'inquiry' => $row,
            ];

            /**
             * Filter notification email arguments before sending.
             * Return false to prevent sending (e.g. if an add-on sends it).
             *
             * @param array<string, mixed>|false $mail_args
             */
            $mail_args = apply_filters('pothik_notify_email', $mail_args);

            if ($mail_args !== false && is_array($mail_args) && !empty($mail_args['to'])) {
                wp_mail(
                    $mail_args['to'],
                    (string) ($mail_args['subject'] ?? $subject),
                    (string) ($mail_args['message'] ?? $message),
                    $mail_args['headers'] ?? []
                );
            }
        } catch (\Throwable $e) {
            // Failure must never break the visitor flow.
        }
    }

    /**
     * Preserve submitted form values in a transient upon validation failure.
     *
     * @param array<string, mixed> $post
     */
    private static function redirect_with_state(string $result, array $post, string $package_id): void
    {
        // Lower case, because read_state() reads it back with sanitize_key().
        $token = strtolower(wp_generate_password(20, false));
        $saved = [
            'name' => isset($post['name']) ? sanitize_text_field((string) $post['name']) : '',
            'phone' => isset($post['phone']) ? sanitize_text_field((string) $post['phone']) : '',
            'whatsapp' => isset($post['whatsapp']) ? sanitize_text_field((string) $post['whatsapp']) : '',
            'city' => isset($post['city']) ? sanitize_text_field((string) $post['city']) : '',
            'share' => isset($post['share']) ? sanitize_text_field((string) $post['share']) : '',
            'trip' => isset($post['trip']) ? sanitize_text_field((string) $post['trip']) : '',
            'adults' => isset($post['adults']) ? (string) absint($post['adults']) : '1',
            'children' => isset($post['children']) ? (string) absint($post['children']) : '0',
            'infants' => isset($post['infants']) ? (string) absint($post['infants']) : '0',
            'note' => isset($post['note']) ? sanitize_textarea_field((string) $post['note']) : '',
        ];
        set_transient('pothik_form_' . $token, $saved, 10 * MINUTE_IN_SECONDS);

        self::redirect($result, ['ptk' => $token], $package_id);
    }

    /**
     * Send the visitor back to the page the form was on, without reading or keeping anything they typed.
     */
    private static function redirect_back(string $result): void
    {
        $url = wp_get_referer();
        if (!is_string($url) || $url === '') {
            $url = home_url('/');
        }
        $url = remove_query_arg(['pothik', 'ptk', 'ptn'], $url);
        wp_safe_redirect(add_query_arg(['pothik' => $result, 'ptn' => wp_create_nonce('pothik_state')], $url) . '#inquiry');
        exit;
    }

    /**
     * The form result ('sent', 'missing', 'limit', 'nonce') carried by the redirect, or '' when its nonce does not verify.
     */
    public static function result(): string
    {
        $proof = isset($_GET['ptn']) ? sanitize_text_field(wp_unslash((string) $_GET['ptn'])) : '';
        if (!wp_verify_nonce($proof, 'pothik_state')) {
            return '';
        }

        $result = isset($_GET['pothik']) ? sanitize_key(wp_unslash((string) $_GET['pothik'])) : '';

        return in_array($result, ['sent', 'missing', 'limit', 'nonce'], true) ? $result : '';
    }

    /**
     * The values saved by a redirect (the "sent" or the "try again" state), read once.
     * They are returned only for a token that comes with its own nonce, then deleted.
     *
     * @return array<string, mixed>
     */
    public static function read_state(string $prefix): array
    {
        static $seen = [];
        if (isset($seen[$prefix])) {
            return $seen[$prefix];
        }
        $seen[$prefix] = [];
        $proof = isset($_GET['ptn']) ? sanitize_text_field(wp_unslash((string) $_GET['ptn'])) : '';
        if (!wp_verify_nonce($proof, 'pothik_state')) {
            return [];
        }

        $token = isset($_GET['ptk']) ? sanitize_key(wp_unslash((string) $_GET['ptk'])) : '';
        if ($token === '') {
            return [];
        }
        $saved = get_transient($prefix . $token);
        delete_transient($prefix . $token);
        if (is_array($saved)) {
            $seen[$prefix] = $saved;
        }

        return $seen[$prefix];
    }

    /**
     * Safe redirect back to the package inquiry section.
     *
     * @param array<string, string> $extra_args
     */
    private static function redirect(string $result, array $extra_args = [], string $package_id = ''): void
    {
        // Without a published package page, the visitor goes back to the page the form was on.
        $url = PackagePage::is_open() ? PackagePage::url($package_id) : (string) wp_get_referer();
        if ($url === '') {
            $url = home_url('/');
        }
        $url = remove_query_arg(['pothik', 'ptk', 'ptn'], $url);
        $args = array_merge(['pothik' => $result, 'ptn' => wp_create_nonce('pothik_state')], $extra_args);
        wp_safe_redirect(add_query_arg($args, $url) . '#inquiry');
        exit;
    }
}
