<?php
require get_template_directory() . '/inc/images.php';
require get_template_directory() . '/inc/meta.php';
require get_template_directory() . '/inc/comments.php';
require get_template_directory() . '/inc/accessibility.php';
require get_template_directory() . '/inc/matomo.php';

// What the theme asks of WordPress: a title per page, the RSS feed links,
// HTML5 markup, embeds that scale and featured images (for link previews).
// wp_head() in header.php prints them.
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('automatic-feed-links');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('responsive-embeds');
    add_theme_support('post-thumbnails');

    // The editor shows a post as the site does. Without these, WordPress
    // uses a serif font on white there.
    add_theme_support('editor-styles');
    add_editor_style(['static/css/fonts.css', 'static/css/editor.css']);
});

// The theme's stylesheets. Each URL carries the file's modification time,
// so a browser fetches it again after a deploy that changed it.
add_action('wp_enqueue_scripts', function () {
    $style = function ($handle, $file, $deps = []) {
        wp_enqueue_style(
            $handle,
            get_template_directory_uri() . $file,
            $deps,
            (string) filemtime(get_template_directory() . $file)
        );
    };
    $style('technical-fonts', '/static/css/fonts.css');
    $style('technical-normalize', '/static/css/normalize.css');
    $style('technical-main', '/static/css/main.css', ['technical-fonts', 'technical-normalize']);
});
