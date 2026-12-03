<?php
defined('ABSPATH') || exit;

/**
 * Applies the visitor's theme and handles switch / rename requests.
 */
final class WPTS_Switcher
{
    const COOKIE_DAYS = 30;

    private $themes;

    public function __construct(WPTS_Themes $themes)
    {
        $this->themes = $themes;
    }

    public function register()
    {
        add_filter('pre_option_stylesheet', [$this, 'filter_stylesheet'], 1);
        add_filter('pre_option_template', [$this, 'filter_template'], 1);

        add_action('template_redirect', [$this, 'prevent_caching']);

        add_action('admin_post_wpts_switch_theme', [$this, 'switch_theme']);
        add_action('admin_post_nopriv_wpts_switch_theme', [$this, 'switch_theme']);

        // Logged-in only: there is deliberately no "nopriv" rename handler.
        add_action('wp_ajax_wpts_rename_theme', [$this, 'rename_theme']);
    }

    public function filter_stylesheet($value)
    {
        $theme = $this->themes->selected();

        return $theme ? $theme->get_stylesheet() : $value;
    }

    public function filter_template($value)
    {
        $theme = $this->themes->selected();

        return $theme ? $theme->get_template() : $value;
    }

    /** Keep page caches from serving one visitor's theme to another. */
    public function prevent_caching()
    {
        if (!$this->themes->selected()) {
            return;
        }

        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }

        nocache_headers();
    }

    public function switch_theme()
    {
        $nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';

        if (!wp_verify_nonce($nonce, 'wpts_switch_theme')) {
            wp_die(esc_html__('Invalid security token. Reload the page and try again.', 'wp-theme-switcher'), '', ['response' => 403, 'back_link' => true]);
        }

        $stylesheet = isset($_POST['theme']) ? sanitize_text_field(wp_unslash($_POST['theme'])) : '';

        if (!isset($this->themes->allowed()[$stylesheet])) {
            wp_die(esc_html__('This theme is not available.', 'wp-theme-switcher'), '', ['response' => 400, 'back_link' => true]);
        }

        setcookie(WPTS_Themes::COOKIE, $stylesheet, [
            'expires'  => time() + (self::COOKIE_DAYS * DAY_IN_SECONDS),
            'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
            'domain'   => defined('COOKIE_DOMAIN') && COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        wp_safe_redirect(wp_get_referer() ?: home_url('/'));
        exit;
    }

    public function rename_theme()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You are not allowed to rename themes.', 'wp-theme-switcher')], 403);
        }

        if (!check_ajax_referer('wpts_rename_theme', 'nonce', false)) {
            wp_send_json_error(['message' => __('Your session expired. Reload the page and try again.', 'wp-theme-switcher')], 403);
        }

        $stylesheet = isset($_POST['theme']) ? sanitize_text_field(wp_unslash($_POST['theme'])) : '';
        $allowed    = $this->themes->allowed();

        if (!isset($allowed[$stylesheet])) {
            wp_send_json_error(['message' => __('This theme is not available.', 'wp-theme-switcher')], 400);
        }

        $this->themes->rename($stylesheet, isset($_POST['name']) ? wp_unslash($_POST['name']) : '');

        wp_send_json_success(['name' => $this->themes->display_name($stylesheet, $allowed[$stylesheet])]);
    }
}
