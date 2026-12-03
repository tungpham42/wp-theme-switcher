<?php
defined('ABSPATH') || exit;

/**
 * Settings → Theme Switcher.
 */
final class WPTS_Admin
{
    const GROUP = 'wpts_settings_group';

    private $themes;

    public function __construct(WPTS_Themes $themes)
    {
        $this->themes = $themes;
    }

    public function register()
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_init', [$this, 'settings']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function menu()
    {
        add_options_page('WP Theme Switcher', 'Theme Switcher', 'manage_options', 'wp-theme-switcher', [$this, 'page']);
    }

    public function assets($hook)
    {
        if ($hook === 'settings_page_wp-theme-switcher') {
            wp_enqueue_style('wpts-admin', plugins_url('assets/admin.css', WPTS_FILE), [], WPTS_VERSION);
        }
    }

    public function settings()
    {
        register_setting(self::GROUP, WPTS_Themes::OPTION_ALLOWED, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_allowed'],
            'default'           => [],
        ]);
        register_setting(self::GROUP, WPTS_Themes::OPTION_NAMES, [
            'type'              => 'array',
            'sanitize_callback' => [$this, 'sanitize_names'],
        ]);
        register_setting(self::GROUP, WPTS_Themes::OPTION_LAUNCHER, [
            'type'              => 'string',
            'sanitize_callback' => [$this, 'sanitize_launcher'],
        ]);
    }

    public function sanitize_allowed($input)
    {
        $valid = [];

        foreach ((array) $input as $stylesheet) {
            $stylesheet = sanitize_text_field($stylesheet);

            if ($stylesheet !== '' && wp_get_theme($stylesheet)->exists()) {
                $valid[] = $stylesheet;
            }
        }

        return array_values(array_unique($valid));
    }

    public function sanitize_names($input)
    {
        $valid = [];

        foreach ((array) $input as $stylesheet => $name) {
            $theme = wp_get_theme($stylesheet);
            $name  = $this->themes->clean_name($name);

            if ($name !== '' && $theme->exists() && $name !== $theme->get('Name')) {
                $valid[$stylesheet] = $name;
            }
        }

        return $valid;
    }

    public function sanitize_launcher($input)
    {
        return $input === '1' ? '1' : '0';
    }

    public function page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $allowed = (array) get_option(WPTS_Themes::OPTION_ALLOWED, []);
        $names   = (array) get_option(WPTS_Themes::OPTION_NAMES, []);
        $default = get_option('stylesheet');
        ?>
        <div class="wrap wpts-admin">
            <hr class="wp-header-end">
            <div class="wpts-hero">
                <h1>Theme Switcher</h1>
                <p>Turn on the themes visitors can choose, and give each one a friendly name.</p>
            </div>

            <form method="post" action="options.php">
                <?php settings_fields(self::GROUP); ?>

                <ul class="wpts-themes">
                    <?php foreach (wp_get_themes() as $stylesheet => $theme) :
                        if ($theme->errors()) {
                            continue;
                        }
                        $shot = $theme->get_screenshot();
                        ?>
                        <li>
                            <?php if ($shot) : ?>
                                <img src="<?php echo esc_url($shot); ?>" alt="">
                            <?php else : ?>
                                <span class="wpts-blank"></span>
                            <?php endif; ?>
                            <div class="wpts-body">
                                <label class="wpts-toggle">
                                    <input type="checkbox" name="<?php echo esc_attr(WPTS_Themes::OPTION_ALLOWED); ?>[]"
                                        value="<?php echo esc_attr($stylesheet); ?>" <?php checked(in_array($stylesheet, $allowed, true)); ?>>
                                    <strong><?php echo esc_html($theme->get('Name')); ?></strong>
                                    <?php if ($stylesheet === $default) : ?><em>Site default</em><?php endif; ?>
                                </label>
                                <label class="wpts-name">
                                    Name visitors see
                                    <input type="text" maxlength="<?php echo (int) WPTS_Themes::NAME_MAX; ?>"
                                        name="<?php echo esc_attr(WPTS_Themes::OPTION_NAMES . '[' . $stylesheet . ']'); ?>"
                                        value="<?php echo esc_attr($names[$stylesheet] ?? ''); ?>"
                                        placeholder="<?php echo esc_attr($theme->get('Name')); ?>">
                                </label>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <p class="wpts-option">
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr(WPTS_Themes::OPTION_LAUNCHER); ?>" value="1" <?php checked($this->themes->launcher_enabled()); ?>>
                        Show a floating “Themes” button on every page
                    </label>
                </p>
                <p>You can also place the gallery inside any page or post with <code>[theme_switcher]</code>.</p>

                <?php submit_button('Save changes'); ?>
            </form>
        </div>
        <?php
    }
}
