<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Link_List extends NavCanvas_Widget_Base {

    protected $type = 'link_list';
    protected $icon = 'dashicons-admin-links';
    protected $typography_target = '.navcanvas-link-list-item';

    public function get_name() {
        return __('Link List', 'navcanvas');
    }

    public function get_defaults() {
        $item = ['url' => '#', 'description' => '', 'icon' => '', 'badge' => '', 'new_tab' => false];

        return [
            'title'       => __('Links', 'navcanvas'),
            'items'       => [
                ['text' => __('First link', 'navcanvas')] + $item,
                ['text' => __('Second link', 'navcanvas')] + $item,
                ['text' => __('Third link', 'navcanvas')] + $item,
            ],
            'columns'     => 1,
            'gap'         => 10,
            'title_color' => '',
            'icon_color'  => '',
            'badge_bg'    => '',
            'badge_color' => '',
        ];
    }

    public function render($settings, $styles) {
        $items = '';

        foreach ($settings['items'] as $item) {
            if ($item['text'] === '') {
                continue;
            }

            $label = '<span class="navcanvas-link-list-label">' . esc_html($item['text']);
            if ($item['badge'] !== '') {
                $label .= ' <span class="navcanvas-link-list-badge">' . esc_html($item['badge']) . '</span>';
            }
            $label .= '</span>';

            $body = $this->icon_html($item['icon'], 'navcanvas-link-list-icon')
                . '<span class="navcanvas-link-list-body">' . $label
                . ($item['description'] !== '' ? '<span class="navcanvas-link-list-description">' . esc_html($item['description']) . '</span>' : '')
                . '</span>';

            $items .= '<li>' . ($item['url'] !== ''
                ? '<a class="navcanvas-link-list-item"' . $this->link_attributes(['url' => $item['url'], 'target' => $item['new_tab'] ? '_blank' : '_self']) . '>' . $body . '</a>'
                : '<span class="navcanvas-link-list-item">' . $body . '</span>') . '</li>';
        }

        if ($items === '') {
            return '';
        }

        $style = $this->style([
            '--navcanvas-columns'     => $settings['columns'],
            '--navcanvas-list-gap'    => $this->px($settings['gap']),
            '--navcanvas-title-color' => $settings['title_color'],
            '--navcanvas-icon-color'  => $settings['icon_color'],
            '--navcanvas-badge-bg'    => $settings['badge_bg'],
            '--navcanvas-badge-color' => $settings['badge_color'],
        ]);

        return '<div class="navcanvas-link-list"' . $style . '>'
            . ($settings['title'] !== '' ? '<div class="navcanvas-link-list-title">' . esc_html($settings['title']) . '</div>' : '')
            . '<ul>' . $items . '</ul></div>';
    }

    public function get_settings_schema() {
        return [
            'title'   => ['type' => 'text', 'label' => __('Title', 'navcanvas')],
            'items'   => ['type' => 'repeater', 'label' => __('Links', 'navcanvas'), 'title_field' => 'text', 'fields' => [
                'text'        => ['type' => 'text', 'label' => __('Text', 'navcanvas')],
                'url'         => ['type' => 'url', 'label' => __('URL', 'navcanvas')],
                'description' => ['type' => 'text', 'label' => __('Description', 'navcanvas')],
                'icon'        => ['type' => 'icon', 'label' => __('Icon', 'navcanvas')],
                'badge'       => ['type' => 'text', 'label' => __('Badge', 'navcanvas'), 'placeholder' => __('e.g. New', 'navcanvas')],
                'new_tab'     => ['type' => 'checkbox', 'label' => __('Open in new tab', 'navcanvas')],
            ]],
            'columns' => ['type' => 'number', 'label' => __('Columns', 'navcanvas'), 'min' => 1, 'max' => 4],
        ];
    }

    public function get_style_sections() {
        return [
            'links' => ['label' => __('Links', 'navcanvas'), 'fields' => [
                'gap'         => ['type' => 'number', 'label' => __('Gap (px)', 'navcanvas'), 'min' => 0, 'max' => 100],
                'title_color' => ['type' => 'color', 'label' => __('Title color', 'navcanvas')],
                'icon_color'  => ['type' => 'color', 'label' => __('Icon color', 'navcanvas')],
                'badge_bg'    => ['type' => 'color', 'label' => __('Badge background', 'navcanvas')],
                'badge_color' => ['type' => 'color', 'label' => __('Badge text color', 'navcanvas')],
            ]],
        ];
    }
}
