<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Heading extends NavCanvas_Widget_Base {

    protected $type = 'heading';
    protected $icon = 'dashicons-heading';
    protected $typography_target = '.navcanvas-mega-heading';

    public function get_name() {
        return __('Heading', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'title'           => __('New Heading', 'navcanvas'),
            'tag'             => 'h3',
            'link'            => ['url' => '', 'target' => '_self', 'nofollow' => false],
            'gradient_text'   => false,
            'hover_animation' => '',
        ];
    }

    public function render($settings, $styles) {
        if ($settings['title'] === '') {
            return '';
        }

        $class = 'navcanvas-mega-heading';
        if ($settings['gradient_text']) {
            $class .= ' navcanvas-gradient-text';
        }
        if ($settings['hover_animation'] !== '') {
            $class .= ' navcanvas-hover-' . $settings['hover_animation'];
        }

        $content = esc_html($settings['title']);
        if ($settings['link']['url'] !== '') {
            $content = '<a' . $this->link_attributes($settings['link']) . '>' . $content . '</a>';
        }

        $tag = tag_escape($settings['tag']);

        return '<' . $tag . ' class="' . esc_attr($class) . '">' . $content . '</' . $tag . '>';
    }

    public function get_settings_schema() {
        return [
            'title'           => ['type' => 'text', 'label' => __('Heading text', 'navcanvas')],
            'tag'             => ['type' => 'select', 'label' => __('HTML tag', 'navcanvas'), 'options' => [
                'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6',
                'p'  => 'P', 'div' => 'DIV', 'span' => 'SPAN',
            ]],
            'link'            => ['type' => 'link', 'label' => __('Link', 'navcanvas')],
            'gradient_text'   => ['type' => 'checkbox', 'label' => __('Gradient text', 'navcanvas')],
            'hover_animation' => ['type' => 'select', 'label' => __('Hover animation', 'navcanvas'), 'options' => [
                '' => __('None', 'navcanvas'), 'underline' => __('Underline', 'navcanvas'), 'reveal' => __('Reveal', 'navcanvas'), 'glow' => __('Glow', 'navcanvas'),
            ]],
        ];
    }
}
