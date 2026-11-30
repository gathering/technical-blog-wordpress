<?php get_header(); ?>
<main class="left-content" id="content" tabindex="-1">
    <h1 class="page-title">Page not found</h1>
    <p>There is nothing at this address. The page may have moved, or the link may be wrong.</p>
    <p>Search for it, or go to <a href="<?php echo esc_url(home_url('/')); ?>">the newest posts</a>.</p>
    <?php get_search_form(); ?>
</main>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
