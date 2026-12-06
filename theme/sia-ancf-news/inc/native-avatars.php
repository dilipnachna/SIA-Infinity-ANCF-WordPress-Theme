<?php
/** Native profile avatar picker with legacy attachment-ID compatibility. */
if (!defined('ABSPATH')) { exit; }
add_filter('pre_get_avatar_data', static function (array $args, $subject): array {
    if (class_exists('WP_User_Avatar_Functions') || !empty($args['force_default']) || !empty($args['url'])) { return $args; }
    $id = 0;
    if ($subject instanceof WP_User) { $id = $subject->ID; }
    elseif ($subject instanceof WP_Post) { $id = $subject->post_author; }
    elseif ($subject instanceof WP_Comment) { $id = $subject->user_id; }
    elseif (is_numeric($subject)) { $id = (int) $subject; }
    elseif (is_string($subject) && is_email($subject)) { $user = get_user_by('email', $subject); $id = $user ? $user->ID : 0; }
    if (!$id) { return $args; }
    global $wpdb;
    $attachment = (int) get_user_meta((int) $id, $wpdb->get_blog_prefix() . 'user_avatar', true);
    if (!$attachment || !wp_attachment_is_image($attachment)) { return $args; }
    $size = max(1, min(2048, (int) ($args['size'] ?? 96)));
    $url = wp_get_attachment_image_url($attachment, [$size, $size]);
    if (is_string($url) && $url !== '') { $args['url'] = $url; $args['found_avatar'] = true; }
    return $args;
}, 10, 2);

add_action('admin_enqueue_scripts', static function (string $screen): void {
    if (!in_array($screen, ['profile.php', 'user-edit.php'], true)
        || class_exists('WP_User_Avatar_Functions') || !current_user_can('upload_files')) {
        return;
    }
    wp_enqueue_media();
    $script = <<<'JS'
(function(){
    const root = document.getElementById("sia-ancf-avatar-profile");
    if (!root || !window.wp || !wp.media) return;
    const input = root.querySelector("input"), preview = root.querySelector("img");
    const choose = root.querySelector("[data-choose]"), remove = root.querySelector("[data-remove]");
    let frame;
    choose.addEventListener("click", function(){
        if (!frame) {
            frame = wp.media({title: choose.dataset.title, button: {text: choose.dataset.confirm}, library: {type:"image"}, multiple:false});
            frame.on("select", function(){
                const image = frame.state().get("selection").first().toJSON();
                input.value = image.id;
                preview.src = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
                preview.hidden = false;
                remove.hidden = false;
            });
        }
        frame.open();
    });
    remove.addEventListener("click", function(){
        input.value = "0"; preview.hidden = true; preview.removeAttribute("src"); remove.hidden = true;
    });
})();
JS;
    wp_add_inline_script('media-editor', $script);
});

function sia_ancf_avatar_profile_field(WP_User $user): void {
    if (class_exists('WP_User_Avatar_Functions') || !current_user_can('edit_user', $user->ID) || !current_user_can('upload_files')) {
        return;
    }
    global $wpdb;
    $key = $wpdb->get_blog_prefix() . 'user_avatar';
    $attachment = absint(get_user_meta($user->ID, $key, true));
    $url = $attachment && wp_attachment_is_image($attachment) ? wp_get_attachment_image_url($attachment, 'thumbnail') : false;
    wp_nonce_field('sia_avatar_save_' . $user->ID, 'sia_avatar_nonce');
    echo '<h2>' . esc_html__('Profile image', 'sia-ancf-news') . '</h2><table class="form-table"><tr><th>'
        . esc_html__('Avatar', 'sia-ancf-news') . '</th><td><div id="sia-ancf-avatar-profile">';
    echo '<img width="80" height="80" alt="" style="border-radius:50%;object-fit:cover;vertical-align:middle;margin-inline-end:8px"'
        . ($url ? ' src="' . esc_url($url) . '"' : ' hidden') . '>';
    echo '<input type="hidden" name="sia_avatar_id" value="' . esc_attr((string) $attachment) . '">';
    echo '<button type="button" class="button" data-choose data-title="' . esc_attr__('Choose or upload an avatar', 'sia-ancf-news')
        . '" data-confirm="' . esc_attr__('Use this image', 'sia-ancf-news') . '">'
        . esc_html__('Choose or upload image', 'sia-ancf-news') . '</button> ';
    echo '<button type="button" class="button" data-remove' . ($url ? '' : ' hidden') . '>'
        . esc_html__('Use default avatar', 'sia-ancf-news') . '</button>';
    echo '</div><p class="description">' . esc_html__('Save your profile to apply the change. Without an upload, the WordPress default avatar is used.', 'sia-ancf-news')
        . '</p></td></tr></table>';
}
add_action('show_user_profile', 'sia_ancf_avatar_profile_field');
add_action('edit_user_profile', 'sia_ancf_avatar_profile_field');

function sia_ancf_avatar_profile_save(int $user_id): void {
    if (class_exists('WP_User_Avatar_Functions') || !current_user_can('edit_user', $user_id) || !current_user_can('upload_files')
        || !isset($_POST['sia_avatar_nonce'], $_POST['sia_avatar_id']) || !is_string($_POST['sia_avatar_nonce'])
        || !is_string($_POST['sia_avatar_id'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sia_avatar_nonce'])), 'sia_avatar_save_' . $user_id)) {
        return;
    }
    $value = wp_unslash($_POST['sia_avatar_id']);
    if (!ctype_digit($value)) { return; }
    $attachment = absint($value);
    global $wpdb;
    $key = $wpdb->get_blog_prefix() . 'user_avatar';
    if ($attachment === 0) {
        delete_user_meta($user_id, $key);
    } elseif (current_user_can('edit_post', $attachment) && wp_attachment_is_image($attachment)) {
        update_user_meta($user_id, $key, $attachment);
    }
}
add_action('personal_options_update', 'sia_ancf_avatar_profile_save');
add_action('edit_user_profile_update', 'sia_ancf_avatar_profile_save');
