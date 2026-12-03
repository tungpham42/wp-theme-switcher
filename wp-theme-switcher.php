<?php
/**
 * Plugin Name: WP Theme Switcher
 * Description: Let each visitor pick one of your installed themes (30-day cookie). Admins can rename themes right on the site.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Custom Development
 * License: GPL-2.0-or-later
 * Text Domain: wp-theme-switcher
 */

defined('ABSPATH') || exit;

define('WPTS_VERSION', '2.0.0');
define('WPTS_FILE', __FILE__);

require __DIR__ . '/includes/class-wpts-themes.php';
require __DIR__ . '/includes/class-wpts-switcher.php';
require __DIR__ . '/includes/class-wpts-frontend.php';
require __DIR__ . '/includes/class-wpts-admin.php';

$wpts_themes = new WPTS_Themes();

(new WPTS_Switcher($wpts_themes))->register();
(new WPTS_Frontend($wpts_themes))->register();
(new WPTS_Admin($wpts_themes))->register();
