<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Social_Icons extends NavCanvas_Widget_Base {

    protected $type = 'social_icons';
    protected $icon = 'dashicons-share';
    protected $typography_target = '.navcanvas-social-label';

    public function get_name() {
        return __('Social Icons', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'items'            => [
                ['icon' => 'fab fa-facebook-f', 'url' => 'https://facebook.com', 'label' => 'Facebook'],
                ['icon' => 'fab fa-x-twitter', 'url' => 'https://x.com', 'label' => 'X'],
                ['icon' => 'fab fa-instagram', 'url' => 'https://instagram.com', 'label' => 'Instagram'],
            ],
            'layout'           => 'horizontal',
            'icon_color'       => '#ffffff',
            'icon_bg_color'    => '#667eea',
            'icon_hover_color' => '#ffffff',
            'icon_hover_bg'    => '#764ba2',
            'icon_size'        => 18,
            'icon_padding'     => 12,
            'border_radius'    => '50%',
            'gap'              => 8,
            'show_labels'      => false,
            'hover_animation'  => 'scale',
        ];
    }

    public function render($settings, $styles) {
        $items = '';

        foreach ($settings['items'] as $item) {
            if ($item['url'] === '') {
                continue;
            }

            $label = $item['label'] !== '' ? $item['label'] : (string) wp_parse_url($item['url'], PHP_URL_HOST);

            $items .= '<a class="navcanvas-social-link"' . $this->link_attributes(['url' => $item['url'], 'target' => '_blank']) . ' title="' . esc_attr($label) . '">'
                . $this->icon_html($item['icon'] !== '' ? $item['icon'] : 'fas fa-link', 'navcanvas-social-icon')
                . '<span class="' . ($settings['show_labels'] ? 'navcanvas-social-label' : 'navcanvas-sr-only') . '">' . esc_html($label) . '</span></a>';
        }

        if ($items === '') {
            return '';
        }

        $class = 'navcanvas-social-icons navcanvas-social-' . $settings['layout'];
        if ($settings['hover_animation'] !== '') {
            $class .= ' navcanvas-social-hover-' . $settings['hover_animation'];
        }

        return '<div class="' . esc_attr($class) . '"' . $this->style([
            '--navcanvas-list-gap'         => $this->px($settings['gap']),
            '--navcanvas-icon-color'       => $settings['icon_color'],
            '--navcanvas-icon-bg'          => $settings['icon_bg_color'],
            '--navcanvas-icon-hover-color' => $settings['icon_hover_color'],
            '--navcanvas-icon-hover-bg'    => $settings['icon_hover_bg'],
            '--navcanvas-icon-size'        => $this->px($settings['icon_size']),
            '--navcanvas-icon-padding'     => $this->px($settings['icon_padding']),
            '--navcanvas-icon-radius'      => $settings['border_radius'],
        ]) . '>' . $items . '</div>';
    }

    public function get_settings_schema() {
        return [
            'items'       => ['type' => 'repeater', 'label' => __('Profiles', 'navcanvas'), 'title_field' => 'label', 'fields' => [
                'icon'  => ['type' => 'icon', 'label' => __('Icon', 'navcanvas')],
                'url'   => ['type' => 'url', 'label' => __('URL', 'navcanvas')],
                'label' => ['type' => 'text', 'label' => __('Label', 'navcanvas')],
            ]],
            'layout'      => ['type' => 'select', 'label' => __('Layout', 'navcanvas'), 'options' => [
                'horizontal' => __('Horizontal', 'navcanvas'), 'vertical' => __('Vertical', 'navcanvas'),
            ]],
            'show_labels' => ['type' => 'checkbox', 'label' => __('Show labels', 'navcanvas')],
        ];
    }

    public function get_style_sections() {
        return [
            'icons' => ['label' => __('Icons', 'navcanvas'), 'fields' => [
                'icon_color'       => ['type' => 'color', 'label' => __('Icon color', 'navcanvas')],
                'icon_bg_color'    => ['type' => 'color', 'label' => __('Background', 'navcanvas')],
                'icon_hover_color' => ['type' => 'color', 'label' => __('Icon color on hover', 'navcanvas')],
                'icon_hover_bg'    => ['type' => 'color', 'label' => __('Background on hover', 'navcanvas')],
                'icon_size'        => ['type' => 'number', 'label' => __('Icon size (px)', 'navcanvas'), 'min' => 8, 'max' => 200],
                'icon_padding'     => ['type' => 'number', 'label' => __('Icon padding (px)', 'navcanvas'), 'min' => 0, 'max' => 100],
                'border_radius'    => ['type' => 'box', 'label' => __('Corner radius', 'navcanvas')],
                'gap'              => ['type' => 'number', 'label' => __('Gap (px)', 'navcanvas'), 'min' => 0, 'max' => 100],
                'hover_animation'  => ['type' => 'select', 'label' => __('Hover animation', 'navcanvas'), 'options' => [
                    '' => __('None', 'navcanvas'), 'scale' => __('Scale', 'navcanvas'), 'translate' => __('Move up', 'navcanvas'), 'rotate' => __('Rotate', 'navcanvas'),
                ]],
            ]],
        ];
    }
}
