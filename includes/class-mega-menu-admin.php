<?php

if (!defined('ABSPATH')) {
    exit;
}

class NavCanvas_Mega_Menu_Admin {

    public function __construct() {
        add_action('wp_nav_menu_item_custom_fields', [$this, 'add_mega_menu_button'], 10, 3);
        add_filter('plugin_action_links_navcanvas/navcanvas.php', [$this, 'action_links']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_footer-nav-menus.php', [$this, 'add_builder_modal']);
    }

    public function action_links($links) {
        if (current_user_can(NavCanvas_Mega_Menu_Core::CAPABILITY)) {
            array_unshift($links, '<a href="' . esc_url(admin_url('nav-menus.php')) . '">' . esc_html__('Build a menu', 'navcanvas') . '</a>');
        }
        return $links;
    }

    public function add_mega_menu_button($item_id, $item, $depth) {
        if (!current_user_can(NavCanvas_Mega_Menu_Core::CAPABILITY)) {
            return;
        }

        $design = NavCanvas_Design::get($item_id);
        $state  = $design ? ($design['global_settings']['enabled'] ? 'active' : 'disabled') : 'none';
        ?>
        <div class="navcanvas-menu-item-control description-wide" data-state="<?php echo esc_attr($state); ?>">
            <button type="button" class="button navcanvas-edit-mega-menu"
                data-menu-item-id="<?php echo esc_attr($item_id); ?>"
                data-menu-item-title="<?php echo esc_attr(wp_strip_all_tags($item->title)); ?>">
                <span class="dashicons dashicons-welcome-widgets-menus" aria-hidden="true"></span>
                <span class="navcanvas-when-none"><?php esc_html_e('Create Mega Menu', 'navcanvas'); ?></span>
                <span class="navcanvas-when-design"><?php esc_html_e('Edit Mega Menu', 'navcanvas'); ?></span>
            </button>
            <span class="navcanvas-badge navcanvas-badge-active"><?php esc_html_e('Active', 'navcanvas'); ?></span>
            <span class="navcanvas-badge navcanvas-badge-disabled"><?php esc_html_e('Disabled', 'navcanvas'); ?></span>
        </div>
        <p class="navcanvas-depth-note description-wide description"><?php esc_html_e('Mega menus are available for top-level items.', 'navcanvas'); ?></p>
        <?php
    }

    public function enqueue_assets($hook) {
        if ($hook !== 'nav-menus.php' || !current_user_can(NavCanvas_Mega_Menu_Core::CAPABILITY)) {
            return;
        }

        $assets = NAVCANVAS_PLUGIN_URL . 'assets/';

        wp_enqueue_media();
        wp_enqueue_editor();
        wp_enqueue_style('navcanvas-font-awesome', $assets . 'vendor/fontawesome/css/all.min.css', [], '6.7.2');
        wp_enqueue_style('navcanvas-builder-admin', $assets . 'css/builder-admin.css', ['dashicons'], NAVCANVAS_VERSION);
        wp_enqueue_script('navcanvas-builder-samples', $assets . 'js/builder-samples.js', ['wp-i18n'], NAVCANVAS_VERSION, true);
        wp_set_script_translations('navcanvas-builder-samples', 'navcanvas');
        wp_enqueue_script('navcanvas-builder-app', $assets . 'js/builder-app.js', ['navcanvas-builder-samples', 'jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'wp-i18n'], NAVCANVAS_VERSION, true);
        wp_set_script_translations('navcanvas-builder-app', 'navcanvas');

        $config = [
            // Relative, so it works on whichever host name the admin is opened with.
            'ajax_url'        => admin_url('admin-ajax.php', 'relative'),
            'nonce'           => wp_create_nonce(NavCanvas_Mega_Menu_Core::NONCE),
            'widgets'         => $this->widgets_for_js(),
            'global_defaults' => NavCanvas_Sanitizer::GLOBAL_DEFAULTS,
            'samples_url'     => $assets . 'samples/',
            'preview_css'     => [
                add_query_arg('ver', NAVCANVAS_VERSION, $assets . 'css/frontend-mega.css'),
                $assets . 'vendor/fontawesome/css/all.min.css',
            ],
        ];

        wp_add_inline_script('navcanvas-builder-app', 'window.navcanvasBuilderConfig = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';', 'before');
    }

    public function add_builder_modal() {
        if (current_user_can(NavCanvas_Mega_Menu_Core::CAPABILITY)) {
            include NAVCANVAS_PLUGIN_DIR . 'templates/builder-modal.php';
        }
    }

    private function widgets_for_js() {
        $data = [];

        foreach (NavCanvas_Renderer::get_instance()->get_registered_widgets() as $type => $widget) {
            $sections = [];
            foreach ($widget->get_style_sections() as $section) {
                $sections[] = ['label' => $section['label'], 'fields' => $this->fields_for_js($section['fields'])];
            }

            $data[] = [
                'type'           => $type,
                'name'           => $widget->get_name(),
                'icon'           => $widget->get_icon(),
                'defaults'       => $widget->get_defaults(),
                'fields'         => $this->fields_for_js($widget->get_settings_schema()),
                'style_sections' => $sections,
                'style_config'   => array_filter($widget->get_style_config()),
            ];
        }

        return $data;
    }

    /** Ordered lists instead of maps: JavaScript objects move numeric keys (menu and category IDs) to the front. */
    private function fields_for_js(array $fields) {
        $list = [];

        foreach ($fields as $key => $field) {
            $field['key'] = $key;
            unset($field['sanitize']);

            if (isset($field['options'])) {
                $options          = is_array($field['options']) ? $field['options'] : call_user_func($field['options']);
                $field['options'] = [];
                foreach ($options as $value => $label) {
                    $field['options'][] = [(string) $value, (string) $label];
                }
            }
            if (isset($field['fields'])) {
                $field['fields'] = $this->fields_for_js($field['fields']);
            }

            $list[] = $field;
        }

        return $list;
    }
}
