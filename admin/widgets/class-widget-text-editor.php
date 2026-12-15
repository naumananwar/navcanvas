<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Text_Editor extends NavCanvas_Widget_Base {

    protected $type = 'text_editor';
    protected $icon = 'dashicons-editor-paragraph';
    protected $typography_target = '.navcanvas-mega-text, .navcanvas-mega-text p, .navcanvas-mega-text li';

    public function get_name() {
        return __('Text Editor', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'content'  => '<p>' . __('Enter your text here...', 'navcanvas') . '</p>',
            'drop_cap' => false,
        ];
    }

    public function render($settings, $styles) {
        if (trim($settings['content']) === '') {
            return '';
        }

        return '<div class="navcanvas-mega-text' . ($settings['drop_cap'] ? ' navcanvas-drop-cap' : '') . '">'
            . wpautop(wp_kses_post($settings['content'])) . '</div>';
    }

    public function get_settings_schema() {
        return [
            'content'  => ['type' => 'editor', 'label' => __('Content', 'navcanvas')],
            'drop_cap' => ['type' => 'checkbox', 'label' => __('Drop cap', 'navcanvas')],
        ];
    }
}
