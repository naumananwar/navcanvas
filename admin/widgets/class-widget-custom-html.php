<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Custom_HTML extends NavCanvas_Widget_Base {

    protected $type = 'custom_html';
    protected $icon = 'dashicons-editor-code';

    public function get_name() {
        return __('Custom HTML', 'navcanvas');
    }

    public function get_defaults() {
        return ['html' => ''];
    }

    public function render($settings, $styles) {
        return trim($settings['html']) === '' ? '' : '<div class="navcanvas-custom-html">' . wp_kses_post($settings['html']) . '</div>';
    }

    public function get_settings_schema() {
        return [
            'html' => ['type' => 'code', 'label' => __('HTML', 'navcanvas'), 'help' => __('The same HTML as in posts is allowed. Scripts and iframes are removed; use a Shortcode widget for those.', 'navcanvas')],
        ];
    }
}
