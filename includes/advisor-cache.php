<?php
/** Cacheable shortcode shell / private frontend hydration. */
if (!defined('ABSPATH')) exit;

/**
 * The bootstrap and catalogue always execute against the current site state.
 * Never allow a public CDN, an HTTP cache or an extension's page cache to
 * cache either response. No nonce can be embedded in the shared shell.
 */
function tbpa_advisor_private_request() {
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0', true);
    header('Pragma: no-cache', true);
    header('CDN-Cache-Control: no-store', true);
    header('Cloudflare-CDN-Cache-Control: no-store', true);
    header_remove('Access-Control-Allow-Origin');
    header_remove('Access-Control-Allow-Credentials');
    do_action('litespeed_control_set_nocache', 'FloraSelector private AJAX');

    // Read-only, same-origin AJAX. Reject forms and cross-origin fetches,
    // including other subdomains, even if a plugin allows WordPress CORS.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || ($_SERVER['HTTP_X_FLORASELECTOR_REQUEST'] ?? '') !== '1'
        || (isset($_SERVER['HTTP_SEC_FETCH_SITE']) && !in_array($_SERVER['HTTP_SEC_FETCH_SITE'], array('same-origin','none'), true))) {
        wp_send_json_error(array('message'=>'Invalid FloraSelector request.'), 403);
    }
    if (!empty($_SERVER['HTTP_ORIGIN'])) {
        $origin = wp_parse_url($_SERVER['HTTP_ORIGIN']);
        $target = wp_parse_url(admin_url('admin-ajax.php'));
        if (!$origin || !$target || empty($origin['scheme']) || empty($origin['host']) || empty($target['scheme']) || empty($target['host'])
            || strtolower($origin['scheme']) !== strtolower($target['scheme'])
            || strtolower($origin['host']) !== strtolower($target['host'])
            || (int)($origin['port'] ?? ($origin['scheme'] === 'https' ? 443 : 80)) !== (int)($target['port'] ?? ($target['scheme'] === 'https' ? 443 : 80))) {
            wp_send_json_error(array('message'=>'Invalid FloraSelector origin.'), 403);
        }
    }
}

function tbpa_advisor_ajax_bootstrap() {
    tbpa_advisor_private_request();
    $config = tbpa_advisor_frontend_config();
    wp_send_json_success(array('html'=>tbpa_render_advisor_html(), 'config'=>$config));
}
add_action('wp_ajax_tbpa_advisor_bootstrap', 'tbpa_advisor_ajax_bootstrap');
add_action('wp_ajax_nopriv_tbpa_advisor_bootstrap', 'tbpa_advisor_ajax_bootstrap');

/**
 * Cache only the site-wide public plant catalogue and image URLs, never
 * HTML or nonces. Use the
 * site's existing persistent object cache, not WordPress autoload options.
 * Logged-in visitors and sites without an object-cache drop-in bypass it.
 */
function tbpa_advisor_catalogue_cache_key() {
    if (!wp_using_ext_object_cache() || is_user_logged_in()
        || !apply_filters('tbpa_cache_public_catalogue', true)) return '';
    $group = 'floraselector_free_catalogue';
    $generation = wp_cache_get('generation', $group);
    if (!is_string($generation) || $generation === '') {
        wp_cache_add('generation', wp_generate_uuid4(), $group);
        $generation = wp_cache_get('generation', $group);
    }
    if (!is_string($generation) || $generation === '') return '';
    $parts = array(TBPA_BUILD, $generation, tbpa_current_language('frontend'),
        'free', home_url('/'), tbpa_custom_image_url(), is_ssl());
    return 'catalogue_' . hash('sha256', serialize($parts));
}

function tbpa_advisor_catalogue_data() {
    $key = tbpa_advisor_catalogue_cache_key();
    $group = 'floraselector_free_catalogue';
    if ($key !== '') {
        $cached = wp_cache_get($key, $group);
        if (is_array($cached) && isset($cached['plants'], $cached['approvedImages'])) return $cached;
    }
    $data = array(
        'plants'=>tbpa_frontend_localized_plants(),
        'approvedImages'=>tbpa_get_local_image_map(),
    );
    // Bound lifetime and value size, particularly for 10,000-plant sites.
    // Large catalogues are served normally without attempting to cache them.
    if ($key !== '' && !empty($data['plants']) && strlen(serialize($data)) <= 2 * 1024 * 1024) {
        wp_cache_set($key, $data, $group, 300);
    }
    return $data;
}

function tbpa_advisor_ajax_catalogue() {
    tbpa_advisor_private_request();
    $data = tbpa_advisor_catalogue_data();
    $data['language'] = tbpa_current_language('frontend');
    $data['licensePlan'] = 'free';
    wp_send_json_success($data);
}
add_action('wp_ajax_tbpa_advisor_catalogue', 'tbpa_advisor_ajax_catalogue');
add_action('wp_ajax_nopriv_tbpa_advisor_catalogue', 'tbpa_advisor_ajax_catalogue');

/** Invalidate all language/plan variants by rotating a small generation key. */
function tbpa_advisor_invalidate_catalogue() {
    if (wp_using_ext_object_cache()) wp_cache_delete('generation', 'floraselector_free_catalogue');
}
function tbpa_advisor_catalogue_option_changed($option) {
    if (in_array($option, array('tbpa_plants','tbpa_custom_plants','tbpa_custom_images',
        'tbpa_active_addons','tbpa_enabled_countries','fsir_settings',
        'upload_path','upload_url_path','home','siteurl'), true)) tbpa_advisor_invalidate_catalogue();
}
add_action('added_option', 'tbpa_advisor_catalogue_option_changed');
add_action('updated_option', 'tbpa_advisor_catalogue_option_changed');
add_action('deleted_option', 'tbpa_advisor_catalogue_option_changed');
foreach (array('add_attachment','edit_attachment','delete_attachment') as $hook) {
    add_action($hook, 'tbpa_advisor_invalidate_catalogue');
}
function tbpa_advisor_catalogue_meta_changed($meta_id, $object_id, $key) {
    if (strpos($key, '_floraselector_') === 0 || in_array($key, array('_wp_attached_file','_wp_attachment_metadata'), true)) {
        tbpa_advisor_invalidate_catalogue();
    }
}
foreach (array('added_post_meta','updated_post_meta','deleted_post_meta') as $hook) {
    add_action($hook, 'tbpa_advisor_catalogue_meta_changed', 10, 3);
}
add_action('upgrader_process_complete', 'tbpa_advisor_invalidate_catalogue');

/** Repository operations may update their own SQL table, not options/meta. */
function tbpa_advisor_invalidate_after_repository_admin() {
    if (!is_admin() || !current_user_can('manage_options')) return;
    $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
    $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
    if (strpos($action, 'fsir_') === 0 || (!wp_doing_ajax() && strpos($action, 'tbpa_') === 0)
        || (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (strpos($page, 'tbpa') === 0 || strpos($page, 'floraselector') === 0 || strpos($page, 'fsir') === 0))) {
        tbpa_advisor_invalidate_catalogue();
    }
}
add_action('shutdown', 'tbpa_advisor_invalidate_after_repository_admin');
