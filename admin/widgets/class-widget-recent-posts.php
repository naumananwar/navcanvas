<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Recent_Posts extends NavCanvas_Widget_Base {

    protected $type = 'recent_posts';
    protected $icon = 'dashicons-admin-post';
    protected $typography_target = '.navcanvas-post-title, .navcanvas-post-excerpt';

    public function get_name() {
        return __('Recent Posts', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'count'          => 3,
            'category'       => '',
            'show_image'     => true,
            'show_excerpt'   => false,
            'show_date'      => true,
            'excerpt_length' => 20,
            'layout'         => 'list',
            'columns'        => 1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];
    }

    public function render($settings, $styles) {
        $posts = $this->query_posts('post', $settings['count'], $settings['orderby'], $settings['order'], $settings['category'] ? ['cat' => (int) $settings['category']] : []);

        if (!$posts) {
            return $this->message(__('No posts found.', 'navcanvas'));
        }

        $html = '<div class="navcanvas-recent-posts navcanvas-posts-layout-' . esc_attr($settings['layout']) . '"' . $this->style(['--navcanvas-columns' => $settings['columns']]) . '>';

        foreach ($posts as $post) {
            $thumb = $settings['show_image'] ? get_the_post_thumbnail($post, $settings['layout'] === 'grid' ? 'medium' : 'thumbnail') : '';

            $html .= '<article class="navcanvas-recent-post-item">';
            if ($thumb) {
                $html .= '<a class="navcanvas-post-thumb" href="' . esc_url(get_permalink($post)) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>';
            }
            $html .= '<div class="navcanvas-post-content">'
                . $this->post_details($post, 'navcanvas-post', $settings['show_date'], $settings['show_excerpt'], $settings['excerpt_length'])
                . '</div></article>';
        }

        return $html . '</div>';
    }

    public function get_settings_schema() {
        return [
            'count'          => ['type' => 'number', 'label' => __('Number of posts', 'navcanvas'), 'min' => 1, 'max' => 20],
            'category'       => ['type' => 'select', 'label' => __('Category', 'navcanvas'), 'sanitize' => 'absint', 'options' => function () {
                return ['' => __('All categories', 'navcanvas')] + wp_list_pluck(get_categories(['hide_empty' => false]), 'name', 'term_id');
            }],
            'orderby'        => ['type' => 'select', 'label' => __('Order by', 'navcanvas'), 'options' => self::orderby_options()],
            'order'          => ['type' => 'select', 'label' => __('Order', 'navcanvas'), 'options' => self::order_options()],
            'layout'         => ['type' => 'select', 'label' => __('Layout', 'navcanvas'), 'options' => [
                'list' => __('List', 'navcanvas'), 'grid' => __('Grid', 'navcanvas'),
            ]],
            'columns'        => ['type' => 'number', 'label' => __('Grid columns', 'navcanvas'), 'min' => 1, 'max' => 4, 'show_if' => ['layout', 'grid']],
            'show_image'     => ['type' => 'checkbox', 'label' => __('Show featured image', 'navcanvas')],
            'show_date'      => ['type' => 'checkbox', 'label' => __('Show date', 'navcanvas')],
            'show_excerpt'   => ['type' => 'checkbox', 'label' => __('Show excerpt', 'navcanvas')],
            'excerpt_length' => ['type' => 'number', 'label' => __('Excerpt length (words)', 'navcanvas'), 'min' => 5, 'max' => 100, 'show_if' => ['show_excerpt', true]],
        ];
    }
}
