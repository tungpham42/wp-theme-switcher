<?php
defined('ABSPATH') || exit;

/**
 * The [theme_switcher] gallery and the floating button.
 */
final class WPTS_Frontend
{
    private $themes;

    public function __construct(WPTS_Themes $themes)
    {
        $this->themes = $themes;
    }

    public function register()
    {
        add_action('wp_enqueue_scripts', [$this, 'assets']);
        add_action('wp_footer', [$this, 'launcher'], 5);
        add_shortcode('theme_switcher', [$this, 'shortcode']);
    }

    public function assets()
    {
        wp_register_style('wpts', plugins_url('assets/switcher.css', WPTS_FILE), [], WPTS_VERSION);
        wp_register_script('wpts', plugins_url('assets/switcher.js', WPTS_FILE), [], WPTS_VERSION, true);

        $can_rename = current_user_can('manage_options');

        wp_localize_script('wpts', 'wptsData', [
            'ajaxUrl' => $can_rename ? admin_url('admin-ajax.php') : '',
            'nonce'   => $can_rename ? wp_create_nonce('wpts_rename_theme') : '',
            'i18n'    => [
                'saving' => __('Saving…', 'wp-theme-switcher'),
                'saved'  => __('Name saved', 'wp-theme-switcher'),
                'failed' => __('Could not save the name. Check your connection and try again.', 'wp-theme-switcher'),
                /* translators: %s: theme name */
                'use'    => __('Use the %s theme', 'wp-theme-switcher'),
                /* translators: %s: theme name */
                'rename' => __('Rename %s', 'wp-theme-switcher'),
            ],
        ]);

        // Load in the head when the floating button is on, to avoid a flash.
        if ($this->themes->launcher_enabled() && $this->themes->allowed()) {
            wp_enqueue_style('wpts');
            wp_enqueue_script('wpts');
        }
    }

    public function shortcode()
    {
        $themes = $this->themes->allowed();

        if (!$themes) {
            return '';
        }

        wp_enqueue_style('wpts');
        wp_enqueue_script('wpts');

        return '<div class="wpts wpts--inline">' . $this->gallery($themes) . '</div>';
    }

    public function launcher()
    {
        $themes = $this->themes->allowed();

        if (!$themes || !$this->themes->launcher_enabled()) {
            return;
        }
        ?>
        <div class="wpts wpts--launcher" hidden>
            <button type="button" class="wpts-fab" data-wpts-open aria-haspopup="dialog">
                <span class="wpts-fab__wheel" aria-hidden="true"></span>
                <span><?php esc_html_e('Themes', 'wp-theme-switcher'); ?></span>
            </button>
            <dialog class="wpts-drawer" aria-label="<?php esc_attr_e('Choose a theme', 'wp-theme-switcher'); ?>">
                <button type="button" class="wpts-drawer__close" data-wpts-close aria-label="<?php esc_attr_e('Close', 'wp-theme-switcher'); ?>">&times;</button>
                <?php echo $this->gallery($themes); // Escaped inside gallery(). ?>
            </dialog>
        </div>
        <?php
    }

    private function gallery(array $themes)
    {
        $selected   = $this->themes->selected();
        $current    = $selected ? $selected->get_stylesheet() : get_option('stylesheet');
        $can_rename = current_user_can('manage_options');

        ob_start();
        ?>
        <form class="wpts-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="wpts_switch_theme">
            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('wpts_switch_theme')); ?>">
            <?php wp_referer_field(); ?>

            <p class="wpts-title"><?php esc_html_e('Pick your look', 'wp-theme-switcher'); ?></p>
            <p class="wpts-hint"><?php esc_html_e('Your choice is remembered for 30 days.', 'wp-theme-switcher'); ?></p>

            <ul class="wpts-grid">
                <?php foreach ($themes as $stylesheet => $theme) :
                    $name   = $this->themes->display_name($stylesheet, $theme);
                    $shot   = $theme->get_screenshot();
                    $active = $stylesheet === $current;
                    ?>
                    <li class="wpts-card<?php echo $active ? ' is-active' : ''; ?>" data-theme="<?php echo esc_attr($stylesheet); ?>">
                        <button type="submit" class="wpts-card__pick" name="theme" value="<?php echo esc_attr($stylesheet); ?>"
                            aria-pressed="<?php echo $active ? 'true' : 'false'; ?>"
                            aria-label="<?php echo esc_attr(sprintf(__('Use the %s theme', 'wp-theme-switcher'), $name)); ?>">
                            <?php if ($shot) : ?>
                                <img src="<?php echo esc_url($shot); ?>" alt="" loading="lazy">
                            <?php else : ?>
                                <span class="wpts-card__blank" aria-hidden="true"></span>
                            <?php endif; ?>
                            <span class="wpts-card__badge" aria-hidden="true">
                                <?php echo $active ? esc_html__('✓ In use', 'wp-theme-switcher') : esc_html__('Try it', 'wp-theme-switcher'); ?>
                            </span>
                        </button>
                        <div class="wpts-card__bar">
                            <span class="wpts-card__name"><?php echo esc_html($name); ?></span>
                            <?php if ($can_rename) : ?>
                                <button type="button" class="wpts-card__edit" aria-label="<?php echo esc_attr(sprintf(__('Rename %s', 'wp-theme-switcher'), $name)); ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M4 16.5V20h3.5L18 9.5 14.5 6 4 16.5zM20.7 6.8a1 1 0 0 0 0-1.4l-2.1-2.1a1 1 0 0 0-1.4 0L15.5 5 19 8.5l1.7-1.7z"/></svg>
                                </button>
                            <?php endif; ?>
                        </div>
                        <?php if ($can_rename) : ?>
                            <div class="wpts-card__editor" hidden>
                                <input type="text" class="wpts-card__input" maxlength="<?php echo (int) WPTS_Themes::NAME_MAX; ?>"
                                    placeholder="<?php echo esc_attr($theme->get('Name')); ?>"
                                    aria-label="<?php esc_attr_e('Theme name (leave empty to restore the original)', 'wp-theme-switcher'); ?>">
                                <button type="button" class="wpts-btn wpts-btn--save"><?php esc_html_e('Save', 'wp-theme-switcher'); ?></button>
                                <button type="button" class="wpts-btn wpts-btn--cancel"><?php esc_html_e('Cancel', 'wp-theme-switcher'); ?></button>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="wpts-status" role="status"></p>
        </form>
        <?php
        return ob_get_clean();
    }
}
