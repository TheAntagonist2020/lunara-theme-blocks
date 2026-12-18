# Edition 2027

This guide explains the edition layer of the theme. Read it before you add an
edition template, a stylesheet or a plugin bridge.

## What an edition is

An edition is a second design of the public site over the same data. The
classic design is the default. Edition `2027` is the redesign that the owner
asked for on 2026-12-11.

One switch selects the edition. With the switch on `classic`, the theme prints
the same bytes as before, and the edition code removes nothing. The redesign
ships route by route. A route without an edition template stays classic.

The switch is the theme mod `lunara_edition`. Its values are `classic` and
`2027`. No other settings store exists. The theme has no admin screen for the
switch yet.

## File layout

| Path | Purpose |
| --- | --- |
| `inc/edition.php` | The resolver, the router, the detach manifest, the shell function, the loader functions, the asset gate and the plugin bridge. |
| `inc/edition/loader.php` | The file that WordPress includes in place of an edition template. It runs the template inside a `try` block. |
| `inc/edition/shared.php` | Optional. Helpers for every edition route. |
| `inc/edition/<slug>.php` | Optional. Helpers for every template of one sheet slug. |
| `inc/edition/template-<name>.php` | Optional. Helpers for one edition template. |
| `edition-2027/header.php`, `edition-2027/footer.php` | The edition shell. The classic `header.php` and `footer.php` hand over to these files. |
| `edition-2027/<template>.php` | One edition template. The name is the name of the classic root template. |
| `assets/css/lunara-edition-base.css` | The base sheet. It loads on every edition route. |
| `assets/css/lunara-edition-<slug>.css` | The route sheet. It loads after the base sheet. |
| `assets/css/lunara-edition-template-<name>.css` | The sheet of one edition template. It loads after the route sheet. |
| `assets/js/lunara-edition.js` | The edition script. It loads in the footer with `defer`. |
| `tests/edition-*` | The edition tests and their helpers. See "Tests". |

`<name>` is the name of the edition template without `.php`. For
`edition-2027/single-review.php` the name is `single-review`.

Each helper, each stylesheet and the script load only when the file exists.
The helpers load in this order: `shared.php`, `<slug>.php`,
`template-<name>.php`. The router loads them on an edition route only.

A sheet slug cannot take these names: `base`, `index`, `loader`, `shared`, and
each name that starts with `template-`. A table row with such a name falls
back to `utility`. A plugin answer with such a name falls back to `plugin`.

## The resolver

Call `lunara_edition()`. It returns `classic` or `2027`. It reads, in order:

1. The saved theme mod `lunara_edition`. An unknown value means `classic`.
2. The preview parameter `?lunara-edition=2027` or `?lunara-edition=classic`.
   Only a logged-in user with `manage_options` can use it. An anonymous request
   never reads the parameter.
3. The filter `lunara_edition`.

The function keeps no memo. A Site Studio private preview installs its values
at `template_redirect`, and a memo would hide them. The parameter has no effect
before `init`.

A Site Studio private preview is a normal public route. It renders the saved
edition. With the saved switch on `2027`, a Studio preview of a route with an
edition file renders the edition. The preview parameter has no effect in a
Studio preview.

`lunara_edition_is_preview()` is true when the parameter decided. Then:

- the response defines `DONOTCACHEPAGE` and sends
  `Cache-Control: private, no-store`, `X-Robots-Tag: noindex, nofollow` and
  `Referrer-Policy: no-referrer`;
- a small script adds the parameter to links of the same site. It skips the
  admin bar, `wp-admin`, the login page, the REST API and Studio preview links.

The admin bar shows "Edition: preview 2027" or "Edition: back to classic" to
every administrator on the public site. It does not show in a Studio preview
or in the Customizer. The theme sets no cookie.

A request that never routes gets no preview. The parameter has no effect on
admin screens, AJAX, the REST API, feeds, embeds, `robots.txt`, trackbacks and
the Customizer preview. Such a request gets no private header and no script.

## The router and the route flag

The router is `lunara_edition_route()`. It runs on `template_include` at
priority 99. It makes one decision for the request:

- **Theme template with an edition file.** The router returns
  `edition-2027/<same name>`. It sets `$GLOBALS['lunara_edition_route']` to the
  sheet slug, loads the route helpers, and detaches the classic design.
- **Theme template without an edition file.** Nothing changes. The whole
  request is a classic request: classic template, classic shell, classic
  stylesheets.
- **A veto.** The filter `lunara_edition_route_allowed` can keep one request
  classic. See "The veto filter".
