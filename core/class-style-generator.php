<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Turns a sanitized design into CSS scoped to one mega menu.
 */
class NavCanvas_Style_Generator {

    const BREAKPOINTS = ['tablet' => 768, 'mobile' => 480];

    const JUSTIFY = ['left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end', 'justify' => 'space-between'];

    /**
     * @param array  $design Sanitized design.
     * @param string $scope  CSS class that wraps the menu.
     */
    public static function generate(array $design, $scope) {
        $root = '.' . $scope;
        $g    = $design['global_settings'];

        $css = self::rule($root, self::background($g['background']) + [
            'padding'            => $g['padding'],
            'border-radius'      => $g['border_radius'],
            'box-shadow'         => $g['box_shadow'],
            '--navcanvas-max-height'  => $g['max_height'],
            '--navcanvas-inner-width' => $g['content_width'],
        ]);

        foreach ($design['sections'] as $section) {
            $selector = $root . ' .navcanvas-mega-section-' . $section['id'];
            $styles   = $section['styles'];

            $css .= self::element($selector, $styles);
            $css .= self::rule($selector, ['min-height' => $styles['min_height'] ?? '']);
            $css .= self::rule($selector . ' > .navcanvas-mega-row', [
                'max-width'  => $styles['max_width'] ?? '',
                '--navcanvas-gap' => $styles['columns_gap'] ?? '',
            ]);

            foreach ($section['columns'] as $column) {
                $selector = $root . ' .navcanvas-mega-col-' . $column['id'];

                $css .= self::rule($selector, self::column_flex($column['width']) + [
                    'align-self' => $column['styles']['vertical_align'] ?? '',
                ]);
                $css .= self::element($selector, $column['styles']);

                foreach ($column['widgets'] as $widget) {
                    $instance = NavCanvas_Renderer::get_instance()->get_widget($widget['type']);
                    $css     .= self::element(
                        $root . ' .navcanvas-mega-widget-' . $widget['id'],
                        $widget['styles'],
                        $instance ? $instance->get_typography_target() : ''
                    );
                }
            }
        }

        // Sanitized values never contain "<"; this guarantees the style tag cannot be closed early.
        return str_replace('<', '', $css);
    }

    /**
     * Spacing, background, border, typography and responsive rules of one element.
     */
    private static function element($selector, array $styles, $typography_target = '') {
        $t          = $styles['typography'] ?? [];
        $border     = $styles['border'] ?? [];
        $responsive = $styles['responsive'] ?? [];
        $align      = $t['text_align'] ?? '';

        $css = self::rule($selector, self::background($styles['background'] ?? []) + [
            'padding'        => $styles['spacing']['padding'] ?? '',
            'margin'         => $styles['spacing']['margin'] ?? '',
            'border-style'   => $border['style'] ?? (isset($border['width']) ? 'solid' : ''),
            'border-width'   => $border['width'] ?? (isset($border['style']) ? '1px' : ''),
            'border-color'   => $border['color'] ?? '',
            'border-radius'  => $border['radius'] ?? '',
            'text-align'     => $align,
            '--navcanvas-justify' => self::JUSTIFY[$align] ?? '',
        ]);

        $text = [
            'font-family'    => $t['font_family'] ?? '',
            'font-size'      => $t['font_size'] ?? '',
            'font-weight'    => $t['font_weight'] ?? '',
            'line-height'    => $t['line_height'] ?? '',
            'letter-spacing' => $t['letter_spacing'] ?? '',
            'text-transform' => $t['text_transform'] ?? '',
            'color'          => $t['color'] ?? '',
        ];

        $targets = $typography_target === '' ? [''] : array_map('trim', explode(',', $typography_target));
        // The repeated scope class outranks the link and button defaults in frontend-mega.css.
        $strong  = preg_replace('/^\.[\w-]+/', '$0$0$0', $selector);
        $targets = array_map(function ($target) use ($strong) {
            return rtrim($strong . ' ' . $target);
        }, $targets);

        $css .= self::rule(implode(',', $targets), $text);
        $css .= self::rule(implode(':hover,', $targets) . ':hover', ['color' => $t['hover_color'] ?? '']);

        foreach (self::BREAKPOINTS as $device => $width) {
            $device_align = $responsive['text_align'][$device] ?? '';

            $rules = self::rule($selector, [
                'padding'        => $responsive['padding'][$device] ?? '',
                'margin'         => $responsive['margin'][$device] ?? '',
                'text-align'     => $device_align,
                '--navcanvas-justify' => self::JUSTIFY[$device_align] ?? '',
                'display'        => !empty($responsive['hide'][$device]) ? 'none' : '',
            ]);
            $rules .= self::rule(implode(',', $targets), ['font-size' => $responsive['font_size'][$device] ?? '']);

            if ($rules !== '') {
                $css .= '@media(max-width:' . $width . 'px){' . $rules . '}';
            }
        }

        return $css;
    }

    private static function background(array $b) {
        $type   = $b['type'] ?? '';
        $layers = [];

        if (!empty($b['gradient']) && ($type === 'gradient' || $type === '')) {
            $layers[] = $b['gradient'];
        }

        if (!empty($b['image']) && ($type === 'image' || $type === '')) {
            if (!empty($b['overlay'])) {
                $layers[] = 'linear-gradient(' . $b['overlay'] . ',' . $b['overlay'] . ')';
            }
            $layers[] = 'url("' . str_replace(['"', "'", '(', ')', '\\', '<', '>', "\n"], ['%22', '%27', '%28', '%29', '%5C', '', '', ''], $b['image']) . '")';
        }

        return [
            'background-color'    => $b['color'] ?? '',
            'background-image'    => implode(',', $layers),
            'background-position' => $layers ? ($b['position'] ?? 'center center') : '',
            'background-size'     => $layers ? ($b['size'] ?? 'cover') : '',
            'background-repeat'   => $layers ? ($b['repeat'] ?? 'no-repeat') : '',
            'opacity'             => $b['opacity'] ?? '',
        ];
    }

    /**
     * Percentages share the gap between the columns, so 50% + 50% always fits on one line.
     */
    private static function column_flex($width) {
        if (substr($width, -1) === '%') {
            $share = round(1 - (float) $width / 100, 4);
            return ['flex' => '0 1 calc(' . $width . ' - var(--navcanvas-gap) * ' . $share . ')'];
        }
        if (substr($width, -2) === 'fr') {
            return ['flex' => (float) $width . ' 1 0'];
        }
        return ['flex' => $width === 'auto' ? '1 1 0' : '0 1 ' . $width];
    }

    private static function rule($selector, array $declarations) {
        $css = '';
        foreach ($declarations as $property => $value) {
            if ((string) $value !== '') {
                $css .= $property . ':' . $value . ';';
            }
        }
        return $css === '' ? '' : $selector . '{' . $css . '}';
    }
}
