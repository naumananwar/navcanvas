<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Search extends NavCanvas_Widget_Base {

    protected $type = 'search';
    protected $icon = 'dashicons-search';
    protected $typography_target = '.navcanvas-search-input, .navcanvas-search-button';

    public function get_name() {
        return __('Search', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'placeholder'  => __('Search…', 'navcanvas'),
            'button_text'  => __('Search', 'navcanvas'),
            'post_type'    => '',
            'button_bg'    => '#667eea',
            'button_color' => '#ffffff',
        ];
    }

    public function render($settings, $styles) {
        $id   = wp_unique_id('navcanvas-search-');
        $type = $settings['post_type'];

        return '<form role="search" method="get" class="navcanvas-search-form" action="' . esc_url(home_url('/')) . '"'
            . $this->style(['--navcanvas-btn-bg' => $settings['button_bg'], '--navcanvas-btn-color' => $settings['button_color']]) . '>'
            . '<label class="navcanvas-sr-only" for="' . esc_attr($id) . '">' . esc_html(__('Search for:', 'navcanvas')) . '</label>'
            . '<input type="search" name="s" id="' . esc_attr($id) . '" class="navcanvas-search-input" placeholder="' . esc_attr($settings['placeholder']) . '">'
            . ($type !== '' && is_post_type_viewable($type) ? '<input type="hidden" name="post_type" value="' . esc_attr($type) . '">' : '')
            . '<button type="submit" class="navcanvas-search-button">' . esc_html($settings['button_text'] !== '' ? $settings['button_text'] : __('Search', 'navcanvas')) . '</button>'
            . '</form>';
    }

    public function get_settings_schema() {
        return [
            'placeholder' => ['type' => 'text', 'label' => __('Placeholder', 'navcanvas')],
            'button_text' => ['type' => 'text', 'label' => __('Button text', 'navcanvas')],
            'post_type'   => ['type' => 'select', 'label' => __('Search in', 'navcanvas'), 'sanitize' => 'sanitize_key', 'options' => function () {
                return ['' => __('Everything', 'navcanvas')] + array_map(function ($type) {
                    return $type->labels->name;
                }, get_post_types(['public' => true, 'exclude_from_search' => false], 'objects'));
            }],
        ];
    }

    public function get_style_sections() {
        return [
            'button' => ['label' => __('Button', 'navcanvas'), 'fields' => [
                'button_bg'    => ['type' => 'color', 'label' => __('Background', 'navcanvas')],
                'button_color' => ['type' => 'color', 'label' => __('Text color', 'navcanvas')],
            ]],
        ];
    }
}