- **Plugin template.** The router asks the filter
  `lunara_edition_plugin_template`. See "The two plugin filters".
- **Admin screens, AJAX, the REST API, feeds, embeds, `robots.txt`,
  trackbacks and the Customizer preview.** The router does nothing.

Read the decision with these functions:

| Function | Answer |
| --- | --- |
| `lunara_edition_route_active()` | True when this response is an edition page. |
| `lunara_edition_route_slug()` | The sheet slug, or `''`. |
| `lunara_edition_route_edition()` | The edition name, or `''`. |
| `lunara_edition_route_template()` | The name of the edition template without `.php`. It is `''` on a classic route and on a plugin route. |

Do not read `lunara_edition()` to decide what to print. The saved edition can
be `2027` while the route is classic.

The router stores the two files of the route in
`$GLOBALS['lunara_edition_template']`: `edition` (the edition file), `classic`
(the classic template) and `name`.

The action `lunara_edition_route_started` fires with the slug and the edition
after the classic design is detached.

### The loader

A second filter, `lunara_edition_wrap_template()`, runs on `template_include`
at `PHP_INT_MAX`. It swaps the edition file for `inc/edition/loader.php`. Each
filter between the router and this step sees the edition file. WordPress
includes the loader, and the loader includes the edition template.

A filter that replaces the edition file after the router keeps its own
template. That template runs without the loader.

### Aliases

Three Journal taxonomy templates only load the classic Journal archive. The
alias map (`lunara_edition_template_aliases()`) gives them
`edition-2027/archive-journal.php`. Do not add
`edition-2027/taxonomy-journal_*.php` files. The router does not read them.

### Search

`/search/` does not reach `template_include`. Its handler includes
`search.php` at `template_redirect` and exits. The filter
`lunara_search_command_template` in `inc/live-search.php` gives it the loader
for `edition-2027/search.php`. The edition search route also sends the public
cache lifetime header. The classic `/search/` sends no such header today, and
this work did not change that.

### The veto filter

```php
apply_filters( 'lunara_edition_route_allowed', true, $name, $edition, $template );
```

`$name` is the classic template name. Return false to keep the request
classic.

The theme adds one answer of its own, `lunara_edition_allow_ledger_content()`.
A theme template can print post content that only the Oscars Ledger plugin can
render: the Awards Tracker page is an example. The plugin has no vote on a
theme template. So a singular request whose content holds a Ledger block or
shortcode stays classic until the plugin has stylesheets for the edition.

- The markers come from `lunara_edition_ledger_content_markers()`. The filter
  of the same name can change them.
- `lunara_edition_ledger_ready( $edition )` asks the plugin
  (`AAT_Edition::has_styles( $edition )`). The filter
  `lunara_edition_ledger_ready` can change the answer.
- A slug in `lunara_edition_slugs_without_content()` skips this check.

## When an edition file fails

The classic `header.php` and `footer.php` start with one guard line:

```php
if ( function_exists( 'lunara_edition_shell' ) && lunara_edition_shell( 'header' ) ) { return; }
```

On a classic route the function returns false and prints nothing. On an
edition route it prints `edition-2027/header.php` and the classic file stops.

A file fails when it throws. A shell file also fails when it is missing or
prints nothing. One rule decides what happens:

**The body of a page runs one time in a request.** A second run can send a
form two times. A plugin template that declares a function stops PHP on its
second include.

| What fails | What the visitor gets |
| --- | --- |
| The edition template, before its header printed | The classic page. |
| The edition header, under a theme template | The classic page. |
| The edition header, under a plugin template | The classic page. The classic header prints in place. |
| The edition template, after its header printed | The edition page up to the failure. The edition footer closes it. |
| The edition footer | The edition header and the body. The document closes with `</main>`, `wp_footer()`, `</body>` and `</html>`. The page has no site footer. |

In each case the response keeps its status. It is marked as degraded, and one
line goes to the PHP error log. The line holds the text
"Lunara Film edition:". It names the file, the line and the cause.

### How the classic page comes back

The loader takes a snapshot before the edition template runs. For a plugin
template, the shell function takes it before the edition header runs. The
snapshot holds each hook, the `did_action()` counts, the stylesheet queue, the
script queue and the enqueue mark of the parent theme.

The loader discards the edition output. `lunara_edition_fail_open( $reason )`
puts the snapshot back. Then each detached callback returns to its place. The
route flag clears, and the action `lunara_edition_fail_open` fires with the
reason. The router does not try the edition again in the same request.

