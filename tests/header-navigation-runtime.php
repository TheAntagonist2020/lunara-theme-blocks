<?php
/** Execute the actual shared header renderer with isolated WordPress menu dependencies. */
define('ABSPATH', __DIR__ . '/');
$filters = array();
function add_filter($hook, $callback, $priority = 10, $argc = 1) { $GLOBALS['filters'][$hook][] = $callback; }
function add_action(...$args) {}
function apply_filters($hook, $value, ...$args) { foreach ($GLOBALS['filters'][$hook] ?? array() as $callback) $value = $callback($value, ...$args); return $value; }
function home_url($path = '/') { return 'https://lunara.test' . $path; }
function untrailingslashit($value) { return rtrim($value, '/'); }
function wp_parse_url($url, $component = -1) { return parse_url($url, $component); }
function wp_unslash($value) { return stripslashes($value); }
function __($value, $domain = '') { return $value; }
function esc_html($value) { return htmlspecialchars((string) $value, ENT_QUOTES); }
function esc_attr($value) { return esc_html($value); }
function esc_url($value) { return esc_html($value); }
function esc_attr_e($value, $domain = '') { echo esc_attr($value); }
function esc_html_e($value, $domain = '') { echo esc_html($value); }
function get_theme_mod($key, $fallback = false) { return $GLOBALS['mods'][$key] ?? $fallback; }
function wp_get_attachment_image_url($id, $size = 'full') { return 'https://lunara.test/wp-content/uploads/lunara.png'; }
function wp_get_attachment_image_src($id, $size = 'full') { return $GLOBALS['logo_dims'] ?? array('https://lunara.test/wp-content/uploads/lunara.png', 1663, 490); }
function get_post_meta($id, $key = '', $single = false) { return ''; }
function lunara_resize_wpcom_image_url($url, $w, $h) { return $url . '?resize=' . $w . ',' . $h; }
function lunara_first_view_picture($html) { return $html; }
function get_bloginfo($key) { return 'Lunara Film'; }
function is_admin() { return false; }
function is_front_page() { return $GLOBALS['front_page'] ?? false; }
// The cover switch lives in inc/cinematic-home.php (contract: home-opener-runtime.php);
// here it is the seam the header reads: Home with the program masthead is a cover.
function lunara_home_is_cover_request() { return is_front_page() && ($GLOBALS['cover'] ?? true); }
function wp_get_theme() { return new class { public function parent() { return false; } }; }
function post_type_exists($type) { return false; }
function has_nav_menu($location) { return $GLOBALS['use_saved_menu'] ?? true; }
function wp_nav_menu($args) {
    $args = (object) $args;
    $items = apply_filters('wp_nav_menu_objects', $GLOBALS['menu_items'], $args);
    $html = '';
    foreach ($items as $item) {
        $attrs = apply_filters('nav_menu_link_attributes', array('href' => $item->url), $item, $args);
        $html .= '<li><a';
        foreach ($attrs as $name => $value) $html .= ' ' . $name . '="' . esc_attr($value) . '"';
        $html .= '>' . esc_html($item->title) . '</a></li>';
    }
    return $html;
}
require getenv('LUNARA_HEADER_SOURCE') ?: dirname(__DIR__) . '/inc/header-command.php';
$GLOBALS['menu_items'] = array_map(static function ($row) { return (object) array('title'=>$row[0], 'url'=>home_url($row[1])); }, array(
    array('Search', '/search/'), array('Home', '/'), array('Journal', '/journal/'), array('Oscars', '/oscars/'), array('Reviews', '/reviews/')
));
$checks = 0;
function verify_header($ok, $message) { ++$GLOBALS['checks']; if (!$ok) throw new RuntimeException($message); }
$routes = array('/'=>'Home', '/journal/'=>'Journal', '/journal/long-article/'=>'Journal', '/reviews/'=>'Reviews', '/reviews/film/'=>'Reviews', '/debrief/'=>'Debrief', '/oscars/'=>'Oscars', '/oscars/category/sound/'=>'Oscars', '/about/'=>'About');
foreach ($routes as $route => $label) {
    $_SERVER['REQUEST_URI'] = $route . '?tracking=1';
    foreach (array('header-nav', 'offcanvas') as $context) {
        $html = lunara_header_nav_markup($context);
        $dom = new DOMDocument(); @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        verify_header($xpath->query('//a')->length === 6, 'Six destinations (saved + Debrief & About) on ' . $route);
        verify_header($xpath->query('//a[@aria-current]')->length === 1, 'One current destination on ' . $route);
        verify_header($xpath->query('//a[@aria-current]')->item(0)->textContent === $label, 'Current section on ' . $route);
        verify_header(str_contains($html, '/debrief/') && str_contains($html, '/about/'), 'Debrief and About are always accessible on ' . $route);
        verify_header(!str_contains($html, '/search/'), 'One dedicated search destination on ' . $route);
    }
}
$other_args = (object) array('theme_location'=>'footer');
verify_header(lunara_header_filter_menu_items($GLOBALS['menu_items'], $other_args) === $GLOBALS['menu_items'], 'Preserve other menu owners');
$named_search = (object) array('title'=>'Search', 'url'=>'https://another.test/research/');
verify_header(count(lunara_header_filter_menu_items(array($named_search), (object) array('theme_location'=>'lunara-header'))) === 1, 'Preserve differently linked custom labels');
$_SERVER['REQUEST_URI'] = '/reviews-extra/';
verify_header(lunara_header_link_current(home_url('/reviews/')) === '', 'Do not mark sibling prefix');
$_SERVER['REQUEST_URI'] = '/reviews/film/';
verify_header(lunara_header_link_current('https://another.test/reviews/') === '', 'Do not mark external destination');
$GLOBALS['use_saved_menu'] = false;
$fallback = lunara_header_nav_markup('header-nav');
verify_header(str_contains($fallback, 'aria-current="location">Reviews</a>'), 'Fallback menu marks current section');
$GLOBALS['use_saved_menu'] = true;
ob_start(); lunara_render_header_command(); lunara_render_offcanvas_nav(); $markup = ob_get_clean();
verify_header(substr_count($markup, 'data-lunara-search-open') === 1, 'Single search control');
verify_header(str_contains($markup, '<a class="lunara-header-search" href="https://lunara.test/search/"'), 'Search works as a link without scripts');
verify_header(str_contains($markup, '<noscript>'), 'Mobile navigation has a no-script presentation');
ob_start(); lunara_header_command_css(); $css = ob_get_clean();
// Authentic Lunara Film crescent-aperture mark (3.4.1): legacy wide horizontal
// text lockups (e.g. 1663x490) or unset custom_logo resolve to the bundled
// 160w/320w transparent aperture PNG beside custom-typeset LUNARA FILM; an
// intentional square icon upload (e.g. 1024x1024) requests proportional
// 160x160 and 320x320 CDN candidates, never the old 420x236 crop.
$GLOBALS['mods'] = array('custom_logo' => 77);
$brand_legacy_wide = lunara_header_brand_markup();
foreach (array(
    'lunara-film-icon-160.png' => 'legacy wide lockup resolves to the bundled 160w authentic aperture icon',
    'lunara-film-icon-320.png 320w' => 'bundled retina 320w aperture candidate is present',
    'width="160" height="160"' => 'bundled aperture img carries exact 1:1 intrinsic dimensions',
    'sizes="(max-width: 1020px) 30px, 40px"' => 'header icon sizes match the 30px mobile / 40px desktop frame',
) as $needle => $why) {
    if (false === strpos($brand_legacy_wide, $needle)) { fwrite(STDERR, "FAIL: $why\n"); exit(1); }
    ++$checks;
}
$GLOBALS['logo_dims'] = array('https://lunara.test/wp-content/uploads/lunara.png', 1024, 1024);
$brand_square_icon = lunara_header_brand_markup();
unset($GLOBALS['logo_dims']);
$GLOBALS['mods'] = array();
foreach (array(
    'resize=160,160' => 'square custom_logo icon requests proportional 160x160 candidate',
    'resize=320,320' => 'square custom_logo icon requests proportional 320x320 retina candidate',
    'width="160" height="160"' => 'square custom_logo img carries proportional dimensions',
) as $needle => $why) {
    if (false === strpos($brand_square_icon, $needle)) { fwrite(STDERR, "FAIL: $why\n"); exit(1); }
    ++$checks;
}
if (false !== strpos($brand_square_icon, '236') || false !== strpos($brand_legacy_wide, '236')) { fwrite(STDERR, "FAIL: the old 420x236 crop must not be requested\n"); exit(1); }
++$checks;
if (!preg_match('/\.lunara-header-logo\s*\{[^}]*object-fit:\s*contain/', $css) || preg_match('/\.lunara-header-logo\s*\{[^}]*object-fit:\s*cover/', $css)) { fwrite(STDERR, "FAIL: the header logo box contains the mark, it does not cover with it\n"); exit(1); }
++$checks;

