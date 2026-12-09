<?php
/**
 * Plugin Name: FlowAcademy Starter (by VideoFlowEngine)
 * Description: Creates a small demo course with free and Pro-only video lessons. Delete the plugin to remove the demo content.
 * Version: 0.5.0
 * Author: VideoFlowEngine
 * License: GPLv2 or later
 *
 * Needs the VideoFlowEngine HLS Streaming plugin (1.1.2+). Tutor LMS, LifterLMS, Sensei LMS or LearnPress is optional:
 * without one you get a demo page, with one you also get a course.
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
add_action('wp_head', 'vfe_starter_front_css');
add_filter('the_content', 'vfe_starter_course_hero', 5);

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
        array('title' => 'Welcome to the course (free)', 'access' => 'everyone',
              'blurb' => 'Start here. This lesson is free for everyone, so visitors can sample your teaching before they sign up.'),
        array('title' => 'Your first steps (free, log in)', 'access' => 'logged_in',
              'blurb' => 'This lesson needs a log-in. A visitor sees a locked message; a registered student sees the player.'),
        array('title' => 'Advanced lesson (Pro students)', 'access' => 'role:' . VFE_STARTER_ROLE,
              'blurb' => 'The advanced lesson is reserved for Pro students. Free students see it locked until they are given the Pro Student role.'),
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

    $password = defined('VFE_STARTER_DEMO_PASSWORD') ? VFE_STARTER_DEMO_PASSWORD : wp_generate_password(14, false);
    vfe_starter_user('free_student', 'subscriber', $password);
    vfe_starter_user('pro_student', VFE_STARTER_ROLE, $password);
    set_transient('vfe_starter_password', $password, DAY_IN_SECONDS);

    if (post_type_exists('courses')) {
        vfe_starter_build_course($lessons);             // Tutor LMS
    } elseif (function_exists('llms_enroll_student')) {
        vfe_starter_build_lifterlms($lessons);          // LifterLMS
    } elseif (vfe_starter_has_sensei()) {
        vfe_starter_build_sensei($lessons);             // Sensei LMS
    } elseif (vfe_starter_has_learnpress()) {
        vfe_starter_build_learnpress($lessons);         // LearnPress
    }

    if (vfe_starter_is_fresh_site()) {
        vfe_starter_build_site($page_id);
    }
    flush_rewrite_rules();

    if (defined('VFE_STARTER_DEMO_PASSWORD')) { // online demo: no upload or review prompts for sample videos
        update_option('vfhls_review_dismissed', true);
        update_option('vfhls_first_ready_toast_dismissed', 1);
        update_user_meta(get_current_user_id(), '_tutor_tour_completed', 1);
        delete_option('_llms_first_time_setup_redirect'); // LifterLMS setup wizard
        delete_option('sensei_activation_redirect');      // Sensei setup wizard
    }
    update_option('vfe_starter_done', 1);
}

/** Only a brand-new site gets renamed and re-arranged; a real site is left as it is. */
function vfe_starter_is_fresh_site() {
    return get_option('show_on_front') === 'posts' && (int) wp_count_posts('post')->publish <= 1;
}

/** Site name, home page and a short header menu. Previous values are saved for removal. */
function vfe_starter_build_site($demo_page_id) {
    $courses_url = vfe_starter_courses_url();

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
    $banner = '';
    $banner_id = vfe_starter_sideload('home.jpg', 'flowacademy-home.jpg', 0, 'FlowAcademy lessons');
    if ($banner_id) {
        $banner = '<!-- wp:image {"id":' . $banner_id . ',"sizeSlug":"large","linkDestination":"none"} --><figure class="wp-block-image size-large"><img src="'
            . esc_url(wp_get_attachment_image_url($banner_id, 'large')) . '" alt="Three sample lessons: free, members and Pro" class="wp-image-' . $banner_id . '"/></figure><!-- /wp:image -->';
    }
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
        . $banner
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
        'post_content' => vfe_starter_course_description(),
    ));
    update_post_meta($course_id, '_tutor_is_public_course', 'yes');
    vfe_starter_course_image($course_id);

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

