<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Renderer {

    private static $instance = null;

    /** @var NavCanvas_Widget_Base[] */
    private $widgets = [];

    private $rendering = false;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register_widget($widget) {
        if ($widget instanceof NavCanvas_Widget_Base) {
            $this->widgets[$widget->get_type()] = $widget;
        }
    }

    public function get_registered_widgets() {
        return $this->widgets;
    }

    public function get_widget($type) {
        return $this->widgets[$type] ?? null;
    }

    /**
     * True while a mega menu is being built. A Menu List widget may contain an item that has a mega menu
     * of its own (even the same one), which would otherwise recurse forever.
     */
    public function is_rendering() {
        return $this->rendering;
    }

    /**
     * @param array  $design Design as returned by NavCanvas_Design::get() or NavCanvas_Sanitizer::design().
     * @param string $scope  Unique CSS class for this menu.
     */
    public function render_mega_menu(array $design, $scope) {
        if ($this->rendering || empty($design['sections'])) {
            return '';
        }

        $this->rendering = true;

        try {
            $sections = '';
            foreach ($design['sections'] as $section) {
                $sections .= $this->render_section($section);
            }
        } finally {
            $this->rendering = false;
        }

        $g = $design['global_settings'];

        return '<div class="navcanvas-mega-menu navcanvas-width-' . esc_attr($g['width_mode']) . ' ' . esc_attr($scope) . '">'
            . '<div class="navcanvas-mega-menu-inner">' . $sections . '</div></div>';
    }

    private function render_section(array $section) {
        $columns = '';
        $total   = 0;

        foreach ($section['columns'] as $column) {
            $total += substr($column['width'], -1) === '%' ? (float) $column['width'] : 0;
            $widgets = '';

            foreach ($column['widgets'] as $widget) {
                $widgets .= $this->render_widget($widget);
            }

            $columns .= '<div' . $this->wrapper_attributes('navcanvas-mega-col', $column['id'], $column['styles']) . '>'
                . '<div class="navcanvas-mega-col-inner">' . $widgets . '</div></div>';
        }

        // Columns adding up to clearly more than 100% are meant to flow onto several lines.
        $row_class = 'navcanvas-mega-row' . ($total > 101 ? ' navcanvas-mega-row-wrap' : '');

        return '<div' . $this->wrapper_attributes('navcanvas-mega-section', $section['id'], $section['styles']) . '>'
            . '<div class="' . $row_class . '">' . $columns . '</div></div>';
    }

    public function render_widget(array $widget) {
        $instance = $this->get_widget($widget['type']);
        $content  = $instance ? $instance->render($widget['settings'], $widget['styles']) : '';

        if (trim((string) $content) === '') {
            return '';
        }

        return '<div' . $this->wrapper_attributes('navcanvas-mega-widget', $widget['id'], $widget['settings'], 'navcanvas-mega-widget-' . $widget['type']) . '>'
            . $content . '</div>';
    }

    private function wrapper_attributes($base, $id, array $source, $extra = '') {
        $classes = array_filter([$base, $extra, $id !== '' ? $base . '-' . $id : '', $source['css_class'] ?? '']);
        $css_id  = $source['css_id'] ?? '';

        return ($css_id !== '' ? ' id="' . esc_attr($css_id) . '"' : '') . ' class="' . esc_attr(implode(' ', $classes)) . '"';
    }
}
