<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX endpoints of the builder. All of them require a nonce and the capability to edit menus.
 */
class NavCanvas_Mega_Menu_Core {

    const NONCE      = 'navcanvas_builder';
    const CAPABILITY = 'edit_theme_options';
    const MAX_BYTES  = 1048576;

    public function __construct() {
        add_action('wp_ajax_navcanvas_load_mega_menu', [$this, 'load']);
        add_action('wp_ajax_navcanvas_save_mega_menu', [$this, 'save']);
        add_action('wp_ajax_navcanvas_delete_mega_menu', [$this, 'delete']);
        add_action('wp_ajax_navcanvas_preview_mega_menu', [$this, 'preview']);
    }

    public function load() {
        $this->authorize();
        wp_send_json_success(['design' => NavCanvas_Design::get($this->menu_item_id())]);
    }

    public function save() {
        $this->authorize();

        if (!NavCanvas_Design::save($this->menu_item_id(), $this->posted_design())) {
            $this->fail(__('The mega menu could not be saved.', 'navcanvas'), 500);
        }

        wp_send_json_success();
    }

    public function delete() {
        $this->authorize();
        NavCanvas_Design::delete($this->menu_item_id());
        wp_send_json_success();
    }

    public function preview() {
        $this->authorize();

        $design = NavCanvas_Sanitizer::design($this->posted_design());

        wp_send_json_success([
            'css'  => NavCanvas_Style_Generator::generate($design, 'navcanvas-mm-preview'),
            'html' => NavCanvas_Renderer::get_instance()->render_mega_menu($design, 'navcanvas-mm-preview'),
        ]);
    }

    private function authorize() {
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
            $this->fail(__('Your session has expired. Reload the page and try again.', 'navcanvas'), 403);
        }
        if (!current_user_can(self::CAPABILITY)) {
            $this->fail(__('You are not allowed to edit menus.', 'navcanvas'), 403);
        }
    }

    /** Designs may only be attached to menu items, never to an arbitrary post. */
    private function menu_item_id() {
        $id = isset($_POST['menu_item_id']) ? absint($_POST['menu_item_id']) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked in authorize().

        if (!$id || get_post_type($id) !== 'nav_menu_item') {
            $this->fail(__('Invalid menu item.', 'navcanvas'), 400);
        }

        return $id;
    }

    private function posted_design() {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked in authorize(). JSON must be decoded first; every value then goes through NavCanvas_Sanitizer::design().
        $json = isset($_POST['design_data']) && is_string($_POST['design_data']) ? wp_unslash($_POST['design_data']) : '';

        if (strlen($json) > self::MAX_BYTES) {
            $this->fail(__('This mega menu is too large to save.', 'navcanvas'), 413);
        }

        $data = json_decode($json, true, 32);

        if (!is_array($data) || !isset($data['sections']) || !is_array($data['sections'])) {
            $this->fail(__('Invalid design data.', 'navcanvas'), 400);
        }

        return $data;
    }

    private function fail($message, $status) {
        wp_send_json_error(['message' => $message], $status);
    }
}
