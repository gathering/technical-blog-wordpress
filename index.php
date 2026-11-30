<?php get_header(); ?>
<main class="left-content" id="content" tabindex="-1">
<?php if (is_category()) : ?>
    <h1 class="page-title">Posts from <?php echo esc_html(single_cat_title('', false)); ?></h1>
<?php elseif (is_search()) : ?>
    <h1 class="page-title">Search results for “<?php echo get_search_query(); ?>”</h1>
<?php elseif (is_archive()) : ?>
    <h1 class="page-title"><?php echo wp_kses_post(get_the_archive_title()); ?></h1>
<?php endif; ?>
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <article>
        <h1><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h1>
        <div class="meta">
        <?php the_time('d M Y') ?>, by <?php the_author_posts_link(); ?>
            <?php
                    // The post's categories, without the default one
                    // ("Uncategorized"), whatever it is called.
                    $default = (int) get_option('default_category');
                    $names = [];
                    foreach (get_the_category() as $category) {
                        if ($category->term_id !== $default) {
                            $names[] = esc_html($category->name);
                        }
                    }
                    if ($names) {
                        echo ' from ' . implode(', ', $names);
                    }
            ?>
        </div>

<?php the_content(); ?>

    </article>
<?php endwhile; else: ?>
    <p>
        <?php echo is_search() ? 'No posts matched your search. Try other words, or go to' : 'There are no posts here yet. Go to'; ?>
        <a href="<?php echo esc_url(home_url('/')); ?>">the newest posts</a>.
    </p>
    <?php get_search_form(); ?>
<?php endif; ?>
<?php if (is_single()) : ?>
<?php the_post_navigation(['prev_text' => '<span>Previous post</span> %title', 'next_text' => '<span>Next post</span> %title']); ?>
<?php elseif (get_next_posts_link() || get_previous_posts_link()) : ?>
<nav class="pagination" aria-label="Pages">
    <div><?php previous_posts_link('Previous page'); ?></div>
    <div><?php next_posts_link('Next page'); ?></div>
</nav>
<?php endif; ?>
</main>

<?php get_sidebar(); ?>
<?php get_footer(); ?>
