<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whitelist-based sanitizing of designs: every known key is validated by type, unknown keys are dropped.
 */
class NavCanvas_Sanitizer {

    const ALIGNMENTS = ['left', 'center', 'right', 'justify'];

    const GLOBAL_DEFAULTS = [
        'enabled'       => true,
        'trigger'       => 'hover',
        'animation'     => 'fade',
        'width_mode'    => 'full',
        'width'         => '',
        'align'         => 'left',
        'content_width' => '',
        'max_height'    => '',
        'padding'       => '25px',
        'border_radius' => '8px',
        'box_shadow'    => '0 10px 30px rgba(0,0,0,0.15)',
        'breakpoint'    => 768,
        'background'    => ['type' => 'solid', 'color' => '#ffffff'],
    ];

    /* ---------------------------------------------------------------- Design */

    public static function design(array $data) {
        $sections = [];

        foreach (self::rows($data['sections'] ?? [], 50) as $section) {
            $columns = [];

            foreach (self::rows($section['columns'] ?? [], 12) as $column) {
                $widgets = [];

                foreach (self::rows($column['widgets'] ?? [], 100) as $widget) {
                    $type     = sanitize_key(self::scalar($widget['type'] ?? ''));
                    $instance = NavCanvas_Renderer::get_instance()->get_widget($type);

                    if (!$instance) {
                        continue;
                    }

                    $settings = is_array($widget['settings'] ?? null) ? $widget['settings'] : [];

                    $widgets[] = [
                        'id'       => self::id($widget['id'] ?? ''),
                        'type'     => $type,
                        'settings' => $instance->sanitize_settings($settings) + [
                            'css_id'    => self::id($settings['css_id'] ?? ''),
                            'css_class' => self::classes($settings['css_class'] ?? ''),
                        ],
                        'styles'   => self::styles($widget['styles'] ?? []),
                    ];
                }

                $columns[] = [
                    'id'      => self::id($column['id'] ?? ''),
                    'width'   => self::column_width($column['width'] ?? ''),
                    'styles'  => self::styles($column['styles'] ?? []),
                    'widgets' => $widgets,
                ];
            }

            if ($columns) {
                $sections[] = [
                    'id'      => self::id($section['id'] ?? ''),
                    'styles'  => self::styles($section['styles'] ?? []),
                    'columns' => $columns,
                ];
            }
        }

        return [
            'global_settings' => self::global_settings($data['global_settings'] ?? []),
            'sections'        => $sections,
        ];
    }

    public static function global_settings($g) {
        $g = is_array($g) ? $g : [];

        // Designs from early versions stored a flat colour.
        if (empty($g['background']) && !empty($g['background_color'])) {
            $g['background'] = ['type' => 'solid', 'color' => $g['background_color']];
        }

        $g += self::GLOBAL_DEFAULTS;

        return [
            'enabled'       => self::bool($g['enabled']),
            'trigger'       => self::one_of($g['trigger'], ['hover', 'click'], 'hover'),
            'animation'     => self::one_of($g['animation'], ['fade', 'slide', 'zoom', 'none'], 'fade'),
            'width_mode'    => self::one_of($g['width_mode'], ['full', 'container', 'custom'], 'full'),
            'width'         => self::size($g['width']),
            'align'         => self::one_of($g['align'], ['left', 'center', 'right'], 'left'),
            'content_width' => self::size($g['content_width']),
            'max_height'    => self::size($g['max_height']),
            'padding'       => self::box($g['padding']),
            'border_radius' => self::box($g['border_radius']),
            'box_shadow'    => self::css_text($g['box_shadow']),
            'breakpoint'    => self::number($g['breakpoint'], 0, 2000, 768),
            'background'    => self::background($g['background']),
        ];
    }

