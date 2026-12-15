<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Base class of all builder widgets. $settings passed to render() are already sanitized against get_fields().
 */
abstract class NavCanvas_Widget_Base {

    protected $type = '';
    protected $name = '';
    protected $icon = 'dashicons-screenoptions';

    /** Selector(s) inside the widget that typography applies to, comma separated. Empty: the widget wrapper. */
    protected $typography_target = '';

    abstract public function get_defaults();

    abstract public function render($settings, $styles);

    public function get_type() {
        return $this->type;
    }

    public function get_name() {
        return $this->name;
    }

    /** A dashicons class, or any character/emoji. */
    public function get_icon() {
        return $this->icon;
    }

    public function get_typography_target() {
        return $this->typography_target;
    }

    /** Which shared groups appear in the builder: typography, background, spacing, border, responsive. */
    public function get_style_config() {
        return ['typography' => true, 'background' => true, 'spacing' => true, 'border' => true, 'responsive' => true];
    }

    /** Fields of the Content tab. */
    public function get_settings_schema() {
        return [];
    }

    /** Extra accordions of the Style tab; their fields are stored in the widget settings. */
    public function get_style_sections() {
        return [];
    }

    public function get_fields() {
        $fields = $this->get_settings_schema();
        foreach ($this->get_style_sections() as $section) {
            $fields += $section['fields'];
        }
        return $fields;
    }

    public function sanitize_settings($settings) {
        return NavCanvas_Sanitizer::fields($this->get_fields(), (array) $settings, $this->get_defaults());
    }

    /* --------------------------------------------------------------- Helpers */

    /**
     * Build a style attribute from property => value pairs; empty and unsafe values are skipped.
     */
    protected function style(array $declarations) {
        $css = '';
        foreach ($declarations as $property => $value) {
            $value = (string) $value;
            if ($value !== '' && !preg_match('/[;{}<>"\\\\]/', $value)) {
                $css .= $property . ':' . $value . ';';
            }
        }
        return $css === '' ? '' : ' style="' . esc_attr($css) . '"';
    }

    protected function px($value) {
        return is_numeric($value) ? $value . 'px' : '';
    }

    protected function icon_html($icon, $class = '') {
        if ($icon === '' || $icon === null) {
            return '';
        }
        return '<span class="' . esc_attr($class) . '" aria-hidden="true"><i class="' . esc_attr($icon) . '"></i></span>';
    }

    protected function link_attributes($link) {
        $link = is_array($link) ? $link : ['url' => $link];
        $rel  = [];

        if (($link['target'] ?? '') === '_blank') {
            $rel[] = 'noopener';
        }
        if (!empty($link['nofollow'])) {
            $rel[] = 'nofollow';
        }

        return ' href="' . esc_url($link['url'] ?? '') . '"'
            . (($link['target'] ?? '') === '_blank' ? ' target="_blank"' : '')
            . ($rel ? ' rel="' . esc_attr(implode(' ', $rel)) . '"' : '');
    }

    protected function message($text) {
        // Configuration hints are for editors, not for visitors.
        return current_user_can('edit_theme_options') ? '<p class="navcanvas-widget-message">' . esc_html($text) . '</p>' : '';
    }

    /** Published, viewable and not password protected. */
    protected function query_posts($post_type, $count, $orderby, $order, array $extra = []) {
        if (!is_post_type_viewable($post_type)) {
            return [];
        }

        return get_posts([
            'post_type'        => $post_type,
            'post_status'      => 'publish',
            'has_password'     => false,
            'posts_per_page'   => max(1, min(50, (int) $count)),
            'orderby'          => $orderby,
            'order'            => $order,
            'suppress_filters' => false,
        ] + $extra);
    }

    protected function post_details($post, $prefix, $show_date, $show_excerpt, $excerpt_length) {
        $html = '<h4 class="' . $prefix . '-title"><a href="' . esc_url(get_permalink($post)) . '">' . esc_html(wp_strip_all_tags(get_the_title($post))) . '</a></h4>';

        if ($show_date) {
            $html .= '<time class="' . $prefix . '-date" datetime="' . esc_attr(get_the_date('c', $post)) . '">' . esc_html(get_the_date('', $post)) . '</time>';
        }
        if ($show_excerpt) {
            $html .= '<p class="' . $prefix . '-excerpt">' . esc_html(wp_trim_words(get_the_excerpt($post), max(1, (int) $excerpt_length))) . '</p>';
        }

        return $html;
    }

    protected static function order_options() {
        return ['DESC' => __('Descending', 'navcanvas'), 'ASC' => __('Ascending', 'navcanvas')];
    }

    protected static function orderby_options() {
        return [
            'date'          => __('Date', 'navcanvas'),
            'title'         => __('Title', 'navcanvas'),
            'menu_order'    => __('Menu order', 'navcanvas'),
            'comment_count' => __('Comments', 'navcanvas'),
            'rand'          => __('Random', 'navcanvas'),
        ];
    }
}