/** Where the list of courses lives, for the home page button and the menu. Empty when there is no LMS. */
function vfe_starter_courses_url() {
    if (post_type_exists('courses')) {
        return get_post_type_archive_link('courses');           // Tutor LMS
    }
    if (vfe_starter_has_sensei()) {
        return (string) get_post_type_archive_link('course');   // Sensei LMS
    }
    if (vfe_starter_has_learnpress()) {
        $page = function_exists('learn_press_get_page_link') ? learn_press_get_page_link('courses') : '';
        return $page ? (string) $page : (string) get_post_type_archive_link('lp_course');   // LearnPress
    }
    if (function_exists('llms_enroll_student')) {               // LifterLMS: catalog page if set up, else the course archive
        $page = function_exists('llms_get_page_url') ? (string) llms_get_page_url('courses') : '';
        return $page ? $page : (string) get_post_type_archive_link('course');
    }
    return '';
}

/**
 * LifterLMS: course -> section -> lessons. LifterLMS lessons take their video from the lesson
 * content, so the VideoFlowEngine shortcode goes straight into it and "Who can watch" keeps working.
 * Every lesson is marked as a free preview so visitors can open the page and see the lock.
 */
function vfe_starter_build_lifterlms($lessons) {
    $author = vfe_starter_instructor();
    $course_id = vfe_starter_post(array(
        'post_author'  => $author,
        'post_type'    => 'course',
        'post_title'   => 'Video Basics: free and Pro lessons',
        'post_content' => vfe_starter_course_description(),
    ));

    update_post_meta($course_id, '_llms_length', '6 minutes'); // three lessons of about two minutes each
    wp_set_object_terms($course_id, 'Beginner', 'course_difficulty');
    vfe_starter_course_image($course_id);

    $section_id = vfe_starter_post(array('post_author' => $author, 'post_type' => 'section', 'post_title' => 'Getting started'));
    update_post_meta($section_id, '_llms_parent_course', $course_id);
    update_post_meta($section_id, '_llms_order', 1);

    foreach ($lessons as $i => $lesson) {
        $lesson_id = vfe_starter_post(array(
            'post_author'  => $author,
            'post_type'    => 'lesson',
            'post_title'   => $lesson['title'],
            'post_content' => vfe_starter_access_pill($lesson['access'])
                . '<!-- wp:paragraph --><p>' . esc_html($lesson['blurb']) . "</p><!-- /wp:paragraph -->\n"
                . "<!-- wp:shortcode -->\n" . $lesson['content'] . "\n<!-- /wp:shortcode -->\n"
                . "<!-- wp:paragraph --><p class=\"vfe-note\">The sample video is a public demo clip. In your own course, upload your video in VideoFlowEngine, set who can watch it, and paste its shortcode here.</p><!-- /wp:paragraph -->",
        ));
        update_post_meta($lesson_id, '_llms_parent_course', $course_id);
        update_post_meta($lesson_id, '_llms_parent_section', $section_id);
        update_post_meta($lesson_id, '_llms_order', $i + 1);
        update_post_meta($lesson_id, '_llms_free_lesson', 'yes');
    }

    // Enroll the two test students so Mark Complete and progress work for them.
    foreach (array('free_student', 'pro_student') as $login) {
        $user = get_user_by('login', $login);
        if ($user) {
            llms_enroll_student($user->ID, $course_id, 'vfe_starter');
        }
    }
}

/** Adds a picture bundled with this plugin to the media library, tagged for removal. Returns the attachment id or 0. */
function vfe_starter_sideload($file_name, $upload_name, $parent_id, $title) {
    $file = plugin_dir_path(__FILE__) . 'assets/' . $file_name;
    if (!file_exists($file)) return 0;
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    $tmp = wp_tempnam($file_name);
    if (!$tmp || !copy($file, $tmp)) return 0;
    $id = media_handle_sideload(array('name' => $upload_name, 'tmp_name' => $tmp), $parent_id, $title);
    if (is_wp_error($id)) {
        @unlink($tmp);
        return 0;
    }
    update_post_meta($id, VFE_STARTER_FLAG, 1);
    return (int) $id;
}

/** The course card image. */
function vfe_starter_course_image($course_id) {
    $id = vfe_starter_sideload('course.jpg', 'flowacademy-course.jpg', $course_id, 'Video Basics course');
    if ($id) set_post_thumbnail($course_id, $id);
}

/** Short course description (block markup) shared by the Tutor and LifterLMS courses. */
function vfe_starter_course_description() {
    return '<!-- wp:paragraph --><p>A short sample course that shows how video lessons can be free for everyone, free after logging in, or kept for paying students. '
        . 'It uses a public sample video, so you can try every access level without uploading anything.</p><!-- /wp:paragraph -->'
        . '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">What you will see</h3><!-- /wp:heading -->'
        . '<!-- wp:list --><ul class="wp-block-list"><li>A free lesson that anyone can watch, a good preview for visitors</li>'
        . '<li>A member lesson, shown once someone has logged in</li>'
        . '<li>A Pro lesson, only for students with the Pro Student role</li></ul><!-- /wp:list -->';
}

