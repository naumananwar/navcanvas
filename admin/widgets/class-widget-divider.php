<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Divider extends NavCanvas_Widget_Base {

    protected $type = 'divider';
    protected $icon = 'dashicons-minus';

    public function get_name() {
        return __('Divider', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'style'     => 'solid',
            'color'     => '#e0e0e0',
            'width'     => '100%',
            'height'    => 1,
            'margin'    => '20px 0',
            'alignment' => 'center',
            'icon'      => '',
        ];
    }

    public function get_style_config() {
        return ['spacing' => true, 'responsive' => true];
    }

    public function render($settings, $styles) {
        $icon  = $this->icon_html($settings['icon'], 'navcanvas-divider-icon');
        $style = $this->style([
            '--divider-color'  => $settings['color'],
            '--divider-width'  => $settings['width'],
            '--divider-height' => $this->px($settings['height']),
            '--navcanvas-justify'   => NavCanvas_Style_Generator::JUSTIFY[$settings['alignment']],
            'margin'           => $settings['margin'],
        ]);

        return '<div class="navcanvas-divider navcanvas-divider-' . esc_attr($settings['style']) . '" role="separator"' . $style . '>'
            . '<div class="navcanvas-divider-inner"><div class="navcanvas-divider-line"></div>'
            . ($icon !== '' ? $icon . '<div class="navcanvas-divider-line"></div>' : '') . '</div></div>';
    }

    public function get_settings_schema() {
        return [
            'style'     => ['type' => 'select', 'label' => __('Style', 'navcanvas'), 'options' => [
                'solid' => __('Solid', 'navcanvas'), 'dashed' => __('Dashed', 'navcanvas'), 'dotted' => __('Dotted', 'navcanvas'), 'double' => __('Double', 'navcanvas'),
            ]],
            'color'     => ['type' => 'color', 'label' => __('Color', 'navcanvas')],
            'width'     => ['type' => 'size', 'label' => __('Width', 'navcanvas')],
            'alignment' => ['type' => 'select', 'label' => __('Alignment', 'navcanvas'), 'options' => [
                'left' => __('Left', 'navcanvas'), 'center' => __('Center', 'navcanvas'), 'right' => __('Right', 'navcanvas'),
            ]],
            'height'    => ['type' => 'number', 'label' => __('Thickness (px)', 'navcanvas'), 'min' => 1, 'max' => 50],
            'margin'    => ['type' => 'box', 'label' => __('Margin', 'navcanvas')],
            'icon'      => ['type' => 'icon', 'label' => __('Icon (optional)', 'navcanvas')],
        ];
    }
}