WordPress loads `header.php` and `footer.php` with `require_once`. The edition
template already loaded the classic `header.php`. So the loader loads that
file a second time when the classic template calls `get_header()`.

Blocksy enqueues its stylesheets one time in a request and keeps a private
mark of that. The snapshot puts that mark back. Other code with a mark of this
kind can reset it on the action `lunara_edition_fail_open`.

### A degraded response is not cached

`lunara_edition_mark_degraded()` defines `DONOTCACHEPAGE` and sends
`Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0`. A
broken edition file can be a short event. Without this mark a public cache
keeps the fallback page after the cause is gone.

This has a cost. While an edition file is broken, each response of that route
skips the page cache. Read the error log, and set the switch back to `classic`
until the file is correct.

The header cannot change when output already went to the visitor.
`DONOTCACHEPAGE` still applies.

### What the loader cannot catch

- An error that PHP does not throw: a function that is declared two times, a
  memory limit, a call to `exit`. The request ends as it does on a classic
  page.
- A template that some other filter put in place of the edition file.

An edition template must not define a function with a name that a classic
file uses. Put functions in `inc/edition/`, with a name that starts with
`lunara_edition_`.

A shell file runs inside a function. It has the globals of a WordPress
template (`$post`, `$wp_query` and the others). Declare each other global that
you need.

## The route table

`lunara_edition_route_table()` maps each root template to a sheet slug. The
slug names the route sheet, the helper file and the body class
`lunara-edition-route-<slug>`.

| Slug | Templates |
| --- | --- |
| `home` | `front-page.php`, `home.php` |
| `reviews` | `archive-review.php`, `page-reviews.php`, `taxonomy-lunara_director.php` |
| `review` | `single-review.php` |
| `journal` | `archive-journal.php`, `taxonomy-journal_section.php`, `taxonomy-journal_topic.php`, `taxonomy-journal_type.php`, `page-news.php` |
| `article` | `single-journal.php`, `single.php` |
| `oscars` | `page-oscars.php` |
| `utility` | `search.php`, `404.php`, `page.php`, `index.php`, `archive.php`, `category.php`, `page-debrief.php`, `page-about.php`, `archive-movie.php`, `single-movie.php`, `archive-person.php`, `single-person.php`, `template-lunara-hub.php` |

The table is complete. `tests/edition-route-table-runtime.php` fails when a new
root template has no row. A route engineer does not edit the table.

Templates of one slug share one route sheet, one helper file and one body
class. A helper file cannot change its own slug, because the router reads the
table before it loads the helper. When one template needs files of its own,
use the template layer:

- `inc/edition/template-<name>.php`;
- `assets/css/lunara-edition-template-<name>.css`;
- the body class `lunara-edition-template-<name>`.

Example: `page-about.php` and `search.php` share the slug `utility`. The About
page can add `inc/edition/template-page-about.php` and
`assets/css/lunara-edition-template-page-about.css`.

The routes `home`, `reviews`, `journal` and `oscars` print no post content.
They load no block CSS (`wp-block-library`, `global-styles`). The other routes
keep it. The list is `lunara_edition_slugs_without_content()`, with a filter
of the same name.

The classic `page-oscars.php` can print the content of its Page. An edition
file for that template must do one of two things. It prints no post content,
or its helper removes `oscars` from that list with the filter.

## The detach manifest

`lunara_edition_manifest()` holds one decision for every classic callback on
nine hooks: `wp_head`, `wp_footer`, `wp_body_open`, `wp_enqueue_scripts`,
`body_class`, `template_redirect`, `wp_print_styles`, `wp_print_scripts` and
`wp_print_footer_scripts`.

```php
'lunara_enqueue_styles' => array( 'wp_enqueue_scripts', 10, 'drop' ),
```

- `drop` removes the callback on an edition route. Use it for classic
  presentation: stylesheets, inline CSS, the classic header and footer,
  classic scripts, classic body classes, image preloads.
- `keep` leaves the callback. Use it for the build stamp, font preloads,
  design tokens, the page lifecycle, live search, the cache lifetime header,
  SEO and schema.

A callback without a row stays hooked. The router calls
`lunara_edition_detach_classic()` before `wp_head()`. That step also removes
the parent theme closures on `wp_body_open` and `wp_footer` (the Blocksy skip
link and drawer canvas).

### How to add a decision

1. You add a `lunara_*` callback on one of the nine hooks.
2. `tests/edition-manifest-runtime.php` fails and names the callback.
3. Add one row to `lunara_edition_manifest()` in `inc/edition.php`. Decide
   `keep` or `drop`.

