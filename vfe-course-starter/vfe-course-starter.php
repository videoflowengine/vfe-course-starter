<?php
/**
 * Plugin Name: FlowAcademy Starter (by VideoFlowEngine)
 * Description: Creates a small demo course with free and Pro-only video lessons. Delete the plugin to remove the demo content.
 * Version: 0.2.4
 * Author: VideoFlowEngine
 * License: GPLv2 or later
 *
 * Needs the VideoFlowEngine HLS Streaming plugin (1.1.2+). Tutor LMS is optional:
 * without it you get a demo page, with it you also get a course.
 */
defined('ABSPATH') || exit;

// A public sample stream hosted by VideoFlowEngine. No account or credits needed to play it.
const VFE_STARTER_STREAM = 'https://pub-903df779eda44b0794a93cde3435f07a.r2.dev/demo/hls/master.m3u8';
const VFE_STARTER_FLAG   = '_vfe_starter';
const VFE_STARTER_ROLE   = 'pro_student';

// Change these two lines to rename the demo school.
const VFE_STARTER_NAME    = 'FlowAcademy';
const VFE_STARTER_TAGLINE = 'Video courses with free and Pro lessons';

register_activation_hook(__FILE__, 'vfe_starter_activate');
add_action('admin_init', 'vfe_starter_seed');
add_action('admin_notices', 'vfe_starter_notice');

function vfe_starter_activate() {
    update_option('vfe_starter_pending', 1);
}

/** Runs on the first admin request after activation, once the other plugins are loaded. */
function vfe_starter_seed() {
    if (!get_option('vfe_starter_pending') || !current_user_can('manage_options')) return;
    if (!function_exists('vfhls_user_can_view')) return; // wait for VideoFlowEngine 1.1.2+
    delete_option('vfe_starter_pending');
    vfe_starter_build();
}

function vfe_starter_build() {
    if (get_option('vfe_starter_done')) return;

    if (!get_role(VFE_STARTER_ROLE)) {
        add_role(VFE_STARTER_ROLE, 'Pro Student', array('read' => true));
        update_option('vfe_starter_added_role', 1);
    }

    $lessons = array(
        array('title' => 'Welcome to the course (free)', 'access' => 'everyone'),
        array('title' => 'Your first steps (free, log in)', 'access' => 'logged_in'),
        array('title' => 'Advanced lesson (Pro students)', 'access' => 'role:' . VFE_STARTER_ROLE),
    );

    foreach ($lessons as $i => $lesson) {
        $video_id = vfe_starter_post(array('post_type' => 'vfhls_video', 'post_title' => $lesson['title']));
        update_post_meta($video_id, 'vfhls_status', 'ready');
        update_post_meta($video_id, 'vfhls_progress', 100);
        update_post_meta($video_id, 'vfhls_url', VFE_STARTER_STREAM);
        update_post_meta($video_id, 'vfhls_access', $lesson['access']);
        $lessons[$i]['content'] = '[vfhls_player id="' . $video_id . '"]';
    }

    $page = '';
    foreach ($lessons as $lesson) {
        $page .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html($lesson['title']) . "</h2>\n<!-- /wp:heading -->\n"
            . "<!-- wp:shortcode -->\n" . $lesson['content'] . "\n<!-- /wp:shortcode -->\n";
    }
    $page_id = vfe_starter_post(array('post_type' => 'page', 'post_title' => 'Free vs Pro demo', 'post_name' => 'course-demo', 'post_content' => $page));
    update_option('vfe_starter_page', $page_id);

    if (post_type_exists('courses')) {
        vfe_starter_build_course($lessons);
    }

    $password = defined('VFE_STARTER_DEMO_PASSWORD') ? VFE_STARTER_DEMO_PASSWORD : wp_generate_password(14, false);
    vfe_starter_user('free_student', 'subscriber', $password);
    vfe_starter_user('pro_student', VFE_STARTER_ROLE, $password);
    set_transient('vfe_starter_password', $password, DAY_IN_SECONDS);

    if (vfe_starter_is_fresh_site()) {
        vfe_starter_build_site($page_id);
    }
    flush_rewrite_rules();

    if (defined('VFE_STARTER_DEMO_PASSWORD')) { // online demo: no upload or review prompts for sample videos
        update_option('vfhls_review_dismissed', true);
        update_option('vfhls_first_ready_toast_dismissed', 1);
        update_user_meta(get_current_user_id(), '_tutor_tour_completed', 1);
    }
    update_option('vfe_starter_done', 1);
}

