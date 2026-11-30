<?php
// A short description of a post: its excerpt, or the start of its text.
function technical_description($post)
{
    if (post_password_required($post)) {
        return '';
    }
    $text = $post->post_excerpt !== ''
        ? $post->post_excerpt
        : excerpt_remove_blocks(strip_shortcodes($post->post_content));
    // A "<" that starts no tag is text. A space where a tag was, so that two
    // paragraphs do not run together. Entities are decoded later: a decoded
    // "<" would look like a tag here.
    $text = preg_replace('~<(?![a-z/!])~i', '&lt;', $text) ?? $text;
    return wp_trim_words(str_replace('<', ' <', $text), 30, '…');
}

// The image of a link preview: the featured image, the first image in the
// post, or the site's icon.
function technical_share_image($post)
{
    if ($post && !post_password_required($post)) {
        $featured = get_the_post_thumbnail_url($post, 'large');
        if ($featured) {
            return $featured;
        }
        $tag = new WP_HTML_Tag_Processor($post->post_content);
        while ($tag->next_tag('img')) {
            $src = (string) $tag->get_attribute('src');
            if ($tag->has_class('emoji') || $tag->has_class('wp-smiley')) {
                continue;
            }
            // An image that is gone, or on someone else's site, is no preview.
            // Nor is an icon.
            $size = technical_image_size($src);
            if ($size && $size[0] >= 200) {
                return str_starts_with($src, '/') && !str_starts_with($src, '//')
                    ? home_url($src)
                    : set_url_scheme($src, 'https' === wp_parse_url(home_url(), PHP_URL_SCHEME) ? 'https' : 'http');
            }
        }
    }
    return get_site_icon_url(512);
}

// The description and the Open Graph tags, for search results and previews.
add_action('wp_head', function () {
    if (is_404() || is_search()) {
        return;
    }
    $post = is_singular() ? get_queried_object() : null;
    $tags = [
        'og:site_name' => get_bloginfo('name') . ' – ' . get_bloginfo('description'),
        'og:type' => $post ? 'article' : 'website',
        'og:title' => $post ? wp_strip_all_tags(get_the_title($post)) : wp_get_document_title(),
        'og:description' => $post ? technical_description($post) : (is_front_page() && !is_paged() ? get_bloginfo('description') : ''),
        'og:image' => technical_share_image($post),
    ];
    if ($post) {
        $tags['og:url'] = get_permalink($post);
        $tags['article:published_time'] = get_the_date(DATE_W3C, $post);
    } elseif (is_front_page() && !is_paged()) {
        $tags['og:url'] = home_url('/');
    }
    $tags = array_map(fn ($value) => html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'), $tags);

    if ($tags['og:description'] !== '') {
        printf("<meta name=\"description\" content=\"%s\"/>\n", esc_attr($tags['og:description']));
    }
    foreach ($tags as $property => $content) {
        if ($content !== '') {
            printf("<meta property=\"%s\" content=\"%s\"/>\n", esc_attr($property), esc_attr($content));
        }
    }
    // A wide preview for a post's own image, a small one for the icon.
    $wide = $tags['og:image'] !== '' && $tags['og:image'] !== get_site_icon_url(512);
    printf("<meta name=\"twitter:card\" content=\"%s\"/>\n", $wide ? 'summary_large_image' : 'summary');
}, 5);