    public static function styles($styles) {
        $styles = is_array($styles) ? $styles : [];
        $t      = is_array($styles['typography'] ?? null) ? $styles['typography'] : [];
        $s      = is_array($styles['spacing'] ?? null) ? $styles['spacing'] : [];
        $b      = is_array($styles['border'] ?? null) ? $styles['border'] : [];
        $r      = is_array($styles['responsive'] ?? null) ? $styles['responsive'] : [];
        $bg     = $styles['background'] ?? [];

        // Flat keys used by early versions.
        $bg = is_string($bg) ? ['type' => 'solid', 'color' => $bg] : $bg;
        $s += ['padding' => $styles['padding'] ?? '', 'margin' => $styles['margin'] ?? ''];
        $b += ['radius' => $styles['border_radius'] ?? ''];

        $responsive = [];
        foreach (['tablet', 'mobile'] as $device) {
            $responsive['font_size'][$device]  = self::size($r['font_size'][$device] ?? '');
            $responsive['text_align'][$device] = self::one_of($r['text_align'][$device] ?? '', self::ALIGNMENTS);
            $responsive['padding'][$device]    = self::box($r['padding'][$device] ?? '');
            $responsive['margin'][$device]     = self::box($r['margin'][$device] ?? '');
            $responsive['hide'][$device]       = self::bool($r['hide'][$device] ?? false) ? true : '';
        }

        $clean = [
            'typography' => [
                'font_family'    => self::font_family($t['font_family'] ?? ''),
                'font_size'      => self::size(self::desktop($t['font_size'] ?? '')),
                'font_weight'    => self::one_of($t['font_weight'] ?? '', ['100', '200', '300', '400', '500', '600', '700', '800', '900']),
                'line_height'    => self::line_height($t['line_height'] ?? ''),
                'letter_spacing' => self::size($t['letter_spacing'] ?? ''),
                'text_transform' => self::one_of($t['text_transform'] ?? '', ['none', 'uppercase', 'lowercase', 'capitalize']),
                'color'          => self::color($t['color'] ?? ''),
                'hover_color'    => self::color($t['hover_color'] ?? ''),
                'text_align'     => self::one_of(self::desktop($t['text_align'] ?? ''), self::ALIGNMENTS),
            ],
            'background' => self::background($bg),
            'spacing'    => [
                'padding' => self::box($s['padding']),
                'margin'  => self::box($s['margin']),
            ],
            'border'     => [
                'style'  => self::one_of($b['style'] ?? '', ['none', 'solid', 'dashed', 'dotted', 'double']),
                'width'  => self::box($b['width'] ?? ''),
                'color'  => self::color($b['color'] ?? ''),
                'radius' => self::box($b['radius']),
            ],
            'responsive' => array_map([__CLASS__, 'compact'], $responsive),
            // Column / section only.
            'vertical_align' => self::one_of($styles['vertical_align'] ?? '', ['flex-start', 'center', 'flex-end', 'stretch']),
            'min_height'     => self::size($styles['min_height'] ?? ''),
            'max_width'      => self::size($styles['max_width'] ?? ''),
            'columns_gap'    => self::size($styles['columns_gap'] ?? ''),
            'css_id'         => self::id($styles['css_id'] ?? ''),
            'css_class'      => self::classes($styles['css_class'] ?? ''),
        ];

        foreach (['typography', 'spacing', 'border', 'responsive'] as $group) {
            $clean[$group] = self::compact($clean[$group]);
        }

        return self::compact($clean);
    }

    public static function background($b) {
        $b       = is_array($b) ? $b : [];
        $opacity = $b['opacity'] ?? '';

        return self::compact([
            'type'     => self::one_of($b['type'] ?? '', ['solid', 'gradient', 'image']),
            'color'    => self::color($b['color'] ?? ''),
            'gradient' => self::gradient($b['gradient'] ?? ''),
            'image'    => self::url($b['image'] ?? ''),
            'position' => self::one_of($b['position'] ?? '', ['center center', 'top left', 'top center', 'top right', 'center left', 'center right', 'bottom left', 'bottom center', 'bottom right']),
            'size'     => self::one_of($b['size'] ?? '', ['cover', 'contain', 'auto']),
            'repeat'   => self::one_of($b['repeat'] ?? '', ['no-repeat', 'repeat', 'repeat-x', 'repeat-y']),
            'opacity'  => is_numeric($opacity) && $opacity >= 0 && $opacity < 1 ? (string) (float) $opacity : '',
            'overlay'  => self::color($b['overlay'] ?? ''),
        ]);
    }

    /* ------------------------------------------------- Schema driven fields */

    /**
     * Sanitize widget settings against the widget's own field definitions.
     */
    public static function fields(array $schema, array $values, array $defaults) {
        $clean = [];

        foreach ($schema as $key => $field) {
            $default     = $defaults[$key] ?? '';
            $clean[$key] = self::field($field, $values[$key] ?? $default, $default);
        }

        return $clean;
    }

    private static function field(array $field, $value, $default) {
        switch ($field['type'] ?? 'text') {
            case 'number':
                return self::number($value, $field['min'] ?? 0, $field['max'] ?? 9999, '');

            case 'size':
                return self::size($value);

            case 'box':
                return self::box($value);

            case 'color':
                return self::color($value);

            case 'checkbox':
                return self::bool($value);

            case 'select':
                // Options provided by a callback (menus, categories...) are not queried on every page view;
                // those fields name a plain sanitize callback instead.
                if (is_array($field['options'] ?? null)) {
                    return self::one_of($value, array_keys($field['options']), $default);
                }
                return call_user_func($field['sanitize'] ?? 'sanitize_text_field', self::scalar($value)) ?: '';

            case 'url':
            case 'image':
                return self::url($value);

            case 'editor':
            case 'code':
            case 'shortcode':
                return wp_kses_post(self::scalar($value));

            case 'link':
                return self::link($value);

            case 'icon':
                return self::icon($value);

            case 'repeater':
                $items = [];
                foreach (self::rows($value, 100) as $item) {
                    $items[] = self::fields($field['fields'], $item, []);
                }
                return $items;

            default:
                return sanitize_text_field(self::scalar($value));
        }
    }

    /* ---------------------------------------------------------------- Values */

