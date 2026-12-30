<?php
/** Only executed in the disposable WordPress CI container. */
$_SERVER['HTTP_HOST'] = '127.0.0.1:18087';
$_SERVER['SERVER_NAME'] = '127.0.0.1';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SERVER_PORT'] = '18087';
define('WP_USE_THEMES', false);
require '/var/www/html/wp-load.php';
$mode = $argv[1] ?? '';
if ($mode === 'seed') {
    set_theme_mod('sia_ancf_ai_discovery_enabled', true);
    $fixtures = [
        ['ai-test-current', 'Current public fixture', 'publish', '', '<h2>Conditions</h2><p>7.0°C <a href="https://example.org/source">Original source</a></p><table><tr><th>Metric</th><th>Value</th></tr><tr><td>Temp</td><td>7</td></tr></table>'],
        ['ai-test-draft', 'AI draft fixture', 'draft', '', 'DRAFT_SENTINEL'],
        ['ai-test-private', 'AI private fixture', 'private', '', 'PRIVATE_SENTINEL'],
        ['ai-test-protected', 'AI protected fixture', 'publish', 'fixture-password', 'PROTECTED_SENTINEL'],
        ['ai-test-noindex', 'AI noindex fixture', 'publish', '', 'NOINDEX_SENTINEL'],
    ];
    $ids = [];
    foreach ($fixtures as [$slug, $title, $status, $password, $body]) {
        $id = wp_insert_post([
            'post_type' => 'post', 'post_name' => $slug, 'post_title' => $title,
            'post_status' => $status, 'post_password' => $password, 'post_content' => $body,
        ], true);
        if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
        $ids[] = (int) $id;
        if ($slug === 'ai-test-noindex') { update_post_meta($id, '_sia_seo_noindex', '1'); }
    }
    $page = wp_insert_post(['post_type' => 'page', 'post_name' => 'ai-test-page',
        'post_title' => 'AI static page', 'post_status' => 'publish', 'post_content' => 'Public static page.'], true);
    if (is_wp_error($page)) { throw new RuntimeException($page->get_error_message()); }
    $ids[] = (int) $page;
    update_option('sia_ancf_ci_ai_fixtures', $ids);
} elseif ($mode === 'update') {
    $ids = get_option('sia_ancf_ci_ai_fixtures', []);
    wp_update_post(['ID' => $ids[0], 'post_content' => 'Updated fixture 9.5°C.']);
} elseif ($mode === 'unpublish') {
    $ids = get_option('sia_ancf_ci_ai_fixtures', []);
    wp_update_post(['ID' => $ids[0], 'post_status' => 'draft']);
} elseif ($mode === 'disable') {
    set_theme_mod('sia_ancf_ai_discovery_enabled', false);
} elseif ($mode === 'cleanup') {
    foreach (get_option('sia_ancf_ci_ai_fixtures', []) as $id) {
        wp_delete_post((int) $id, true);
    }
    delete_option('sia_ancf_ci_ai_fixtures');
    remove_theme_mod('sia_ancf_ai_discovery_enabled');
} else {
    throw new RuntimeException('Unknown disposable AI test mode.');
}
echo "PASS: AI fixture mode " . $mode . PHP_EOL;
