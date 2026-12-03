<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

delete_option('wpts_allowed_themes');
delete_option('wpts_theme_names');
delete_option('wpts_show_launcher');
