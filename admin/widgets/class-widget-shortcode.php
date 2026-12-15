<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Shortcode extends NavCanvas_Widget_Base {

    protected $type = 'shortcode';
    protected $icon = 'dashicons-shortcode';

    public function get_name() {
        return __('Shortcode', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'shortcode'     => '',
            'fallback_text' => '',
        ];
    }

    public function render($settings, $styles) {
        if (trim($settings['shortcode']) === '') {
            return '';
        }

        $output = do_shortcode($settings['shortcode']);

        if (trim($output) === '') {
            return $settings['fallback_text'] !== '' ? '<div class="navcanvas-shortcode-fallback">' . esc_html($settings['fallback_text']) . '</div>' : '';
        }

        return '<div class="navcanvas-shortcode-output">' . $output . '</div>';
    }

    public function get_settings_schema() {
        return [
            'shortcode'     => ['type' => 'shortcode', 'label' => __('Shortcode', 'navcanvas'), 'placeholder' => '[your_shortcode]'],
            'fallback_text' => ['type' => 'text', 'label' => __('Fallback text', 'navcanvas'), 'help' => __('Shown when the shortcode returns nothing.', 'navcanvas')],
        ];
    }
}
