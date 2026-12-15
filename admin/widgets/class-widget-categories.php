<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Categories extends NavCanvas_Widget_Base {

    protected $type = 'categories';
    protected $icon = 'dashicons-category';
    protected $typography_target = 'a';

    public function get_name() {
        return __('Categories', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'taxonomy'       => 'category',
            'show_count'     => true,
            'hierarchical'   => false,
            'accordion_mode' => false,
            'show_icons'     => false,
            'number'         => '',
            'exclude'        => '',
            'orderby'        => 'name',
            'order'          => 'ASC',
        ];
    }

    public function render($settings, $styles) {
        if (!is_taxonomy_viewable($settings['taxonomy'])) {
            return $this->message(__('No categories found.', 'navcanvas'));
        }

        $list = wp_list_categories([
            'taxonomy'         => $settings['taxonomy'],
            'show_count'       => $settings['show_count'],
            'hierarchical'     => $settings['hierarchical'],
            'orderby'          => $settings['orderby'],
            'order'            => $settings['order'],
            'number'           => $settings['number'] ?: null,
            'exclude'          => implode(',', wp_parse_id_list($settings['exclude'])),
            'title_li'         => '',
            'show_option_none' => '',
            'echo'             => false,
        ]);

        if (!$list) {
            return $this->message(__('No categories found.', 'navcanvas'));
        }

        $class = 'navcanvas-categories-list';
        if ($settings['hierarchical'] && $settings['accordion_mode']) {
            $class .= ' navcanvas-categories-accordion';
        }
        if ($settings['show_icons']) {
            $class .= ' navcanvas-categories-with-icons';
        }

        return '<ul class="' . esc_attr($class) . '">' . $list . '</ul>';
    }

    public function get_settings_schema() {
        return [
            'taxonomy'       => ['type' => 'select', 'label' => __('Taxonomy', 'navcanvas'), 'sanitize' => 'sanitize_key', 'options' => function () {
                $taxonomies = array_filter(get_taxonomies(['public' => true], 'objects'), 'is_taxonomy_viewable');
                unset($taxonomies['post_format']);
                return array_map(function ($taxonomy) {
                    return $taxonomy->labels->name;
                }, $taxonomies);
            }],
            'number'         => ['type' => 'number', 'label' => __('Maximum number', 'navcanvas'), 'min' => 1, 'max' => 100, 'help' => __('Leave empty to show all.', 'navcanvas')],
            'orderby'        => ['type' => 'select', 'label' => __('Order by', 'navcanvas'), 'options' => [
                'name' => __('Name', 'navcanvas'), 'count' => __('Count', 'navcanvas'), 'slug' => __('Slug', 'navcanvas'),
            ]],
            'order'          => ['type' => 'select', 'label' => __('Order', 'navcanvas'), 'options' => self::order_options()],
            'exclude'        => ['type' => 'text', 'label' => __('Exclude (IDs, comma separated)', 'navcanvas')],
            'show_count'     => ['type' => 'checkbox', 'label' => __('Show post counts', 'navcanvas')],
            'show_icons'     => ['type' => 'checkbox', 'label' => __('Show bullet icons', 'navcanvas')],
            'hierarchical'   => ['type' => 'checkbox', 'label' => __('Show hierarchy', 'navcanvas')],
            'accordion_mode' => ['type' => 'checkbox', 'label' => __('Collapse children (accordion)', 'navcanvas'), 'show_if' => ['hierarchical', true]],
        ];
    }
}
