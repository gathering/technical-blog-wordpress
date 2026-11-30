<?php
// The local file an image URL in a post points to, or null when it is on
// another site, or missing.
function technical_local_image($url)
{
    $parts = wp_parse_url(html_entity_decode($url));
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    if (!is_array($parts) || (isset($parts['host']) && strtolower($parts['host']) !== strtolower((string) $host))) {
        return null;
    }
    $path = rawurldecode($parts['path'] ?? '');
    $uploads = wp_get_upload_dir();
    $base = (string) wp_parse_url($uploads['baseurl'], PHP_URL_PATH);
    if (!str_starts_with($path, $base . '/') || str_contains($path, '..') || str_contains($path, "\0")) {
        return null;
    }
    $file = $uploads['basedir'] . substr($path, strlen($base));
    return is_file($file) ? $file : null;
}

// The width and height of an uploaded image, or null. They are kept with the
// post, so that a page with many images does not read every file each time.
// Saving the post forgets them.
function technical_image_size($src)
{
    static $sizes = [];
    $post = (int) get_the_ID();
    if (!isset($sizes[$post])) {
        $saved = $post ? get_post_meta($post, '_technical_image_sizes', true) : [];
        $sizes[$post] = is_array($saved) ? $saved : [];
    }
    if (!array_key_exists($src, $sizes[$post])) {
        $file = technical_local_image($src);
        $size = $file ? @getimagesize($file) : false;
        $sizes[$post][$src] = $size && $size[0] && $size[1] ? [$size[0], $size[1]] : null;
        if ($post && !has_action('shutdown', 'technical_save_image_sizes')) {
            add_action('shutdown', 'technical_save_image_sizes');
        }
        if ($post) {
            technical_save_image_sizes([$post => $sizes[$post]]);
        }
    }
    return $sizes[$post][$src];
}

// Collects the sizes of a page's posts, and saves them when it is done.
function technical_save_image_sizes($sizes = null)
{
    static $new = [];
    if (is_array($sizes)) {
        $new = $sizes + $new;
        return;
    }
    foreach ($new as $post => $list) {
        update_post_meta($post, '_technical_image_sizes', wp_slash($list));
    }
}

add_action('save_post', function ($post) {
    delete_post_meta($post, '_technical_image_sizes');
});

// Old posts have images without a size, and WordPress only loads images
// lazily when it knows their size. Give them one when the file is here, and
// load every image but the page's first when the reader gets near it.
// A small image is marked, so that main.css does not stretch it.
add_filter('wp_content_img_tag', function ($html, $context) {
    static $count = 0;
    if ($context !== 'the_content' || is_feed()) {
        return $html;
    }
    $tag = new WP_HTML_Tag_Processor($html);
    if (!$tag->next_tag('img') || $tag->has_class('emoji') || $tag->has_class('wp-smiley')) {
        return $html;
    }

    if ($tag->get_attribute('width') === null && $tag->get_attribute('height') === null) {
        $size = technical_image_size((string) $tag->get_attribute('src'));
        if ($size) {
            $tag->set_attribute('width', (string) $size[0]);
            $tag->set_attribute('height', (string) $size[1]);
        }
    }

    $width = (string) $tag->get_attribute('width');
    if (ctype_digit($width) && (int) $width > 0 && (int) $width < 400) {
        $tag->add_class('small-image');
    }

    // Only the page's own posts count: an excerpt made by a plugin does not.
    $first = in_the_loop() && is_main_query() && !doing_filter('get_the_excerpt') && $count++ === 0;
    if (!$first && $tag->get_attribute('loading') === null && $tag->get_attribute('fetchpriority') === null) {
        $tag->set_attribute('loading', 'lazy');
    }
    return $tag->get_updated_html();
}, 10, 2);
