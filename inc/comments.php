<?php
// The blog has no comments. Old posts are still marked as open for them, so
// they are closed here. Comments already in the database stay there.
add_filter('comments_open', '__return_false', 20);
add_filter('pings_open', '__return_false', 20);
add_filter('feed_links_show_comments_feed', '__return_false');
add_filter('feed_links_extra_show_post_comments_feed', '__return_false');
