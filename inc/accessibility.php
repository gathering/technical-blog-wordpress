<?php
// A link around an image without alt text has no name. It gets the image's
// caption as one, or else "Open image".
function technical_name_image_links($html)
{
    $names = [];      // The number of a link in the post => its new name.
    $figures = [];    // The figures we are in: their caption and unnamed links.
    $link = null;     // The link we are in.
    $count = 0;
    $captions = 0;
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_token()) {
        $token = $tags->get_token_name();
        $closes = $tags->is_tag_closer();
        if ($token === 'A' && !$closes) {
            $label = trim((string) $tags->get_attribute('aria-label') . $tags->get_attribute('aria-labelledby') . $tags->get_attribute('title'));
            $link = ['number' => $count++, 'named' => $label !== '', 'image' => false];
        } elseif ($token === 'A') {
            if ($link && $link['image'] && !$link['named']) {
                $names[$link['number']] = 'Open image';
                if ($figures) {
                    $figures[count($figures) - 1]['links'][] = $link['number'];
                }
            }
            $link = null;
        } elseif ($token === 'IMG' && $link) {
            $link['image'] = true;
            $link['named'] = $link['named'] || trim((string) $tags->get_attribute('alt')) !== '';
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
        if ($tags->get_attribute('tabindex') === null) {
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