    public static function bool($value) {
        return is_scalar($value) && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function number($value, $min, $max, $default = '') {
        return is_numeric($value) ? max($min, min($max, $value + 0)) : $default;
    }

    public static function one_of($value, array $allowed, $default = '') {
        $value = (string) self::scalar($value);
        return in_array($value, array_map('strval', $allowed), true) ? $value : $default;
    }

    public static function url($value) {
        return esc_url_raw(trim((string) self::scalar($value)));
    }

    public static function link($value) {
        $value = is_array($value) ? $value : ['url' => $value];

        return [
            'url'      => self::url($value['url'] ?? ''),
            'target'   => self::one_of($value['target'] ?? '', ['_self', '_blank'], '_self'),
            'nofollow' => self::bool($value['nofollow'] ?? false),
        ];
    }

    public static function icon($value) {
        return trim(preg_replace('/[^a-zA-Z0-9 _-]/', '', (string) self::scalar($value)));
    }

    public static function id($value) {
        return sanitize_html_class((string) self::scalar($value));
    }

    public static function classes($value) {
        $classes = preg_split('/\s+/', (string) self::scalar($value), -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_filter(array_map('sanitize_html_class', $classes)));
    }

    /* ------------------------------------------------------------ CSS values */

    /**
     * Free-form CSS value. Anything able to end a declaration, open a block, a string, a comment or a url() is refused.
     */
    public static function css_text($value) {
        $value = trim((string) self::scalar($value));

        if ($value === '' || strlen($value) > 300 || !preg_match('/^[a-z0-9\s.,%()#+*_-]+$/i', $value)) {
            return '';
        }

        // The slash is not allowed, so url(//host) is impossible; refuse url() and expression() outright anyway.
        if (preg_match('/(url|expression|image|src)\s*\(/i', $value) || substr_count($value, '(') !== substr_count($value, ')')) {
            return '';
        }

        return $value;
    }

    public static function color($value) {
        $value = trim((string) self::scalar($value));

        if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value)
            || preg_match('/^(rgb|hsl)a?\([\d\s.,%\/a-z]+\)$/i', $value)
            || preg_match('/^var\(--[\w-]+\)$/', $value)
            || preg_match('/^[a-z]{3,30}$/i', $value)) {
            return $value;
        }

        return '';
    }

    public static function gradient($value) {
        $value = self::css_text($value);
        return preg_match('/^(repeating-)?(linear|radial|conic)-gradient\(/i', $value) ? $value : '';
    }

    /**
     * A single CSS length. Bare numbers are treated as pixels.
     */
    public static function size($value) {
        $value = strtolower(trim((string) self::scalar($value)));

        if ($value === '' || $value === 'auto' || $value === 'none') {
            return $value;
        }
        if (preg_match('/^-?(\d+|\d*\.\d+)$/', $value)) {
            return (float) $value === 0.0 ? '0' : $value . 'px';
        }
        if (preg_match('/^-?(\d+|\d*\.\d+)(px|em|rem|%|ch|ex|vh|vw|vmin|vmax|svh|dvh|svw|dvw|pt|cm|mm|in)$/', $value)) {
            return $value;
        }
        if (preg_match('/^(calc|min|max|clamp)\([\d\s.,%a-z()+*-]+\)$/', $value)) {
            return self::css_text($value);
        }

        return '';
    }

    /**
     * One to four CSS lengths (padding, margin, radius...).
     */
    public static function box($value) {
        $value = trim((string) self::scalar($value));

        if (strpos($value, '(') !== false) {
            return self::size($value);
        }

        $parts = array_map([__CLASS__, 'size'], preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY));

        return count($parts) <= 4 && !in_array('', $parts, true) ? implode(' ', $parts) : '';
    }

    public static function column_width($value) {
        $value = strtolower(trim((string) self::scalar($value)));
        return preg_match('/^\d*\.?\d+fr$/', $value) ? $value : (self::size($value) ?: 'auto');
    }

    public static function line_height($value) {
        $value = trim((string) self::scalar($value));
        return is_numeric($value) && $value >= 0 ? $value : self::size($value);
    }

    public static function font_family($value) {
        $value = str_replace(['"', "'"], '', (string) self::scalar($value));
        return preg_match('/^[\w\s,-]{1,200}$/', $value) ? trim($value) : '';
    }

    /* --------------------------------------------------------------- Helpers */

    private static function scalar($value) {
        return is_scalar($value) ? $value : '';
    }

    /** Responsive values used to be stored as ['desktop' => ...]. */
    private static function desktop($value) {
        return is_array($value) ? ($value['desktop'] ?? '') : $value;
    }

    /** A list of arrays, capped so that a forged request cannot store an endless design. */
    private static function rows($value, $max) {
        return is_array($value) ? array_slice(array_values(array_filter($value, 'is_array')), 0, $max) : [];
    }

    private static function compact(array $values) {
        return array_filter($values, function ($value) {
            return $value !== '' && $value !== [] && $value !== null;
        });
    }
}