// The Home cover (3.2.130, reveal 3.2.131): on Home with the program
// masthead the header names itself is-cover, the body gets
// lunara-header-cover, search and the menu stay, and the brand link renders
// marked is-cover-brand: hidden until the masthead's wordmark scrolls under
// the bar (the browser contracts measure that), its logo never fetched ahead
// of the lead still. Everywhere else, and on Home with the cover filtered
// off, the brand link renders as before.
verify_header(str_contains($markup, '<a class="lunara-header-brand" href="https://lunara.test/"') && !str_contains($markup, 'is-cover'), 'An inner page header carries the brand link and is not a cover');
verify_header(lunara_header_body_class(array()) === array('lunara-header-takeover'), 'An inner page body is not marked as a cover');
$GLOBALS['front_page'] = true;
ob_start(); lunara_render_header_command(); $cover_markup = ob_get_clean();
verify_header(str_contains($cover_markup, '<header class="lunara-header is-cover" data-lunara-header>') && 1 === substr_count($cover_markup, '<a class="lunara-header-brand is-cover-brand is-always-visible" href="https://lunara.test/"'), 'The Home cover header names itself is-cover and keeps the header brand visible by default (4.9.0)');
verify_header(substr_count($cover_markup, 'data-lunara-search-open') === 1 && str_contains($cover_markup, 'data-lunara-nav-open'), 'The cover header keeps search and the menu');
verify_header(lunara_header_body_class(array()) === array('lunara-header-takeover', 'lunara-header-cover'), 'The Home cover body carries lunara-header-cover');
$GLOBALS['mods'] = array('lunara_header_show_logo_on_home' => false);
ob_start(); lunara_render_header_command(); $cover_hidden_markup = ob_get_clean();
verify_header(1 === substr_count($cover_hidden_markup, '<a class="lunara-header-brand is-cover-brand" href="https://lunara.test/"'), 'Toggling lunara_header_show_logo_on_home off restores scroll-reveal cover brand');
$GLOBALS['mods'] = array('custom_logo' => 77);
$cover_logo = lunara_header_brand_markup();
$GLOBALS['mods'] = array();
verify_header(str_contains($cover_logo, 'fetchpriority="low"'), 'On the cover the header logo is fetched at low priority, behind the lead still');
$GLOBALS['cover'] = false;
ob_start(); lunara_render_header_command(); $uncovered = ob_get_clean();
verify_header(str_contains($uncovered, '<a class="lunara-header-brand" href="https://lunara.test/"') && !str_contains($uncovered, 'is-cover') && lunara_header_body_class(array()) === array('lunara-header-takeover'), 'With the cover filtered off, Home gets the plain brand link back');
$GLOBALS['cover'] = true;
$GLOBALS['front_page'] = false;

if (in_array('--fixture', $argv, true)) {
    echo json_encode(array('html'=>$markup,'cover_html'=>$cover_markup,'css'=>$css,'checks'=>$checks));
} else {
    echo "Header navigation runtime passed: $checks checks.\n";
}