A route helper can change a decision for its route. Use the filter
`lunara_edition_manifest` in a helper file. The helpers load before the detach
step.

A `drop` row on `template_redirect` runs before the router. It must name a
conditional tag and the classic template, so the early step can tell the
route:

```php
'lunara_send_home_cinematic_hero_preload_header' => array( 'template_redirect', 0, 'drop', 'is_front_page', 'front-page.php' ),
```

The hook goes only when the tag is true and the edition has that template.
After a failure on that route the classic page prints without that header.

## The asset gate

The gate runs on `wp_enqueue_scripts` at priority 1000, and again right before
the stylesheets print (`wp_print_styles` at priority 0). On an edition route
it:

- dequeues every stylesheet and script in the parent theme folder
  (`ct-main-styles`, the conditional Blocksy sheets, `ct-scripts`), the handles
  `blocksy-dynamic-global` and `blocksy-fonts-font-source-google`, and every
  handle that depends on one of them;
- stops the inline Blocksy dynamic CSS;
- enqueues `lunara-edition-base`, then `lunara-edition-<slug>`, then
  `lunara-edition-template-<name>`, then the script `lunara-edition`;
- keeps `wp-block-library` and `global-styles` on content routes only.

Each sheet depends on the sheet before it, so the order holds.

Three filters change the lists: `lunara_edition_dequeue_style_handles`,
`lunara_edition_dequeue_script_handles` and
`lunara_edition_block_style_handles`.

Edition sheets stay separate and render-blocking. The filters `css_do_concat`
and `jetpack_boost_async_style` return false for every handle that starts with
`lunara-edition-` or `aat-edition-`.

Site Additional CSS (`wp-custom-css`) stays. It belongs to the owner.

## The two plugin filters

A plugin and the theme agree through two filters.

1. **`aat_public_edition`.** The plugin asks which edition to print:
   `apply_filters( 'aat_public_edition', 'classic' )`. The theme answers
   `classic` or `2027`. After the router ran, the answer is `2027` only when
   the response uses the edition shell. Before the router ran, the answer is
   the resolved edition, and the route can still stay classic. So a plugin
   asks at `wp_enqueue_scripts` or later.
2. **`lunara_edition_plugin_template`.** For a template outside the theme, the
   router asks
   `apply_filters( 'lunara_edition_plugin_template', false, $template, $edition )`.
   The plugin answers `true` when it has edition styles for that template. It
   can answer a slug such as `ledger` instead. The theme then prints the
   edition shell and the base sheet, and detaches the classic design. The
   plugin template runs unchanged, and the plugin prints its own CSS with
   handles that start with `aat-edition-`. No answer means classic.

A plugin template runs without the loader. See "When an edition file fails"
for the two cases of a plugin template.

## Site Studio data

An edition template reads the same Site Studio data as the classic template.
Call the public getters. Two examples:
`lunara_site_studio_footer_navigation_resolved_columns()` and
`lunara_journal_archive_studio_get_public_config()`.

Keep the section markers. Site Studio finds a section through the attribute
`data-lunara-site-studio-section="<slug>"`. The edition footer carries
`data-lunara-site-studio-section="footer"`.

## The owner switch

The owner changes the edition on one screen: **Appearance > Edition**
(`/wp-admin/themes.php?page=lunara-edition`). The screen needs the capability
`manage_options`. The code is `inc/edition-admin.php`. The stylesheet is
`assets/css/lunara-edition-admin.css`. It loads on this screen only.

The screen shows these parts:

1. The design that visitors see now, and the time and the user of the last
   change.
2. Three actions (see the table below).
3. The steps that follow the last change.
4. The readiness table: each template of `lunara_edition_route_table()`, by
   page type. "Ready" means that the router finds an edition file for the
   template. "Classic" means that the page still shows the classic design.
   Each page type also shows if its route stylesheet is present.
5. Two facts about the Oscars Ledger plugin. Fact 1: the plugin answers the
   filter `lunara_edition_plugin_template` for its own entity page template.
   Fact 2: the plugin reports its edition stylesheets
   (`lunara_edition_ledger_ready()`).

| Action | Request | What the server does |
| --- | --- | --- |
| Preview the 2027 edition | A link to Home with `?lunara-edition=2027`, in a new tab | Nothing changes. Only a signed-in administrator sees the preview. See "The resolver". |
| Make the 2027 edition live | A confirmation step (`&step=confirm`), then one POST | It checks the capability, the nonce, the value and the readiness rule. Then it saves `2027`. |
| Back to classic | One POST | It checks the capability, the nonce and the value. It has no readiness rule: the way back is always open. |