/** Only a brand-new site gets renamed and re-arranged; a real site is left as it is. */
function vfe_starter_is_fresh_site() {
    return get_option('show_on_front') === 'posts' && (int) wp_count_posts('post')->publish <= 1;
}

/** Site name, home page and a short header menu. Previous values are saved for removal. */
function vfe_starter_build_site($demo_page_id) {
    $courses_url = post_type_exists('courses') ? get_post_type_archive_link('courses') : '';

    update_option('vfe_starter_previous', array(
        'blogname'        => get_option('blogname'),
        'blogdescription' => get_option('blogdescription'),
        'show_on_front'   => get_option('show_on_front'),
        'page_on_front'   => get_option('page_on_front'),
        'menu_locations'  => get_theme_mod('nav_menu_locations'),
    ));
    update_option('blogname', VFE_STARTER_NAME);
    update_option('blogdescription', VFE_STARTER_TAGLINE);

    $links = array();
    if ($courses_url) {
        $links[] = array('Courses', $courses_url);
    }
    $links[] = array('Free vs Pro demo', get_permalink($demo_page_id));

    $home_id = vfe_starter_post(array(
        'post_type'    => 'page',
        'post_title'   => 'Learn with video, at your own pace',
        'post_name'    => 'home',
        'post_content' => vfe_starter_home_content($links),
    ));
    update_option('show_on_front', 'page');
    update_option('page_on_front', $home_id);

    array_unshift($links, array('Home', home_url('/')));
    $links[] = array('Log in', wp_login_url(home_url('/')));
    vfe_starter_menu($links);
}

function vfe_starter_home_content($links) {
    $buttons = '';
    foreach ($links as $link) {
        $buttons .= '<!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="'
            . esc_url($link[1]) . '">' . esc_html($link[0] === 'Courses' ? 'Browse courses' : 'Try the free vs Pro demo') . '</a></div><!-- /wp:button -->';
    }

    $cards = '';
    foreach (array(
        array('Free lessons', 'Anyone can watch. A good way to let visitors sample your teaching.'),
        array('Members', 'Visible after logging in, for example once someone registers.'),
        array('Pro students', 'Only for students with the Pro Student role.'),
    ) as $card) {
        $cards .= '<!-- wp:column --><div class="wp-block-column"><!-- wp:heading {"level":3} --><h3 class="wp-block-heading">' . esc_html($card[0])
            . '</h3><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html($card[1]) . '</p><!-- /wp:paragraph --></div><!-- /wp:column -->';
    }

    $try = '';
    if (defined('VFE_STARTER_DEMO_PASSWORD')) { // public online demo only
        $try = '<!-- wp:paragraph --><p>Try it: log in as <code>free_student</code> or <code>pro_student</code>, password <code>'
            . esc_html(VFE_STARTER_DEMO_PASSWORD) . '</code>.</p><!-- /wp:paragraph -->';
    }

    return '<!-- wp:paragraph --><p>A starter course website: free previews, member lessons and paid lessons, with fast video streaming.</p><!-- /wp:paragraph -->'
        . '<!-- wp:buttons --><div class="wp-block-buttons">' . $buttons . '</div><!-- /wp:buttons -->'
        . '<!-- wp:columns --><div class="wp-block-columns">' . $cards . '</div><!-- /wp:columns -->'
        . $try
        . '<!-- wp:paragraph {"fontSize":"small"} --><p class="has-small-font-size">Video by <a href="https://wordpress.org/plugins/videoflowengine-hls-streaming/">VideoFlowEngine</a>.</p><!-- /wp:paragraph -->';
}

