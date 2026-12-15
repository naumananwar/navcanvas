<?php
/**
 * Plugin Name:       NavCanvas – Visual Mega Menu Builder
 * Description:       Build mega menus by drag and drop, right on the Menus screen. Includes six ready-made samples, live preview and full mobile support.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nauman Anwar
 * Author URI:        https://profiles.wordpress.org/naumananwar/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       navcanvas
 */

if (!defined('ABSPATH')) {
    exit;
}

define('NAVCANVAS_VERSION', '1.0.0');
define('NAVCANVAS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('NAVCANVAS_PLUGIN_URL', plugin_dir_url(__FILE__));

spl_autoload_register(function ($class) {
    if (strncmp('NavCanvas_', $class, 10) !== 0) {
        return;
    }

    $file_name = 'class-' . strtolower(str_replace('_', '-', substr($class, 10))) . '.php';

    foreach (['core/', 'admin/widgets/', 'includes/'] as $dir) {
        $file = NAVCANVAS_PLUGIN_DIR . $dir . $file_name;
        if (is_readable($file)) {
            require_once $file;
            return;
        }
    }
});

final class NavCanvas_Visual_Mega_Menu {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('after_setup_theme', [$this, 'init_components'], 999);
    }

    public function init_components() {
        // Block themes hide Appearance > Menus, which is where the builder lives.
        if (!current_theme_supports('menus')) {
            add_theme_support('menus');
        }

        $this->register_widgets();

        if (is_admin()) {
            new NavCanvas_Mega_Menu_Core();
            new NavCanvas_Mega_Menu_Admin();
        } else {
            new NavCanvas_Mega_Menu_Frontend();
        }
    }

    private function register_widgets() {
        $renderer = NavCanvas_Renderer::get_instance();

        $classes = [
            'NavCanvas_Widget_Heading',
            'NavCanvas_Widget_Text_Editor',
            'NavCanvas_Widget_Link_List',
            'NavCanvas_Widget_Image',
            'NavCanvas_Widget_Button',
            'NavCanvas_Widget_Icon_List',
            'NavCanvas_Widget_Menu_List',
            'NavCanvas_Widget_Posts',
            'NavCanvas_Widget_Recent_Posts',
            'NavCanvas_Widget_Categories',
            'NavCanvas_Widget_Search',
            'NavCanvas_Widget_Social_Icons',
            'NavCanvas_Widget_Divider',
            'NavCanvas_Widget_Shortcode',
            'NavCanvas_Widget_Custom_HTML',
        ];

        foreach ($classes as $class) {
            $renderer->register_widget(new $class());
        }

        /**
         * Register additional builder widgets.
         *
         * @param NavCanvas_Renderer $renderer Call $renderer->register_widget() with a NavCanvas_Widget_Base instance.
         */
        do_action('navcanvas_register_widgets', $renderer);
    }
}

register_activation_hook(__FILE__, ['NavCanvas_Design', 'import_legacy']);

NavCanvas_Visual_Mega_Menu::get_instance();
