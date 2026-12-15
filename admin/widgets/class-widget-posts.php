<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Widget_Posts extends NavCanvas_Widget_Base {

    protected $type = 'posts';
    protected $icon = 'dashicons-grid-view';
    protected $typography_target = '.navcanvas-posts-title, .navcanvas-posts-excerpt';

    public function get_name() {
        return __('Posts', 'navcanvas');
    }

    public function get_defaults() {
        return [
            'post_type'      => 'post',
            'count'          => 4,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'display_style'  => 'title_image',
            'image_position' => 'top',
            'image_size'     => 'medium',
            'image_width'    => '',
            'show_date'      => true,
            'show_excerpt'   => false,
            'excerpt_length' => 20,
            'layout'         => 'list',
            'columns'        => 2,
        ];
    }

    public function render($settings, $styles) {
        $posts = $this->query_posts($settings['post_type'], $settings['count'], $settings['orderby'], $settings['order']);

        if (!$posts) {
            return $this->message(__('No posts found.', 'navcanvas'));
        }

        $display = $settings['display_style'];
        $overlay = $display === 'image_only';
        $class   = 'navcanvas-posts navcanvas-posts-layout-' . $settings['layout'] . ' navcanvas-posts-display-' . $display;
        $class  .= ' navcanvas-posts-image-' . ($overlay ? 'top' : $settings['image_position']);

        $html = '<div class="' . esc_attr($class) . '"' . $this->style([
            '--navcanvas-columns'     => $settings['columns'],
            '--navcanvas-image-width' => $settings['image_width'],
        ]) . '>';

        foreach ($posts as $post) {
            $thumb = $display === 'title_only' ? '' : get_the_post_thumbnail($post, $settings['image_size'], ['class' => 'navcanvas-posts-thumb-img']);

            $html .= '<article class="navcanvas-posts-item">';
            if ($thumb) {
                // The title already links to the post; this link is for the mouse only.
                $html .= '<a class="navcanvas-posts-thumb" href="' . esc_url(get_permalink($post)) . '" tabindex="-1" aria-hidden="true">' . $thumb . '</a>';
            }
            $html .= '<div class="navcanvas-posts-content">'
                . $this->post_details($post, 'navcanvas-posts', $settings['show_date'] && !$overlay, $settings['show_excerpt'] && !$overlay, $settings['excerpt_length'])
                . '</div></article>';
        }

        return $html . '</div>';
    }

    public function get_settings_schema() {
        return [
            'post_type'      => ['type' => 'select', 'label' => __('Post type', 'navcanvas'), 'sanitize' => 'sanitize_key', 'options' => function () {
                $types = array_filter(get_post_types(['public' => true], 'objects'), 'is_post_type_viewable');
                unset($types['attachment']);
                return array_map(function ($type) {
                    return $type->labels->singular_name;
                }, $types);
            }],
            'count'          => ['type' => 'number', 'label' => __('Number of posts', 'navcanvas'), 'min' => 1, 'max' => 50],
            'orderby'        => ['type' => 'select', 'label' => __('Order by', 'navcanvas'), 'options' => self::orderby_options()],
            'order'          => ['type' => 'select', 'label' => __('Order', 'navcanvas'), 'options' => self::order_options()],
            'layout'         => ['type' => 'select', 'label' => __('Layout', 'navcanvas'), 'options' => [
                'list' => __('List', 'navcanvas'), 'grid' => __('Grid', 'navcanvas'),
            ]],
            'columns'        => ['type' => 'number', 'label' => __('Grid columns', 'navcanvas'), 'min' => 1, 'max' => 6, 'show_if' => ['layout', 'grid']],
            'display_style'  => ['type' => 'select', 'label' => __('Display style', 'navcanvas'), 'options' => [
                'title_image' => __('Title + image', 'navcanvas'),
                'title_only'  => __('Title only', 'navcanvas'),
                'image_only'  => __('Image with title on top', 'navcanvas'),
            ]],
            'image_position' => ['type' => 'select', 'label' => __('Image position', 'navcanvas'), 'show_if' => ['display_style', 'title_image'], 'options' => [
                'top' => __('Top', 'navcanvas'), 'left' => __('Left', 'navcanvas'), 'right' => __('Right', 'navcanvas'), 'bottom' => __('Bottom', 'navcanvas'),
            ]],
            'image_size'     => ['type' => 'select', 'label' => __('Image size', 'navcanvas'), 'options' => [
                'thumbnail' => __('Thumbnail', 'navcanvas'), 'medium' => __('Medium', 'navcanvas'), 'large' => __('Large', 'navcanvas'), 'full' => __('Full size', 'navcanvas'),
            ]],
            'image_width'    => ['type' => 'size', 'label' => __('Image width', 'navcanvas')],
            'show_date'      => ['type' => 'checkbox', 'label' => __('Show date', 'navcanvas')],
            'show_excerpt'   => ['type' => 'checkbox', 'label' => __('Show excerpt', 'navcanvas')],
            'excerpt_length' => ['type' => 'number', 'label' => __('Excerpt length (words)', 'navcanvas'), 'min' => 5, 'max' => 100, 'show_if' => ['show_excerpt', true]],
        ];
    }
}
