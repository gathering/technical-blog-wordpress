<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content">Skip to content</a>
<header id="main-header">
    <div class="container">
        <a href="<?php echo esc_url(home_url('/')); ?>">
            The Gathering
            <span class="header-link-separator">Technical blog</span>

        </a>
    </div>
</header>

<div class="container columns">
