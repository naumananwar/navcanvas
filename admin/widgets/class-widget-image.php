<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Image extends NavCanvas_Widget_Base {

    protected $type = 'image';
    protected $icon = 'dashicons-format-image';
    protected $typography_target = '.navcanvas-img-caption';

    public function get_name() {
        return __('Image', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'url'           => '',
            'alt'           => '',
            'link'          => ['url' => '', 'target' => '_self', 'nofollow' => false],
            'width'         => '',
            'height'        => '',
            'border_radius' => '',
            'shadow'        => '',
            'caption'       => '',
            'hover_zoom'    => false,
            'lazy_load'     => true,
            'alignment'     => 'left',
            'max_width'     => '100%',
        ];
    }

    public function render($settings, $styles) {
        if ($settings['url'] === '') {
            return '';
        }

        $img = '<img src="' . esc_url($settings['url']) . '" alt="' . esc_attr($settings['alt']) . '"'
            . ' class="navcanvas-mega-img' . ($settings['hover_zoom'] ? ' navcanvas-img-zoom' : '') . '"'
            . ($settings['lazy_load'] ? ' loading="lazy"' : '') . ' decoding="async"'
            . $this->style([
                'width'         => $settings['width'],
                'height'        => $settings['height'],
                'max-width'     => $settings['max_width'],
                'border-radius' => $settings['border_radius'],
                'box-shadow'    => $settings['shadow'],
            ]) . '>';

        if ($settings['link']['url'] !== '') {
            $img = '<a' . $this->link_attributes($settings['link']) . '>' . $img . '</a>';
        }
        if ($settings['caption'] !== '') {
            $img .= '<figcaption class="navcanvas-img-caption">' . esc_html($settings['caption']) . '</figcaption>';
        }

        return '<figure class="navcanvas-mega-image-wrapper navcanvas-align-' . esc_attr($settings['alignment']) . '">' . $img . '</figure>';
    }

    public function get_settings_schema() {
        return [
            'url'       => ['type' => 'image', 'label' => __('Image', 'navcanvas')],
            'alt'       => ['type' => 'text', 'label' => __('Alt text', 'navcanvas'), 'help' => __('Describes the image for screen readers. Leave empty if it is purely decorative.', 'navcanvas')],
            'link'      => ['type' => 'link', 'label' => __('Image link', 'navcanvas')],
            'caption'   => ['type' => 'text', 'label' => __('Caption', 'navcanvas')],
            'alignment' => ['type' => 'select', 'label' => __('Alignment', 'navcanvas'), 'options' => [
                'left' => __('Left', 'navcanvas'), 'center' => __('Center', 'navcanvas'), 'right' => __('Right', 'navcanvas'),
            ]],
            'lazy_load' => ['type' => 'checkbox', 'label' => __('Lazy load', 'navcanvas')],
        ];
    }

    public function get_style_sections() {
        return [
            'image' => ['label' => __('Image', 'navcanvas'), 'fields' => [
                'width'         => ['type' => 'size', 'label' => __('Width', 'navcanvas')],
                'height'        => ['type' => 'size', 'label' => __('Height', 'navcanvas')],
                'max_width'     => ['type' => 'size', 'label' => __('Max width', 'navcanvas')],
                'border_radius' => ['type' => 'box', 'label' => __('Corner radius', 'navcanvas')],
                'shadow'        => ['type' => 'select', 'label' => __('Shadow', 'navcanvas'), 'options' => [
                    ''                             => __('None', 'navcanvas'),
                    '0 2px 5px rgba(0,0,0,0.1)'    => __('Small', 'navcanvas'),
                    '0 5px 15px rgba(0,0,0,0.15)'  => __('Medium', 'navcanvas'),
                    '0 10px 30px rgba(0,0,0,0.2)'  => __('Large', 'navcanvas'),
                ]],
                'hover_zoom'    => ['type' => 'checkbox', 'label' => __('Zoom on hover', 'navcanvas')],
            ]],
        ];
    }
}
