<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div id="navcanvas-builder" class="navcanvas-builder" role="dialog" aria-modal="true" aria-labelledby="navcanvas-builder-title" tabindex="-1" hidden>
    <header class="navcanvas-header">
        <h2 id="navcanvas-builder-title">
            <span class="navcanvas-header-label"><?php esc_html_e('Mega Menu', 'navcanvas'); ?></span>
            <span id="navcanvas-menu-item-title"></span>
        </h2>

        <div class="navcanvas-segmented" role="group" aria-label="<?php esc_attr_e('Mode', 'navcanvas'); ?>">
            <button type="button" data-mode="edit" aria-pressed="true"><?php esc_html_e('Edit', 'navcanvas'); ?></button>
            <button type="button" data-mode="preview" aria-pressed="false"><?php esc_html_e('Preview', 'navcanvas'); ?></button>
        </div>

        <div class="navcanvas-header-actions">
            <span class="navcanvas-save-status" role="status"></span>
            <label class="navcanvas-switch">
                <input type="checkbox" id="navcanvas-enabled" role="switch" checked>
                <span class="navcanvas-switch-track" aria-hidden="true"></span>
                <span><?php esc_html_e('Enabled', 'navcanvas'); ?></span>
            </label>
            <button type="button" class="navcanvas-btn navcanvas-btn-primary navcanvas-save-design"><?php esc_html_e('Save', 'navcanvas'); ?></button>
            <button type="button" class="navcanvas-btn-icon navcanvas-close-builder" aria-label="<?php esc_attr_e('Close builder', 'navcanvas'); ?>" title="<?php esc_attr_e('Close', 'navcanvas'); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
        </div>
    </header>

    <div class="navcanvas-builder-body">
        <aside class="navcanvas-panel navcanvas-panel-widgets" aria-label="<?php esc_attr_e('Widgets', 'navcanvas'); ?>">
            <div class="navcanvas-panel-head">
                <h3><?php esc_html_e('Widgets', 'navcanvas'); ?></h3>
                <input type="search" id="navcanvas-widget-search" placeholder="<?php esc_attr_e('Search widgets', 'navcanvas'); ?>" aria-label="<?php esc_attr_e('Search widgets', 'navcanvas'); ?>">
            </div>
            <div class="navcanvas-widgets-list" id="navcanvas-widgets-list"></div>
            <p class="navcanvas-panel-foot"><?php esc_html_e('Drag a widget into a column, or click it to add it to the selected column.', 'navcanvas'); ?></p>
        </aside>

        <main class="navcanvas-stage">
            <div class="navcanvas-toolbar">
                <div class="navcanvas-toolbar-group navcanvas-edit-only">
                    <button type="button" class="navcanvas-btn" data-action="add-section"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e('Section', 'navcanvas'); ?></button>
                    <button type="button" class="navcanvas-btn-icon" data-action="undo" aria-label="<?php esc_attr_e('Undo', 'navcanvas'); ?>" title="<?php esc_attr_e('Undo (Ctrl+Z)', 'navcanvas'); ?>"><span class="dashicons dashicons-undo" aria-hidden="true"></span></button>
                    <button type="button" class="navcanvas-btn-icon" data-action="redo" aria-label="<?php esc_attr_e('Redo', 'navcanvas'); ?>" title="<?php esc_attr_e('Redo (Ctrl+Shift+Z)', 'navcanvas'); ?>"><span class="dashicons dashicons-redo" aria-hidden="true"></span></button>
                </div>
                <div class="navcanvas-segmented navcanvas-preview-only" role="group" aria-label="<?php esc_attr_e('Preview width', 'navcanvas'); ?>">
                    <button type="button" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><?php esc_html_e('Desktop', 'navcanvas'); ?></button>
                    <button type="button" data-device="tablet" aria-pressed="false"><span class="dashicons dashicons-tablet" aria-hidden="true"></span><?php esc_html_e('Tablet', 'navcanvas'); ?></button>
                    <button type="button" data-device="mobile" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><?php esc_html_e('Mobile', 'navcanvas'); ?></button>
                </div>
                <div class="navcanvas-toolbar-group">
                    <button type="button" class="navcanvas-btn" data-action="global-settings"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><?php esc_html_e('Menu settings', 'navcanvas'); ?></button>
                    <details class="navcanvas-dropdown">
                        <summary class="navcanvas-btn"><?php esc_html_e('More', 'navcanvas'); ?></summary>
                        <div class="navcanvas-dropdown-menu">
                            <button type="button" data-action="templates"><?php esc_html_e('Start from a template', 'navcanvas'); ?></button>
                            <button type="button" data-action="export"><?php esc_html_e('Export design', 'navcanvas'); ?></button>
                            <button type="button" data-action="import"><?php esc_html_e('Import design', 'navcanvas'); ?></button>
                            <button type="button" data-action="remove" class="navcanvas-danger"><?php esc_html_e('Remove mega menu', 'navcanvas'); ?></button>
                        </div>
                    </details>
                    <input type="file" id="navcanvas-import-file" accept="application/json,.json" hidden>
                </div>
            </div>
            <div id="navcanvas-canvas" class="navcanvas-canvas"></div>
            <div id="navcanvas-preview" class="navcanvas-preview" hidden>
                <iframe sandbox="allow-same-origin" title="<?php esc_attr_e('Mega menu preview', 'navcanvas'); ?>"></iframe>
            </div>
        </main>

        <aside class="navcanvas-panel navcanvas-panel-settings" id="navcanvas-settings" aria-label="<?php esc_attr_e('Settings', 'navcanvas'); ?>"></aside>
    </div>

    <div class="navcanvas-toasts" aria-live="polite"></div>
</div>
