<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Remove all designs of the current site, and of every other site on a multisite network.
 */
if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $navcanvas_site_id) {
        switch_to_blog($navcanvas_site_id);
        delete_post_meta_by_key('_navcanvas_design');
        delete_option('navcanvas_version');
        restore_current_blog();
    }
} else {
    delete_post_meta_by_key('_navcanvas_design');
    delete_option('navcanvas_version');
}
