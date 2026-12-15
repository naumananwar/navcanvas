<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Menu_List extends NavCanvas_Widget_Base {

    protected $type = 'menu_list';
    protected $icon = 'dashicons-menu';
    protected $typography_target = 'a';

    public function get_name() {
        return __('Menu List', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'menu'                => '',
            'depth'               => 0,
            'show_icons'          => false,
            'show_submenu_arrows' => true,
        ];
    }

    public function render($settings, $styles) {
        if (!$settings['menu']) {
            return $this->message(__('Select a menu to display.', 'navcanvas'));
        }

        $class = 'navcanvas-menu-list-widget';
        if ($settings['show_icons']) {
            $class .= ' navcanvas-menu-list-with-icons';
        }
        if ($settings['show_submenu_arrows']) {
            $class .= ' navcanvas-menu-list-arrows';
        }

        $output = wp_nav_menu([
            'menu'        => $settings['menu'],
            'depth'       => (int) $settings['depth'],
            'echo'        => false,
            'fallback_cb' => '__return_empty_string',
            'items_wrap'  => '<ul class="%2$s">%3$s</ul>',
            'menu_class'  => $class,
            'container'   => false,
        ]);

        return $output ?: $this->message(__('Menu not found or empty.', 'navcanvas'));
    }

    public function get_settings_schema() {
        return [
            'menu'                => ['type' => 'select', 'label' => __('Menu', 'navcanvas'), 'sanitize' => 'absint', 'options' => function () {
                return ['' => __('Select a menu', 'navcanvas')] + wp_list_pluck(wp_get_nav_menus(), 'name', 'term_id');
            }],
            'depth'               => ['type' => 'number', 'label' => __('Depth', 'navcanvas'), 'min' => 0, 'max' => 10, 'help' => __('0 shows every level.', 'navcanvas')],
            'show_icons'          => ['type' => 'checkbox', 'label' => __('Show bullet icons', 'navcanvas')],
            'show_submenu_arrows' => ['type' => 'checkbox', 'label' => __('Show submenu arrows', 'navcanvas')],
        ];
    }
}
