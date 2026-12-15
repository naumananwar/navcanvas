<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Icon_List extends NavCanvas_Widget_Base {

    protected $type = 'icon_list';
    protected $icon = 'dashicons-editor-ul';
    protected $typography_target = '.navcanvas-icon-list-item';

    public function get_name() {
        return __('Icon List', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'items'              => [
                ['icon' => 'fas fa-check', 'text' => __('Free Shipping', 'navcanvas'), 'link' => ''],
                ['icon' => 'fas fa-star', 'text' => __('Quality Guaranteed', 'navcanvas'), 'link' => ''],
                ['icon' => 'fas fa-headset', 'text' => __('24/7 Support', 'navcanvas'), 'link' => ''],
            ],
            'layout'             => 'vertical',
            'icon_color'         => '#667eea',
            'icon_size'          => 16,
            'gap'                => 10,
            'icon_bg_type'       => 'none',
            'icon_bg_color'      => '',
            'icon_padding'       => '',
            'icon_border_radius' => '',
            'icon_border_style'  => '',
            'icon_border_width'  => '',
            'icon_border_color'  => '',
            'icon_hover_color'   => '',
            'icon_hover_bg'      => '',
            'hover_animation'    => '',
        ];
    }

    public function render($settings, $styles) {
        $bg_type = $settings['icon_bg_type'];
        $items   = '';

        foreach ($settings['items'] as $item) {
            $body = $this->icon_html($item['icon'], 'navcanvas-icon-list-icon');
            if ($item['text'] !== '') {
                $body .= '<span class="navcanvas-icon-list-text">' . esc_html($item['text']) . '</span>';
            }
            if ($body === '') {
                continue;
            }

            $items .= '<li>' . ($item['link'] !== ''
                ? '<a class="navcanvas-icon-list-item"' . $this->link_attributes($item['link']) . '>' . $body . '</a>'
                : '<span class="navcanvas-icon-list-item">' . $body . '</span>') . '</li>';
        }

        if ($items === '') {
            return '';
        }

        $class = 'navcanvas-icon-list navcanvas-icon-list-' . $settings['layout'] . ' navcanvas-icon-bg-' . $bg_type;
        if ($settings['hover_animation'] !== '') {
            $class .= ' navcanvas-hover-' . $settings['hover_animation'];
        }

        $style = $this->style([
            '--navcanvas-list-gap'         => $this->px($settings['gap']),
            '--navcanvas-icon-color'       => $settings['icon_color'],
            '--navcanvas-icon-size'        => $this->px($settings['icon_size']),
            '--navcanvas-icon-bg'          => $bg_type === 'solid' ? $settings['icon_bg_color'] : '',
            '--navcanvas-icon-padding'     => $this->px($settings['icon_padding']),
            '--navcanvas-icon-radius'      => $settings['icon_border_radius'],
            '--navcanvas-icon-border'      => $bg_type === 'border' ? $settings['icon_border_style'] : '',
            '--navcanvas-icon-border-w'    => $bg_type === 'border' ? $settings['icon_border_width'] : '',
            '--navcanvas-icon-border-c'    => $bg_type === 'border' ? $settings['icon_border_color'] : '',
            '--navcanvas-icon-hover-color' => $settings['icon_hover_color'],
            '--navcanvas-icon-hover-bg'    => $settings['icon_hover_bg'],
        ]);

        return '<ul class="' . esc_attr($class) . '"' . $style . '>' . $items . '</ul>';
    }

    public function get_settings_schema() {
        return [
            'items'  => ['type' => 'repeater', 'label' => __('Items', 'navcanvas'), 'title_field' => 'text', 'fields' => [
                'icon' => ['type' => 'icon', 'label' => __('Icon', 'navcanvas')],
                'text' => ['type' => 'text', 'label' => __('Text', 'navcanvas')],
                'link' => ['type' => 'url', 'label' => __('Link URL', 'navcanvas')],
            ]],
            'layout' => ['type' => 'select', 'label' => __('Layout', 'navcanvas'), 'options' => [
                'vertical' => __('Vertical', 'navcanvas'), 'horizontal' => __('Horizontal', 'navcanvas'),
            ]],
        ];
    }

    public function get_style_sections() {
        return [
            'icon_appearance' => ['label' => __('Icon', 'navcanvas'), 'fields' => [
                'icon_color' => ['type' => 'color', 'label' => __('Icon color', 'navcanvas')],
                'icon_size'  => ['type' => 'number', 'label' => __('Icon size (px)', 'navcanvas'), 'min' => 8, 'max' => 200],
                'gap'        => ['type' => 'number', 'label' => __('Gap between items (px)', 'navcanvas'), 'min' => 0, 'max' => 200],
            ]],
            'icon_background' => ['label' => __('Icon background', 'navcanvas'), 'fields' => [
                'icon_bg_type'       => ['type' => 'select', 'label' => __('Background type', 'navcanvas'), 'options' => [
                    'none' => __('None', 'navcanvas'), 'solid' => __('Solid background', 'navcanvas'), 'border' => __('Border only', 'navcanvas'),
                ]],
                'icon_bg_color'      => ['type' => 'color', 'label' => __('Background color', 'navcanvas'), 'show_if' => ['icon_bg_type', 'solid']],
                'icon_border_style'  => ['type' => 'select', 'label' => __('Border style', 'navcanvas'), 'show_if' => ['icon_bg_type', 'border'], 'options' => [
                    '' => __('Default', 'navcanvas'), 'solid' => __('Solid', 'navcanvas'), 'dashed' => __('Dashed', 'navcanvas'), 'dotted' => __('Dotted', 'navcanvas'),
                ]],
                'icon_border_width'  => ['type' => 'size', 'label' => __('Border width', 'navcanvas'), 'show_if' => ['icon_bg_type', 'border']],
                'icon_border_color'  => ['type' => 'color', 'label' => __('Border color', 'navcanvas'), 'show_if' => ['icon_bg_type', 'border']],
                'icon_padding'       => ['type' => 'number', 'label' => __('Icon padding (px)', 'navcanvas'), 'min' => 0, 'max' => 100],
                'icon_border_radius' => ['type' => 'box', 'label' => __('Corner radius', 'navcanvas')],
            ]],
            'icon_hover'      => ['label' => __('Hover effects', 'navcanvas'), 'fields' => [
                'icon_hover_color' => ['type' => 'color', 'label' => __('Icon color on hover', 'navcanvas')],
                'icon_hover_bg'    => ['type' => 'color', 'label' => __('Background on hover', 'navcanvas')],
                'hover_animation'  => ['type' => 'select', 'label' => __('Hover animation', 'navcanvas'), 'options' => [
                    '' => __('None', 'navcanvas'), 'bounce' => __('Bounce', 'navcanvas'), 'rotate' => __('Rotate', 'navcanvas'), 'scale' => __('Scale', 'navcanvas'),
                ]],
            ]],
        ];
    }
}
