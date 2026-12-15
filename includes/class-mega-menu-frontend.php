<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Adds mega menus to every classic WordPress menu through the walker's own filters,
 * so the theme's walker, classes and link attributes stay intact.
 */
class NavCanvas_Mega_Menu_Frontend {

    private $panels = 0;

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_filter('nav_menu_css_class', [$this, 'item_classes'], 20, 4);
        add_filter('nav_menu_link_attributes', [$this, 'link_attributes'], 20, 4);
        add_filter('nav_menu_item_title', [$this, 'item_title'], 20, 4);
        add_filter('walker_nav_menu_start_el', [$this, 'append_panel'], 20, 4);
        add_shortcode('navcanvas_menu', [$this, 'menu_shortcode']);
    }

    /**
     * @return array|null The design to show for this item in this place.
     */
    private function design_for($item, $depth) {
        if ($depth > 0 || !isset($item->ID) || NavCanvas_Renderer::get_instance()->is_rendering()) {
            return null;
        }
        return NavCanvas_Design::get_active($item->ID);
    }

    /* ---------------------------------------------------------------- Assets */

    public function register_assets() {
        wp_register_style('navcanvas-font-awesome', NAVCANVAS_PLUGIN_URL . 'assets/vendor/fontawesome/css/all.min.css', [], '6.7.2');
        wp_register_style('navcanvas-frontend-mega', NAVCANVAS_PLUGIN_URL . 'assets/css/frontend-mega.css', [], NAVCANVAS_VERSION);
        wp_register_script('navcanvas-frontend-interaction', NAVCANVAS_PLUGIN_URL . 'assets/js/frontend-interaction.js', [], NAVCANVAS_VERSION, true);

        // Menus in theme locations are known up front, so their styles can go in the <head>.
        // Any other menu (widget, shortcode, page builder) enqueues the same assets when it is rendered.
        foreach (array_filter(get_nav_menu_locations()) as $menu_id) {
            foreach (wp_get_nav_menu_items($menu_id) ?: [] as $item) {
                if (!$item->menu_item_parent && ($design = NavCanvas_Design::get_active($item->ID))) {
                    $this->enqueue_assets($design, $item->ID);
                }
            }
        }
    }

    private function enqueue_assets(array $design, $item_id) {
        $handle = 'navcanvas-menu-' . $item_id;

        if (wp_style_is($handle, 'registered')) {
            return; // Same menu shown twice.
        }

        wp_enqueue_style('navcanvas-frontend-mega');
        wp_register_style($handle, false, ['navcanvas-frontend-mega'], NAVCANVAS_VERSION);
        wp_add_inline_style($handle, NavCanvas_Style_Generator::generate($design, 'navcanvas-mm-' . $item_id));
        wp_enqueue_style($handle);
        wp_enqueue_script('navcanvas-frontend-interaction');

        /** Return false if the theme already loads Font Awesome 6. */
        if (NavCanvas_Design::uses_icons($design) && apply_filters('navcanvas_load_font_awesome', true)) {
            wp_enqueue_style('navcanvas-font-awesome');
        }
    }

    /* ---------------------------------------------------------- Menu filters */

    public function item_classes($classes, $item, $args, $depth = 0) {
        if ($this->design_for($item, $depth)) {
            // The panel replaces the regular submenu; without this class themes do not add a second toggle.
            $classes   = array_diff((array) $classes, ['menu-item-has-children']);
            $classes[] = 'navcanvas-mega-item';
        }
        return $classes;
    }

    public function link_attributes($atts, $item, $args, $depth = 0) {
        if ($this->design_for($item, $depth)) {
            $atts['class'] = trim(($atts['class'] ?? '') . ' navcanvas-mega-trigger');
            // The toggle button next to the link carries the state.
            unset($atts['aria-haspopup'], $atts['aria-expanded']);
        }
        return $atts;
    }

    public function item_title($title, $item, $args, $depth = 0) {
        return $this->design_for($item, $depth) ? $title . '<span class="navcanvas-mega-caret" aria-hidden="true"></span>' : $title;
    }

    public function append_panel($output, $item, $depth, $args) {
        $design = $this->design_for($item, $depth);

        if (!$design) {
            return $output;
        }

        $html = NavCanvas_Renderer::get_instance()->render_mega_menu($design, 'navcanvas-mm-' . $item->ID);

        if ($html === '') {
            return $output;
        }

        $this->enqueue_assets($design, $item->ID);

        $g  = $design['global_settings'];
        $id = 'navcanvas-panel-' . $item->ID . '-' . (++$this->panels);

        /* translators: %s: menu item title */
        $label = sprintf(__('%s submenu', 'navcanvas'), wp_strip_all_tags($item->title));

        return $output
            . '<button type="button" class="navcanvas-mega-toggle" aria-expanded="false" aria-controls="' . esc_attr($id) . '" aria-label="' . esc_attr($label) . '"></button>'
            . '<div id="' . esc_attr($id) . '" class="navcanvas-mega-menu-container navcanvas-anim-' . esc_attr($g['animation']) . '"'
            . ' data-trigger="' . esc_attr($g['trigger']) . '" data-width-mode="' . esc_attr($g['width_mode']) . '"'
            . ' data-width="' . esc_attr($g['width']) . '" data-align="' . esc_attr($g['align']) . '"'
            . ' data-breakpoint="' . esc_attr($g['breakpoint']) . '">' . $html . '</div>';
    }

    /* ------------------------------------------------------------- Shortcode */

    /**
     * [navcanvas_menu menu="main" align="left|center|right" label="Main"]: a responsive menu bar for block themes and page builders.
     */
    public function menu_shortcode($atts) {
        $atts = shortcode_atts(['menu' => '', 'align' => 'left', 'label' => __('Menu', 'navcanvas')], $atts, 'navcanvas_menu');
        $menu = wp_get_nav_menu_object($atts['menu']);

        if (!$menu || NavCanvas_Renderer::get_instance()->is_rendering()) {
            return '';
        }

        wp_enqueue_style('navcanvas-frontend-mega');
        wp_enqueue_script('navcanvas-frontend-interaction');

        $id    = wp_unique_id('navcanvas-nav-');
        $align = NavCanvas_Sanitizer::one_of($atts['align'], ['left', 'center', 'right'], 'left');

        return '<nav class="navcanvas-nav navcanvas-nav-' . $align . '" aria-label="' . esc_attr($atts['label']) . '">'
            . '<button type="button" class="navcanvas-nav-toggle" aria-expanded="false" aria-controls="' . esc_attr($id) . '"><span class="navcanvas-nav-toggle-icon" aria-hidden="true"></span>' . esc_html($atts['label']) . '</button>'
            . wp_nav_menu([
                'menu'        => $menu,
                'menu_id'     => $id,
                'menu_class'  => 'navcanvas-nav-menu',
                'container'   => false,
                'echo'        => false,
                'fallback_cb' => '__return_empty_string',
            ]) . '</nav>';
    }
}
