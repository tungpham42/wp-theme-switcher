<?php
defined('ABSPATH') || exit;

/**
 * Theme data: which themes are allowed, what they are called, and which one
 * the current visitor picked.
 */
final class WPTS_Themes
{
    const COOKIE          = 'wp_theme_switcher';     // Same as 1.x.
    const OPTION_ALLOWED  = 'wpts_allowed_themes';   // Same as 1.x.
    const OPTION_NAMES    = 'wpts_theme_names';
    const OPTION_LAUNCHER = 'wpts_show_launcher';
    const NAME_MAX        = 60;

    /** Guards against recursion while WordPress is still resolving the theme. */
    private $resolving = false;

    /** @return WP_Theme[] Allowed, working themes keyed by stylesheet. */
    public function allowed()
    {
        $themes = [];

        foreach ((array) get_option(self::OPTION_ALLOWED, []) as $stylesheet) {
            if (!is_string($stylesheet) || $stylesheet === '') {
                continue;
            }

            $theme = wp_get_theme($stylesheet);

            if ($theme->exists() && !$theme->errors()) {
                $themes[$stylesheet] = $theme;
            }
        }

        return $themes;
    }

    /** The visitor's chosen theme, or null to use the site default. */
    public function selected()
    {
        // wp_get_theme() can read the "stylesheet" option itself when a site has
        // several theme directories, which would call back into this method.
        if ($this->resolving || is_admin() || empty($_COOKIE[self::COOKIE]) || !is_string($_COOKIE[self::COOKIE])) {
            return null;
        }

        $this->resolving = true;
        $stylesheet      = sanitize_text_field(wp_unslash($_COOKIE[self::COOKIE]));
        $allowed         = $this->allowed();
        $this->resolving = false;

        return $allowed[$stylesheet] ?? null;
    }

    /** Custom display name if one is set, otherwise the theme's own name. */
    public function display_name($stylesheet, WP_Theme $theme)
    {
        $names = (array) get_option(self::OPTION_NAMES, []);

        return !empty($names[$stylesheet]) ? $names[$stylesheet] : $theme->get('Name');
    }

    public function clean_name($name)
    {
        if (!is_string($name)) {
            return '';
        }

        $name = sanitize_text_field($name);

        return function_exists('mb_substr')
            ? mb_substr($name, 0, self::NAME_MAX)
            : substr($name, 0, self::NAME_MAX);
    }

    /** Save one custom name. An empty name restores the original. */
    public function rename($stylesheet, $name)
    {
        $names = (array) get_option(self::OPTION_NAMES, []);
        $name  = $this->clean_name($name);

        if ($name === '' || $name === wp_get_theme($stylesheet)->get('Name')) {
            unset($names[$stylesheet]);
        } else {
            $names[$stylesheet] = $name;
        }

        update_option(self::OPTION_NAMES, $names);
    }

    public function launcher_enabled()
    {
        return get_option(self::OPTION_LAUNCHER, '1') === '1';
    }
}
