<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Storage for mega menu designs. Everything read or written here is sanitized,
 * so designs saved by older (unsanitized) versions are safe to render too.
 */
class NavCanvas_Design {

    const META_KEY = '_navcanvas_design';

    private static $cache = [];

    /**
     * @return array|null Sanitized design, or null when the item has none.
     */
    public static function get($item_id) {
        $item_id = (int) $item_id;

        if (!array_key_exists($item_id, self::$cache)) {
            $raw  = get_post_meta($item_id, self::META_KEY, true);
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

            self::$cache[$item_id] = is_array($data) ? NavCanvas_Sanitizer::design($data) : null;
        }

        return self::$cache[$item_id];
    }

    /**
     * @return array|null The design if it exists, is switched on and has content.
     */
    public static function get_active($item_id) {
        $design = self::get($item_id);
        return $design && $design['global_settings']['enabled'] && $design['sections'] ? $design : null;
    }

    public static function save($item_id, array $data) {
        $design = NavCanvas_Sanitizer::design($data);
        $json   = wp_json_encode($design, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return false;
        }

        // update_post_meta() unslashes its input; without wp_slash() every \" in the JSON would be destroyed.
        update_post_meta($item_id, self::META_KEY, wp_slash($json));
        unset(self::$cache[$item_id]);

        return get_post_meta($item_id, self::META_KEY, true) === $json;
    }

    /**
     * Runs once, on first activation: copies designs made with the pre-release version, "WP Visual Mega Menu".
     */
    public static function import_legacy() {
        if (get_option('navcanvas_version')) {
            return;
        }
        add_option('navcanvas_version', NAVCANVAS_VERSION, '', false);

        $items = get_posts([
            'post_type'   => 'nav_menu_item',
            'post_status' => 'any',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_key'    => '_mega_menu_design_data', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once per install.
        ]);

        foreach ($items as $item_id) {
            $json = get_post_meta($item_id, '_mega_menu_design_data', true);
            if (is_string($json) && $json !== '' && !metadata_exists('post', $item_id, self::META_KEY)) {
                // Copied as it is: widgets are not registered during activation. get() sanitizes on every read.
                $json = str_replace('/wp-visual-mega-menu/assets/', '/navcanvas/assets/', $json);
                update_post_meta($item_id, self::META_KEY, wp_slash($json));
            }
        }
    }

    public static function delete($item_id) {
        unset(self::$cache[$item_id]);
        return delete_post_meta($item_id, self::META_KEY);
    }

    /**
     * Whether a design prints any Font Awesome icon.
     */
    public static function uses_icons(array $design) {
        return (bool) preg_match('/\bfa-[a-z0-9]/', (string) wp_json_encode($design['sections']));
    }
}