Each POST goes to `admin-post.php` with the field `action` =
`lunara_edition_switch`. The nonce action has the same name. The field
`lunara_edition_to` has the edition. WordPress runs the handler for a
signed-in user only.

The confirmation step tells the owner 4 facts before the change:

1. Every visitor gets the new design within 5 minutes.
2. Stored pages expire on their own. The owner clears no cache.
3. Jetpack Boost critical CSS must be regenerated: wp-admin > Jetpack > Boost
   (`/wp-admin/admin.php?page=jetpack-boost`), part "Critical CSS", button
   "Regenerate".
4. The way back: Appearance > Edition, "Back to classic".

After a change, the screen shows a notice with the time of the change, and the
list "After the last change" with the same steps.

### When the server refuses

The server refuses `2027` while one of these parts is missing. The refusal
names each missing part, and nothing changes.

- The header file or the footer file of the edition.
- The base stylesheet `assets/css/lunara-edition-base.css`.
- The edition file of a required template.
- The route stylesheet of a page type that has a required template.
- Edition support in the Oscars Ledger plugin, when the plugin is active. An
  old plugin would keep 3 page templates on the classic design.

The required set is every template of `lunara_edition_route_table()`. The
filter `lunara_edition_required_templates` can shorten the list:
`apply_filters( 'lunara_edition_required_templates', $templates, $edition )`.
An answer that is not a list keeps the full list. A request for `classic` is
never refused for readiness.

The release gate `tests/edition-gate-complete-cases.php` uses the same rule.
See "Release checklist".

### Functions and hooks

| Name | Purpose |
| --- | --- |
| `lunara_edition_set( $edition )` | The only writer of the switch. It accepts a name from `lunara_edition_names()`. It calls `set_theme_mod()`, or `remove_theme_mod()` for `classic`. It returns `false` for an unknown value. It checks no capability and no readiness rule: the caller does that. It clears no cache. |
| Action `lunara_edition_switched` | `do_action( 'lunara_edition_switched', $old, $new )`. It fires one time for each real change, after the write. |
| `lunara_edition_required_templates( $edition )` | The templates that must have an edition file. Filter: `lunara_edition_required_templates`. |
| `lunara_edition_readiness( $edition )` | The data of the readiness table: shell, base sheet, page types, templates, the two plugin facts. |
| `lunara_edition_flip_blockers( $edition )` | The reasons why the edition cannot go live now. Each reason has `kind`, `item` and `text`. An empty list means "ready". |
| `lunara_edition_last_flip()` | The record of the last change: `time`, `user`, `from`, `to`. It reads the option `lunara_edition_last_flip`. The option is one row, and it is not autoloaded. |
| `lunara_edition_admin_url( $args )` | The address of the screen. |

Code that must react to a change listens to `lunara_edition_switched`. Do not
clear a cache in a listener. Make the cache key include the edition instead.
See "Cache behaviour".

### Links to the screen, and what the screen leaves out

- The admin-bar item of the edition layer ("Edition: preview 2027") has one
  link below it: "Edition screen: make live or go back".
- Site Studio has no link to the screen. The Studio screen list is fixed in
  `inc/site-studio.php`, and it has no hook for a new link.
- The theme has no WP-CLI command and no Customizer control for the switch.
  One writer and one screen keep the readiness rule in one place.
- On a command line, call the writer:
  `wp eval 'var_dump( lunara_edition_set( "classic" ) );'`. The command
  `wp theme mod set lunara_edition 2027` also works, but it skips the
  readiness rule, the action and the record of the change. Use it on a local
  site only.

### Tests of the switch

| File | Contract |
| --- | --- |
| `tests/edition-admin-runtime.php` | The one writer, the action with the old and the new value, the record that is not autoloaded, no cache call, the capability, the nonce, the unknown value, the readiness rule, "classic is always allowed", the forms of the screen, escaped output, the admin-bar link, the two plugin facts. |

## Cache behaviour

- An administrator preview is private. It sends `no-store`, and no cache keeps
  it.
- An anonymous request ignores the preview parameter. It gets the saved
  edition with the normal cache lifetime.
- A degraded response is not cached. See "When an edition file fails".
- A flip changes one theme mod. `lunara_edition_set()` clears no cache, and no
  listener of `lunara_edition_switched` clears a cache.
