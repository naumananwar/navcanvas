<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Button extends NavCanvas_Widget_Base {

    protected $type = 'button';
    protected $icon = 'dashicons-button';
    protected $typography_target = '.navcanvas-mega-button';

    public function get_name() {
        return __('Button', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'text'             => __('Click Here', 'navcanvas'),
            'link'             => ['url' => '', 'target' => '_self', 'nofollow' => false],
            'icon'             => '',
            'icon_position'    => 'left',
            'background_color' => '#667eea',
            'background_hover' => '#764ba2',
            'color'            => '#ffffff',
            'hover_color'      => '#ffffff',
            'font_size'        => 16,
            'font_weight'      => '600',
            'padding'          => '12px 24px',
            'border_radius'    => '8px',
            'width'            => '',
            'full_width'       => false,
            'hover_animation'  => '',
        ];
    }

    public function render($settings, $styles) {
        if ($settings['text'] === '' && $settings['icon'] === '') {
            return '';
        }

        $class = 'navcanvas-mega-button';
        if ($settings['full_width']) {
            $class .= ' navcanvas-mega-button-full';
        }
        if ($settings['hover_animation'] !== '') {
            $class .= ' navcanvas-hover-' . $settings['hover_animation'];
        }

        // Custom properties, so that the Typography group and :hover can still override them.
        $style = $this->style([
            '--navcanvas-btn-bg'          => $settings['background_color'],
            '--navcanvas-btn-color'       => $settings['color'],
            '--navcanvas-btn-hover-bg'    => $settings['background_hover'] ?: $settings['background_color'],
            '--navcanvas-btn-hover-color' => $settings['hover_color'] ?: $settings['color'],
            '--navcanvas-btn-size'        => $this->px($settings['font_size']),
            '--navcanvas-btn-weight'      => $settings['font_weight'],
            'border-radius'          => $settings['border_radius'],
            'padding'                => $settings['padding'],
            'width'                  => $settings['full_width'] ? '' : $settings['width'],
        ]);

        $icon  = $this->icon_html($settings['icon'], 'navcanvas-button-icon');
        $label = $settings['text'] !== '' ? '<span>' . esc_html($settings['text']) . '</span>' : '';
        $body  = $settings['icon_position'] === 'right' ? $label . $icon : $icon . $label;

        // A button without a link has nothing to do, so it is not exposed as a control.
        if ($settings['link']['url'] === '') {
            return '<span class="' . esc_attr($class) . '"' . $style . '>' . $body . '</span>';
        }

        return '<a class="' . esc_attr($class) . '"' . $this->link_attributes($settings['link']) . $style . '>' . $body . '</a>';
    }

    public function get_settings_schema() {
        return [
            'text'          => ['type' => 'text', 'label' => __('Button text', 'navcanvas')],
            'link'          => ['type' => 'link', 'label' => __('Button link', 'navcanvas')],
            'icon'          => ['type' => 'icon', 'label' => __('Icon', 'navcanvas')],
            'icon_position' => ['type' => 'select', 'label' => __('Icon position', 'navcanvas'), 'options' => [
                'left' => __('Left', 'navcanvas'), 'right' => __('Right', 'navcanvas'),
            ]],
            'full_width'    => ['type' => 'checkbox', 'label' => __('Full width', 'navcanvas')],
        ];
    }

    public function get_style_sections() {
        return [
            'button' => ['label' => __('Button', 'navcanvas'), 'fields' => [
                'background_color' => ['type' => 'color', 'label' => __('Background', 'navcanvas')],
                'background_hover' => ['type' => 'color', 'label' => __('Background on hover', 'navcanvas')],
                'color'            => ['type' => 'color', 'label' => __('Text color', 'navcanvas')],
                'hover_color'      => ['type' => 'color', 'label' => __('Text color on hover', 'navcanvas')],
                'font_size'        => ['type' => 'number', 'label' => __('Font size (px)', 'navcanvas'), 'min' => 8, 'max' => 100],
                'font_weight'      => ['type' => 'select', 'label' => __('Font weight', 'navcanvas'), 'options' => [
                    '300' => __('Light', 'navcanvas'), '400' => __('Regular', 'navcanvas'), '500' => __('Medium', 'navcanvas'),
                    '600' => __('Semi Bold', 'navcanvas'), '700' => __('Bold', 'navcanvas'), '800' => __('Extra Bold', 'navcanvas'),
                ]],
                'padding'          => ['type' => 'box', 'label' => __('Padding', 'navcanvas')],
                'border_radius'    => ['type' => 'box', 'label' => __('Corner radius', 'navcanvas')],
                'width'            => ['type' => 'size', 'label' => __('Width', 'navcanvas')],
                'hover_animation'  => ['type' => 'select', 'label' => __('Hover animation', 'navcanvas'), 'options' => [
                    '' => __('None', 'navcanvas'), 'grow' => __('Grow', 'navcanvas'), 'shrink' => __('Shrink', 'navcanvas'), 'pulse' => __('Pulse', 'navcanvas'), 'shadow' => __('Shadow', 'navcanvas'),
                ]],
            ]],
        ];
    }
}