/** A small label above the video saying who can watch this lesson. */
function vfe_starter_access_pill($access) {
    if ($access === 'everyone') {
        $label = 'Free for everyone';
        $class = 'free';
    } elseif ($access === 'logged_in') {
        $label = 'Free with a log-in';
        $class = 'members';
    } else {
        $label = 'Pro students only';
        $class = 'pro';
    }
    return '<!-- wp:paragraph --><p class="vfe-pill vfe-pill-' . $class . '">' . esc_html($label) . '</p><!-- /wp:paragraph -->' . "\n";
}

/** LifterLMS does not show the course image on the course page, so put it on top of the description. */
function vfe_starter_course_hero($content) {
    if (!is_singular('course') || !in_the_loop() || !is_main_query()) return $content;
    if (!get_post_meta(get_the_ID(), VFE_STARTER_FLAG, true)) return $content;
    $image = get_the_post_thumbnail(get_the_ID(), 'large', array('class' => 'vfe-hero', 'alt' => ''));
    return $image ? $image . $content : $content;
}

/** Hides small clutter (likes, byline, comment link, FREE badges) and enlarges titles on the demo's own pages and course list. Nothing else is touched. */
function vfe_starter_front_css() {
    $mine    = is_singular() && get_post_meta(get_queried_object_id(), VFE_STARTER_FLAG, true);
    $archive = is_post_type_archive(array('course', 'courses', 'lp_course')) || (function_exists('learn_press_is_courses') && learn_press_is_courses());
    if (!$mine && !$archive) return;
    $css = <<<'CSS'
.llms-favorite-wrapper,.entry-meta,.ast-single-post-order .entry-meta{display:none!important}
.entry-title{font-size:2rem;line-height:1.2;color:#0F172A}
.vfe-hero{display:block;width:100%;height:auto;border-radius:14px;margin:0 0 22px}
.vfe-pill{display:block;width:fit-content!important;max-width:fit-content!important;clear:both;font-size:12px;font-weight:700;letter-spacing:.02em;padding:5px 12px;border-radius:999px;margin:0 auto 12px 0!important}
/* Sensei Learning Mode: the demo's own pill and lock message say who can watch, so hide Sensei's generic "preview lesson / register" box and the "Preview" tags */
.sensei-course-theme-locked-lesson-notice,.sensei-lms-course-navigation-lesson__extra{display:none!important}
.single-course article.lesson h2,.single-course article.lesson h2 a{font-size:1.25rem!important;line-height:1.3;margin:0 0 4px}
.single-course article.lesson h2 a,.single-course .send-message-button,.single-course article.lesson .lesson-meta a{text-decoration:none!important}
.single-course article.lesson{padding:14px 0}
.vfe-pill-free{background:#DCFCE7;color:#166534}.vfe-pill-members{background:#DBEAFE;color:#1E40AF}.vfe-pill-pro{background:#F3E8FF;color:#6B21A8}
.vfe-note{color:#64748B;font-size:15px;margin-top:14px}
.single-course .llms-meta-info{display:flex;flex-wrap:wrap;align-items:center;gap:10px 32px;margin:0 0 26px;padding:18px 22px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:12px}
.single-course .llms-meta-info .llms-meta-title{width:100%;margin:0;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#64748B}
.single-course .llms-meta-info .llms-meta p{margin:0}
.single-course .llms-instructor-info{width:100%}
.single-course .llms-instructor-info .llms-instructors .llms-author{display:flex;flex-wrap:wrap;align-items:center;gap:0 14px;border:0!important;padding:0;margin:0;text-align:left}
.single-course .llms-instructor-info .llms-instructors .llms-author .avatar{width:52px;height:52px;margin:0!important;position:static!important;border-width:2px}
.single-course .llms-instructor-info .llms-author-info.name{font-weight:700;font-size:16px;color:#0F172A}
.single-course .llms-instructor-info .llms-author-info.label{font-size:13px;color:#64748B}
body .llms-syllabus-wrapper .llms-section-title{background:linear-gradient(135deg,#0F172A,#1E293B)!important;color:#fff!important;border-radius:12px 12px 0 0;padding:14px 20px;margin:0;font-size:18px}
.llms-syllabus-wrapper .llms-lesson-preview{background:#fff;border:1px solid #E2E8F0;border-top:0}
.llms-syllabus-wrapper .llms-lesson-preview:hover{background:#F8FAFC}
.llms-syllabus-wrapper a.llms-lesson-link,.llms-syllabus-wrapper a.llms-lesson-link:hover,.llms-syllabus-wrapper a.llms-lesson-link *,.llms-course-navigation a.llms-lesson-link,.llms-course-navigation a.llms-lesson-link *{text-decoration:none!important;border-bottom:0!important;box-shadow:none}
.llms-syllabus-wrapper .llms-lesson-preview-row{display:flex!important;align-items:center;gap:14px;padding:18px 20px}
.llms-syllabus-wrapper .llms-main{order:1!important;flex:1;float:none!important;width:auto!important}
.llms-syllabus-wrapper .llms-extra{order:2!important;margin-left:auto;display:flex!important;align-items:center;gap:14px;float:none!important;width:auto!important}
.llms-syllabus-wrapper .llms-lesson-title{font-size:17px;font-weight:600;color:#0F172A}
.llms-syllabus-wrapper .llms-lesson-counter{font-size:13px;color:#94A3B8}
.llms-syllabus-wrapper .llms-icon-free{font-size:0!important;background:none!important;padding:0!important;border:0!important}
.llms-syllabus-wrapper .llms-icon-free::after{content:"Free";font-size:12px;font-weight:700;padding:5px 12px;border-radius:999px;background:#DCFCE7;color:#166534}
.llms-syllabus-wrapper .llms-lesson-preview:nth-of-type(2) .llms-icon-free::after{content:"Members";background:#DBEAFE;color:#1E40AF}
.llms-syllabus-wrapper .llms-lesson-preview:nth-of-type(3) .llms-icon-free::after{content:"Pro";background:#F3E8FF;color:#6B21A8}
.single-lesson .llms-parent-course-link{margin:0 0 18px;font-size:14px;color:#64748B}
.single-lesson .llms-parent-course-link a{font-weight:600;text-decoration:none}
.single-lesson .vfhls-player-wrap{border-radius:14px;overflow:hidden;box-shadow:0 12px 32px rgba(15,23,42,.18);margin:4px 0 12px}
.llms-course-navigation{display:flex;gap:16px;margin:28px 0 0}
.llms-course-navigation .llms-course-nav{flex:1;float:none;width:auto}
.llms-course-navigation .llms-lesson-preview{height:100%;background:#fff;border:1px solid #E2E8F0;border-radius:12px;padding:18px 20px}
.llms-course-navigation .llms-lesson-preview:hover{box-shadow:0 8px 22px rgba(15,23,42,.10);border-color:#CBD5E1}
.llms-course-navigation .llms-pre-text{font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:#64748B;margin-bottom:4px}
.llms-course-navigation .llms-lesson-title{font-weight:700;color:#0F172A}
.llms-course-navigation .llms-next-lesson{text-align:right}
.llms-course-navigation .llms-icon-free{display:none!important}
@media (max-width:640px){.llms-course-navigation{flex-direction:column}.llms-course-navigation .llms-next-lesson{text-align:left}}
CSS;
    echo '<style id="vfe-starter-css">' . $css . '</style>' . "\n";
}

/** Sensei LMS shares the "course" and "lesson" post type names with LifterLMS, so detect it by its own function. */
function vfe_starter_has_sensei() {
    return function_exists('Sensei') && class_exists('Sensei_Course_Enrolment_Manager');
}

/**
 * Sensei LMS: course -> lessons. Lessons are attached through Sensei's own repository (it keeps the
 * course link and the order in its own fields). Every lesson is a free preview so visitors can open
 * the page and see the lock; the two test students are enrolled so progress works for them.
 */
function vfe_starter_build_sensei($lessons) {
    $author = vfe_starter_instructor();
    $course_id = vfe_starter_post(array(
        'post_author'  => $author,
        'post_type'    => 'course',
        'post_title'   => 'Video Basics: free and Pro lessons',
        'post_content' => vfe_starter_course_description(),
    ));
    vfe_starter_course_image($course_id);

    $lesson_ids = array();
    foreach ($lessons as $i => $lesson) {
        $lesson_id = vfe_starter_post(array(
            'post_author'  => $author,
            'post_type'    => 'lesson',
            'post_title'   => $lesson['title'],
            'post_excerpt' => $lesson['blurb'],
            'post_content' => vfe_starter_access_pill($lesson['access'])
                . '<!-- wp:paragraph --><p>' . esc_html($lesson['blurb']) . "</p><!-- /wp:paragraph -->\n"
                . "<!-- wp:shortcode -->\n" . $lesson['content'] . "\n<!-- /wp:shortcode -->\n"
                . "<!-- wp:paragraph --><p class=\"vfe-note\">The sample video is a public demo clip. In your own course, upload your video in VideoFlowEngine, set who can watch it, and paste its shortcode here.</p><!-- /wp:paragraph -->",
        ));
        Sensei()->course_lessons_repository->attach_lesson($lesson_id, $course_id);
        Sensei()->course_lessons_repository->set_lesson_order($lesson_id, $course_id, $i + 1);
        update_post_meta($lesson_id, '_lesson_preview', 'preview');   // free preview: visitors can open the page
        update_post_meta($lesson_id, '_lesson_length', 2);            // minutes, about the length of the sample clip
        $lesson_ids[] = $lesson_id;
    }
    Sensei()->course_lessons_repository->set_root_lesson_order($course_id, $lesson_ids);

    $provider = Sensei_Course_Enrolment_Manager::instance()->get_manual_enrolment_provider();
    if ($provider) {
        foreach (array('free_student', 'pro_student') as $login) {
            $user = get_user_by('login', $login);
            if ($user) {
                $provider->enrol_learner($user->ID, $course_id);
            }
        }
    }
}

/** LearnPress: its course type is "lp_course" and it has its own section model. */
function vfe_starter_has_learnpress() {
    return defined('LP_COURSE_CPT') && class_exists('LearnPress\Models\CoursePostModel');
}

/**
 * LearnPress: course -> one section -> lessons. The section and its lessons go through LearnPress's own
 * models, which keep their own tables. Every lesson is a free preview so visitors can open the page and
 * see the lock; the video plugin decides who gets the player.
 */
function vfe_starter_build_learnpress($lessons) {
    $author = vfe_starter_instructor();
    // The course goes through LearnPress's own service: it only reads duration and level correctly when
    // they are given at creation. Duration 0 means "Lifetime", so students never lose access.
    $course = \LearnPress\Services\CourseService::instance()->create_info_main(array(
        'post_author'    => $author,
        'post_type'      => 'lp_course',
        'post_status'    => 'publish',
        'post_title'     => 'Video Basics: free and Pro lessons',
        'post_content'   => vfe_starter_course_description(),
        'comment_status' => 'closed',
        'ping_status'    => 'closed',
        'meta_input'     => array('_lp_duration' => '0 minute', '_lp_level' => 'all', VFE_STARTER_FLAG => 1),
    ));
    $course_id = $course->get_id();
    if (!$course_id) return;
    vfe_starter_course_image($course_id);

    $section = $course->add_section(array('section_name' => 'Lessons'));

    $items = array();
    foreach ($lessons as $lesson) {
        $lesson_id = vfe_starter_post(array(
            'post_author'  => $author,
            'post_type'    => 'lp_lesson',
            'post_title'   => $lesson['title'],
            'post_excerpt' => $lesson['blurb'],
            'post_content' => vfe_starter_access_pill($lesson['access'])
                . '<!-- wp:paragraph --><p>' . esc_html($lesson['blurb']) . "</p><!-- /wp:paragraph -->\n"
                . "<!-- wp:shortcode -->\n" . $lesson['content'] . "\n<!-- /wp:shortcode -->\n"
                . "<!-- wp:paragraph --><p class=\"vfe-note\">The sample video is a public demo clip. In your own course, upload your video in VideoFlowEngine, set who can watch it, and paste its shortcode here.</p><!-- /wp:paragraph -->",
        ));
        update_post_meta($lesson_id, '_lp_preview', 'yes');   // free preview: visitors can open the page
        update_post_meta($lesson_id, '_lp_duration', '2 minute');
        $items[] = array('id' => $lesson_id, 'type' => 'lp_lesson');
    }
    if ($section) {
        $section->add_items(array('items' => $items));
    }
}

function vfe_starter_post($args) {
    $id = wp_insert_post(array_merge(array('post_status' => 'publish', 'comment_status' => 'closed', 'ping_status' => 'closed'), $args));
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