- A flip needs no purge. Never clear a cache to make a flip look right.

Each store of rendered HTML follows a flip in its own way:

| Store | After a flip | Evidence |
| --- | --- | --- |
| Public pages at the edge and in the page cache | Each page expires within 300 seconds. A visitor can get the old design for 5 minutes. | `lunara_public_page_cache_lifetime_header()` sends `max-age=300` on classic pages and on edition pages. |
| Oscars Ledger page store and Explorer snapshots | Retired at once. | The store generation holds the saved edition, and each update of the theme mods option adds 1 to the counter `aat_page_store_generation`: `AAT_Page_Store::generation()` and `on_option_updated()` in `includes/class-aat-page-store.php` of the plugin. The theme calls nothing. Checked on the local site on 2026-12-12: one flip and the flip back moved the counter from 96 to 98. |
| Theme transients and object cache | No change is necessary. | No theme cache holds HTML that differs between the editions. See the list below. |
| Jetpack Boost critical CSS | Stale until the owner regenerates it. It was made from the other design. | Jetpack Boost has no documented hook that the theme can call. The Edition screen tells the owner the path. |
| Jetpack Boost combined CSS | No change. | The edition sheets stay out of it: `lunara_edition_keep_css_direct()`. |

### Cache keys move with markup

The rule: a cache that stores rendered HTML has the edition in its key when
the HTML differs between the editions. Use `lunara_edition()` for a request
value and `lunara_edition_saved()` for the saved value. A changed key of a
stored payload also needs a new cache version (`AGENTS.md`).

The audit of 2026-12-12 found no theme cache that needs a new key today. The
edition folders (`edition-2027/`, `inc/edition/`) write no cache. Most theme
caches store ids, URLs or data arrays. These caches store HTML:

| Cache | File | Why it needs no edition key today |
| --- | --- | --- |
| `lunara_home_oscars_snapshot_v7` | `inc/oscars-data.php:679` | It stores poster markup from the Oscars Ledger plugin (`aat-` classes). The markup is the same for each edition. |
| `lunara_oscars_rotating_showcase_v5_<day>_<limit>` | `inc/oscars-data.php:1051` | The same plugin poster markup. |
| `lunara_home_database_spotlight_v1` | `inc/oscars-data.php:1320` | The same plugin poster markup. |
| `lunara_wtw_v2_<imdb id>_<region>` (where-to-watch shortcode) | `functions.php:4027` | The shortcode prints the same markup in each edition. |
| `lunara_essay_embed_v1_<hash>` (essay builder) | `inc/essay-builder.php:172` | It stores the embed HTML of the video provider. |

Two changes would make a key necessary. Do the key first, then the change:

1. A listener of the plugin filter `aat_poster_sizes`. The plugin sends the
   edition of the request to that filter
   (`Academy_Awards_Table::poster_sizes_for()`). An answer for one edition
   changes the `sizes` value inside the poster markup of the first 3 caches.
   An administrator preview could then store edition markup for classic
   visitors.
2. An edition version of the where-to-watch shortcode markup.

## Before the flip

1. The Oscars Ledger plugin with edition support is active. Without it, each
   Ledger route and each page with Ledger content stays classic.
2. Each route that must change has its edition file.
3. The PHP error log has no line with the text "Lunara Film edition:".

## Local preview

Keep the saved switch on `classic`. Preview the edition in one of these ways:

1. Log in as an administrator and open a page with `?lunara-edition=2027`.
2. Save the switch: `wp theme mod set lunara_edition 2027`. Set it back when
   you finish: `wp theme mod remove lunara_edition`.

## Rollback

The rollback is the switch. No file changes and no data changes.

1. In wp-admin, open Appearance > Edition.
2. Select "Back to classic". The button is always there, and no readiness rule
   can refuse it.
3. Wait 5 minutes. The next page that is not in a cache is classic at once. A
   stored page changes within 300 seconds.
4. Regenerate the Jetpack Boost critical CSS: wp-admin > Jetpack > Boost, part
   "Critical CSS". The stored critical CSS came from the edition.
5. Verify the classic design: `tests/tools/lunara-canary-verify.sh <theme version>`.
   See "Release checklist", step 7.

Do not clear a cache. Do not deploy an older theme to go back: the saved
switch decides the design, not the theme version.

When wp-admin does not open, use a command line:
`wp eval 'var_dump( lunara_edition_set( "classic" ) );'`. The answer
`bool(true)` means that the switch is on classic. The command
`wp theme mod remove lunara_edition` has the same effect on visitors, but it
skips the record of the change.