/** Block themes read the newest wp_navigation post; classic themes (such as Astra) use a menu. */
function vfe_starter_menu($links) {
    $blocks = '';
    foreach ($links as $link) {
        $blocks .= '<!-- wp:navigation-link ' . wp_json_encode(array('label' => $link[0], 'url' => $link[1], 'kind' => 'custom')) . " /-->\n";
    }
    vfe_starter_post(array('post_type' => 'wp_navigation', 'post_title' => VFE_STARTER_NAME . ' menu', 'post_content' => wp_slash($blocks)));

    $menu_id = wp_create_nav_menu(VFE_STARTER_NAME . ' menu');
    if (is_wp_error($menu_id)) return;
    update_option('vfe_starter_menu', $menu_id);
    foreach ($links as $link) {
        wp_update_nav_menu_item($menu_id, 0, array(
            'menu-item-title'  => $link[0],
            'menu-item-url'    => $link[1],
            'menu-item-status' => 'publish',
        ));
    }
    $locations = (array) get_theme_mod('nav_menu_locations');
    foreach (array_keys(get_registered_nav_menus()) as $location) {
        if (strpos($location, 'primary') !== false || strpos($location, 'mobile') !== false) {
            $locations[$location] = $menu_id;
        }
    }
    set_theme_mod('nav_menu_locations', $locations);
}

/** Tutor LMS: course -> topic -> lessons. The course is public so visitors can see the lock. */
function vfe_starter_build_course($lessons) {
    $author = vfe_starter_instructor();
    $course_id = vfe_starter_post(array(
        'post_author'  => $author,
        'post_type'    => 'courses',
        'post_title'   => 'Video Basics: free and Pro lessons',
        'post_content' => 'Two free lessons and one for Pro students.',
    ));
    update_post_meta($course_id, '_tutor_is_public_course', 'yes');

    $topic_id = vfe_starter_post(array('post_author' => $author, 'post_type' => 'topics', 'post_title' => 'Getting started', 'post_parent' => $course_id, 'menu_order' => 1));
    foreach ($lessons as $i => $lesson) {
        $lesson_id = vfe_starter_post(array(
            'post_author'  => $author,
            'post_type'    => 'lesson',
            'post_title'   => $lesson['title'],
            'post_content' => 'The video above is a VideoFlowEngine shortcode set as this lesson\'s video.',
            'post_parent'  => $topic_id,
            'menu_order'   => $i + 1,
        ));
        // Tutor LMS lesson video, source "Shortcode": keeps "Who can watch" working.
        update_post_meta($lesson_id, '_video', array(
            'source'           => 'shortcode',
            'source_video_id'  => 0, // Tutor reads this for every source; without it PHP warns
            'source_shortcode' => $lesson['content'],
            'runtime'          => array('hours' => '00', 'minutes' => '01', 'seconds' => '57'), // the demo clip
        ));
    }
}

function vfe_starter_post($args) {
    $id = wp_insert_post(array_merge(array('post_status' => 'publish'), $args));
    update_post_meta($id, VFE_STARTER_FLAG, 1);
    return $id;
}

/** The name shown as the course author. Its password is random and never displayed. */
function vfe_starter_instructor() {
    $existing = username_exists('flowacademy_team');
    if ($existing) return (int) $existing;
    $id = wp_insert_user(array(
        'user_login'   => 'flowacademy_team',
        'user_pass'    => wp_generate_password(32),
        'display_name' => VFE_STARTER_NAME . ' Team',
        'nickname'     => VFE_STARTER_NAME . ' Team',
        'role'         => 'subscriber',
    ));
    if (is_wp_error($id)) return get_current_user_id();
    update_user_meta($id, VFE_STARTER_FLAG, 1);
    return $id;
}

/** Never touches an existing account with the same name. */
function vfe_starter_user($login, $role, $password) {
    if (username_exists($login)) return;
    $id = wp_insert_user(array('user_login' => $login, 'user_pass' => $password, 'role' => $role));
    if (!is_wp_error($id)) {
        update_user_meta($id, VFE_STARTER_FLAG, 1);
        update_user_meta($id, '_tutor_tour_completed', 1); // skip Tutor LMS's welcome tour popup
    }
}

function vfe_starter_notice() {
    if (!current_user_can('manage_options')) return;

    if (get_option('vfe_starter_pending')) {
        echo '<div class="notice notice-warning"><p><strong>Course Starter:</strong> activate VideoFlowEngine HLS Streaming (1.1.2 or newer) to create the demo content.</p></div>';
        return;
    }

    $password = get_transient('vfe_starter_password');
    if (!$password) return;
    printf(
        '<div class="notice notice-success"><p><strong>Demo course ready.</strong> <a href="%s">Open the demo page</a>. Test students: <code>free_student</code> and <code>pro_student</code>, password <code>%s</code>. Delete this plugin to remove the demo content and students.</p></div>',
        esc_url(get_permalink((int) get_option('vfe_starter_page'))),
        esc_html($password)
    );
}
