<?php
// A link around an image without alt text has no name. It gets the image's
// caption as one, or else "Open image" or "Open link".
function technical_name_image_links($html)
{
    $names = [];      // The number of a link in the post => its new name.
    $figures = [];    // The figures we are in: their caption and unnamed links.
    $link = null;     // The link we are in.
    $count = 0;
    $captions = 0;
    $tags = new WP_HTML_Tag_Processor($html);
    // An attribute without a value, such as a bare alt, is true and has no text.
    $text_of = function ($attribute) use ($tags) {
        $value = $tags->get_attribute($attribute);
        return is_string($value) ? trim($value) : '';
    };
    while ($tags->next_token()) {
        $token = $tags->get_token_name();
        $closes = $tags->is_tag_closer();
        if ($token === 'A' && !$closes) {
            $label = $text_of('aria-label') . $text_of('aria-labelledby') . $text_of('title');
            $href = (string) wp_parse_url($text_of('href'), PHP_URL_PATH);
            $name = preg_match('/\.(jpe?g|png|gif|webp|avif|svg)$/i', $href) ? 'Open image' : 'Open link';
            $link = ['number' => $count++, 'named' => $label !== '', 'image' => false, 'name' => $name];
        } elseif ($token === 'A') {
            if ($link && $link['image'] && !$link['named']) {
                $names[$link['number']] = $link['name'];
                if ($figures) {
                    $figures[count($figures) - 1]['links'][] = $link['number'];
                }
            }
            $link = null;
        } elseif ($token === 'IMG' && $link) {
            $link['image'] = true;
            $link['named'] = $link['named'] || $text_of('alt') !== '';
        } elseif ($token === 'FIGURE' && !$closes) {
            $figures[] = ['caption' => '', 'links' => []];
        } elseif ($token === 'FIGURE' && $figures) {
            $figure = array_pop($figures);
            $caption = trim(preg_replace('/\s+/u', ' ', $figure['caption']) ?? '');
            foreach ($caption === '' ? [] : $figure['links'] as $number) {
                $names[$number] = $caption;
            }
        } elseif ($token === 'FIGCAPTION') {
            $captions = max(0, $captions + ($closes ? -1 : 1));
        } elseif ($token === '#text') {
            $text = $tags->get_modifiable_text();
            if ($link && trim($text) !== '') {
                $link['named'] = true;
            }
            if ($captions && $figures) {
                $figures[count($figures) - 1]['caption'] .= $text;
            }
        }
    }
    if (!$names) {
        return $html;
    }

    $tags = new WP_HTML_Tag_Processor($html);
    for ($number = 0; $tags->next_tag('a'); $number++) {
        if (isset($names[$number])) {
            $tags->set_attribute('aria-label', $names[$number]);
        }
    }
    return $tags->get_updated_html();
}

// A block of code scrolls sideways. Not every browser lets the keyboard do
// that unless the block can have focus.
function technical_focusable_code($html)
{
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('pre')) {
        // Verse and preformatted text are no code, and wrap.
        $wraps = $tags->has_class('wp-block-verse') || $tags->has_class('wp-block-preformatted');
        if (!$wraps && $tags->get_attribute('tabindex') === null) {
            $tags->set_attribute('tabindex', '0');
            $tags->set_attribute('role', 'group');
            $tags->set_attribute('aria-label', 'Code');
        }
    }
    return $tags->get_updated_html();
}

add_filter('the_content', function ($html) {
    return is_feed() ? $html : technical_focusable_code(technical_name_image_links($html));
}, 20);
