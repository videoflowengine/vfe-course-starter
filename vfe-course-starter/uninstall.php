<?php
/** Removes only what the starter created (everything is tagged with _vfe_starter). */
defined('WP_UNINSTALL_PLUGIN') || exit;

$ids = get_posts(array(
    'post_type'   => array('vfhls_video', 'page', 'wp_navigation', 'courses', 'topics', 'lesson', 'course', 'section', 'lp_course', 'lp_lesson', 'attachment'),
    'post_status' => 'any',
    'numberposts' => -1,
    'fields'      => 'ids',
    'meta_key'    => '_vfe_starter',
));
// Post types of inactive plugins are not "registered", so also look them up directly.
global $wpdb;
$ids = array_unique(array_merge($ids, $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_vfe_starter'")));
foreach ($ids as $id) {
    wp_delete_post((int) $id, true);
}

// Put the site name, front page and menus back the way they were.
$previous = get_option('vfe_starter_previous');
if (is_array($previous)) {
    foreach (array('blogname', 'blogdescription', 'show_on_front', 'page_on_front') as $key) {
        update_option($key, $previous[$key]);
    }
    set_theme_mod('nav_menu_locations', $previous['menu_locations']);
}
if (get_option('vfe_starter_menu')) {
    wp_delete_nav_menu((int) get_option('vfe_starter_menu'));
}

require_once ABSPATH . 'wp-admin/includes/user.php';
foreach (get_users(array('meta_key' => '_vfe_starter', 'fields' => 'ID')) as $user_id) {
    wp_delete_user((int) $user_id);
}

if (get_option('vfe_starter_added_role') && !get_users(array('role' => 'pro_student', 'number' => 1))) {
    remove_role('pro_student');
}

foreach (array('vfe_starter_pending', 'vfe_starter_done', 'vfe_starter_page', 'vfe_starter_added_role', 'vfe_starter_previous', 'vfe_starter_menu') as $option) {
    delete_option($option);
}
delete_transient('vfe_starter_password');