To remove one edition route, delete its file in `edition-2027/`. That route is
classic again. This needs a theme release. After that release the screen
refuses a new flip to the edition, because one required template has no file.

## Release checklist

Do the steps in this order. Each step before step 5 changes nothing for a
visitor. `docs/GO-LIVE-RUNBOOK.md` has the rules of a normal release. They
apply to steps 1 and 2.

**Before the release**

- `php tests/edition-gate-complete-runtime.php` passes. This test fails while
  one template, one route stylesheet or one shell file of the edition is
  missing. Until the edition is complete, the file has the name
  `tests/edition-gate-complete-cases.php`, and the test runner skips it. Give
  it the name `-runtime.php` when the last template arrives.
- Each `tests/edition-*.php` and each `tests/edition-*.js` passes.
- The PHP error log of the local site has no line with the text
  "Lunara Film edition:".

**The release**

1. **Release the Oscars Ledger plugin with edition support.** The plugin
   prints the edition only when the theme asks for it. With the old theme it
   prints the classic design.
2. **Release the theme.** The saved switch stays on classic. The edition code
   is on the server, and it prints nothing.
3. **Verify that classic did not change.** Run
   `tests/tools/lunara-canary-verify.sh <theme version>`. Each of the 3 reads
   must print `edition=classic`. Run the workflow "Public design acceptance"
   with `expected_edition` = `classic`. Compare `/`, `/journal/` and `/oscars/`
   with the design before the release.
4. **Preview as an administrator.** Open Appearance > Edition. Each row of the
   readiness table must say "Ready", and the two plugin facts must say "Yes".
   Select "Preview the 2027 edition". Look at each desk at a phone width and
   at a desktop width. Only you see the preview.
5. **Flip.** Select "Make the 2027 edition live", read the confirmation, and
   confirm. Record the time that the notice shows.
6. **Regenerate the Jetpack Boost critical CSS.** wp-admin > Jetpack > Boost,
   part "Critical CSS", button "Regenerate". This is a Jetpack Boost action,
   not a cache clear.
7. **Verify the edition.** Start 5 minutes after the flip. An earlier run can
   read a stored classic page and fail. That failure is correct.
   - `tests/tools/lunara-canary-verify.sh <theme version> 2027`. Exit code 0
     is GO. Each other exit code is a rollback.
   - The workflow "Public design acceptance" with `expected_edition` = `2027`.
   - The Journal payload gate for `/journal/`. The limit stays 118,000 bytes.
   - Open one review, one Journal article and one Oscars Ledger page in a
     private window.
8. **Roll back when a check of step 7 fails.** Do the steps of "Rollback".
   Then find the cause on the local site.

### The release gates and the edition

Each gate reads the edition from the page: the `<body>` class
`lunara-edition-<name>`. The theme version comes from the meta element
`lunara-build`, as before. The operator states the edition that must be live.
A gate never selects a profile from the page alone: a page of the wrong
edition is a failure, in each direction.

| Gate | Decision | With the edition live |
| --- | --- | --- |
| `tests/tools/lunara-journal-canonical-coherency-gate.js` | It has an edition profile. | Add `--expected-edition 2027`. |
| `tests/tools/lunara-oscars-canonical-coherency-gate.js` | It has an edition profile. | Add `--expected-edition 2027`. |
| `tests/tools/lunara-canary-verify.sh` | It has an optional second argument. | `lunara-canary-verify.sh <theme version> 2027`. It sends the edition to both gates above. |
| `tests/tools/lunara-public-design-watch.cjs` and the workflow "Public design acceptance" | It has edition probes. | Set the input `expected_edition` (the variable `LUNARA_EXPECTED_EDITION`) to `2027`. |
| `tests/tools/lunara-journal-payload-gate.js` | It runs without a change. | It counts bytes and style blocks, not class names. The limits stay 118,000 bytes of HTML and 190,000 bytes in total. |
| `tests/tools/lunara-performance-benchmark.js` | It runs without a change. It is not a release gate. | A comparison of classic with the edition compares 2 designs, not 2 releases. |
| `tests/tools/assert-square-surfaces.cjs` | It runs without a change. | It reads computed corner values of each element. |

The classic profile of each gate checks all that it checked before. It has one
more contract, `edition-identity`: a classic run fails when the page reports
an edition.

The edition profile of the 2 coherency gates checks these contracts:

- The request and the response are the canonical anonymous address.
- The page reports the stated edition and the stated theme version.
- The page has no classic route root (`lunara-journal-archive-page` on the
  Journal, `lunara-oscars-portal` on the Oscars desk).
- The base stylesheet and the route stylesheet of the edition are blocking
  links in the `<head>`, the base stylesheet first.
- No classic route asset is in the page.
- The page has one `<main>` and one `<h1>`, and each in-page link has a target.
- Journal only: the page has 1 headline with a link or more, and no headline
  is blank.

The design watch keeps the version check, the Ledger health check and the
overflow check for each edition. On an edition page it uses the ornament rule
and the 13px floor on the edition markup (`ed-` classes), because the classic
selectors do not exist there. It fails when the routes of 1 run report
different editions.

What the gates cannot do:

- The edition profile does not count Journal cards or check the label token of
  the classic feed. The edition Journal has other markup. The Journal route
  test must cover the content of the edition feed.
- No gate can measure the edition `/journal/` payload before the Journal
  template exists.
- No gate reads the Jetpack Boost critical CSS. Step 6 depends on the owner.

`tests/tools/lunara-edition-gate-profile.js` has the shared contracts.
`tests/edition-gate-profiles-runtime.js` tests the classic profile and the
edition profile of each gate with stored pages. It sends no request to the
live site.

## What a route engineer does

Add files only. Do not edit a shared file.

1. `edition-2027/<template>.php`. Use the name of the classic root template.
   Call `get_header()` and `get_footer()`. Print the content between them. The
   shell opens and closes `<main id="main">`.
2. `assets/css/lunara-edition-<slug>.css` or
   `assets/css/lunara-edition-template-<name>.css`. Scope each rule under
   `body.lunara-edition-2027`. Use the prefix `ed-`.
3. `inc/edition/<slug>.php` or `inc/edition/template-<name>.php`. Optional.
   Put the helpers of the route here. Use the filter `lunara_edition_manifest`
   when the route needs a different decision.
4. `tests/edition-<slug>-runtime.php`. Test the behaviour of the route.

Remember these facts:

- Do not reuse classic class names. The classic stylesheets are gone on an
  edition route, and the Site Additional CSS still targets classic classes.
- A block in post content can still enqueue a classic component asset. The
  manifest covers hooks only.
- The edition drops the classic script for Journal image carousels. The
  article route must handle a gallery in post content.
- The live search overlay prints on edition routes. Its classic CSS does not
  load. The edition shell must style it.
- The header keeps one search control with `data-lunara-search-open`. A
  visitor can see it and touch it at every width. It is a link to the search
  page, so it works without JavaScript.
- The source guards read `edition-2027/*.php` and one folder below it. Do not
  put PHP files deeper.

## Tests

A PHP test runs as `php tests/<file>`. The test runner skips each file that
ends in `-fixture.php` or `-cases.php`.

| File | Contract |
| --- | --- |
| `tests/edition-resolver-runtime.php` | The saved switch, the administrator preview, Site Studio previews, the plugin bridge. |
| `tests/edition-router-runtime.php` | Routing, the loader, the veto filter, the template layer, plugin templates, the detach step, the asset gate, body classes, `/search/`, early hooks. |
| `tests/edition-route-table-runtime.php` | Every root template has a row. Every edition file is reachable. No slug takes a reserved name. |
| `tests/edition-manifest-runtime.php` | Every classic callback on the nine hooks has a decision. It loads the real theme files. |
| `tests/edition-shell-runtime.php` | The real edition shell and templates, and each failure of a shell file or a template. |
| `tests/edition-classic-untouched-runtime.php` | The classic page is byte-identical with and without the edition code. A failure before the body gives the same classic page. The body runs one time. |
| `tests/edition-shell-browser-runtime.js` | The shell in a browser at four widths: one search control, touch targets, text size, no sideways scroll, the skip link, the preview script. |
| `tests/edition-fixture.php` | Helper. The stand-in for WordPress: hooks, queues, request state. |
| `tests/edition-shell-fixture.php` | Helper. The template tags that the shell and the templates call, and `edition_shell_render()`. |
| `tests/edition-shell-browser-fixture.php` | Helper. It renders the page for the browser test. |

A test for a new edition template adds the template tags that its template
calls to `tests/edition-shell-fixture.php`. It renders the template with
`edition_shell_render( $theme, $edition, $template, $state )`.

The fixture loads `header.php` and `footer.php` one time in a request, as
WordPress does. A test that renders a failure must go through `get_header()`
and `get_footer()`.
