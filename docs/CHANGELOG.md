# Lunara Film — Engineering Changelog & Handoff

**Scope:** all seven `theantagonist2020` repositories behind lunarafilm.com.
**Period covered:** 2026-07-01 → 2026-07-05 (the "Design Spec 2.0" era).
**Audience:** any engineer or AI session picking this project up cold.

This is a chronological record of what shipped, why, and what's still open —
written so a new hand can get productive in one read instead of re-deriving
decisions from commit messages. Version numbers and dates below are pulled
directly from each repo's `git log`, not reconstructed from memory.

---

## 2026-12-07 — Theme 3.2.166: the publish guard reports, and the fixes 3.2.165 did not carry

Theme 3.2.165, the entry below, was merged from an early checkpoint of this work and carries the part that removes the field plugin. This release is the rest, on top of it. Every reader, the essay embed cache and the default-row rule are those of 3.2.165 and are not changed here. Journal Foundation 1.7.0 asks the publish guard for its reason when this theme is active, and works without it.

**Stored data, next to 3.2.165.** Nothing 3.2.165 wrote is converted, and no key changed its shape.

- Added: `_lunara_publish_guard_reason` post meta, an array with `reason`, `attachment_id` and `at`. A revert writes it and a later publish that passes deletes it. 3.2.165 does not read it.
- No longer written: the `_{relation}_movie` => `field_lunara_review_{relation}_movie` row of a Control Desk pairing link. 3.2.165 still wrote it. The rows it wrote stay where they are, and no reader needs them.
- Added: the action `lunara_featured_image_guard_blocked`. No option, transient or cron hook is added or renamed.

**Publish guard.** The guard still flips a publish back to draft for a placeholder file, a blocked source, or a Dispatch image that does not match its Journal entry. It is not looser. What changed is that it reports. One decision function now serves the save filter and the new `lunara_featured_image_guard_reason( $post_id )`, so automation can ask before it publishes and gets the same answer the save would give. A real revert stores `_lunara_publish_guard_reason` (`reason`, `attachment_id`, `at`) on the post and fires `lunara_featured_image_guard_blocked`, with or without a logged-in user. Before, a cron publish was reverted with no record. A later publish that passes clears the record.

**Pairing links.** The Control Desk link handler stores the linked film and no longer writes a `field_lunara_review_*` reference row. Reference rows from older saves still read. The pairing indicator script finds the film picker by input name, with the older picker markup as a fallback, and no longer touches `window.acf`.

**Four defects, all older than 3.2.165.**

- `/journal/` printed `og:url` as the newest entry's permalink. Blocksy Companion prints that tag from `get_permalink()` with no post, which on an archive is the first post of the loop. The theme now wraps that one printer on Journal archives so the tag is the archive address. Other archives (Reviews, terms outside the Journal) go through the same printer and are not changed here; their tags were not measured.
- The Control Desk's Journal checks (`lunara_control_desk_get_journal_growth_checks()`) read `$thumbnail_subject_mismatch` and never set it. PHP logged a warning for each listed entry, and the "Image Subject Match" row could not report a mismatch. The function now asks the publish guard, as the editorial signals already did. An entry whose Dispatch image does not match now reads "Blocked image" and "Review required". Test: `tests/control-desk-journal-subject-match-runtime.php`.
- Site Studio's Homepage order printed a row for The Running Order and for the Oscar Ledger band with no name, and PHP logged twelve warnings for each page view. The row renderer asked a list of six lanes for the eight slugs the order holds. `lunara_site_studio_homepage_specs()` now takes the slugs of the order and returns a spec for each one. The six lanes the presets use are unchanged. Test: `tests/site-studio-home-order-rows-runtime.php`.
- `unregister_block_style( 'core/image', 'rounded' )` ran on each request for a style the registry never held, so WordPress logged a notice on each request with `WP_DEBUG` on. The block.json style is removed by the `register_block_type_args` filter, as before. The theme now asks the registry first, so a "rounded" image style that other code registers still retires. Test: `tests/public-content-geometry-runtime.php`.

- Tests new in this release: `publish-guard-reporting-runtime.php`, `control-desk-trinity-link-runtime.php`, `journal-archive-open-graph-runtime.php`, `control-desk-journal-subject-match-runtime.php`, `site-studio-home-order-rows-runtime.php` and `essay-modules-core-reader-runtime.php`. The last one covers a line 3.2.165 shipped with no test: with Core's essay reader present, the theme prints the rows Core returns, and the markup is the same as from its own reader. `journal-public-semantics-runtime.php` now measures the archive card alt that 3.2.165 changed, `public-content-geometry-runtime.php` measures the rounded style, and `pairing-editor-browser-runtime.js` measures a film picker found by its input name.

## 2026-12-07 — Theme 3.2.165: the theme reads its own data, with no field plugin

ACF Pro has been inactive on the live site since 2026-11-17 and stays inactive. The theme still asked it for three things, and each one failed silently: the Film Dossier's "Where to Watch" chips, the essay modules on Journal entries, posts and reviews, and Journal source items saved in the older row shape. This release reads all three from post meta. It ships with Journal Foundation 1.6.0, Dispatch 3.4.8, Core 0.9.0 and Oscars Ledger 2.8.30; the plugins deploy first. It merged on 2026-12-07 as [#347](https://github.com/TheAntagonist2020/lunara-theme-blocks/pull/347) and was deployed the same day; the session log entry of 2026-12-07 records the public build `3.2.165+20261207-202435`.

No stored data is migrated. A repeater saved by the field plugin is a row count in the parent key plus one meta row per value, with a `_name` => `field_...` reference row beside each. The new readers accept that shape and a plain array. The reference rows are ignored.

**Journal fields.** `lunara_get_journal_field_value()` no longer calls `get_field()`. It asks `Lunara_Journal_Fields::get()` when Journal Foundation is loaded, and reads post meta itself otherwise. `lunara_get_journal_source_rows()` returns the same seven-key rows from either stored shape. Scalar fields read exactly as before. Source items in the row shape count again in the publish guard and the Control Desk source checks.

**Essay modules.** `inc/essay-builder.php` asks Core's `lunara_get_essay_modules()` for the rows when Core 0.9.0 is loaded. Otherwise it reads `essay_modules` (the ordered layout names) and `essay_modules_{i}_{sub}` itself. Both readers accept the same stored shapes. Each layout prints the same markup as before. A video is stored as an address and is resolved through `wp_oembed_get()`. That call has no cache in WordPress, so the theme keeps the provider answer for seven days in a transient (`lunara_essay_embed_v1_{hash}`) and a failed lookup for ten minutes. A warm render makes no outbound request, and a provider that is down slows one render in ten minutes, not every one. The provider step never fetches the stored address itself. An address no provider answers still goes to the WordPress embed handler, which keeps its own answer with the post. Prose is formatted with the same steps WordPress uses for post content. This keeps stored modules visible. The editor for them belongs to Core.

**Where to Watch.** `single-movie.php` calls `lunara_entity_where_to_watch_rows()`, which asks Core's `Lunara_Entity_Meta::get_rows()` when it exists and reads post meta otherwise. The chip markup is unchanged.

**Journal content model.** `post_tag` is attached to `journal` on init 11, after either owner registers the type. The theme's registration now states `feeds` and `pages` in its rewrite arguments. Journal Foundation 1.6.0 registers the same slug, archive, feeds and supports, so activating it no longer drops tags or `/journal/feed/`.

**Two small defects.**

- A trailer filed in `journal_trailer_url` now shows. `_lunara_trailer_url` still wins when both are set. Entries that already hold `journal_trailer_url` gain a trailer module and a card badge. The "Lunara Film Trailer" box on the edit screen says so: when its own URL is empty and the entry falls back, the box shows the address in use and names the field to change.
- The archive card alt uses `lunara_get_journal_hero_alt()`, the helper the single entry uses. A card whose image had no stored alt used the entry title; it now uses the caption, then "Lead image for {title}". A card with `journal_image_alt` now uses it.

**Follow-up fixes (found by the end-to-end review, all older than this release).**

- The "Lunara Film Review Controls" box (`inc/editorial-meta.php`, the definition that runs; the copy in `functions.php` is dead) printed a stale `field_lunara_review_hero_banner` reference as the Hero Banner address, and an untouched save stored `http://field_lunara_review_hero_banner`. The box now reads its text, address and number values through `lunara_get_review_editor_meta()`: a stored value that is not a reference prints as stored, a stale reference is resolved by Core's `Lunara_Review_Metadata::read()` when Core is loaded, and is empty otherwise. The save handler never stores a reference or an address made from one. Test: `tests/review-editor-stale-reference-runtime.php`.

- An untouched Classic Editor save of a Journal entry added seven rows that held only defaults: `_lunara_home_featured` and `_lunara_home_feature_order` as `0`, and the five `_lunara_trailer_*` rows. The Journal box and the trailer box now store a value through `lunara_update_post_meta_unless_default()`, which creates no row for a default that every reader already assumes. A row that exists is updated as before, so a removed pin or a cleared trailer is still stored. No stored row is deleted and no reader changed. Test: `tests/editor-default-rows-runtime.php`.

- Tests: `tests/journal-fields-native-runtime.php` replaces the unrun `tests/fixtures/journal-foundation-integration.php`. New: `essay-modules-runtime.php`, `where-to-watch-runtime.php`, `journal-content-model-parity-runtime.php`, `trailer-url-fallback-runtime.php`. Five tests (`journal-fields-native`, `essay-modules`, `where-to-watch`, `trailer-url-fallback` and `review-editor-stale-reference`) define no field plugin function, then run a second time with those functions present as traps that fail when called.
- Not changed: the live Journal functions still sit in `functions.php`. Moving them into `inc/` is a separate release.

## 2026-11-21 — Theme 3.2.163: the pillar desk leads

Dalton, on the live desk: it looks plain, and he wants it more dynamic. The logo and the colors stay.

The Journal, Reviews, and Oscars pages keep the same three links and the same three facts. The pillar the visitor is reading becomes the lead: headline-sized display type, the gold rule, and the surface navy, with the other two stacked beside it. A square mark sits on each freshness line. It pulses in opacity when that post moved today and stays dim for an older date or "On record". The lead shifts with transform. Reduced motion keeps the same lead and the same mark, still. On a phone the lead stacks first. Home's three doors gain the same mark above each word and do not become this nav.

- Measured in `tests/pillar-desk-runtime.php`: one current pillar, a live mark only for "Updated today", quiet marks for yesterday, an older date, and "On record", no inline style, and motion limited to transform and opacity with a reduced-motion stop.
- The Home door contract still reads Reviews, Journal, Oscars, and now carries those same freshness lines.

## 2026-11-07 — Theme 3.2.161: the three doors. Home says what Lunara Film is

Dalton, on the live Home: "everything is too small, just too small. It's not dynamic enough, and it doesn't shout immediately what this is. We are reviews, news, and Oscars." Two directions were drawn on the live page and sent as pictures; he picked A, the three doors, with one note: the three words on the same level.

**The masthead.** The mark grows to 420px (74px tall on a phone, 124px on desktop). One plain line sits under it: "Reviews, news, and the Oscars. One film desk in Dallas." Then three tall pictures read Reviews, Journal, Oscars in gold Tiempos Headline at 92px (56px on a phone; Dalton picked gold over white from the build pictures), each with one live line: the review count and the newest film; the newest Journal entry; the Ledger's ceremony and nomination counts and the Sweep Watch film. Every door reserves two lines for its line and one for its cue, so the three words land on one baseline whatever the lines say (measured equal at 1100 and 1440px). The lead review follows the doors as one wide still beside its 64px title. Its two companions leave the masthead; the Running Order below carries every review after the lead (it skipped three, it skips one).

**The pictures.** The Reviews door shows the lead still from the one URL the lead's preload names, eager and high priority; the lead still below it defers and paints from that download. The Journal door takes the newest entry's picture, the Oscars door the first Oscar pick's artwork; without a pick the door is typographic, because the band's 342px posters would upscale. A door is landscape on a phone and portrait on desktop and its picture covers it, so no single crop fits: the candidates are whole-picture downscales, and the `front-door` sizes slot names the width a covering picture needs (the wider of the measured frame and its height at 16:9: 444px on a phone, 996px at 1440).

**The Home type scale.** Every section under the doors: titles 34px on a phone to 56px on desktop, kickers 15px, summaries and card text 17-18px, card titles 21-26px. The Oscar Ledger band keeps its own full-bleed title.

- Measured on the real template and CSS with JavaScript off at 320, 390, 768, 1100 and 1440px: order, the doors side by side from 821px and stacked below, equal heights, the words on one level, the frame against the sizes attribute, the lead's text beside its still from 1101px, the type scale, square corners, no overflow. The doors start 260px from the top of the page on a phone and 366px at 1440.
- Tests: `tests/home-front-desk-runtime.php` (the doors, their lines, the shared URL and single high-priority picture, the Sweep Watch artwork, the typographic fallbacks, no crop candidates) and `tests/home-front-desk-browser-runtime.js` rewritten; the Running Order test follows the skip change.
- Not changed: the older masthead rules stay in `lunara-home-modules.css` and `inc/frontend.php` for the CSS diet to retire; the Customizer's route-card prominence and height settings no longer shape the doors.

## 2026-11-07 — Theme 3.2.160 / Core 0.8.19: Review metadata and saved pairings share their owning storage

The old unified ACF Review group used names such as `lunara_year`; ACF then stored its reference in `_lunara_year`, the same key the native Review editor and public theme use for the value. Core now aligns the confirmed fields' runtime names and types with canonical Review storage, keeping stable field keys and placing their references under double underscores. Exact legacy selectors and values retain a read-only compatibility path. Native edits, explicit clears and verified importer writes use the same boundary; database field definitions and the disabled group's state are preserved.

The public theme delegates scalar conversion to Core when available, with its previous fallback for older Core versions. Content autofill fills genuinely empty values and respects saved overrides, submitted edits and explicit canonical clears instead of replacing them from prose.

The production Debrief compatibility path now renders a complete trio of saved relational movie choices and notes using its existing adapter and public card renderer. Partial, invalid or unpublished choices retain the entire legacy fallback. Relational-only pairings can render without a legacy signature. The staging-only canonical renderer remains unchanged.

- Tests exercise actual ACF save/read/reference mechanics and type conversion in Core, native versus stale ACF submission precedence, importer fill/preserve behavior, Theme autofill preservation, 62 real relational-renderer checks and the resulting Review geometry at phone and desktop widths.
- The authorized Toy Story repair uses its saved original metadata and existing selected movies/notes. The private before snapshot and per-key repair plan are outside Git in the parent workspace's `_carousel-artifacts/review-metadata-fix-20261107` directory. No bulk content migration is part of this release.

## 2026-11-07 — Theme 3.2.159: review titles appear above the image

The Review template placed landscape artwork before the title regardless of the parent Customizer's "Below Title" selection. The full centered title group now precedes the landscape still on every screen. The still retains the Review Studio hero width; posters stay below the title in the reading column, and missing artwork emits no empty frame. The article grid supplies the gap after the title without a second image margin.

The same review exposed ACF reference names as its image caption, year, viewing information and pairing titles. A public-only metadata reader recognizes the exact reference for the requested field and reads its actual ACF value, or omits it when empty. Ordinary legacy values remain authoritative. The existing legacy Debrief policy is preserved; empty references do not become invented film information. Stored review content, metadata and relational choices are unchanged.

- Browser coverage renders the real template and CSS with JavaScript disabled at 320, 390, 640, 641, 768 and 1440px, measuring document and painted title-before-image order, the Studio image width and gap, poster fallback and missing artwork.
- `tests/review-display-meta-runtime.php` exercises the real caption, title metadata, signature and pairing renderers, actual ACF values, exact-reference suppression, legitimate field-like prose, escaping and unchanged saved metadata.

## 2026-11-07 — Theme 3.2.158: the Control Desk readiness card reads the Oscars plugin's version, and names the repos that exist

The plugin-alignment audit found the Control Desk's system-status row for the Academy Awards plugin pinned to one version: it read "ready" only when `AAT_VERSION` was exactly 2.7.89, so every release since (2.8.29 today) showed as "weak". The same screen named the six repositories under the retired `TheAntagonist2020/` paths fourteen times.

- **The row compares against the theme's seam.** `LUNARA_OSCARS_LEDGER_SEAM` (2.8.1, the newest accessor and hook `inc/oscars-family.php` and `inc/oscars-data.php` rely on) is the one place that version lives; `lunara_control_desk_oscars_plugin_state()` returns "needs" with no plugin, "weak" below the seam and "ready" at the seam or newer, and the row's note says which version the seams need.
- **The source and deploy cards name `Lunara-Film/…`.** Fourteen `TheAntagonist2020/` paths become `Lunara-Film/`, the organisation every pull request of this session merged into.
- Tests: `tests/control-desk-readiness-runtime.php` (new) runs the real function at the seam, above it, below it and with no plugin, never pinning a release number, and reads `inc/control-desk.php` for the retired paths.

## 2026-11-07 — Theme 3.2.157: the Oscars portal cards stop downloading backdrops nothing paints

The plugin-alignment audit (the lenses that finished before the usage credits ran out) found the four portal cards on `/oscars/` printing inline TMDB backdrops. Measured live at 390 and 1440: `lunara-shell.css` blanks every portal card's background at every width (the flat-card rule, `background: transparent !important`), so the two doors and the two research cards never painted their stills and still downloaded them on every load. Three TMDB w780 files, 145 KB per load: the hero's 27 KB is painted (the band on phones, the hero on desktop); the cards' 118 KB is not.

- **The doors and the research cards print no inline background.** `page-oscars.php` (the doors and the research cards) and `inc/oscars-portal.php` (the portal renderer's doors) keep the `has-backdrop` class, whose shell rules size the card, and drop the `style` attribute. Measured on the live markup with the four attributes removed: full-page screenshots at 390, 768 and 1440 are byte-identical, and TMDB requests per load fall from three to one.
- Tests: `tests/site-studio-oscars-runtime.php` renders the doors and asserts no inline style on them; `tests/image-sizing-runtime.php` reads the two templates for the no-space `background-image:url(` form the cards used, beside the spaced form it already refused.

## 2026-11-07 — Theme 3.2.156: the Film Index, the Talent Index and their dossiers fit their frames

The plugin audit (Core lens) found two public routes the speed work had not measured: `/film/` (5,269 published films) and `/talent/` (8,473 people), core-registered post types the theme renders with templates that predate the lessons. Measured on live 3.2.154 at 390px (2x) before this release: ten 170px index posters fetched 683-768px crops (666 KB) under WordPress's default sizes, four uploads with no intermediate sizes printed no candidates at all, and the dossier poster fetched a 780px file for a 218px frame.

- **Index cards and dossier heroes print through one builder** (`lunara_entity_poster_img()`): 2:3 CDN crops at the frame's 1x and 2x widths, capped by the attachment's measured size, with the slot's measured sizes (`entity-card`: the one column to 389px, then a share of the viewport while the grid is fluid, 170px from 1024px; `entity-hero`: `min(58vw, 220px)` to 760px, then `clamp(160px, 18vw, 250px)`, the frame's own rule). A lazy card keeps WordPress's `auto, `; the eager hero carries none. Measured at 15 widths on live.
- **The dossier backdrop is a picture.** `single-movie.php` painted core's `tmdb_backdrop_url` (a TMDB original) as an inline background; it is now an `<img>` of the proxied original at 640-1920px widths, `fetchpriority="low"`, under the same saturate filter and breath animation. Latent today (no published dossier carries a backdrop yet), live the day one does.
- **Targets:** the Film Index sort links are 44px (42px); the dossier's one action, the link to the Oscars Ledger, is a 44px control (20px, the one visible change: the line grows by 24px); the award links take 4px of vertical padding (30px to 38px) without moving their row.
- Not changed, for Dalton: whether `/film/` and `/talent/` stay public (CORE-4). They duplicate the Ledger's title and name pages for the same data; keeping them means they join the measured routes (this release), closing them is one line in core plus a redirect.
- Tests: `tests/entity-surfaces-posters-runtime.php` (new) runs the real builders against WordPress-shaped stubs (crop widths, the cap on a 500px upload and a 683px portrait, no candidates for an unmeasured upload, the eager hero without auto, the backdrop picture, no inline background in the templates); `tests/image-sizing-runtime.php` checks the two slots; `tests/type-floor-and-targets-runtime.php` reads the two 44px rules.

## 2026-11-07 — Theme 3.2.155: the cap trusts only what the CDN answered

The adversarial review of 3.2.154 (three lenses, three refuters per finding) stood up four correctness findings against the new source-size cap. All four are fixed here; the measured numbers are in the review's own words.

- **A `resize=` the theme wrote is not a source size.** The person portraits carry `resize=780,1170` from `lunara_rightsize_oscars_card_image_url()`, and 3.2.154 read that as the source, so a 724, 666 or 500px upload (three of the ten portraits on the live portal) still got 704w and 780w crops the CDN scales up. `lunara_image_source_size_from_url()` now reads only `fit=` and `w=`, which the CDN never scales up; a site upload with neither is measured through its attachment (`lunara_image_upload_size()`, through the lookup that remembers its answers), so the 666x1000 portrait stops at 666px.
- **The native crop never joins above the widths asked for.** 3.2.154 appended the source's widest crop whenever it was wider than the last kept width, so a 6240x4160 board still offered a 2773x4160 candidate (807 KB) and a 3417px one joined for a Getty upload; a 3x phone or any browser resolving `sizes` to a wide value would have fetched them. The native crop joins only in place of widths the cap removed.
- **A TMDB rendition width says nothing about the original.** The CDN crops the original (2000px for most posters), so a `w342` or `w500` URL no longer caps the candidates at 342 or 500px.
- **The board stops at 512px.** A 704px crop in the 2:3 frame carried more pixels than the landscape file it replaced on 2x tablets (788 KB to 903 KB across the board at 768 and 1100px); at 512px the frame keeps the density the old file gave, for fewer bytes.
- **Locked review markup caps uploads too.** `lunara_lock_review_image_markup()` skips candidates wider than the upload's own widest crop (its `fit=` or attachment size); the locked width itself always prints, so layout does not move.
- Recorded, not changed: the retired `v1` board-art maps expire within twelve hours (their keys are hashes and cannot be enumerated); `has-poster-bg` is a vestigial class on plates that paint no background; the spotlight plates keep 3.2.151's single-source person markup for up to fifteen minutes after the deploy (the snapshot's own lifetime).
- Tests: the source-size, join and upload-lookup rules in `tests/image-sizing-runtime.php`; `tests/debrief-poster-candidates-runtime.php` (new) runs the legacy title-poster builder for a pairing card, an eager caller, a caller with no width and a remote host; the board-art, front-desk, winner-map and dataset-cache tests follow (the flush clears the retired `v4` showcase copies).

## 2026-11-07 — Theme 3.2.154: corrections to 3.2.152 and 3.2.153, before they deploy

An adversarial review of the two releases (four lenses, three refuters per finding) ran before Dalton's deploy click. Nine findings stood. Everything below is measured on the live 3.2.151 or on the code.

- **The CDN scales a crop up.** A `resize=W,H` request for more than the source holds returns an upscaled file: a 640x385 still asked for `resize=704,1056` came back 704x1056 at 31 KB, against the 18 KB file it replaced. 3.2.152's crop candidates had no such cap. Now `lunara_image_cdn_crop_srcset()` stops at the widest crop of the frame's ratio the source can give: the size the caller knows (board art and curated photos carry their attachment's size; `lunara_oscars_attachment_size()`), else what the URL says (`fit=`, `resize=`, `w=` or a TMDB fixed width; `lunara_image_source_size_from_url()`, `lunara_image_cdn_crop_limit()`). The native crop joins the list when it is at least a tenth wider than the last kept width. Whole-picture candidates (`w=`) are capped the same way, so no descriptor claims more width than the file has. A TMDB poster in locked review markup offers nothing above its 2000px original (no `4000w`).
- **Eleven plate backgrounds survived 3.2.152.** The spotlight and title-card plates in `page-oscars.php` still printed their poster as an inline background behind the covering `<img>` (793 KB a load, at every viewport). They print none now, and their URL-only posters get the same 2:3 candidates as the winner plates.
- **The rotating showcase cached old markup under an unmoved key.** `lunara_get_rotating_oscars_ceremony_showcase()` stores rendered poster markup for a day; the key moves to `v5`, so a copy stored before the deploy does not serve 3.2.151's posters after it. The flush deletes both.
- **Widths measured at the breakpoints, not between them.** 23 viewport widths from 320 to 1920px: the Oscars grids are one 96px column to 600px (not 640px), a fluid two-up to 820px, three-up from 821px and a 253-257px four-up from 1201px; the hero poster paints 120px wide at every width (a 2:3 image covering a 96x180 box on phones), so its `sizes` is `120px`; a Home companion still is full width to 820px, 328-440px in the two-up and 300-417px beside the lead, and its own list replaces the lead's.
- **The pairing cards on a live review are the legacy path.** Their posters come from `lunara_get_title_poster_html()`, which printed one w500 file; the 3.2.152 `sizes` reached only the canonical renderer. The legacy builder now prints 2:3 crops at 96-384px with the pairing width whenever its caller names a width; the attachment path says the same width.
- **A companion still's `src` is one of its candidates**, so a browser without `srcset` and one with it fetch the same bytes.
- **`lunara_img_sizes_without_auto()` is gone.** Nothing called it; `lunara_oscars_poster_sizes()` already drops `auto` for an eager poster.
- **Honest numbers for 3.2.153.** The where-to-watch chips grow 4.3px, the Debrief panel 6.8px on desktop and the section 8-24px on phones; the Oscars board film names lift the phone page 3.8-14.4px; the Journal pill widens 3.4px (it was 40.6px, not 42); the Home dateline moves the masthead 1.4px (2.8px on two lines); a wrapped pager grows 3px. The 3.2.153 entry said "2px or less"; these are the measured values.
- Also recorded: the board art's `object-position: center top` no longer governs a CDN crop that is centred; identical for every live row (all landscape or 2:3), different for a portrait source taller than 2:3. The portal's hero action links keep a 38-39px minimum on tablets and phones; their padding makes them 44px tall in practice.
- Tests: `tests/oscars-board-art-runtime.php` (new) renders the board through its harness and reads the candidates, the cap and the widths; the winner-map test reads the plate (no inline style, 2:3 crops to the source's width); the front-desk test reads the companion's five crops and the lead's single source; the type-floor test parses sizes (at least 13px, at least 44px) instead of pinning strings and checks every raised control by name; the image-sizing test covers the cap; the hero-preload test reads the real width map.

## 2026-11-07 — Theme 3.2.153: the 13px floor and the 44px targets

Batch 1b of the "refine, optimize" programme: defects against the house rules (`DESIGN.md`: functional metadata and controls at least 13px; controls aim for 44px targets), found by a Playwright audit of Home, Reviews, a review, Journal and Oscars at 390 and 1440px on the live 3.2.151. No layout moves; where a size grows, it grows by 2px or less. *(Corrected in 3.2.154: the chips grow 4.3px and the Debrief section 8-24px on phones; see that entry for every measured shift.)*

- **Labels under 13px.** The header navigation links (12.8px), the Home cover dateline (12px), the Signature list labels "Score" and "Where to Watch" (12px), the where-to-watch chip's eyebrow (10.56px), meta (11.52px), disclosure (11.52px) and Affiliate mark (10.24px), a pairing card's title plate (12.8px) and a film name on the Oscars board (12.48px on phones, `0.78em`) now read at 13px (`max(0.8125rem, 0.78em)` on the board).
- **Controls under 44px.** Archive pagination numbers were 42px; the Journal filter pill "All" 42px wide; the portal's action links, `.lunara-btn`, the archive sort link, the navigation list links and the Debrief chips carried a 42px minimum; the reader's contents links and the Reviews archive's retention actions a 40px one. Every one is 44px, in the stylesheet and in the Journal first-paint CSS.
- **The stacked links in Oscars cards.** A winner or spotlight card stacks its category, name and film links 17-22px tall with 4px between them. The inline links carry 4px of vertical padding: at least 24px to tap, and no line moves.
- Seen, not changed: at 320px two words still break ("Skinamarink" in a 91px Home caption, "CINEMATOGRAPHY" in a 124px winner link); no word breaks at 390px and above on the five pages. A director's name in the review hero is a link inside a sentence.
- Tests: `tests/type-floor-and-targets-runtime.php` (new) reads each rule from the theme and refuses any 40-43px minimum in public CSS.

## 2026-11-07 — Theme 3.2.152: images fit their frames

The first speed batch of the "refine, optimize, make it dynamic" programme. Measured on the live 3.2.151 with Playwright at 390, 768, 1100, 1440 and 1920px before any change: the Oscars portal downloaded 3.0 MB of imagery on desktop and 2.5 MB on a phone (15.6 s to load at 1.6 Mbps), a review page 384 KB for one 220px poster, and every poster, portrait and still arrived as one 700-2,000px file whatever its frame.

- **No download for a background no one sees.** Each Oscars winner plate printed its poster again as an inline `background-image` behind the `<img>` that covers it. The stylesheet sets the plate's background to none, but Jetpack Boost defers that stylesheet, so the browser had already started 33 full-size downloads (1.4 MB on /oscars/) before the rule arrived. The plate prints no inline background (`lunara_render_oscars_winner_media_link()`). *(Corrected in 3.2.154: this took the 22 winner plates; the 11 spotlight and title-card plates in `page-oscars.php` kept theirs until 3.2.154.)*
- **Winner photos, board art and the hero poster name their widths.** `lunara_oscars_winner_photo_img()` prints a portrait with six CDN crops of its 2:3 frame (192-780px) and `sizes` for the grid; a curated photo of any shape gets plain downscales so it stays whole; a 16:9 still keeps its 16:9 crop. The board's art (`inc/oscars-portal.php`) is cropped to its 2:3 frame at 96-704px instead of a 768px landscape still for a 96px slot. The eager hero poster lost the `auto, ` WordPress prepends to lazy images: Chromium resolves `auto` on an eager image to 100vw, so the 120px poster fetched its 780px candidate (131 KB; now 12 KB). `lunara_oscars_poster_sizes_for()` carries the widths measured this session (hero 96/120px; grid 96/340/320/256px).
- **A TMDB poster gets the same crops as an upload.** `lunara_lock_review_image_url()` proxies `image.tmdb.org` through the CDN, so the Debrief poster is a 500w or 250w crop instead of the 2000x3000 original (384 KB). The locked candidates gain an eighth-width step (250w for the 2000px profile) for 88-128px columns.
- **The Debrief band blurs a 320px source.** `lunara_image_blur_backdrop_url()` asks the CDN for a 320px-wide still for the backdrop the stylesheet blurs by 20px; the full still (2,841px on the measured review) stays with the hero.
- **Real `sizes` for the Debrief, pairing and Related posters, and the home companions.** The Debrief poster column (88/104/128/220px), the pairing card poster (96/128px) and the Related grid column (112/96px, through `lunara-review-grid-poster--related` and a `poster_class` argument on `lunara_render_review_grid_card()`) replace `42vw`/`32vw` hints that picked 683px files. The home front desk's companion stills gain 16:9 crops at 420-1600px; the lead keeps its single preloaded source.
- **Helpers (inc/setup.php):** `lunara_image_cdn_source()`, `lunara_image_cdn_crop_url()`, `lunara_image_cdn_width_url()`, `lunara_image_cdn_crop_srcset()`, `lunara_image_cdn_width_srcset()`, `lunara_image_sizes_for()`, `lunara_image_blur_backdrop_url()`, `lunara_img_sizes_without_auto()`. A host the CDN cannot resize prints the image as it was given.
- Tests: `tests/image-sizing-runtime.php` (new); the hero-preload, image-delivery and archive-composition tests follow the new widths and candidates.
- Not in the theme: three unused `.ttf` font preloads (69 KB a page) come from a snippet outside the theme (Code Snippets Pro or Blocksy's header code), and the Oscars hub's own dossier posters are the Ledger plugin's.

## 2026-11-07 — Theme 3.2.151: a five-minute lifetime for public pages; the canary's sentinels match the theme again

- **Every public page carries a cache lifetime.** `lunara_public_page_cache_lifetime_header()` (inc/frontend.php, `template_redirect` at priority 1000) sends `Cache-Control: max-age=300, must-revalidate` on anonymous, cacheable 200s that set no Cache-Control of their own; admin, logged-in, previews, feeds, 404s and `DONOTCACHEPAGE` are left alone. Why: the WordPress.com edge keeps a page until its lifetime ends and serves it stale while revalidating; pages Batcache had not stored carried no lifetime, so after a deploy the canonical `/journal/` still served 3.2.146 beside 3.2.149 and a review page served 3.2.148 for a day and a half. Now a deploy is fully live within five minutes of each page's next request. `tests/public-cache-lifetime-runtime.php` pins the decision table.
- **A stale review page still reads.** A page the edge cached before 3.2.147 has no `lunara-pair-card-lead` group; with the current stylesheet its role, question and title would have been auto-placed around the grid. A `:has()` fallback lets the card body stand in for the lead beside the poster with its children in source order. The article layout test strips the lead group from the real fixture and checks the argument still reads beside the poster at 390 and 1440px.
- **The canary's sentinels match the theme.** Both coherency gates wanted a `TiemposText-Bold.woff2` preload; the 3.2.101 font diet dropped that cut and the theme preloads `TiemposText-Semibold.woff2` for the label face. The Journal gate matched only an `h3` title, but the lead card's title is an `h2`; any heading level with the title class counts now. The Oscars sentinel passes on the live site; the Journal sentinel passes once a deploy's edge window has closed.
- `docs/GO-LIVE-RUNBOOK.md` §3 explains the three reads, the edge's stale-while-revalidate window and when Clear cache is the deploy's last step.

## 2026-11-05 — Theme 3.2.150: polish from the review panel

A three-lens review (cascade, design, test coverage) with adversarial verification ran on 3.2.147/3.2.148: 26 agents, 23 findings, 18 confirmed. Six were already fixed in 3.2.148 and 3.2.149 (the 12px role label, the 901px three-up, the phone chips, the kicker size and wrap, the band-one test). This release takes the rest that is worth its code.

- **One rule above the card row, not three.** With the thread drawn across the three cards, the head's hairline, the thread and the cards' accents stacked within 24px. The head loses its hairline when the thread is present; the thread is the rule.
- **The Oscar Ledger pill starts flush.** The shared `.lunara-oscar-ledger-pill` 10px/8px left margin indented a wrapped ledger line; it is 0 in the cards, and the ledger link is a 44px tap target like the IMDb chip.
- **No half-pixel gaps between breakpoints.** The band's `max-width` bounds end at .98px (420.98, 640.98, 900.98, 1100.98) so a zoomed, fractional viewport such as 900.5px never falls between a `max-width: 900px` and a `min-width: 901px` rule onto the base one-column card.
- Tests: the Debrief frame is centred at every width and 1060px wide at 1440px; in the three-up the links sit at the bottom of every card.
- Not changed, recorded: the Site Studio Debrief poster-width control (220–360px) is capped at 220px by the band, so it no longer changes the page; on phones the panel beside the poster leaves the column under the poster empty; the hidden title and year under the poster are still printed; the thread's horizontal mode has no route-CSS test (the layout test runs without JavaScript); the Home and showcase card builders do not emit the lead group the public renderer does; notes read at 15px and the Method question at 13px by choice.

## 2026-11-05 — Theme 3.2.149: the three-up grid waits for room; the phone panel keeps its chips

Three findings from the review panel on 3.2.147/3.2.148, each confirmed on the live site.

- **Three across from 1101px, not 901px.** At 901px a pairing card was 234px wide and the lead beside its 128px poster 90px; at 1024px (iPad landscape) 266px and 122px, with "Counter Program" on two lines and titles on three. The row card (poster beside the whole argument) now serves 641px to 1100px, and the backdrop drift starts at 1101px with the grid.
- **The phone panel keeps its chips.** Beside a 104px poster at 360px the signature panel is 170px wide, but the where-to-watch chips kept their 170px minimum columns and ran past the panel into the section's hidden overflow ("Columbia Pictures]" and "Theatrical [Sony Pictures" were cut). Phones now get one chip per line at the panel's width, and under 421px the poster column is 88px.
- **"Reviewed Film" is a label.** The kicker over the poster took the reading column's 1.3rem paragraph size (20.8px bold on desktop, 11.5px on phones). It is now the 13px uppercase label the Signature kicker uses, at every width.
- Tests: the pairing loop adds 1024px and asserts band one at every width (two columns, the poster column per mode, the copy hidden, a 13px kicker, nothing wider than the panel, chips inside it).

## 2026-11-05 — Theme 3.2.148: the Debrief on a band of the film's own imagery; Related shows whole titles

Dalton, on the live 3.2.147 review page: "this is too truncated and the debrief isnt dynamic enough" (the circled part was More Lunara Film Criticism).

- **The Debrief band.** The section carries the review's hero still (or its poster when there is no still) as `--lunara-debrief-backdrop` and the class `has-backdrop`: blurred, darkened and faded under the module, drifting slowly on desktop where motion is allowed, flat on phones. The reviewed poster grows to 220px and stands on the band with a shadow. The signature data loses its cells and reads as a dossier row: a gold rule at the left of each item, the heading larger, the stars at 1.5rem.
- **The pairing cards stand on the band.** No box, no fill: the 2px accent, the role label in the same colour, a 128px poster (96px on phones) with a shadow that brightens as the gold thread reaches it and lifts on hover; 28px between cards. Both effects are off under reduced motion. A missing-poster plate gets a hairline and a faint surface so it reads on the band. The role label returns to 13px (the house floor; 3.2.147 had set it to 12px and lowered the test's threshold, which the review panel caught).
- **Related shows whole titles.** The grid used to fit as many 188px columns as the width allowed; at 1440px that left 116px for a title, so "Primetime" broke in half and every title was clamped at two lines with an ellipsis. Now: three across from 901px (two when there are two or four cards, by a new `data-count` on the grid), two to 641px, one on phones; a 112px poster beside the copy; the title whole with no clamp and no word broken; the excerpt three lines exactly (the shared 4.74em minimum height used to show a fourth, clipped line; the copy is a block so the clamp box survives).
- Tests: the article layout browser test pins the cards' new rhythm (28px/20px apart, unboxed, 128px posters, 13px role) and adds a Related check at 320, 640, 641, 768 and 1440px for four and six cards: the column count per width and count, every title whole with no word split across lines, the poster beside the copy. `DESIGN.md` records the band, the unboxed card and the Related rule.

## 2026-11-05 — Theme 3.2.147: the Debrief is one composed module

Dalton, after 3.2.146: "I really don't think that did anything whatsoever. How can you make that look dynamic and tightened?" 3.2.146 only trimmed spacing; the section was still a vertical stack of five full-width rows, so it read the same. 3.2.147 changes the composition.

- **Band one: the reviewed film beside its signature data, at every width.** The poster (200px on desktop, 128px to 900px, 104px on phones) sits beside the Debrief heading, score, year and where-to-watch. The title and year under the poster are gone (the hero carries the title, the panel the year); the phone and tablet no longer stack a 220px poster above the panel.
- **Band two: Pair It With as three compact argument cards.** From 901px the three pairings sit side by side across the Debrief's 1060px frame; the thread draws horizontally through them. Each card: a 104px poster beside the role, its Method question and the title (a new `lunara-pair-card-lead` group in the public renderer), the complete note under both at the card's width, the links pinned to the bottom; a 1px hairline, a faint surface and a 2px top accent in the pairing's thread colour (Theme Echo gold, Counter Program terracotta, Career Context blue), which the role label shares. Between 641px and 900px, one column with a 120px poster beside the whole argument. On phones, the 96px poster beside the lead with the note under it. The head is one line on desktop: title, subtitle and the Method link; it wraps on phones.
- Result on the live Social Reckoning review: Debrief section 2,280px (before 3.2.146) to 856px at 1440px; 3,945px to 1,765px at 390px; 768px: 1,183px.
- Markup: `inc/debrief-public.php` wraps the role, question and title in `div.lunara-pair-card-lead` (the shared components stylesheet gives it the body's 9px rhythm wherever it renders). `DESIGN.md` updates the pairing rules (compact cards, 1060px frame, the accent) and the Debrief frame rule.
- The selectors keep the `html body … article.lunara-review-single` prefix, so the Customizer Additional CSS block of 2026-09-21 (860px frame, 170px posters, 20px gap) stays beaten; delete it.
- Tests: `tests/article-layout-browser-runtime.js` pins the new geometry at 320, 640, 641, 768 and 1440px: the cards fill the frame; three equal-height cards 16px apart from 901px, one column 14px apart below; the poster width per mode (104/120/96px) beside the lead; the note under the poster at full width, or beside it between 641px and 900px; 15px notes, no clamp, every link present.

## 2026-11-05 — Theme 3.2.146: the Debrief and Pair It With sit closer together

Dalton, on a review page: "This all needs to be tighter. It's way too spread out and doesn't look good." Measured on a live review at 1440px: the Debrief section was 2,280px tall. Each Pair It With row was 384px against a 255px poster, because the reading column's `article p` rule (20.8px at 1.9 line-height) and `article h3` rule (40px top margin) reached into the cards. Between the body and the Debrief, three spaces added up: the article grid gap (58px), the body's bottom margin (64px) and the section's top margin (64px), plus 24px of section padding.

- One space between sections: the article grid's row gap now reads the Site Studio section-gap variable (`--lunara-review-single-section-gap`, 64px on the live site); the body, Debrief and Related margins that used to add to it are 0, and the signature-forward padding is gone.
- Debrief: wrap padding 30px to 20px, poster column capped at 240px, panel gaps trimmed.
- Pair It With: section padding 24px to 0, head 163px to 112px (the `article h2` margin no longer applies), rows 14px apart (was 20px), copy inset 14px/22px (was 20px/28px), notes 16px at 1.55 line-height, title margin 4px. A desktop row is now exactly its 255px poster. Phones: a 96px poster beside the role, question and title, with the note and links under both at the full column width (was a full-width poster above the whole argument; each row was 857px).
- Result at 1440px: Debrief section 2,280px to 1,552px; rows 384px to 255px. At 390px: 3,945px to 2,091px.
- The selectors carry an `html body … article.lunara-review-single` prefix so they win over the Customizer Additional CSS block dated 2026-09-21, which still sets the old 20px gap and 20px/28px inset; that block can be deleted.
- Tests: `tests/article-layout-browser-runtime.js` pins the new rhythm (14px gap, 14px/22px inset, 16px notes, phone poster beside the title with the full-width note).

## 2026-11-05 — Theme 3.2.145: `style.css` loses 343 rules that no page can use

A read-only map of `style.css` on the live site found 343 rules, and 81 more selectors inside kept rules, that style classes appearing nowhere. No public page prints them (626 pages crawled; 10 also checked signed in), no page script adds them (55 scripts), and no theme or plugin code names them. Most belonged to old homepage designs (the Living Pulse hero, the Database and Oscar spotlights, Deep Cut stats, the old hero grid and Journal cards), plus print rules for those classes.

- Removed: the 343 rules, the 81 dead selectors, the `lunara-panel-backdrop-in` keyframes that nothing references, and 29 comments that only described removed rules. `style.css` 485,921 to 434,277 bytes; minified 351,254 to 311,971 bytes (-11%); brotli 39,839 to 35,993 bytes.
- Kept on purpose: classes that WordPress, Jetpack, Blocksy or a future post can produce (captions, alignments, sharing, utilities); rules a script can trigger; and 776 rules (112 KB) for markup that theme code can still print but no page prints today, mostly the `functions.php` duplicates and `single.php`. Those go out with that code, not before it.
- Proof: on 48 pages (every template), phone and desktop, at five widths, scrolled, with the menu and live search open, none of the removed selectors matches an element. The computed styles of 168,275 element snapshots are identical, except animated values that differ in the same way when the original file is compared with itself. A control that removes one used rule shows the difference at once.
- Speed: no measurable change, so this is cleanup. On a 4x-slowed phone, `style.css` parses in about 15–20 ms with either file; style recalculation (350–600 ms per page load) and layout do not move outside noise. Every page type uses only 3–15% of `style.css`.
- Tests: no behavior changed, so no test changed. 79 PHP tests pass locally; CI runs the browser tests.

## 2026-10-31 — Theme 3.2.144: a visitor never waits for the Debrief index

Cold requests to the live Debrief page took 7.3 s (13:50 UTC) and 8.7 s (14:47 UTC) against 1.2–1.6 s otherwise. The page's pairing index (`lunara_debrief_method_index()`) is cached for 12 hours, drops whenever a review's pairings, a review's status or a linked film changes, and can be evicted from the object cache. The first request after that rebuilt it inline: one pass over every published review and its three pairings.

- Every build now also keeps the index as a snapshot (`lunara_debrief_index_snapshot`, not autoloaded, with its build time).
- While the cache is missing, a visitor gets the snapshot, and one background rebuild is scheduled a minute out (`lunara_debrief_method_rebuild_index`); the event rebuilds the cache and the snapshot. A review or film change also schedules it.
- Someone who can edit posts gets a fresh build at once, so a change shows to the person who made it. A snapshot older than a day, or of an older index version, is rebuilt at once for anyone, so the page is never more than a day behind even if background events stop.
- Test: `tests/debrief-index-cache-runtime.php` (new, 12 checks; four deliberate breakages each fail it). `debrief-method-runtime.php` (96 checks) and `site-studio-debrief-method-runtime.php` (364) pass unchanged.

## 2026-10-31 — Theme 3.2.143: the scan guard takes effect; attachment lookups skip the slow scan; archive sort links keep every filter

The 3.2.142 timer on the live Home (signed in, three runs) found two things.

**The scan guard never took effect.** Every Home section still rendered three times: `Gutenkit\Config\Modules::block_assets` took 765 ms and `Gutenkit\Libs\AssetGenerator::enqueue_scripts` 380 ms. Core's own `_wp_add_block_level_preset_styles()` runs on `pre_render_block` at priority 10 and returns `null` on every path, whatever it is given, so the guard's empty string at priority 5 never reached `render_block()`. The guard now runs at `PHP_INT_MAX - 1`, after every normal filter. The 3.2.142 test passed because its hook stub had no core filter; `block-scan-guard-runtime.php` now carries a stand-in for core's filter and fails with the guard at 5. **Correction to the 3.2.142 entry:** that release removed no render passes; this one does.

**Attachment lookups cost 1.43 s per Home render.** `attachment_url_to_postid()` ran 62 times per Home render (three passes of about 20), about 23 ms each, and found an attachment 5 times. Most calls asked about TMDB images. By caller: the Running Order posters (`lunara_get_review_card_image_data`) 817 ms for 36 calls; the hero carousel artwork 418 ms for 18; the hero image check 119 ms for 5; the front-desk stills 68 ms for 3.

- `inc/attachment-lookups.php` (new): `lunara_attachment_id_for_url()` gives core's answer without its scan where the answer is known. A URL outside this site's uploads is 0 at once: every attachment here is a WordPress upload or sideload (Lunara Core, Dispatch, Journal Foundation and the Oscars Ledger all use `media_sideload_image()` or `media_handle_sideload()`), whose file path is relative to the uploads folder, so core's scan finds nothing for such a URL. A URL in the uploads gets core's answer, kept in the object cache under a key that carries the posts' last-changed time, so an upload, an edit or a deletion makes the next lookup ask core again. The six public call sites use it (review card images, hero carousel artwork, hero delivery, front-desk stills, the Debrief showcase stills, and the backdrop helper in `inc/frontend.php`); each falls back to core's function when the module is absent.

**The Reviews and Journal sort links kept only the first query parameter.** `get_pagenum_link()` escapes its URL by default (`&` becomes `&#038;`), and `add_query_arg()` splits a URL at its first `#`, so on a page with two query parameters every sort link moved the second one into a fragment. `inc/archive-urls.php` (new): `lunara_archive_sort_base_url()` builds the base unescaped from `get_pagenum_link( 1, false )`; each link escapes it when it prints, as before. It serves both Reviews sort lists, the Reviews year filter and the Journal sort list.

- Tests: `attachment-lookups-runtime.php` (new, 17 checks; three deliberate breakages each fail it), `archive-sort-base-url-runtime.php` (new, 7 checks, with core's fragment rule; it reproduces the live defect with the escaped URL), and `block-scan-guard-runtime.php` with core's filter.

## 2026-10-31 — Theme 3.2.142: Home stops rendering itself three times

The 3.2.141 timer on the live Home (signed in, three runs, 2909 ms median): `wp_head` took 1055 ms. GutenKit renders the whole post content twice in the head on a classic theme, only to find its own blocks' CSS and modules, and throws the HTML away: `Gutenkit\Config\Modules::block_assets` on `enqueue_block_assets` (inside core's `wp_common_block_scripts_and_styles`, 637 ms, 50 queries) and `Gutenkit\Libs\AssetGenerator::enqueue_scripts` on `wp_enqueue_scripts` (258 ms, 30 queries). The block timings show every Home section rendered three times per request, and the hero block that Home leaves out of its own render rendered in the first scan (210 ms).

- `inc/block-scan-guard.php` (new): while `enqueue_block_assets` or `wp_enqueue_scripts` runs on a public page, a Home section block (`lunara_home_section_block_map()`) without inner blocks answers `pre_render_block` with an empty string instead of rendering. These blocks are server-rendered, hold no inner blocks and enqueue nothing while they render (each section's stylesheet prints in `wp_head` by template), so a scan learns nothing from them. Every other block still renders for the scan: GutenKit's own blocks, so it finds their CSS, and other Lunara blocks such as Pairing Showcase, which enqueues its stylesheet while it renders. Admin screens and Ajax are untouched. The page's own render, in the template body, does not change.
- The timer measures `enqueue_block_assets` callbacks too; times each `attachment_url_to_postid()` lookup that runs its query; and, for a timed request only, defines `SAVEQUERIES` (when wp-config.php has not) so the report lists the queries after the theme loaded, the slowest first, and their time by the code that ran them.
- Tests: `tests/block-scan-guard-runtime.php` (new, 43 checks) runs the head as core does (wp_head → wp_enqueue_scripts → enqueue_block_assets) with a GutenKit stand-in that renders the page in both hooks, then the body. It fails if a Home section renders for a scan, or if a GutenKit block, a non-Home Lunara block, a Home block with inner blocks, an admin screen or an Ajax request loses its scan render. `render-timing-runtime.php` covers the new report parts (63 checks).

## 2026-10-31 — Theme 3.2.141: a render timer for admins, for the speed pass

Measured on the live site on 2026-10-31 before this release, three cold requests each (fresh cache-busters, so the edge and Batcache miss): Home 2.4–2.9 s to first byte; Reviews, Journal, Oscars, Debrief, About, a review, a Journal story and a ceremony category 1.0–1.7 s; `/robots.txt` 1.0 s and `/wp-json/` 1.1–1.3 s. Cached pages answer in 0.1–0.2 s, but the cache keeps a page for about 5 minutes, so at this site's traffic many visits are cold. So every uncached request pays about 1 s before any page work, and Home pays about 1.5 s more. The host's own `server-timing` header agreed (2507 ms at the origin for one cold Home). 31 plugins are active.

To fix that, the speed pass has to see where the time goes on the live site, with the live plugins and data. This release adds the instrument and nothing else:

- `inc/render-timing.php` (new), loaded first by `functions-loader.php`. A request with `?lunara-timing` records when each phase starts (theme load, after_setup_theme, init, wp_loaded, template_redirect, wp_head, wp_footer) with the query count; each callback on fourteen page hooks with the plugin, theme or core folder that owns it, its time with and without the measured callbacks inside it, and its queries; each top-level block render; and named spans. `front-page.php` names its spans: header, front door, sections (block mode), each registry section, footer. At shutdown, a user who can manage options gets one HTML comment, `<!-- lunara-timing {base64 JSON} -->`. A visitor gets nothing; REST, feeds, Ajax and admin screens never get it; a request without the parameter only defines the functions. A callback that takes an argument by reference is left unwrapped, so a timed request behaves as an untimed one.
- Read it in a logged-in tab: `JSON.parse(atob((await (await fetch('/?lunara-timing=1')).text()).match(/<!-- lunara-timing ([A-Za-z0-9+\/=]+) -->/)[1]))`.
- Test: `tests/render-timing-runtime.php` (52 checks) runs the module against a hook stub that iterates as core's `WP_Hook` does, with real plugin, theme and core files in a temporary tree. It fails if the module hooks anything without the parameter, wraps a by-reference callback, counts nested time twice, lists inner blocks, or prints for a visitor.

## 2026-10-26 — Theme 3.2.140: the three Debrief faces line up

The live check of 3.2.139 at 390px: with the wider phone columns, "THEME ECHO" fits on one line while "COUNTER PROGRAM" and "CAREER CONTEXT" wrap to two, so the Theme Echo poster started higher than the other two. The browser contract compared the pairing items' tops, not their faces', so it did not see it.

- The three pairings share one set of rows (role, face, caption) through CSS subgrid (`grid-row: span 3; grid-template-rows: subgrid`), so the faces and captions start on one line at every width and in both faces; a one-line role name sits at the foot of its row, on its poster.
- Test: the Debrief browser contract asserts that the three faces start within 1px of each other wherever they stand in one row. It fails on 3.2.139 at 390px.

## 2026-10-26 — Theme 3.2.139: a long pairing title stays whole on phones

The live check of 3.2.138 found "Skinamarink, 2022." breaking as "Skinamarin / k, 2022." in the Debrief showcase on phones. The three pairing posters were 77 to 101px wide from 320 to 390px, and the word needs about 108px at 17px (about 102px at 16px), so it broke at 16px before 3.2.138 too. Hyphenation is no fix: Chromium on Linux does not hyphenate it, so a test could not hold it.

- Up to 480px, in poster mode, the pairing row spans the screen less its 16px gutters (`calc(100vw - 32px)`, centered), the gap tightens from 12px to 8px, and the pairing film and year read at 16px. The columns become 104px at 360px, 109px at 375px and 114px at 390px, so the title stays whole from 360px up. At 320px (91px) it still breaks, as the last resort.
- Test: the Debrief browser contract renders one pairing as "Skinamarink, 2022." and asserts that no pairing title breaks mid-word at 360px and up, and that pairing captions read at 16px or more; it gains a 360px width. It fails without the new rule.

## 2026-10-26 — Theme 3.2.138: your pick leads the Debrief showcase, the review text reads, the Journal moves up

Dalton, 2026-10-26, on my three proposals: "Agreed on all fronts please go forward."

- **The Debrief showcase features the Featured Review.** `lunara_home_stills_that_rhyme_review_source()` now defaults to `editor`: Home tries the Lunara Film Debrief editor's Featured Review first (Backrooms today, with Skinamarink, Cube and The Backrooms), then the lead story, then the newest reviews; the first with all three pairings renders. `lead` through the filter puts the lead story first; an unknown value keeps the pick first.
- **Review text legibility.** Contrast was never the problem (7:1 or better); size and width were. The Running Order film reads at 18px (17px on phones, from 16/15px), the take at 16px (from 14/13px) and the stars at 15px (from 13px), and phones show two posters across (from three, 102px columns), so that text has room. The Debrief showcase film and year read at 17px (from 16px), and the takes and Method questions at 16px (from 15px). Every take and Method question on Home, Now Showing's included, reads in one near-white take colour, `--lunara-home-take` (rgba(250,251,252,.84), about 13:1 on the ground), not muted grey; the Now Showing second and third takes read at 17px (from 15px). DESIGN.md gains the rule: review text on Home is reading copy.
- **The Journal moves up to second.** The Editorial default preset (the live Home's) now runs: the Debrief showcase, the Journal, the Ledger band, The Running Order, then the Oscar lanes, on phones too. In this order the live sections still alternate cleanly: panel, ground, band, ground, panel.
- **Block mode prints the saved order.** The live Home renders from the section blocks stored in the Home page, and the header's inline order rules already showed them in the saved order. `lunara_home_sort_block_sections()` (new, `inc/home-blocks.php`) now prints them in that order too, so the reading order, the visible order and the panels agree even before the stored blocks are recomposed; a block that is not a section prints first, where the order rules place it. `lunara_home_composition_revision()` moves to 3, so the stored blocks are rewritten in the new order once, on the next editor visit to wp-admin.
- **Tests.** `home-program-order-runtime.php` (new) reads the real Editorial default preset: the Journal second, phones in the same order, and the live sections alternating. `home-opener-runtime.php` checks that block mode prints the saved order, not the stored block order. `home-block-composition-runtime.php` covers the ordering helper. `home-stills-that-rhyme-runtime.php` covers the new default, the `lead` filter, and a pick without all three pairings handing the showcase to the lead story. The Running Order browser contract asserts two columns on phones, the 17/16/15px floors and 10:1 for the take; the Debrief browser contract asserts 17px captions and 16px near-white takes and questions. Each new floor fails on the 3.2.137 values.

## 2026-10-26 — Theme 3.2.137: the alternating panels reach the live Home

3.2.136 deployed cleanly, but the live Home showed no panels. The live Home renders from the section blocks saved in the Home page (the block composition, `inc/home-blocks.php`), and 3.2.136 marked only the Customizer registry's sections. **Correction to the 3.2.136 entry:** its "Scope" line said the block composition was not in use; it is the live Home's composition. My check had looked for a block wrapper class that these blocks never print. The page's own content (`/wp-json/wp/v2/pages/4055`) renders the six section blocks.

- `lunara_home_block_composition_sections()` (new, `inc/home-blocks.php`) renders the Home page's top-level blocks one at a time, in page order, each with `render_block()` exactly as `do_blocks()` renders it, and names each Lunara section block by its registry slug (anything else carries ''). The excluded hero block stays out, as before.
- `front-page.php` uses it in block mode: the joined blocks still feed the semantic H1 check, and the blocks print through `lunara_home_mark_panels()`, so both compositions get the same plan. A block that is not a Home section (an editor's paragraph) renders on the ground and takes no part; the section after it keeps its hairline. `lunara_render_home_block_composition()` stays for its other callers.
- Tests: `home-block-composition-runtime.php` checks the per-block renderer (the excluded hero, slugs only for Lunara section blocks, each block rendered on its own in page order, an empty page). `home-opener-runtime.php` now drives block mode through the real marking with blocks, whitespace and an editor paragraph: panel, ground, band, and the Journal after the paragraph on its own hairline; the filter turns it off. That contract fails on 3.2.136's block path.

## 2026-10-26 — Theme 3.2.136: Home alternates its ground with the Ledger band's navy

Dalton marked the Oscar Ledger band on Home ("I really prefer the colorization that this section ... renders out as") and chose alternating panels from the three options: "I like this background that's the background I like Oh alternating panels" (2026-10-26).

- **The plan** (`inc/home-panels.php`, new). `front-page.php` renders each section first, then hands the sections that render, in the saved order, to `lunara_home_mark_panels()`. The first section after the opener sits on a panel, and panels then alternate with the ground. The Oscar Ledger band paints its own surface, so it is always a panel; two panels never touch, so the section before the band stays on the ground. The hero slot and output without a Home section root take no part. The classes: `is-home-panel`; `is-home-panel-last` (that panel is the last section); `is-after-home-panel` (a ground section that follows a panel). The live order reads: the Debrief showcase on a panel, the Running Order on the ground, the band, the Journal on the ground, Oscar Picks on a panel.
- **The panel** (`assets/css/lunara-home-modules.css`). The band's surface navy (`--lunara-bg-secondary`, #0f1d2e), painted by a border image out to both viewport edges: the section's box, frame and gutters do not change, and the page gains no overflow. The program's gold rule (`--lunara-home-rule`) runs along the top and bottom edges, and the padding inside is the band's, `clamp(40px, 5vw, 64px)`, top and bottom. A ground section after a panel opens on the panel's rule, with no hairline of its own and no padding above; the flex gap is its breathing room. Inside a panel, the Debrief showcase plates and the Running Order frames, painted the surface colour, take the ground colour. The last panel runs down to the footer's rule (the container's bottom padding and the footer's top margin go, through `:has()`) and drops its own bottom rule; the band does the same when it is last. Print drops the panels.
- **Off switch:** `lunara_home_panels_enabled` (default true) returns every section to its 3.2.135 rendering.
- **Scope:** the registry composition, which the live Home and Site Studio use. The block composition (Home section blocks, not in use) renders as before. The panels follow the rendered order, which DESIGN.md says phones share; the "Oscars forward" preset still gives phones a different order (session log, Found).
- **Tests.** `home-panels-runtime.php` (new) checks the plan as rules over every order of the seven section slots and of three subsets (5,190 orders), then the marking on realistic markup: a stylesheet link, a comment and a nested section stay untouched, look-alike class names are refused, empty sections drop out, the hero stays unmarked, and the filter turns it all off. `home-opener-runtime.php` loads the module and checks that `front-page.php` marks the sections in render order, prints no panel class with the filter off, and leaves block mode alone. `home-panels-browser-runtime.js` (new) renders real section fixtures under the real cascade, the live tokens and header.php's critical shell, in three orders at six widths (320 to 1920px), and reads pixels: each panel's navy at both viewport edges, the ground under the other sections (#07111d on phones up to 520px, as `lunara-shell.css` paints it), exactly one rule across every seam and the footer seam, no plate in the colour of the surface under it, no overflow, square corners. Five deliberate breakages (no outset, a hairline after a panel, a vanishing plate, a gap above the footer, a missing bottom rule) each fail it.

## 2026-10-26 — Theme 3.2.135: Site Studio loads again after the Lunara Film menu rename

3.2.134 renamed the top-level admin menu from "Lunara" to "Lunara Film". WordPress builds a submenu's screen ID from its parent menu's title, so Site Studio's screen became `lunara-film_page_lunara-site-studio`, while `lunara_enqueue_site_studio_assets()` still compared the hook with the hard-coded `lunara_page_lunara-site-studio`. The editor scripts stopped loading and every Site Studio surface stayed on "Loading editor…" from the 3.2.134 deploy (2026-10-24 03:03 UTC) until this release. Found on 2026-10-26 when opening Site Studio for Dalton's saved-copy edits.

- `lunara_register_site_studio_page()` keeps the screen ID `add_submenu_page()` returns (`$GLOBALS['lunara_site_studio_hook']`); `lunara_site_studio_is_screen()` matches it, and any parent title ending in `_page_lunara-site-studio`, so a later rename cannot break it again. The asset gate uses it.
- The only other Lunara admin screen check outside WordPress's fixed parents (`oscar_fact_page_…`) takes its prefix from a post type slug, which the brand sweep did not change; the six plugins have no such checks.
- Tests: `site-studio-runtime.php`'s `add_submenu_page()` double now returns the real post-rename ID; new assertions cover the renamed ID, a future rename, the old ID, and other screens that must not load the editor. The new assertion fails on 3.2.134's gate.

## 2026-10-24 — Theme 3.2.134: always Lunara Film

Dalton, 2026-10-23: "I also wanna make sure that it's never just LUNARA. It's always LUNARA FILM. ... I've gotten way too much feedback about confusion in regards to the name so this is two-fold: it solves that and it stylistically brands us as FILM again."

- **The sweep.** Every visible "Lunara" standing alone now reads "Lunara Film", and "LUNARA" reads "LUNARA FILM": 274 strings in 53 files (15 at the theme root, 31 in `inc/`, 7 in `assets/js`), changed inside string literals and template text only. Comments and identifiers are untouched.
  - **Public pages, 57.** Reviews, Journal and Oscars titles and kickers ("Lunara Film Reviews", "Lunara Film Journal", "The Lunara Film Oscar Ledger"), the Review card and single-Review labels and related heads ("Lunara Film Review", "More Lunara Film Criticism", "More Lunara Film Dispatches"), the Debrief signature heading ("Lunara Film Debrief"), the Debrief page's thesis and Ledger line, "Read Lunara Film Review", search and 404 recovery ("Explore Lunara Film", "Elsewhere in Lunara Film", "Closest Lunara Film route"), the newsletter heading and line, the affiliate disclosure ("Lunara Film may earn a commission"), "Go to Lunara Film", the Home aria-labels (section doors, Oscar forecast, Journal stories), the Oscar picks and facts carousels, the cinematic hero's fallback kicker and the Ledger pulse notes.
  - **Admin and editor UI, 168.** The Control Desk (49, plus 3 in its automation panel; the admin menu reads "Lunara Film" and the page "Lunara Film Control Desk"), Site Studio ("Lunara Film · Your site", "Lunara Film Site Studio", its labels and permission message), the Customizer (18: panel titles, defaults and descriptions), the block and pattern categories, block titles and descriptions in PHP and JS, the block patterns and the "Lunara Film Studio" editor sidebar, the meta boxes (Lunara Film Debrief, Review Controls, Editorial Controls, Image Toolkit, Trailer), the publish-guard notices, Block Migration, the carousel admin, the pairing review status in the editor ("Checking Lunara Film reviews…"), the page template names (Lunara Film About, Lunara Film Hub, Lunara Film Debrief Method) and the `theme.json` palette name (Lunara Film Gold).
  - **Developer console messages, 4.**
  - **Dead fallback copies in `functions.php`, 45.** `inc/` defines the live function for each; they changed too, so the file reads one way and the guard needs no exception for it. The live `functions.php` renderers (Home forecast and facts, the Journal lane, the cinematic hero, the hub patterns) are counted above.
- **Wording beyond inserting "Film":** "Go To Lunara" became "Go to Lunara Film" (Dalton's casing). The Control Desk block diagnostic "Registered Lunara-family block" / "No Lunara-family blocks registered." became "Registered Lunara Film block" / "No Lunara Film blocks registered."
- **The guard** (`tests/brand-name-runtime.php`, run with the PHP suite): it reads every PHP string literal and all inline template text (attribute values and inline `<script>` strings included; comments and HTML comments skipped, block delimiters read), the Template Name header, every JavaScript string and template literal in `assets/js` (not minified or bundled; comments and regular expression literals skipped), CSS strings and the `style.css` header, and `theme.json`. A bare `Lunara`/`LUNARA` not followed by `Film`/`FILM` prints `file:line` and exits 1. Whitespace, a hyphen, `&nbsp;`, a regex `\s+` or markup between the two words counts, so the header wordmark `Lunara</span><span…>Film` passes. An allowlist entry that matches nothing fails too, so the list cannot rot. The allowlist (6 entries, each code rather than copy):
  1. The font-family names "Lunara Journal Tiempos Text", "Lunara Oscars Tiempos Text" and "Lunara Review Tiempos Text" (`assets/css`, on `font-family` lines): they must match their `@font-face` declarations and are never rendered.
  2. The Site Studio Search preview's sample query `q => 'Lunara'` (`inc/site-studio*.php`, `assets/js/lunara-site-studio.js`): a preview-protocol value that PHP and JS validate against each other.
  3. "The Lunara Journal" (`archive-journal.php`, `inc/journal-archive-studio.php`): a stored pre-Studio kicker, matched at the read boundary so it is never printed.
  4. "News, Reactions, and the Lunara Journal" (`functions.php`): a stored legacy Home heading, matched so it is replaced before it prints.
  5. The `LUNARA\s+DEBRIEF` pattern (`inc/review-rendering.php`, `functions.php`): it finds the legacy marker in stored review content.
  6. "Lunara Festival QR" and "Lunara Legacy News" (`inc/setup.php`): X-Redirect-By response header values naming the redirecting code.
- **Kept** as code, not copy: every identifier (functions, classes, `lunara/` block names, options, theme mods, CSS classes, data attributes, routes, slugs, URLs), the `lunara-film` text domain and all comments, including the HTML comment `<!-- LUNARA STUDIO: ... -->`. `readme.txt` (the 2.1.0 patch notes, never shown on the site) and the historical docs are unchanged.
- **Saved settings and stored content are not rewritten.** A read-only probe of the live site (3.2.133) found these stored values, which keep reading "Lunara" after this deploy until they are edited: the Home Journal carousel heading "Fresh movement from the Lunara Journal" (Site Studio, Home carousels); the Home Oscar Picks kicker "Lunara Sweep Watch"; the Debrief page's title "Lunara Debrief" (its h1, `<title>`, `og:title` and `twitter:title`); and two lines of the About page ("The second is the Lunara Oscar Ledger", "Everything on Lunara comes out of that"), which also feed its meta description. The Oscars portal kicker, the Journal archive title and Review Desk card, the Debrief thesis and Ledger line, and the single-Review "Lunara Review" label and "More Lunara Criticism" head read the old defaults today; each changes on deploy unless a saved value holds the old words. The Oscars Ledger plugin prints its own "The Lunara Oscar Ledger", "related Lunara writing" and "On Lunara"; that is the plugin sweep.
- **Tests:** updated the seven tests that asserted the old default copy (`journal-archive-studio-runtime.php`, `journal-public-semantics-runtime.php`, `oscars-portal-studio-runtime.php`, `pairing-review-links-runtime.php`, `reviews-archive-studio-runtime.php`, `site-studio-debrief-method-runtime.php`, `site-studio-method-browser-runtime.js`); stored legacy inputs in those tests still round-trip verbatim. New `brand-name-runtime.php`.

## 2026-10-24 — Theme 3.2.133: The Lunara Film Debrief — Dalton edits the Home showcase

Dalton asked whether he can edit the Home Debrief showcase. He could not: its kicker ("Stills that Rhyme") and headline were written into the theme, and it featured the lead story first, while his editor in Site Studio (then "Lunara Method") drove only the Pairing Desk on the Reviews page. So Home featured The Social Reckoning and the Reviews page Backrooms, from one editor.

- **Home reads the editor** (inc/home-stills-that-rhyme.php): `lunara_home_stills_that_rhyme_copy()` reads the kicker, headline and supporting copy the editor saves (`lunara_home_pairing_desk_kicker`, `_title`, `_copy`); a blank field falls back to `lunara_home_pairing_desk_copy_defaults()`. The supporting line renders between the headline and the source line (`.lunara-home-stills-copy`). The section's accessible name follows the kicker. The Studio preview applies unsaved edits as theme mods and renders the real Home, so the preview shows the showcase as Dalton types.
- **Dalton's name and line** (inc/helpers.php, functions.php fallbacks): the defaults are now "The Lunara Film Debrief", "Every review ends with three more films." and "Theme Echo, Counter Program, and Career Context close every Lunara Film review — the next three movies after the credits, each selected individually by me." (his words, 2026-10-23; one comma added after "credits"). The same defaults head the Reviews page Pairing Desk.
- **The editor is renamed** "Lunara Film Debrief" everywhere it is named (Site Studio registry and navigation, Control Desk, block editor links, messages), per Dalton's rule that the name is always Lunara Film, never Lunara alone.
- **Which review leads**: `lunara_home_stills_that_rhyme_review_source()` — `lead` (default, Home's behavior until now: the lead story, then the editor's Featured Review, then the newest) or `editor` (the editor's Featured Review first, so Home and the Reviews page match). Dalton has not chosen yet; an unknown value keeps `lead`. The editor's help text now says what Home does with its pick.
- Tests: `home-stills-that-rhyme-runtime.php` (the Debrief defaults with the editor blank, the saved words, blank fields falling back, the line between headline and source, both review orders and the unknown-value fallback).

## 2026-10-24 — Theme 3.2.132: the brand returns on scroll, the rules turn gold, the lane heads take the program's voice

- **Cover brand on scroll** (inc/header-command.php, assets/js/lunara-header.js): on the Home cover the header brand renders again, marked `is-cover-brand`, hidden while the masthead's wordmark is on screen. An IntersectionObserver on `.lunara-home-masthead-logo-frame` sets `is-brand-revealed` once the wordmark has scrolled under the bar, and clears it on the way back; the returned logo is 44px tall. Desktop only (on phones the header scrolls away). No-JS and browsers without IntersectionObserver keep it hidden. Its logo is fetched at low priority so it never competes with the lead still. Reduced motion: no fade.
- **Gold rules** (assets/css/lunara-home-modules.css, lunara-home-running-order.css, lunara-home-ledger-band.css): the Customizer's runtime CSS sets `:root{--lunara-border:rgba(255,255,255,0.24)}` site-wide, and the Home seams read that token, so on the live site they rendered white. The program's rules now read `--lunara-home-rule` (gold, defined on `body.home`).
- **Lane heads**: every Home lane head (Journal, Oscar Picks, Oscar Facts, Latest Reviews) keeps DESIGN.md's Composition rule (heading, summary and action centered on one axis, the action beneath) and the shared section typography, and takes the program's voice: a saved kicker in the gold spaced caps of the Stills that Rhyme kicker, the summary muted, the action in the Running Order's gold italic link with a 44px target, no second rule under the head. Older phone rules had stretched the action full width as a centered bar.
- **Studio labels** (inc/helpers.php): two Direction D slots are named for what they render: "The Running Order" (was "Featured Reviews") and "The Oscar Ledger (Intermission)" (was "From the Ledger"). The Debrief slot keeps Dalton's own label, "Pairing Desk (Pair It With)".
- Tests: `header-navigation-runtime.php` (the cover brand is marked for the reveal, low-priority logo, plain brand with the cover off; the CSS string checks moved to the browser contract); `header-navigation-browser-runtime.js` (150 checks: hidden at load, returns after a real scroll on desktop, fits the bar and clears the navigation, hides again on the way back, stays hidden on phones); `home-front-desk-browser-runtime.js` (now runs with the live white token: it fails on 3.2.130's CSS with `rgba(255, 255, 255, 0.24)` and passes here); new `home-lane-heads-browser-runtime.js` (130 checks: each lane head against the Stills that Rhyme kicker and the Running Order link at five widths, one shared title typography, kicker, heading, summary and action on the page axis, gold hairline against the white token).

## 2026-10-23 — Theme 3.2.131: Journal visual credits are explicit exceptions

Dalton removed the automatic Image / Source treatment as the Journal-wide default. Routine articles no longer turn stored image provenance into public overlays or badges. The same rule governs heroes, article carousels, story cards, archive galleries and retention images. Existing entries inherit it without a database rewrite.

The existing Journal Kicker set exactly to **Exclusive** enables the exception for that entry. Explicit required-attribution metadata on an entry or attachment remains supported. Private provenance, descriptive captions, images, alt text and article links are retained; source/outlet text never guesses that an item is exclusive.



## 2026-10-23 — Theme 3.2.130: Home is a cover — one wordmark, a slim header, a tight masthead

Dalton's phone review of 3.2.129: the site header (search, wordmark, menu) and the program masthead (dateline, Search, wordmark, dek) read as two headers stacked before the first film. Decision: the cover-page masthead (his option B), with the explicit rule that it cannot be tall — the lead story is what readers should meet and click.

- `lunara_home_cover_is_enabled()` / `lunara_home_is_cover_request()` (inc/cinematic-home.php): Home is a cover whenever the program masthead is the opener; the `lunara_home_cover_enabled` filter can turn it off. Body class `lunara-home-cover`.
- Header (inc/header-command.php): on the cover the header prints no brand link, names itself `is-cover`, and the body gets `lunara-header-cover`; the bar is 64px on desktop and 56px on phones (was 88/68), and the page starts under it. Search and the menu are unchanged. Inner pages are unchanged.
- Masthead (inc/home-front-desk.php, assets/css/lunara-home-modules.css): `is-cover` on the section; no Search button (the header's is the one Search control on the page); the dateline is one centered line with middle dots (12px on phones, 13px up); the wrapper's top padding and the panel's top padding tighten; the dek is one line on desktop. The wordmark keeps its Direction D cap. With the cover off, the masthead Search button returns.
- Budget, measured in the browser test with the real cover header above the masthead: the lead still starts at about 224px from the top of the page on a 390px phone (264px at 320px), 254px at 1100px and 287px at 1440px. The contract holds it under 280px on phones and 300px on desktop.
- Tests: `home-opener-runtime.php` (cover on under the program masthead, off under the carousel, filter final say, never on an inner page); `home-front-desk-runtime.php` (no second Search on the cover, Search back when the cover is off); `header-navigation-runtime.php` (no brand link on the cover, brand on inner pages and with the cover off, body classes, the 64/56px rules; the fixture now also hands out the cover header); `home-front-desk-browser-runtime.js` (header + masthead together: no wordmark in the header, one Search control, the 64/56px bar, one dateline line, the budget); `header-navigation-browser-runtime.js` (the cover bar at six widths, scripts on and off).

## 2026-10-23 — Theme 3.2.129: the trace reads "not found"; a title-and-year search is the last resort

The 3.2.128 trace on the live Home, for She Said (tt14807308): site none; Ledger asked; gateway class loaded, credentials tmdb=yes, answer `lunara_movie_provider_not_found`; theme TMDB key constant defined and its own find also empty. So TMDB's find-by-IMDb-id returns no movie for an id IMDb itself resolves. Rather than depend on one lookup method:

- `lunara_get_title_poster_url_by_search()`: when no provider knows the id, search TMDB by title and year (the Ledger key), take the first result whose release year matches (any result when no year is known); hits kept a week, misses six hours, failed requests not cached.
- `lunara_get_title_poster_html()` gains a `$year` parameter; the Debrief orbit and the Home module pass the pairing's year.
- The trace now records the theme's own find answer (HTTP status, result count, TMDB status message) and the search outcome.
- Tests: `title-poster-runtime.php` covers the year-matched pick, the week-long memory, the rejected other-year result, the no-year pick and the uncached failure.

## 2026-10-23 — Theme 3.2.128: an editor-only trace for poster lookups

She Said and Rustin stayed plates after 3.2.127, and from outside the site there was no way to see which step failed. `lunara_get_title_poster_html()` now records each step (site, Ledger, gateway class, gateway credentials, gateway answer or error code, theme TMDB key) and prints the record in `wp_footer` as one HTML comment — only when the request carries `?lunara_poster_trace=1` and the visitor can edit the theme. Visitors never see it. `title-poster-runtime.php` covers the recording and the print.

## 2026-10-23 — Theme 3.2.127: the gateway class is loaded on the public page

3.2.126 went live and *She Said* and *Rustin* were still plates. Lunara Core loads `Lunara_Movie_Provider_Gateway` only with its importer (admin, cron, its own REST route), so on a public page `class_exists()` was false and the new path was skipped. `lunara_get_title_poster_html()` now loads the class file from `LUNARA_CORE_DIR` when it is absent (the file defines one class and nothing else), then asks it. `title-poster-runtime.php` asserts the class is absent before the call and present after.

## 2026-10-23 — Theme 3.2.126: posters through Lunara Core's TMDB gateway

3.2.125 went live with the three-film module, and *She Said* (Theme Echo of The Social Reckoning) still rendered as a plate, as *Rustin* does on the Debrief page. Both are non-Ledger films. The theme's own TMDB call only knows the Ledger's `AAT_TMDB_API_KEY` constant; the live site's TMDB credentials are the ones Lunara Core reads (`LUNARA_TMDB_API_TOKEN` / `LUNARA_TMDB_API_KEY`, with the Ledger key and option as fallbacks), which is how review artwork gets hydrated.

- `lunara_get_title_poster_html()` now asks `Lunara_Movie_Provider_Gateway::get_artwork_by_imdb()` after the site and the Ledger and before its own TMDB call: the same gateway that hydrates review artwork, with its credentials, cache, rate limits and circuit breaker. A found poster is kept a week under `lunara_title_poster_gw_<hash>`; a gateway error (not configured, circuit open, not found) falls through to the existing path.
- Tests: `title-poster-runtime.php` covers the gateway answer (poster and title, asked once, no theme request) and the fall-through.

## 2026-10-23 — Theme 3.2.125: the Debrief is three films; posters by default, stills as the option; the Rustin plate

Dalton's correction, in his words: the entire point of the Debrief module is that it is three films. 3.2.121–3.2.124 cut the Home module to one pair. And the blank plate under *Rustin* on the Debrief page is a bug, not a design.

- **Stills that Rhyme is the reviewed film and its three.** `lunara_home_stills_that_rhyme_set()` resolves the first candidate review that carries all three Debrief pairings (lead story, then the Pair It With desk's review, then the newest reviews); the renderer shows the reviewed film's face centered over the three pairings' faces in one row, each under its full role name with "Film, Year." and the Method question. A review with two pairings is not the Debrief: the desk renders instead. The `lunara_home_stills_that_rhyme_pair` filter is replaced by `lunara_home_stills_that_rhyme_set`.
- **Posters by default, stills as the option.** `lunara_home_stills_that_rhyme_media()` chooses `posters` unless the reviewed film and all three pairings have a still, when it chooses `stills`; the `lunara_home_stills_that_rhyme_media` filter can hold posters or ask for stills (honoured only when the set can). Posters: 2:3, the reviewed film at 260px, the three at up to 220px, three across at every width. Stills: 16:9, one row from 760px, stacked below. A film with no art is a typographic plate (`has-no-art`), never dropped.
- **Posters resolve from the site first.** New `lunara_get_title_poster_url_from_site()` in `inc/debrief.php`: the TMDB poster hydrated on a published Lunara review of the film, that review's featured image, the movie entity's poster meta or featured image; `lunara_get_title_poster_html()` tries it before the Ledger and TMDB. The Home module also reads the movie entity's `tmdb_poster_url` and the partner review's `_lunara_tmdb_poster_url` directly.
- **The Rustin plate.** The TMDB lookup cached a failed request as "no poster" for seven days, so a five-second blip left a blank plate for a week. A failed or non-200 request is no longer cached; a genuine empty answer is kept six hours; the cache key moved to `lunara_title_poster_v2_` so the old week-long blanks stop answering. *Rustin* (tt13959828, Misty Green's Career Context) will fill on the next page load that reaches TMDB.
- **Tests:** `home-stills-that-rhyme-runtime.php` rewritten around the three-film set (posters default, stills option, media filter, plates, IMDb-only pairings, the walk, the set filter); `home-stills-that-rhyme-browser-runtime.js` renders both faces at 320/390/768/1366 (96 checks); new `title-poster-runtime.php` (site first, TMDB cached a week, failures never cached, empty answers six hours). Whole PHP suite and the home, pairing-editor, geometry and design-watch suites pass.

## 2026-10-23 — Theme 3.2.124: the rhythm takes, phones follow the program, the stills walk

Three corrections after verifying 3.2.123 live.

- **The section rule did not take on the live page.** The Home wrapper is `<div id="primary" class="site-main lunara-front-page">`; the 3.2.123 rules named `main.lunara-front-page`, so the lines a reader saw were the sections' own legacy borders (the Running Order had none, the masthead panel had a stray one with 127px of air beneath it). The rules now name the class alone: one gold hairline on every section's `::before`, equal padding under it, the legacy `border-top` and the masthead panel's `border-bottom` removed, `header.php`'s flex gap tightened to the program's rhythm (40–64px). The Ledger band keeps its own rules and padding. The front-desk and section-order browser fixtures now render the real wrapper markup, and the front-desk contract asserts the single hairline, no panel border, the padding band and the masthead-to-section distance.
- **Phones follow the preset.** `lunara_get_home_section_mobile_order_map()` moves to `inc/helpers.php` and reads the chosen preset first (via `lunara_get_home_section_order_raw( 'mobile' )`), as the desktop map does since 3.2.121; the saved string still decides without a preset. Before this, the ≤820px rules `header.php` prints kept the old editorial default, which put the Running Order below Journal and Picks on a phone. Correction to the 3.2.119 note: the saved mobile order *is* applied, by those inline rules.
- **Stills that Rhyme walks.** `lunara_home_stills_that_rhyme_candidate_review_ids()` tries the lead story, then the review the Pair It With desk shows (the Studio's manual pick or the newest with pairings), then the eight newest reviews, and the pair comes from the first with a complete pair; filterable via `lunara_home_stills_that_rhyme_candidates`. Live, the lead (The Social Reckoning) has no Debrief pairing, so the section had fallen back to the desk.
- **Tests:** front desk 50 (was 45), stills 36 with the hairline read from `::before`, section order PHP covers the phone map, stills PHP covers the walk and the filter; whole PHP suite and the home, header, geometry, design-watch suites pass.

## 2026-10-23 — Theme 3.2.123: Home polish after Dalton's first look

Dalton reviewed 3.2.121 live and named three things: the masthead wordmark rendered like a second header, the site header logo was cut to "LUNA", and the sections ran together.

- **Masthead wordmark:** the program masthead now sets the wordmark at a fixed, modest scale (`max-height` 64–104px by viewport, at most 560px wide, 48–72px on phones), with the frame growing to the image, no drop shadow, and the dek beneath it. The Brand console logo sizes (written for the Living Pulse masthead: 1180×312) still apply as upper bounds, so they can shrink the mark but no longer enlarge it. The overlap came from a 254px frame holding a 300px image.
- **Header logo:** `lunara_header_brand_markup()` reads the attachment's real dimensions and requests the CDN image at the wordmark's own proportions (420×124 and 840×248 for the 1663×490 mark) instead of a fixed 420×236 crop; the stylesheet contains the image (`object-fit: contain`, auto width, 64px tall; 48px on phones) instead of covering the box with it.
- **Section delineation:** each Home section after the masthead opens on the one-pixel gold hairline (the `::before` slot the polish pass had left transparent) with the same breathing room; the Home grid gap and section padding follow the program's rhythm; section titles use the signature face at 400 (shell exemption added, non-portal shell regenerated). The Oscar Ledger band keeps its own full-bleed rules.
- **Tests:** `header-navigation-runtime.php` asserts the proportional requests and the contain rule (69 checks); `home-front-desk-browser-runtime.js` renders the live wordmark markup and asserts the cap, the centering, the dek below the mark and the section hairline with a signature-face title (45 checks; it fails against 3.2.122's stylesheet). Whole PHP suite and the home, header, geometry and design-watch browser suites pass.

## 2026-10-23 — Theme 3.2.122: the Direction D sections reach the block-mode Home

3.2.121 wired the three sections into `front-page.php`'s registry loop, but the live Home has been in **block mode** since 3.1.50 (the Home page carries Lunara section blocks, and the blocks are the page). So after deploy the masthead led, the carousel block still rendered beneath it, and the new sections did not appear. This release carries them into block mode.

- **Blocks:** `lunara/running-order` (featured slot) and `lunara/ledger-band` (ledger slot) are registered in `inc/home-blocks.php` with server render callbacks to the slot renderers; `lunara/pairing-desk` now renders Stills that Rhyme (which falls back to the Pair It With desk); the editor cards and the block hub list follow. `lunara_home_section_block_map()` maps `featured` and `ledger`, so Homepage Studio and Site Studio manage eight lanes (the six, plus these two) and never the historical preset-only lanes.
- **No second hero in block mode:** `front-page.php` excludes `lunara/cinematic-hero` from the composition whenever any front door renders, not only when the carousel marker is present.
- **One-time recomposition:** `lunara_home_migrate_block_composition()` runs on `admin_init` for a theme editor, once per `lunara_home_composition_revision()` (now 2): in block mode it performs the same write Homepage Studio does on save, so the Home page gains the new blocks in the saved order without an editor visit; a registry-mode Home is left alone; a failed write stays due. The first wp-admin page load after deploy does it.
- **Tests:** `home-opener-runtime.php` now renders `front-page.php` in block mode too (hero block out under either front door, in with none); `home-block-composition-runtime.php` covers the block map and the recomposition (editor gate, registry no-op, write once, content and attributes preserved, failure stays due); `site-studio-pilot-runtime.php` manages eight lanes and its fault matrix is asserted equal to `lunara_site_studio_homepage_mod_keys()`.
- **Correction:** the 3.2.120 and 3.2.121 notes said `featured` had no setting. It has one, `lunara_home_show_featured`; what it lacked was a block, so the Studio never listed it.
- **Deploy note:** theme files only. After deploy, open any wp-admin page once (the deploy itself happens in the Control Desk, so this is automatic); Home then shows masthead, Stills that Rhyme, The Running Order, the Ledger band, Journal, Picks.

## 2026-10-23 — Theme 3.2.121: Home in direction D — Stills that Rhyme, The Running Order, the Oscar Ledger band

The three Home sections that complete direction D, built in parallel on their own branches and integrated here, plus the section order fix they both ran into.

- **Stills that Rhyme** (`inc/home-stills-that-rhyme.php`, pairing-desk slot) replaces the Pair It With desk on Home: the lead review's 16:9 still beside the still of its Theme Echo film (Counter Program, then Career Context, when Theme Echo has none), "Film, Year." captions, the role's Method question. The partner still resolves from the movie entity's TMDB backdrop, a Lunara review of the film, or the Ledger's visual package; the review's still comes through `lunara_get_review_hero_image_url` + `lunara_rightsize_backdrop_url`. When either still or the pairing is missing the legacy desk renders. New `lunara_home_stills_that_rhyme_pair` filter for a future Studio control. The section keeps `id="pairing-desk"` for the `/#pairing-desk` block link.
- **The Running Order** (`inc/home-running-order.php`, featured slot): the poster wall. The 12 newest reviews minus the masthead's three (`lunara_home_running_order_count` filter, 6–24), posters at TMDB w342/w500, lazy with dimensions, split headlines, score, "All N reviews" to the archive; no-poster reviews render text cards. The shell's `h2` rule exempts the title for the signature face; `lunara-shell-non-portal.css` regenerated.
- **The Oscar Ledger band** (`inc/home-ledger-band.php`, ledger slot): full-bleed intermission with the live ceremony count, Ledger totals, the door to the portal and five Best Picture posters newest-first (one per ceremony, walking back up to ten; winners without a poster skipped; no strip under three). Payload cached 15 minutes under the Oscars dataset stamp; cleared on import and ledger swap. Reads `lunara_get_home_oscars_snapshot()`, `lunara_oscars_reader()` (`get_hub_page_stats`, `get_ceremony_rollup`, `get_title_visual_package`, `get_ceremony_url`), `lunara_resize_tmdb_image_url()`, `lunara_rightsize_oscars_card_image_url()`.
- **Section order is PHP's again.** `style.css` carried two blocks of `order` rules on the slot classes (the 2026-05-10 "final order" block with `!important`, and an older one) that put Featured and the Ledger below Journal, Picks and Facts whatever the Studio said, and left pairing-desk with no rule at all. Both blocks are removed; the column wrapper stays. The Homepage Studio **Editorial default** preset is now the Direction D order (masthead, Stills that Rhyme, The Running Order, the Ledger, Journal, Latest Reviews, Picks, Facts, the data-only slugs), the same on phones. A chosen preset is a named order, not a snapshot: `lunara_get_home_section_order_raw()` lets `lunara_get_home_section_order_map()` and the Site Studio homepage state follow the preset's code, so the live order changes on deploy without the preset being saved again; a custom order (no preset) still uses the saved string.
- **Each module owns its stylesheet** (`assets/css/lunara-home-{stills-that-rhyme,running-order,ledger-band}.css`), printed on `wp_head` 46 for the front page only.
- **Tests:** `home-stills-that-rhyme-runtime.php` (29) + browser (36); `home-running-order-runtime.php` (37) + browser (60); `home-ledger-band-runtime.php` (31) + browser (40); new `home-section-order-runtime.php` (preset over saved string, custom order, unknown preset, junk slugs) and `home-section-order-browser-runtime.js` (DOM order is visual order, no slot carries a CSS `order`; fails against the previous `style.css`). Whole PHP suite, home carousels 144, mobile panels 310, geometry policy, design watch and square surfaces pass.
- **Deploy note:** no files outside the theme are needed. Home changes shape on deploy: the three new sections appear under the masthead in the program order; the Pair It With desk is replaced on Home only (Reviews keep theirs).

## 2026-10-23 — Theme 3.2.120: the program masthead opens Home; Direction D slots wired

3.2.119 shipped the masthead but Home kept showing the carousel. The cinematic gate read the Hero Command checkbox (`lunara_home_cinematic_front_door_enabled`), and once the hero carousel was adopted in Site Studio, Hero Command redirected away, so no screen could untick it. This release fixes the gate in code and prepares the three remaining Home sections.

- **Opener:** `lunara_home_opener_style()` in `inc/cinematic-home.php` decides: `program` (default) renders the masthead; `cinematic` renders the Splide hero carousel. The orphaned Hero Command mod is ignored. The `lunara_home_cinematic_front_door_enabled` filter keeps the final say, so a snippet can force either. The carousel's saved slides still feed the masthead's lead story.
- **No second hero:** `front-page.php` removes the legacy Customizer hero from the section loop whenever any front door renders (it used to key off the carousel marker only), so the lead story cannot appear twice beneath the masthead. The hero slot is the fallback only when there is no front door at all.
- **Slots wired:** `featured` → `lunara_render_home_running_order()` (`inc/home-running-order.php`), `pairing-desk` → `lunara_render_home_stills_that_rhyme()` (`inc/home-stills-that-rhyme.php`), `ledger` → `lunara_render_home_ledger_band()` (`inc/home-ledger-band.php`). The modules are stubs in this release: Running Order and the Ledger band render nothing yet; Stills that Rhyme hands back the Pair It With desk, so the live module is unchanged. Each module owns its own stylesheet when it lands.
- **Tests:** new `tests/home-opener-runtime.php` renders `front-page.php` against stubbed WordPress: default opener, the orphaned mod, the mod and filter overrides, the hero slot out under either front door and first with none, the saved order kept, an off toggle honored.
- **Deploy note:** Home changes on deploy: the masthead leads and the carousel block beneath it is gone. Rollback without a redeploy: `set_theme_mod( 'lunara_home_opener_style', 'cinematic' )`.

## 2026-10-21 — Theme 3.2.119: the Home masthead as a program

The first Home step of direction D. The Front Desk masthead becomes the program's front page; the sections below it (latest reviews, Method, Journal, Forecast, Facts) are unchanged and still Studio-ordered.

- **New `inc/home-front-desk.php`** owns the masthead (moved out of `inc/frontend.php`). Order: a dateline (Dallas, the month, the published review count) with the Search Command opener; the wordmark and dek; **Now Showing**: the lead story with its landscape still in a 16:9 frame, the headline split into film (GT Sectra) and take (Tiempos Text italic), excerpt and call to action; two companion reviews (the newest that are not the lead) with their stills, lazy-loaded; the three section doors. A review without a still is a text companion, never an empty frame. The lead still stays the eager, `fetchpriority=high` LCP candidate.
- **Retired:** the "Live" signal bar and the Journal Pulse / Oscar Ledger signal cards and inline search form. Journal and the Ledger keep their doors and their own sections. Their CSS and the shell rule that styled them are removed.
- **Settings kept:** every logo size, masthead padding and gap, density and route-door prominence setting still applies; `#lunara-home-front-door-vars` is unchanged.
- **Shared headline splitter:** `lunara_split_review_headline()` in `inc/helpers.php` (film, separator, take at the first spaced dash; entities decoded). The Review template now uses it.
- **Tests:** new `tests/home-front-desk-runtime.php` (render contract: order, dateline, lead LCP image, split headlines, companions skip the lead, lazy companions, no-still and no-companion states, the splitter) and `tests/home-front-desk-browser-runtime.js` (real cascade at 320–1440: no overflow, section order, 16:9 frames, faces, 44px search, companions beside on desktop and below on phones, square corners). 30 browser checks.
- **Next on Home:** the running-order poster wall, a Stills that Rhyme pair (needs a small Studio-editable store; nothing like it exists yet), and a Ledger band in the empty `ledger` registry slot.

## 2026-10-21 — Theme 3.2.118: the Review page, direction D

Dalton chose direction D on the "Lunara Redesign Directions" canvas (the printed-program presentation over the image-first layout), then ruled on three conflicts with DESIGN.md: GT Sectra carries Review titles and pull quotes, credits sit centered under the title, no ordinal numerals. Corners stay square.

- **GT Sectra Display replaces the Fine cut** at 400 and 500 and adds the italic. The three files are subset to Western Latin, curly quotes, dashes and the rating star: 78 → 15 KB, 83 → 17 KB, 78 → 15 KB. They are licensed, so they live in `uploads/lunara-fonts/v1/` beside Tiempos, not in this public repository. **Deploy needs those three files uploaded first**, or the titles fall back to Tiempos Headline.
- **The headline splits into film and take.** `single-review.php` splits the title at the first spaced dash (en dash, em dash or spaced hyphen; entities included). The film name is GT Sectra; the take is Tiempos Text italic beneath it. The separator stays in the `<h1>` as screen-reader text, so the heading's text is unchanged. A title without a dash stays whole.
- **A landscape still opens the page** above the title, at the Review Studio hero width (`--lunara-review-single-hero-max`: Standard 980, Poster-forward 760, Wide-forward 1180), with a caption (film, year, studio). Poster artwork stays in the reading column as before. The still keeps its native proportion.
- **Credit line:** "Directed by {director}" (linked to the director archive) then the year, replacing "{year} / {director}".
- **Pull quotes** in Review copy use GT Sectra italic in light gold.
- **Pair It With:** the section and film titles use GT Sectra; the role name is set in spaced capitals (its text is unchanged); each row adds the role's question from the Method page (`lunara_debrief_method_roles()`), so the Review and the Method page say the same thing.
- **Shell:** `.lunara-review-single-title` leaves the Tiempos Headline group in `lunara-shell.css` for the signature face; `lunara-shell-non-portal.css` rebuilt.
- **Tests:** `article-layout-browser-runtime.js` now covers the leading still (landscape leads, poster stays, missing emits none), the film/take split and its faces, and the Method question on every pairing row; the `with-rail` Review fixture uses a real headline with a take. The pairing harness loads the Method roles, as production does. 1,144 assertions (was 1,044).
- **Not in this release:** cinematographer, editor and composer credits. No field stores them today; adding them touches Lunara Core and the review import. The Home page in direction D comes next.

## 2026-10-10 — Theme 3.2.103: the hero film loop is gone

- **The `/oscars/` hero no longer plays video** (Dalton's call, 2026-10-10 22:44 CT). The 3.2.98 loop (Wings and Sunrise, 1927, public domain) played on any screen wider than 820px, which included phones held sideways and tablets, and it was never the point of the page. Removed: the reel markup in `page-oscars.php`, the enqueue and `lunara_oscars_hero_reel_url()` in `inc/frontend.php`, `assets/js/lunara-oscars-hero-reel.js`, the 1.2 MB `assets/video/oscars-hero-loop.mp4`, and the reel rules in `lunara-oscars-portal.css`. The hero is the Best Picture backdrop and the poster card at every width; on phones the 3.2.100 band stays as it was. The loop lives in git history (3.2.98) if it is ever wanted back.
- `tests/oscars-hero-phone-browser-runtime.js` now asserts no video element and no mp4 request at any width, and that none of the reel's files or references remain.

## 2026-10-10 — Theme 3.2.102 and Ledger 2.8.21: posters and the hero preload

Item 3 of "What Done Looks Like".

### Theme 3.2.102
- **The `/oscars/` hero backdrop is preloaded.** Lighthouse (phone, 2026-10-08) named the hero band the LCP element: its image is a CSS background set through a custom property on the section's inline style, so the browser found it only after CSS and layout ("prioritize LCP image: 1,240 ms"). New `inc/oscars-hero-preload.php` resolves the backdrop the way the template does (`lunara_oscars_hero_backdrop_url()`: Best Picture visual, TMDB w780) and prints `<link rel="preload" as="image" fetchpriority="high">` at `wp_head` 4 on the portal route; `page-oscars.php` takes its URL from the same resolver.
- **The portal's posters say how wide they render.** Measured 2026-10-10: the hero card is 96px on phones, 124px to 820px, ~300px on desktop; the spotlight, title and winner grids are 96px on phones, ~335px on tablets, 250–290px on desktop. `lunara_oscars_poster_sizes()` rewrites the Ledger's `sizes` on those four slots (keeping WordPress's `auto, ` for lazy images). The hero card also drops the inline `background-image` it painted behind a poster `<img>` that fully covers it — a second, never-visible download of the same poster.
- New `tests/oscars-hero-preload-runtime.php`. `tests/site-studio-preview-viewport-runtime.js` now waits for the preview iframe's document before sampling it (it failed one run in three here on a navigation race).
- Measured on the live `/oscars/` with both halves applied, same run, phone 390px at 3x: poster bytes 581 KB → 297 KB; every poster picks 320w. Lighthouse's LCP estimate is the preload's to win; the unthrottled Playwright LCP went 1,004 → 848 ms.

### Ledger 2.8.21
- `get_poster_img_html_for_title()` defaults `sizes` to `(max-width: 820px) 180px, 340px` (was WordPress's `(max-width: 768px) 100vw, 768px`); the ceremony dossier poster (the LCP image on ceremony pages) passes 150px/180px, the tracker 72px.
- The srcset gains 320/400/480/600w image-CDN resizes between WordPress's 200w and 683w, added only around the poster call and only when the CDN is present.
- Card backdrops at 400px: hub pages paint the poster behind each card's dark wash as an eager CSS background at 768px (41 on a ceremony page). `get_card_backdrop_image_url()` re-asks the CDN or TMDB for 400px; the hub and table-display closures use it.
- Thirteen tests no longer pin the version string.
- Measured on the live ceremony page, same run, phone 390px at 3x: image bytes 4,138 KB → 1,778 KB.

### Found, not fixed
- `/oscars/` prediction board: 27 review photos as cover-cropped art at `medium_large` with no srcset. The size is right for a 16:9 photo in a 2:3 box at 3x, so the bytes are the content's; one upload (`2026/07/The-Odyssey.jpg`, 988 KB at 768×433) is the outlier and wants re-uploading compressed.
- TMDB poster fallbacks (`<img src=poster_url>` for titles without a local poster, and person photos) have no srcset; `lunara_tmdb_image_srcset()` exists for it.
- The Oscars database shell is still Georgia by `!important` (see 3.2.101).

## 2026-10-10 — Theme 3.2.101: the font diet

- **WordPress's Font Library no longer prints fonts on the front end.** Its `<style class="wp-fonts-local">` block declared Tiempos Text, Tiempos Headline, GT Sectra and Canela a second time, as `.ttf` files under `/wp-content/uploads/fonts/`, on top of the woff2 faces `style.css` declares from `/wp-content/uploads/lunara-fonts/v1/`. Browsers downloaded both. New `inc/fonts.php` unhooks `wp_print_font_faces` (and the style-variation printer) from `wp_head` on the front end only; the editor keeps the Library.
- **Tiempos is four woff2 files now** (Dalton's call, 2026-10-10): Text Regular, Text Italic, Text Semibold serving weights 600–900, Headline Semibold serving 400–900. Text Bold, Text Bold Italic, Headline Regular, Medium and Bold are gone. Every weight the CSS asks for resolves to a declared range, so nothing is synthesized. Visible change: headlines and kickers that were Headline Bold or Regular now render Semibold.
- **Metric-matched fallbacks.** `Tiempos Text Fallback` and `Tiempos Headline Fallback` are Georgia with `size-adjust` (105.89% / 105.15%, from the legacy OS/2 average-width formula both fonts' metrics share) and Tiempos's ascent/descent overrides, named right after each family in `inc/design-tokens.php` and the `--lunara-font-display` default. The swap from Georgia to Tiempos moves no text.
- The three label-face preloads (journal archive, reviews archive, Oscars portal) point at Text Semibold instead of the dropped Bold.
- Measured on live pages with the change applied: review 619 KB → 174 KB of font bytes (7 → 4 files), phone home 498 KB → 142 KB, journal 639 KB → 195 KB.
- New `tests/fonts-runtime.php` pins all of it.
- **Reviews and journal entries now read in Tiempos Text** (Dalton's call, 2026-10-10). The "reader comfort" pass of 2026-05-16 had pinned the body, excerpt, meta line, in-copy h2/h3, reader TOC, rail buttons and pagination to `Georgia !important`, in `style.css` and again in both shell stylesheets, so the licensed reading face was downloaded on every review and used for none of the reading. Those rules now resolve to the theme's own tokens: `var(--lunara-font-body)` for copy and chrome, `var(--lunara-font-display)` for the in-copy headings. The `style.css` default of `--lunara-font-body` also names `Tiempos Text Fallback` now, so the swap moves no text. New `tests/review-reading-font-browser-runtime.js` renders the reading surface against the real cascade (style.css, each shell variant, lunara-review-single.css) and fails on any Georgia-first stack.
- Found, not changed: the Oscars database shell is still Georgia by the same kind of rule (`body.aat-shell-page .aat-container` and a dozen `body.lunara-oscars-portal-page .aat-*` heading, label and metric rules in `lunara-shell.css`). Same fix if wanted; left alone because the portal's look was tuned around it.

## 2026-10-08 — Theme 3.2.100: the Oscars hero on phones, and the Deep Cuts queries

### Theme

- **Phone hero.** Below 820px the `/oscars/` hero grid stacks into a tall portrait slab, and 3.2.98's film loop and the Best Picture backdrop (both 16:9) were cover-cropped into it under a wash built for the landscape split, with the Best Picture poster card landing in the middle of both. Now on phones:
  - the reel is hidden (`lunara-oscars-portal.css`) **and** never attached (`lunara-oscars-hero-reel.js` checks `(max-width: 820px)`), so the mp4 is not downloaded;
  - the backdrop is painted by a new `<div class="lunara-oscars-hero-band">` (emitted by `page-oscars.php` when there is a backdrop, hidden on desktop): a `min(58vw, 300px)` band behind the kicker and headline, `cover` from `center top`, under a vertical wash whose last stop is the hero's navy. On a phone the whole still fits; on a tablet it is a mild top crop. The cap keeps the band above the poster card at 820px.
  - The section's own `::before`/`::after` are the Key Light shafts (`style.css`), which is why the band is an element.
  - `$hero_style` now also sets `--lunara-oscars-hero-backdrop`, so the band reads the URL from the section without repeating it.
  - Desktop is unchanged (section keeps the 112° wash and `cover`; the reel attaches as before).
- **Deep Cuts.** `lunara_get_home_deep_cuts()` in `inc/oscars-data.php` ordered two queries by `(total / wins)` and `(total / ceremonies)`, aggregate aliases inside an expression, which MySQL rejects ("Reference 'total' not supported (reference to group function)"). Both failed on every uncached `/oscars/` render, so "Most Competitive Ceremony" and "Most Nominees Per Year" never made the pool. The ORDER BY repeats the aggregates. The 24-hour `lunara_home_deep_cuts_v1` transient is left alone; the two stats appear on its next natural rebuild.
- **Tests.** `tests/oscars-hero-phone-browser-runtime.js` (Playwright, 54 checks at 320/390/430/820/821/1440px) lifts `$hero_style` from the template and loads `style.css` plus the portal CSS; it asserts the reel is hidden and unattached on phones, the band's size, that the poster card starts below it, and that desktop is untouched. `tests/oscars-sql-group-alias-contract.php` reads every grouped-and-ordered SQL literal under `inc/` (17) and fails on an aggregate alias inside an ORDER BY expression.

### Oscars Ledger 2.8.20 (plugin; [lunara-plugin-oscars-ledger#51](https://github.com/TheAntagonist2020/lunara-plugin-oscars-ledger/pull/51))

- Every page store warm run since 2.8.14 died at once: `Call to private method Academy_Awards_Table::get_table_name() from scope AAT_Page_Store` (`class-aat-page-store.php:531`). 2.8.15 made each run schedule its successor before starting, so that became a fatal every 60 seconds from WP-Cron, with a "technical issue" email each time. The method is public; the warmer stops instead of looping when its list cannot be built or three runs die at one page; a new contract test checks the visibility of every cross-class call into the main class.

## 3.2.97 — Google tag off, mojibake cleaned out of the theme source

- `inc/analytics-off.php` (loaded from `functions-loader.php`) keeps the dormant Google Analytics outputs off:
  - It blanks Blocksy's `analytics_v4_id`. Its value was `380392203`, a property number rather than a `G-` ID, and it loaded about 90KB gzip of gtag.js on every page that most likely recorded nothing.
  - It unhooks Jetpack GA's "missing the tracking ID" comment.
  - Clearing both settings stays the real fix; this file keeps them from coming back.
- 161 lines of literal double-encoded UTF-8 were repaired in `functions.php`, `inc/oscar-picks.php` and `inc/debrief.php`. They showed in wp-admin, for example "â€” Select Year â€”" in the Debrief box, pattern titles, Customizer labels, and the Oscar Facts and Picks columns.
- The Oscar Facts importer's copyright check looked for "Â©", so the Academy notice was published as a fact. It now matches "©".
- The importer's title-casing and 75-character trim are now multibyte-safe (`mb_convert_case`, `mb_substr`).
- The Debrief "Pair It With" split still accepts a stored mojibake dash, now written as escapes.
- New `tests/source-mojibake-guard.php` fails if literal mojibake returns to theme PHP, or if the analytics guard is removed.

## 2026-09-29 — Oscars Ledger 2.8.8: Ledger Motion (the Nomination Ring and the Career Arc)

Plugin-only; see [lunara-plugin-oscars-ledger#40](https://github.com/TheAntagonist2020/lunara-plugin-oscars-ledger/pull/40) and the plugin's `readme.txt`.

- **Film profiles get the Nomination Ring.** One spoke per nomination radiates from the poster, with Best Picture at twelve o'clock. The spokes draw clockwise, the wins light gold one at a time, and a tally counts up.
- **Person profiles get the Career Arc.** Nominations rise above their ceremony year and the wins light gold. A person with eight or fewer wins has each winning film named. On phones the arc pans through the career inside its own frame.
- **Rendered finished on the server.** The picture is complete without JavaScript and under reduced motion, and screen readers get the full record as a list.
- **New `ledger-motion` entity section** between the stats bar and Ledger Crossroads. The theme's `lunara_oscars_compose_entity_route_sections()` passes it through untouched.

## 2026-09-29 — Theme 3.2.96: the Pair It With thread, and readable cards on phones

Dalton chose "the end of every review" as the next place for the Debrief's motion. It was also where the site's most-read Debrief section was broken on phones.

- **Fixed: Pair It With cards on phones (≤560px), live on every review.**
  - Measured on the live Hope review at 390px, the card text had about 100px of width: "Counter-Program" broke into four lines and titles were clipped ("Under the Ski…"). The section was 3,844px tall.
  - Causes: the Customizer's Additional CSS pads the card body 28px a side at every width; `body.single-review article p` inflates the role label to 18px; and the theme's phone rule gives the poster a 116px column.
  - The fix, in `lunara-review-components.css` at ≤560px: an 84px poster sits beside the role and title, and the note and chips span the full card. The role returns to 0.66rem.
  - Selectors outrank the Customizer rule (0,3,3), so the Customizer is not edited. Desktop is unchanged.
  - Measured result: 3,844 → 1,916px (Hope) and 4,076 → 1,949px (Resident Evil), with no horizontal scroll.
- **The thread.** `assets/js/lunara-pair-thread.js` (new, deferred, single reviews only) draws a gold line from the "Pair It With" heading through the three films as the reader scrolls.
  - Each film's node lights in its role colour (gold, rust, blue) as the line reaches it, and its card rises into place.
  - The line never retracts.
  - Stacked cards get a vertical thread in the left gutter; cards side by side get a horizontal one. There is no thread when there is no gutter.
  - Without JavaScript the cards render as before. Under reduced motion everything is drawn and shown at once.
  - A ResizeObserver re-lays the thread after spoiler reveals and late posters.
  - Styles are in `lunara-review-components.css`, which single reviews already load.
- **The moves have one-word names: Echo, Counter, Context.** This is Dalton's call, replacing Theme Echo, Counter-Program and Career Context.
  - Renamed everywhere readers or editors see them: review cards, the legacy Debrief list, `/debrief/` and its Site Studio defaults, About, the Oscars-portal copy in `helpers.php`, Control Desk, the Review meta box and the Pairing Showcase block's suggestions.
  - Stored field names and meta keys are unchanged.
  - The content autofill parser in `inc/debrief.php` reads the new headings as well as the old ones.
  - Site Studio search keeps the old names as aliases.
  - The matching editor and importer change ships as Lunara Core 0.8.13 ([lunara-plugin-core#36](https://github.com/TheAntagonist2020/lunara-plugin-core/pull/36)).
  - Explainer copy Dalton has already saved in Site Studio keeps whatever words he wrote; only the defaults change.

## 2026-09-29 — Theme 3.2.95: the Debrief constellation, and the canon goes private

Dalton, on the Debrief page's canon: *"I actually might want that to just stay behind the scenes because I feel like that shows me being repetitive."* And on the page itself: *"there's got to be a way to animate this in a new and exciting way."*

- **The constellation replaces the static featured Debrief.** The reviewed film sits at the centre, with its three pairings in a triangle around it: Theme Echo upper left, Counter-Program upper right, Career Context below.
  - The film arrives first. Gold lines draw out to each pairing in turn, and each pairing lands as its line reaches it. A dashed rim then closes the triangle.
  - After the draw, a halo breathes around the film, a glint travels outward along each line, and the pairings drift slightly.
  - After a 7.2-second hold the next Debrief takes over. Tabs double as progress bars.
- **What it cycles through.** The featured review leads (the existing Site Studio "Featured Review ID" setting still pins it). The newest other reviews with all three pairings follow, up to six in all. A pinned review older than the recent window, or with fewer than three pairings, still leads.
- **Markup is server-rendered** in `lunara_debrief_method_orbit_html()`. Without JavaScript the first Debrief shows complete, with no lines and no controls.
- **`assets/js/lunara-debrief-orbit.js`** (new, deferred, Debrief page only) measures poster centres and positions the lines. Lines are plain rotated `<span>`s, not SVG, so no sanitizer can strip them. It also runs the sequence.
- **Autoplay pauses** off-screen, in a hidden tab, and on hover or keyboard focus. The Pause button stays paused until pressed again. Arrow keys move between tabs.
- **Reduced motion:** lines are drawn at once, there is no autoplay, and the Pause button is hidden. The tabs still work.
- **Layout:** below 760px the film sits on top and the three pairings in a row beneath it. From 760px it is the triangle, scaled 0.8 up to 980px. Captions sit on a dark backing so lines pass behind the text.
- **The canon is private.**
  - `page-debrief.php` no longer renders it, and the "Distinct titles" count is gone from the hero totals.
  - The canon now lives in a WordPress dashboard widget, "The Debrief Canon (private)", for users who can edit posts. It shows the totals, including distinct films.
  - The Site Studio canon settings are unchanged in shape and now drive that widget. Its toggle reads "Show on your WordPress dashboard (never public)".
  - The `canon` preview marker is removed from all five copies of the section list: provider, registry, preview pilot, workspace JS and bridge JS.
  - The canon's public CSS is removed.
- **Fixed: a note leaking into a pairing's title.** "Under the Skin (2013). The opposite argument about how to film something not from here. Glazer gives you almost nothing" was showing as a title on the live `/debrief/` Recent Debriefs list. The shared parser splits only on a dash, so a note that follows the year with a full stop stayed in the title.
  - `lunara_debrief_method_split_title_year()` now cuts at a full stop, colon, semicolon, "!" or "?" that follows a "(YYYY)" or "(Director, YYYY)" parenthetical.
  - Titles containing a full stop ("Mr. Smith Goes to Washington (1939)") are untouched.
  - The same fix goes into the shared parser, `lunara_parse_pair_it_with_value()` in `inc/debrief.php`, and its copy in the legacy `[lunara_debrief]` shortcode. When a dash-split still leaves "(YYYY). more" in the title, the tail moves to the front of the note, joined by an em dash, so no words are lost. The live Hope review's Pair It With card showed the same leaked title.
- **The index cache moves to v3.** The payload shape is unchanged, but the stored titles are wrong, so the bump replaces them on deploy instead of after the 12-hour TTL. v2 joins the retired keys cleared on every flush.

## 2026-09-27 — Theme 3.2.94: single reviews lose the share card and the rail buttons

Dalton circled the bottom of a review, the "Share File / Put this review in circulation" card and the Browse Reviews and Director Archive buttons, and asked to remove them or move them into the sidebar. Reviews have no sidebar any more: the site's Additional CSS (the 2026-09-21 "LUNARA review layout fix") puts them in one centred 760px column and drops the rail below the article. On most reviews the rail held nothing visible but those two buttons, because the theme hides Where to Watch and Review Details on reviews. So the three blocks were removed, not moved.

- **`single-review.php`:**
  - No share card.
  - No rail buttons, so the `_lunara_review_archive_cta_label` read goes.
  - The rail renders only when a Ledger or Dossier card exists, so it never leaves an empty box plus the column's 40px row gap.
- **The director archive stays one click away.** The hero's "2026 / Zach Cregger" line now links the director's name to their archive, using the lookup the Director Archive button used. It was the page's only link there. Styled as a quiet underline that turns gold on hover (`a.lunara-review-single-director-link`).
- **Dead code removed:**
  - `lunara_render_review_share_strip()`;
  - the copy-link footer script and its click listeners (`lunara_output_review_share_strip_script`);
  - the share card CSS;
  - the Customizer "Archive Button Label" and "Director Button Label" controls;
  - the review editor's "Browse Reviews CTA Label" input.
- **Kept on purpose:**
  - the stored `_lunara_review_archive_cta_label` meta and its API field maps, so no data is lost;
  - the URL override, now labelled "Reviews Archive URL Override", because it still steers "Open Reviews" under More Lunara Criticism;
  - the rule hiding Jetpack's sharing row on reviews.
- **The Additional CSS needs no change.** Its two `.lunara-review-single-rail-actions` lines now match nothing.
- **Reviews are centred.** Dalton: *"equal amounts of negative space on the left side and the right side."* Measured, the whole review sat left of centre:
  - 316px left against 364px right at 1440, and 22px against 70px on a phone.
  - The cause is in the `lunara-review-layout-guardrail` style in `functions.php`. It caps the page at `min(1480px, 100vw - 48px)` but never centred it, and the full-bleed rules zero its margins, so all 48px sat on the right.
  - Between 761 and 1439px the article's one grid track also grew to fit its 1180px sections, spilling the overflow right.
- **The centring fix, in the same guardrail:**
  - the page takes auto margins, and runs full width on phones inside its own 22px padding;
  - the article track is held with `minmax(0, 1fr)`;
  - each section takes the smaller of the track and its design width (hero and body 1180px, Debrief 1060px, related 1120px) and centres.
  - A first cut used a bare `max-width: 100%`, which lifted the Debrief and related caps. That was caught in measurement and corrected before this entry.
  - Verified on the live Resident Evil and Dog Stars reviews: all 80 section measurements centred at 1440, 1280, 1100, 1000, 900, 820, 600 and 390px.
- **The title line keeps its space.** The hero's meta line dropped the plain space before the new director link ("2026 /Zach Cregger"); non-breaking spaces fix it.
- **Tests:**
  - New `tests/review-page-trim-contract.php`: the trim, the director link, the no-empty-rail rule and the centring rules. Every check fails on `main` before the change.
  - The 79 contract tests that read the touched files have the same 36 failures on `main` and after the change. Every one of them was already failing, most because they pin Theme 3.2.81.

---

## 2026-09-25 — Theme 3.2.93: "Full Ledger" opens the Oscar Ledger Explorer

Batch 3 of the re-scoped Explorer plan, pushed straight to `main` on Dalton's go (*"Go go go"*). Before this, every "Full Ledger" link opened the in-page research table (`/oscars/?view=table#oscars-research`). They now open the Explorer that Oscars Ledger 2.8.1 serves at `/oscars/explore/`.

- **`inc/oscars-family.php`: `lunara_oscars_explorer_url()`.** It returns `AAT_Explorer::base_url()` when the plugin provides it, otherwise `''`. It is `function_exists`-guarded, like its neighbours.
- **`page-oscars.php`:**
  - One `$ledger_url` is resolved, falling back to the research table.
  - Three links take it: the hero's "Open Full Ledger" button, the "Explore the Portal" Full Ledger card, and the "Research Table / Full Ledger" command card.
  - The Full Ledger card's saved-URL normalisation now ignores a `#` fragment. A saved copy of the old default link (the base, its table view, or the `#oscars-research` anchor) therefore follows the new default. A custom address saved in Site Studio is still kept as saved.
  - The research section's "Data Explorer" card still opens the in-page table, since that card is the table.
- **`inc/site-studio-footer-navigation.php`.** The footer's built-in Full Ledger destination uses the helper, with the same fallback. Built-ins resolve at request time, so the live footer follows without a re-save.
- **Tests:**
  - New: `tests/oscars-explorer-link-runtime.php`, 9 checks. The plugin-absent half runs in a child process.
  - `tests/site-studio-oscars-runtime.php` now supplies an Explorer address to the portal harness and asserts that the hero button and the Full Ledger card use it.
- **Not changed.** `lunara_render_oscars_portal_markup()` in `inc/oscars-portal.php` and the `function_exists` footer copy in `functions.php` still carry the old link. Neither is hooked or reached at runtime.

## 2026-09-25 — Theme 3.2.92 and Oscars Ledger 2.8.3: content kept inside rounded frames

Pushed straight to `main` at Dalton's direction, plugin first. Dalton's report: *"There's actually countless instances like that on the Oscar pages, where things are kind of cut off at the rounded corners."* His desktop screenshot showed the /oscars/ "Explore the Portal" block with three faults: the kicker's first letter cut, a gold rule through the heading, and the last card's corner cut.

The common cause: a box with `border-radius` and `overflow: hidden` and no inner padding trims anything that touches its corners. A clip scanner measured text line boxes and framed shapes against each rounded box's corner arcs. Before these fixes it ran across 11 Oscar routes at seven widths from 360 to 1920 px. Every finding outside the Ceremonies hub traced to three components, plus the hub nesting.

- **Theme, `assets/css/lunara-oscars-portal.css`:**
  - "Explore the Portal" is the one portal section with no frame (no background, border or inset). It kept the shared 26 px rounded clip, which only trimmed its content, so it now has `border-radius: 0` and `overflow: visible`.
  - The kicker's gold hairline sits 7 px below it, and the compact portal guardrail zeroes the kicker margin. That drew the line 7 px into every section heading on /oscars/, eight headings in all. Header kickers now get a 14 px bottom margin, which leaves 7 px of clearance.
- **Theme, `style.css`, the homepage Oscar Picks controls:**
  - At 820 px and below, the 15 slide marks were 44 px each and wrapped into up to four rows, a 246 px block at 360 px.
  - They are now one row of segments that share the width, a 96 px strip that includes the Pause row.
  - The 44 px arrows stay the full-size controls, the equivalent-control exception in WCAG 2.5.8.
  - Desktop is unchanged.
  - A JavaScript "3 / 15" counter was tried first and dropped: `lunara-scroll-carousel.js` is already over its 10 KB budget on `main` (10,516 bytes), and the counter would have grown it.
- **Plugin 2.8.3 (`64d8244`):**
  - The Research Mode callout on ceremony and category pages gets `clamp(18px, 2.4vw, 28px)` padding; it had none on desktop.
  - The Winner Circle category and badge row wraps, and names and credits wrap inside the card.
  - The Ceremonies, Categories and About hubs strip the plugin's database block, and its database and tracker shortcodes, from the hub page's own content. /oscars/ceremonies/ carried one, which rendered the whole ledger landing nested inside the hub header, so its cards ran off the right edge on phones.

## 2026-09-25 — Theme 3.2.91: positional link guards, verbatim year labels, dataset-ready Oscars caches

Pushed straight to `main` at Dalton's direction; the theme connection auto-deploys. The code was built as unit U13 of the dropped plan-v5 ledger rebuild, then cherry-picked onto `main`. With Oscars Ledger 2.7.93 the stamp and the guard are inert, because the plugin has neither accessor. Everything else below takes effect now.

- **Positional pairing.** `lunara_oscar_nominee_id_for_label()` in `functions.php` pairs `names[i]` with `ids[i]` only when a row carries as many IDs as names, and a comma-joined slot counts as its IDs. It no longer falls back to the row's first ID for a name it cannot match, which linked unmatched names to someone else. The lone-ID fallback now applies only to a row with one ID and at most one name. The same count rule is applied in:
  - `lunara_resolve_oscars_winner_person_id()` (`inc/oscars-data.php`);
  - `lunara_oscars_person_index_absorb()` (`inc/oscars-portal.php`);
  - the search pair map and title matches (`inc/frontend.php`).

  With the plugin's slot-keeping import (2.7.93), a `?` slot keeps every later name on its own ID, and a joint credit such as "Roderick Jaynes" stays unlinked instead of pointing at one Coen.
- **Year labels.** Award history prints `YYYY` or `YYYY/YY` verbatim, otherwise an em dash (`inc/entity-surfaces.php`). Movie JSON-LD emits `datePublished` only for a plain `YYYY`, and the Debrief resolver keeps `1932/33` as written (`inc/debrief-resolver.php`).
- **Dataset-ready caches.** `inc/oscars-family.php` gains three helpers, each `function_exists`-guarded and `method_exists`-gated on the plugin reader:
  - `lunara_oscars_dataset_stamp()`;
  - `lunara_oscars_dataset_cache_key()`, which appends the stamp;
  - `lunara_oscars_pair_is_guarded()`.

  The person index, rotating showcase, story cards, Oscar spotlight, deep cuts and live-search keys carry the stamp when the plugin provides one, and every delete site deletes both key forms. `lunara_oscars_on_ledger_swapped()` listens for `aat_ledger_swapped`, which today's plugin never fires. With no stamp, every key is exactly the 3.2.90 key.
- **Tests.** Three new PHP runtime tests share a stub reader in `tests/fixtures/oscars-ledger-reader-stub.php`:
  - `tests/oscars-positional-link-runtime.php`;
  - `tests/film-year-label-runtime.php`;
  - `tests/oscars-dataset-cache-runtime.php`.

  `tests/oscars-winner-map-runtime.php` loads `inc/oscars-family.php` first, as the loader does.

## 2026-09-25 — Academy 2.7.93: the audited Oscars dataset, slot-aligned names

Repo `lunara-plugin-oscars-ledger`, `main` at `bf2651d`. At Dalton's direction these changes were pushed straight to `main`, and the Oscars Ledger connection auto-deploys.

- **Dataset (`94b4f0d`).** `data/oscars.csv` is now the audited dataset from `docs/database` (PRs #38 and #39): 12,138 nominations and 3,516 winners, the Academy's own count. It carries 373 corrected cells in 339 rows plus one added award, the 97th ceremony's captioning Award of Merit. Fields that contain a quote are enclosed with doubled quotes, so `fgetcsv` reads each cell exactly as corrected. `docs/database/corrections.json` logs every change with its evidence. Dataset version `2026.09.25-2`.
- **Slot pairing (`94b4f0d`).** `rebuild_reporting_tables()` and `get_name_entity_link_by_label()` paired nominee IDs with credit names by flattened position. So an unlinked `?` slot shifted every later name onto the wrong person: 239 rows have one, and Jean Hersholt's page read "The Motion Picture Relief Fund". The new `split_nominee_id_slots()` and `pair_nominee_ids_with_labels()` pair by slot. A jointly credited slot (`nm0001053,nm0001054`, "Roderick Jaynes") names an entity only when nothing else does. IDs, ordinals and primaries are unchanged.
- **Imports keep slots (`d368de4`).** `apply_row_hotfixes()` ran `normalize_imdb_entity_ids()` on NomineeIds, which dropped `?` and split joint slots, so stored rows lost their alignment. The new `normalize_nominee_id_slots()` keeps one `|` slot per credit. Every stored-ID reader already validates IDs before linking: the plugin templates and the theme's `inc/oscars-data.php` and `inc/oscars-portal.php`. So a `?` or comma slot never becomes a link.
- **Privacy (`79911eb`, U00).** Wikidata IDs, birth years and life spans are gone from `docs/database`. `tests/ledger-privacy-contract.php` keeps them out.
- **Dubois (`2621669`).** Row 5672 (48th ceremony Sci-Tech, Akwaklame Company) is unlinked, because nothing proves IMDb's `nm0239470` is the honoree. `needs-review.json` is empty.
- **Version (`bf2651d`).** 2.7.93 is in all four markers, and the tests that pin them moved with it.

Not shipped: the plan-v5 ledger rebuild (R1 to R7), which Dalton stopped on 2026-09-25 in favour of direct edits. Its built units stay on feature branches: U01 (bundle and codec) in the plugin, and U13 (Theme 3.2.91) in the theme.

---

## 2026-09-24 — Theme 3.2.90: editable Debrief page, modular Oscars, image delivery, discovery

**Debrief page, fully editable.** The Debrief Method page's words, sections and
counts are now settings. They live in `lunara_debrief_method_settings_spec()`
(`inc/debrief-method.php`) as 35 theme mods whose defaults reproduce the
3.2.89 page exactly. Site Studio gains a **Debrief Page** surface under
Reviews (`inc/site-studio-debrief-method.php`), with the shared Preview,
Apply and History transaction. The editable settings:

- hero kicker, heading and thesis, and whether the live totals show;
- the question, copy and "what it is not" line for each of the three moves (move names stay canonical because review cards share them);
- the Why Three copy (paragraphs separated by blank lines);
- a pinned specimen review (0 means automatic);
- the From the Desk kicker;
- the canon's size, its minimum prescriptions, and whether each film lists the reviews that prescribed it;
- the recent count;
- the closing links;
- a show toggle for each optional section.

The template marks all eight sections for the preview bridge. The editor is
available only while a published page sits at `/debrief/`.

**Debrief index v2.** New key `lunara_debrief_index_v2`; the retired v1 key
is cleared on every flush. A film is now one entry however it was entered:

- An IMDb ID and a title|year both resolve to the same film, so a linked movie, a legacy text pairing and an ID-only pairing are counted together.
- "2001: A Space Odyssey (Kubrick, 1968)" parses to the title plus 1968. It no longer counts as a separate film.
- A stray `|` left by "Title | tt… — note" entries is trimmed.

Recent Debriefs store up to 12 and the films list up to 24. Each film records
the reviews that prescribed it, and the canon now links them.

Invalidation now also fires on:

- linked-movie saves;
- untrash;
- permanent deletes, identified by the hook's post object;
- any add, update or delete of review pairing meta, so imports and REST writes that skip `save_post` still refresh the page.

**Oscars portal, decoupled.** The board's data source and the Oscars data
layer are now modules of their own. Both moves are byte-identical; details
and the remaining coupling are in `docs/OSCARS-PORTAL-ARCHITECTURE.md`.

- `inc/oscar-picks.php`: the Oscar Picks post type, taxonomy, meta box and
  `lunara_get_oscar_picks()`, moved out of `functions.php`. `functions.php`
  requires it at the original line so `init` registration order, and with it
  the saved rewrite rules, is unchanged.
- `inc/oscars-data.php`: the snapshot, winner cards, rotating showcase,
  spotlight, story cards and deep cuts, moved out of `inc/home-sections.php`.
  The loader requires it immediately before `home-sections.php`.
- `page-oscars.php` runs the hidden-by-default linked-reviews query only when
  that section renders. It also reads the door backdrops from the same map the
  visual warmer uses.

**Image delivery and clipping.**

- **Review cards:** the Oscar Ledger footer was clipped on every Reviews archive card. The card and its link were both `height:100%` inside `overflow:hidden`. The card is now a column that keeps the footer inside it. The route CSS stays within its 45 KB budget.
- **Oscars research landing (541–820px):** it was clipped because the shared guardrail sized Academy containers to the viewport. The portal sheet now scopes them to the research shell.
- **Homepage Oscar Picks:** the bottom 17% of mobile-art images was cropped at desktop widths. Their `<picture>` wrapper now takes the frame's size. Canonical shell edited, non-portal shell regenerated with `node tests/tools/build-shell-css.cjs`.
- **Locked review artwork** (debrief posters, card posters, heroes) now offers quarter-, half-, locked- and retina-width candidates at the same aspect ratio. Previously it offered only the locked and retina widths, so a 320px debrief poster downloaded 2000px. Width and height attributes are unchanged.
- **External TMDB review heroes** loaded `/t/p/original/` (1.9 MB in the measured case). They now start from w1280 (146 KB) and offer w780, w1280 and the original through `lunara_tmdb_image_srcset()`.
- **URL-only homepage carousel art** gains width candidates through `lunara_image_url_width_srcset()`.
- **Sizes hints:**
  - `lunara_get_title_poster_html()` takes an optional `$sizes` hint. Pair It With posters now pass their real widths: 116px on phones, 45vw on tablets, 340px on desktop.
  - Debrief canon posters pass their widths too.
- **First-paint seeds:**
  - On desktop (901px and up), the homepage hero seed now takes Splide's inserted arrows, pagination and the Play/Pause toggle out of flow before the deferred CSS lands. Phones place those controls in the grid's flow by design, so the seed leaves them alone there.
  - Film and person dossiers get a matching seed (`lunara-entity-geometry-css`), copied verbatim from `style.css`, for their hero, filmography grid and award list.
  - Both seeds are excluded from WP Rocket used-CSS.
  - With Boost's deferred CSS held back 4s against live pages, measured CLS fell:

    | Page | Before | After |
    | --- | --- | --- |
    | Homepage, 1280/1920px | 0.83–0.98 | 0.32–0.49 |
    | Person, 768px | 0.50 | 0.013 |
    | Person, 1920px | 0.31 | 0.004 |
    | Film, 1280px | 0.26 | 0.01 |
    | Film, 390px (mean of 4) | 0.115 | 0.060 |

  - The phone homepage (0.72) is unchanged: its remaining shift comes from Boost's stale critical CSS.

**Reviews and Journal discovery.**

- **Tag archives** were forced to the Posts lane, and the site has no published Posts, so every `/tag/…/` link from a Journal entry or Review opened an empty page. Tag archives now gather Journal entries, Reviews and Posts. A Review on a shared archive card is labelled "Review".
- **Sitemaps:** Jetpack's sitemaps listed neither post type. `review` and `journal` now go through `jetpack_sitemap_post_types`, and `journal` through the news sitemap. Movie and person dossiers are left out pending a thin-page decision.
- **Journal entries** now link their older and newer neighbours, with `rel="prev"`/`rel="next"`.
- **Lead image alt:** a Journal lead image is never decorative. `lunara_get_journal_hero_alt()` falls back from the Foundation alt to the attachment alt, then the caption, then "Lead image for {title}".

**Tests.**

- New runtimes:
  - `site-studio-debrief-method-runtime.php` (364 checks)
  - `debrief-method-runtime.php` (75)
  - `image-delivery-runtime.php` (28)
  - `archive-discovery-runtime.php` (21)
- Updated for the moves and the new surface:
  - `oscar-taxonomy-rewrites-runtime`
  - `site-studio-home-oscars-runtime`
  - `homepage-oscar-picks-seasonal-forecast`
  - `oscars-winner-map-runtime`
  - `oscars-portal-studio-runtime`
  - `site-studio-foundation-runtime`
  - `site-studio-editorial-workspace-runtime`
  - `journal-foundation-integration-contract`
  - `article-layout-runtime` (whose Journal fixtures now carry older/newer neighbours)

## 2026-09-23 — Theme 3.2.89: The Debrief Method page

Give the signature that closes every review its own home. `page-debrief.php`
("Lunara Debrief Method" template) auto-applies to a page with slug `debrief`
and explains the three moves — Theme Echo, Counter-Program, Career Context —
with the question each answers and what each is not. The rest of the page is
live data: a specimen Debrief from the newest review carrying the full trio
(reusing `lunara_render_pair_it_with_cards()`), hero totals (reviews
debriefed, films prescribed, distinct titles), the "Debrief Canon" of films
prescribed in more than one review, and the eight most recent Debriefs. The
page's editor content renders in a "From the Desk" seat so the manifesto stays
editable without code.

`inc/debrief-method.php` aggregates every published review's pairings
(Relational Trinity movie links first, legacy text fields second — the same
precedence as the review renderer) without poster work, into the transient
`lunara_debrief_index_v1` (12 h TTL, deleted on review save/trash/delete).
New cached payload, new key; no existing cache shape changed.

Both Pair It With renderers (`inc/debrief.php` legacy and
`inc/debrief-public.php` canonical) append a "How the Debrief works" link to
their heading via `lunara_debrief_method_link_html()`. It renders only when a
published page with slug `debrief` exists and is suppressed on that page
itself, so review markup is byte-identical until the page is published.

Styles: new route-scoped `assets/css/lunara-debrief-method.css` (enqueued only
on the template, with `lunara-review-components` for the specimen cards) and a
small `.lunara-pair-cards-method` rule in `lunara-review-components.css`.
`style.css` moves to 3.2.89; the merged 3.2.88 surface pass never bumped the
header, so this also lets the canary distinguish the release from 3.2.87.

## 2026-09-17 — Theme 3.2.87: lighter assets and stable hero startup

Keep the first hero image and its responsive preload intact while deferring
later slide sources to Splide's nearby loader. Prepare adjacent slides and
distant pagination destinations when needed. Once a source is activated it
loads eagerly at low priority, avoiding a deadlock with Splide's hidden pending
images. The existing failed-image fallback now distinguishes deferred artwork
from a failed request. Review debrief posters below the article load lazily.

Give hero slides their final one-slide width in a small synchronous head style.
Before Splide initialized, the visible flex item had no width or flex basis;
its intrinsic width could differ from Splide's eventual 100% width. The seed
reserves the same width before and after startup without fixing caption height
or changing the final design.

Serve a generated non-portal shell on routes outside the Oscars portal, removing
only whole rules whose every selector requires the portal body class. Retained
rules keep their order and declarations; only empty-line indentation is cleaned
up. Portal and preview paths keep the canonical full shell. This removes
108,552 source bytes (9,719 bytes with local
gzip) without changing the matching styles. Rebuild with
`node tests/tools/build-shell-css.cjs` after editing the canonical shell; its
`--check` mode and focused parser tests detect stale generated output.

The separate live improvement enables WordPress.com's existing global edge
cache. Measured anonymous repeat archive TTFB fell from 1.68–2.06 seconds to
0.05–0.09 seconds. Measurements, limits and live/candidate distinctions are in
`PERFORMANCE-2026-09-17.md`; this theme version still requires manual deployment.

## 2026-09-17 — Theme 3.2.86: accurate Journal image selection

Align Journal card image `sizes` with the uniform grid's actual 620/900px
column breakpoints, 768px padding change, 1180px shell limit, card borders and
saved compact/editorial/showcase spacing. Browsers can select a source image
appropriate to the rendered width instead of using the retired 640/980px
breakpoints and oversized desktop estimate. Resolve preview-aware layout
configuration once per request; preserve native responsive sources, CDN
fallbacks and first-image priority.

The separate live plugin cleanup is documented in
`PERFORMANCE-PLUGIN-AUDIT-2026-09-17.md`. This source change is a branch
candidate; it does not alter the live theme until the normal manual deployment.

## 2026-09-16 — Theme 3.2.85: uniform Journal cards

Make the first Journal article the same size as the rest of the archive. All
cards use a single-column image/caption layout, equal grid-row heights, shared
headline styling and consistent caption padding. A shared label area aligns
headlines whether a card has source/trailer badges or only its section label;
footers sit at the bottom. Phone titles remain fully visible.

Remove the oversized lead layout and its extra visible kicker while retaining
the first image's eager/high-priority loading, existing provenance/trailer
output, and text-only/failed-image fallbacks. Saved density and minimum card/image
sizes remain supported; lead prominence no longer creates a differently sized
card. The first-paint guard shares its selector through native nesting to remain
within the existing 8 KiB head-CSS budget. No plugin or live settings changes.

## 2026-09-16 — Theme 3.2.84: compact Reviews and Journal openings

Condense the oversized archive introductions and stacked control panels so
readers reach the articles sooner. Reviews uses a smaller title, tighter
spacing and one flat sort/year-filter toolbar. Journal uses a short masthead,
plain desk status, and compact section/topic and sorting controls. Remove the
Journal Types/Archive Types row and redundant Desk Mix; preserve trailer
retention links independently of the removed row.

Hide the repeated Review Order and Desk Order headings while retaining authored
supporting copy. Preserve saved Studio slot order/visibility, archive queries,
article cards and existing filter links. Route styles and first-paint CSS share
the new geometry; retired Reviews panel rules keep both stylesheets within their
existing size limits. This is a theme-only candidate; release state and focused
preview evidence are in SESSION-LOG.md.

## 2026-09-16 — Theme 3.2.83: centered Oscars captions

Center all poster-card captions and Board status badges across the Oscars page,
including phone layouts. Correct the Board name selector's precedence so its
symmetric inset survives the shared typography rule instead of touching the
card edge. Card sizes, artwork and content remain unchanged.

## 2026-09-16 — Theme 3.2.82: uniform Oscars cards

The Oscars portal uses one card scale across the prediction Board, spotlights,
film entry points, latest winners and rotating winners. Artwork occupies a clean
2:3 frame; captions stay in normal flow below it, with consistent title, label
and supporting-copy sizes. Phones use compact artwork beside the caption.
Heavy shadows, zooms, backdrop overlays and the oversized full-width rotation
are removed. Embedded Academy headings and poster cards share the portal scale.

Rotating film winners now request posters rather than replacing them with
landscape backdrops. The rotating-showcase cache moves to v4; invalidation keeps
both v4 and retired v3 keys. Editorial content, section order and public controls
are retained. The route stylesheet stays within its existing 56 KB ceiling by
retiring superseded marquee and compact-card rules. This is a theme-only release.
Release status and focused visual evidence are in SESSION-LOG.md.

## 2026-09-16 — Theme 3.2.81 / Academy 2.7.86 completion follow-up

Theme: the Academy dossier editor now checks the real canonical plugin reader,
correcting its false Unavailable state. Both native carousel controllers honor
reduced-motion changes immediately, preserve an explicit user pause, and prevent
hover/focus/visibility events from restarting an active touch or hidden tab.
Disabled autoplay exposes a disabled control. Reviews control styling lives in
the cacheable archive asset; the new browser regression uses shipped styles.
The earlier 3.2.81 shared Pause/Play, target sizes and labels remain included.

Academy: shortcode-only database pages receive their styles and table scripts
when needed. Embedded layout and explicit autoload values use WordPress's
shortcode parser rather than loose attribute matching; autoload survives the
renderer argument allowlist. Unrelated `?view=table` parameters no longer load
DataTables on entity/index/ballot/Tracker V2 pages. Ballot and Tracker V2 assets
load independently when a page also contains the database. Public record data,
stored settings and cached payload shapes are unchanged.

Parsing reference: [WordPress shortcode attributes](https://developer.wordpress.org/reference/functions/shortcode_atts/).
Validation and release status are recorded in SESSION-LOG.md. These changes are
candidates; verified production remains Theme 3.2.80 / Academy 2.7.85.

## 2026-09-14 — Theme 3.2.81 shared carousel controls

The Reviews companion rail and the Oscars rotating-winners rail now share the
same reader-facing playback contract. Each rail has arrows, keyboard and touch
navigation, a visible Pause/Play control, and 44px hit targets while keeping its
compact cinematic marks. Hover and keyboard focus pause automatic movement;
touch gestures resume cleanly, and reduced-motion visitors receive a paused,
disabled autoplay control. The Oscars control announces its own rail instead of
using the homepage Oscar Picks label.

This release changes presentation behavior only. It does not rewrite article
content, saved selections, artwork metadata, ordering or Site Studio settings.
Deployment remains manual through WordPress.com after the candidate is merged.

---

## 2026-09-14 — Theme 3.2.80 Oscar carousel playback controls

Oscar Picks now has a persistent, keyboard-sized Pause/Play control alongside
its arrows and pagination. The shared scroll controller keeps that state
truthful, pauses while the reader hovers or focuses the section, resumes after
touch gestures, and preserves reduced-motion behavior. Pagination indicators
retain their compact visual treatment while providing 44px hit targets.

Oscar Facts now uses the same visible playback control through its Splide pilot.
Readers who request reduced motion see the paused state and cannot re-enable
automatic movement. The Facts and Picks controls retain their readable mobile
layout, and the new runtime checks cover normal/reduced motion at phone and
desktop widths. Existing selection, artwork, ordering and copy remain
unchanged. Deployment remains manual through WordPress.com.

---

## 2026-09-13 — Theme 3.2.79 reader navigation and editor ownership

Journal gallery controls disable when all images fit and at the unavailable
start/end direction. Scroll, keyboard movement, resizing, image loads and content
changes refresh the state. Both JavaScript and CSS respect reduced motion.

Opening Search without a query now shows a search invitation and zero matches,
instead of treating the outer WordPress page or homepage query as results. Normal
command/native searches retain their own results and counts; an executed query
with no matches retains its recovery explanation and destinations.

The Search dialog keeps Tab and Shift+Tab inside its current visible controls,
including updated results and filters. Escape, Close and backdrop dismissal
return focus to the invoking control. Closing makes the dialog inert immediately;
canceled opening/closing callbacks prevent rapid actions from focusing a hidden
input or hiding a reopened dialog. Native search links/forms remain usable.

The six former Footer Customizer controls and setting registrations retire
together, preserving saved values while closing the writer that bypassed shared
History. Footer Control Desk handoffs now open Site Studio. The Journal reading
guide opens article presentation and a published article preview; the separate
Journal Defaults controls remain available.

## 2026-09-13 — Academy 2.7.85 entity category eras and category actions

Film, person and company pages now delegate display names to the canonical
ceremony-aware formatter. History rows use their own ceremony, latest-result
chips use the latest ceremony, and each category summary uses that category's
latest credit. This preserves historical Art Direction and Sound Mixing while
modern credits display Production Design and Sound. Canonical IDs, links and raw
cached rows remain unchanged. Category history actions have 44px minimums at
their original desktop and phone inline rules, paired with Theme 3.2.78's shared
action corrections. PR #30 merged after green CI; deployment remains manual.

## 2026-09-13 — Theme 3.2.78 shared accessibility and Academy actions

The shared header now owns the only main landmark across live Review, Journal,
ordinary article, archive, film/person and assigned Hub templates. Twelve inner
wrappers become neutral containers with their IDs, classes and content intact.
The change preserves article/archive geometry and existing editor preview hooks.

Academy actions retain 44px touch targets through the full theme/plugin cascade,
including mobile ceremony actions, category buttons and decade navigation. The
older theme declarations that reduced these controls to 40px are corrected at
their original owners. Companion Academy entity category-label work is released
separately by the plugin; the theme does not rewrite database category identities.

## 2026-09-13 — Theme 3.2.77 footer and recovery editors

Footer navigation joins Site Studio with three ordered link lists. Choose built-in
destinations or custom URLs, change labels, hide links and drag or keyboard-order
them. Existing navigation stays inherited until explicit Apply. Copy-only changes
do not adopt the lists; custom empty lists remain empty. Built-in URLs resolve from
their current owners, and Footer links provide 44px targets with long-label wrapping.
Link rows stay compact until expanded; visible drag grips and keyboard movement
controls remain available. Links-only previews preserve unchanged legacy footer
copy exactly as Apply does.

Search gains kicker, empty-search heading and excerpt-length controls. An explicit
switch activates a custom empty-search heading so previously dormant saved text
does not suddenly appear. Results and Search start previews share the same private
token. The new 404 Recovery editor controls the existing explanation, guidance and
recovery destination independently, with a real private 404 preview.

Both surfaces use shared Preview, Apply, Discard and History. Exact older Footer
and Search revisions preserve fields they never owned; old authenticated previews
keep their limited scope. Invalid partial saves and competing Classic/Customizer
writers cannot overwrite current settings. Search links to the canonical Journal
archive; 404 forms use the canonical Search route. Search, 404 and generic pages
retain one main landmark. Search cards wrap long titles, narrow empty-result
panels fit their container, and configured excerpts and recovery copy remain
fully readable instead of being cut off by the old three-line CSS clamp.
Recovery forms and their inputs explicitly fit their containing panel, preventing
native browser input sizing from expanding narrow Search and 404 layouts.
Existing mobile presentation remains the baseline.

Oscar Pick and Fact category routes also receive a narrow rule-order correction.
WordPress's generated attachment rules previously matched those URLs before their
taxonomy rules. Taxonomies now register first; an existing-rules compatibility
filter promotes only the affected saved taxonomy rules ahead of the overlapping
attachment rules. It preserves unrelated routing precedence and does not generate
missing rules, write options or flush rewrites. Public route acceptance follows
deployment.

## 2026-09-13 — Theme 3.2.76 shared editors and article presentation

Latest Reviews joins the existing Home carousel editor with independent
Automatic/Manual selection, portrait artwork, overrides and the shared Preview,
Apply and History workflow. Automatic uses six newest published reviews by
publication date. Existing block presentation remains active until Apply; then
the old block inspector hands off to Site Studio. Restoring the original missing
option restores that legacy presentation. Poster artwork uses the canonical
Review Card / Poster owner, including `_lunara_tmdb_poster_url`.

Journal article presentation adds headline size, image fit/focal point and three
metadata switches through seven canonical settings. Its private preview resolves
a current published Journal article. Full-image framing receives the uncropped
attachment with responsive sizes/srcset, not a hard-cropped hero derivative.
Article writing and image selection retain their article-editor owner.

Academy pages gain all 14 existing dossier controls, including complete preset
packages, with representative Ceremony, Category, Film and Person previews.
Private preview tokens allow only those fixed public routes. Old save forms and
preset helpers cannot compete with the shared transaction owner.

Review and Journal articles use their available mobile reading width, stable
artwork and consistent spacing. Long headlines/links wrap; gallery controls have
44px targets and metadata no longer displays duplicate separators. Journal's
16KB of static article geometry moves from repeated HTML into a synchronous,
versioned route stylesheet at the same cascade position. Private presentation
variables stay inline; Boost/Rocket exclusions preserve delivery.

Header Command now owns one Search action, accurate current-page/section state,
44px controls and a visible no-JavaScript navigation fallback. It no longer
rewrites unrelated menus by route. Search keeps a usable canonical link if its
overlay cannot load. Public acceptance follows Dalton's manual deployment.

## 2026-09-13 — Academy 2.7.84 category names and mobile dossiers

Category discovery displays Production Design and Sound, including modern slug
aliases that retain the canonical Art Direction and Sound Mixing identities.
Dated ceremony output keeps historical category names; category indexes use the
current names. Ceremony rollups use a new cache version and retire both versions
through the existing invalidation path.

Ceremony, category, film and person pages gain readable phone titles, 44px
actions, compact statistics and bounded portraits. Saved image fit and focal
points continue to control artwork. Existing desktop composition and all
canonical data remain intact. Plugin PR #29 merged; public acceptance follows
Dalton's manual deployment.

## 2026-09-13 — Theme 3.2.75 Oscars Winner Controls

The Oscars inspector adds Winner sections for the latest ceremony and rotating
winner cards. Seven existing settings join the shared Preview, Apply, Discard
and History workflow, with desktop and mobile controls.

- Edit the latest-winners fallback heading and ceremony link text. The ceremony
  name normally supplies that section's heading; the control explains when the
  fallback appears.
- Edit the rotating-winners kicker, heading, ceremony link text, card count and
  time between advances. The editor shows seconds, including the live default
  of 7.2; storage remains exactly 7200 milliseconds. Zero turns automatic
  advancing off. Count remains bounded from 4 to 16.
- Private preview candidates reach the actual page reader, including the card
  count and carousel timing. Saved theme mods remain the only storage owners.
  Reads preserve existing presentation; old revisions and preview tokens retain
  current values for fields they never owned.
- Retire the seven equivalent Customizer controls and registrations without
  deleting stored values. Remove the obsolete Portal inspector Classic shortcut.

The existing ceremony data, category membership, visibility controls, artwork
and responsive carousel behavior remain with their current owners. Automatic
advancing still respects the existing desktop and reduced-motion conditions.

## 2026-09-13 — Theme 3.2.74 Oscars Navigation Editor

The Oscars portal brings its three Hero button labels and four Quick Start
cards into Site Studio. These controls join the existing private Preview,
Apply, Discard and History workflow, including desktop and mobile previews.

- Hero buttons keep their existing destinations and expose their visible labels.
  Blank candidate labels use the shipped text on Apply; reading existing saved
  settings does not rewrite them.
- Each named Quick Start card has visibility, kicker, title, copy and URL
  controls. Empty URLs inherit their existing destination; hiding a card keeps
  its saved text. The cards retain their established order and artwork.
- The provider reads and writes the existing 23 theme mods. Opening the editor
  does not save defaults over existing content. Older revisions that lack these
  fields retain current navigation settings when restored.
- The live Oscars template reads private preview candidates for these fields.
  Field-specific validation opens the relevant card disclosure and focuses the
  control that needs attention. Equivalent Classic controls and their write
  registrations are retired; the existing stored theme mods remain intact.
- Archive image metadata retry buttons now respect their hidden state even
  when WordPress button styling supplies an explicit display rule.

Winner presentation controls remain a separate Oscars migration. This release
does not change public card layout, artwork ownership or published articles.

## 2026-09-12 — Theme 3.2.73 Archive Artwork

Reviews and Journal bring Gallery and Continue reading into the shared Site
Studio inspector. Both use the existing archive provider settings, revisions,
private Preview and Apply. Opening the editor does not alter saved content.

- Gallery: choose up to twelve Media Library images, drag or keyboard-order
  them, and edit headings, alternate text, captions, links and attribution.
- Continue reading: reorder the three existing cards, choose their destinations
  and visibility, and adjust optional artwork and the supported card copy.
- Image controls match the public 16:9 cover frame and focal point. Unsupported
  fit and zoom settings are absent. Clearing a continuation image retains its
  text and destination; removing a gallery image removes that gallery row.
- Private metadata uses the same image derivative as the public archive.
  Unavailable or unreadable attachments return a warning without private
  metadata. Pending image requests and picker callbacks cannot restore stale
  values after Preview, Discard or History changes the editor state.

The canonical providers retain validation, cache invalidation and revision
ownership. Existing article artwork and story-selection rules remain intact;
this release adds archive artwork controls, not per-article image overrides.
Home and Oscars remain on the shared-editor work list for their remaining
capabilities. Verification covers both archive workflows and mobile inspectors.

## 2026-09-12 — Theme 3.2.72 Mobile Layouts

Home, Reviews, Journal and Oscars now own their mobile geometry instead of
inheriting conflicting desktop or historic Boost rules. The saved story choices,
editor transactions and artwork sources stay compatible.

- Home: phone Hero artwork uses a stable 16:10 frame above a midnight reading
  panel. Full headlines, excerpts and buttons stay readable. Arrows, Pause and
  pagination occupy separate rows with 44px targets; Journal carousel controls
  use the same separation. Tablet and desktop retain their cinematic overlays.
- Reviews: one set of 16px gutters, compact wrapping filters and usable year
  controls replace the oversized nested toolbar. Explicit root width prevents
  the old critical CSS from narrowing the archive during first paint. Long
  phone card titles can grow naturally. Retired public-command CSS is removed.
- Journal: compact filters and a single spacing rhythm bring current stories
  forward. Phone counters are hidden; full article headlines and natural card
  heights accompany stable 16:10 artwork. The critical seed matches the route.
- Oscars: ordinary words no longer hyphenate, prose cards stack, and the wider
  two-column poster wall retains portrait art. Duplicate phone statistics are
  hidden, while command links and actions use compact, readable groups.

Verification uses actual published markup and its historic CSS alongside the
candidate, real artwork visual review, browser geometry, no-JavaScript reading,
late stylesheet delivery and targeted mutation checks. Local browser previews
are candidate evidence; production acceptance follows manual deployment.

## 2026-09-12 — Theme 3.2.71 Reviews Opening

The Reviews page opens with a compact title and introduction. The public
Reviews Command statistics and its navigation buttons are removed, so the
opening no longer presents archive administration ahead of the films. The
existing saved title, description, section visibility and order still apply.
Director archives use the same compact treatment and keep their own identity.

The route stylesheet and first-paint critical CSS agree on the single-column
layout, with a 32–48px heading, readable copy and no large framed backdrop.
Long titles wrap on mobile. The lead review and archive selection remain
unchanged; a hidden introduction retains the accessible page heading.

Classic no longer exposes the eight labels belonging to the removed panel.
Their saved values and revision schema remain compatible, and ordinary editor
saves preserve those values. Home, Journal and Oscars are outside this change.

Verification covers actual rendered normal, empty, director and hidden-intro
pages, mobile and desktop geometry, no-JavaScript reading, retained editor
values, and the existing stylesheet delivery checks.

## 2026-09-12 — Theme 3.2.70 Archive Story Selection

Reviews and Journal gain a shared Stories inspector in Site Studio. Editors can
choose a published lead, search by title or ID, and drag or keyboard-order up to
24 priority stories. The remaining archive stays available. Automatic uses
publication dates; Reviews' automatic opening no longer lets an older curated
story displace the newest review. Journal's existing shared-homepage-pin mode
is explicitly identified as legacy behavior.

Manual choices survive mode changes. Unavailable priority stories stay visible
as warnings in the editor and are skipped publicly. A missing or unavailable
manual lead blocks Preview and Apply until replaced or switched to Automatic.
Existing story rules remain active until the editor explicitly adopts the new
controls; changing only Content or Layout does not change selection behavior.
Existing query filters and sort scopes remain intact.

The shared inspector uses canonical archive configuration, review pin ownership,
private Preview, Apply, Discard and revision transactions. Selection metadata
respects the same permission boundary and avoids disclosing unpublished content.
The mobile inspector uses the existing shared controls and busy-state guards.
Home and Oscars retain their existing editors; archive artwork/gallery controls
and the broader public layout pass remain separate work.

## 2026-09-12 — Theme 3.2.69 Page Workspaces

Site Studio now starts with Home, Reviews, Journal and Oscars. Contextual links
keep each page's editors together, while the complete searchable directory is
available under All editors and tools. Home is the default destination when
authorized. Its section rows link directly to the Hero, Journal, Method, Oscar
Picks and Facts editors. Existing permissions, unavailable-destination feedback,
safe URLs, keyboard access and mobile target sizing remain enforced.

The new links share busy-state freezes and unsaved-change confirmation with the
existing directory. Reviews and Journal now put all page geometry under Layout,
rather than implying that height and spacing affect only mobile. Content and
Layout labels align with the portal and homepage Oscar inspectors; History uses
one shared label. Preview and Apply retain their existing private-preview and
save transactions, and revision storage is unchanged.

This release changes editing navigation and control grouping, not saved public
presentation. It does not yet migrate archive lead/curation/gallery controls or
the remaining Oscars portal tools from their existing owners. The measured gaps
and next delivery sequence are recorded in `docs/SITE-EXPERIENCE-STANDARD.md`.

## 2026-09-11 — Theme 3.2.68 Oscar Artwork Controls

Homepage Oscar Picks and Facts now share the image controls already used by
Hero, Journal and Method: Media Library selection, source reset, full-image
fit, focal point and zoom. Each placement retains its framing independently of
the article and of its automatic, manual or existing lineup. Preview, Apply,
Discard and revision restore use the existing private workspace transactions;
restoring an older revision removes the newly introduced override setting.

Both public renderers consume the same attachment resolver as the editor.
Explicit framing uses the original image's aspect ratio instead of a previously
cropped thumbnail. Mobile Facts now use uncropped responsive sources in stable
16:10 frames, with portrait originals contained by default. Desktop placements
without an override retain their existing treatment. Fact verification and held
visual rules still apply, and a missing custom image never silently substitutes
the source. The keyboard focal controls and stale Media Library callbacks receive
browser coverage alongside the public mobile layouts. Facts remain stacked and
readable when JavaScript is unavailable; the existing carousel controllers claim
slide visibility only when initialized.

Homepage CSS indentation was compacted to keep these fixes inside the existing
60 KiB stylesheet budget; no selectors or declarations were removed for size.

## 2026-09-11 — Theme 3.2.67 Stable Site Studio Viewports

The shared Preview / Apply workspace now keeps a stable device viewport:
1440 by 900 for desktop, 768 by 1024 for tablet, and 390 by 844 for mobile.
Long pages scroll inside the preview. Previously, the parent copied the page's
scrollHeight into the iframe height. Viewport-sized heroes then grew with that
height, causing repeated resizing and distorted artwork. The live Journal
editor reached over 377,000 pixels before this correction.

The correction applies to every shared Site Studio editor, including Hero,
Journal, Oscar Picks and Facts. The scaled canvas fits the inspector column;
switching devices, opening a private preview and returning from Apply retain
the chosen dimensions. A browser regression exercises a viewport-sized image
above long content, keyboard access to the footer, narrow admin layouts and
both ResizeObserver and its resize fallback. No public image rules or article
content change in this release.

The local interactive preview helper also remaps PHP's escaped JSON URLs to
localhost, so its sample editors start with the same strict origin checks.

## 2026-09-10 — Theme 3.2.66 Site Studio Bootstrap

Site Studio now sends typed configuration with `wp_add_inline_script` and
HTML-safe JSON before its workspace and private-preview scripts. WordPress
`wp_localize_script` converts top-level scalars to strings, turning the numeric
protocol versions into text. Strict validation then disabled the editor before
Preview or Apply could run. The correction covers the shared workspaces,
including Homepage Oscar Picks and Facts, and their private preview bridge.

Protocol validation, authorization, saved lineups and public layouts remain
intact. The PHP harness now reproduces WordPress's actual localization behavior;
the Oscars browser fixture executes the emitted configuration script instead of
rebuilding it. This exposed the original failure before the fix was applied.
The scalar conversion is documented in
[WordPress's script localization implementation](https://developer.wordpress.org/reference/classes/wp_scripts/localize/).

## 2026-09-10 — Theme 3.2.65 Homepage Oscar Lineups

Homepage Oscar Picks and Oscar Facts now have separate Site Studio workspaces
using the shared Preview / Apply / Discard and revision history workflow.
Legacy preserves the existing selection rules; Automatic uses the newest
published eligible records; Manual retains its list when switching modes.
Search, add, remove, drag and keyboard Move controls arrange each lineup.
Picks filter by ceremony year. Private, deleted, wrong-type and unavailable
selections are skipped and flagged; empty Manual lineups hide the section.

Both workspaces control heading, label, supporting text, button text, count,
rotation interval in seconds, density and card height. The real desktop,
tablet and mobile preview consumes only the private candidate. Apply writes
canonical theme mods through the existing verified transactions; revision
restore retains missing keys as well as values. The previous Homepage Picks
curation panel links to these editors and its old writer becomes inert while
the shared editor module is available. Pick/Fact article authoring and artwork
framing remain in their existing editors; the Academy database is unchanged.
The existing 3.2.64 mobile artwork treatment remains in place.

The live renderers are the uniquely defined Picks/Facts functions in
`functions.php`; these changes do not edit the dead guarded Oscars Portal
renderer. Public output remains server-rendered. One-item rails stay static,
and the existing carousel controllers honor zero rotation and reduced motion.

### Core 0.8.11 companion fix

Live Core 0.8.10 diagnostics identified OMDb failures before TMDB was reached.
Review artwork now queries TMDB directly using exact canonical IMDb identity,
with a separate artwork cache. `_lunara_tmdb_poster_url` and backdrop metadata
retain the existing Auto / Custom / Off rules. Full Movie enrichment still
uses its existing provider contract. A nonce-protected Retry movie artwork
button queues one Review without submitting its article editor; duplicate
queued/running work is suppressed. Artwork Audit needs TMDB credentials only.
Core PR #34 is merged. Missing production sources still require a successful
retry after the new Core deployment; this code change is not live proof.

## 2026-09-10 — Core 0.8.10 Review poster source and safe film lookup

Automatic Review cards now prefer `_lunara_tmdb_poster_url` over older local,
Dossier or featured artwork. Custom and Off retain their meaning. Missing or
malformed provider URLs fall back normally, and deleted attachment pointers
no longer stop the source chain. The existing theme already consumes this
Core resolver for Review cards and homepage Review artwork.

Canonical IMDb metadata written after `save_post_review`, including REST
creation, now queues artwork hydration. Obsolete queued identities stop before
provider calls. Failed provider requests retain a fixed, redacted explanation
in Review Image Studio; raw provider errors and credentials are never stored.

The Classic Review Debrief film importer contained a nested form: its lookup
submit button could save the parent Review. Lookup now uses detached controls
and explicit click/Enter handlers. It cannot submit the Review when the editor
script is absent. Invalid lookups clear the old candidate. Core is 0.8.10 in
both plugin header and runtime; no theme version change is needed.

Validation: 24 Core regressions, 50 PHP/5 JS syntax checks, 6 CSS brace checks,
four caught mutations, and local browser checks of actual PHP-rendered markup.
Theme Review Image Studio integration and all homepage carousel contracts
also passed. Core PR #33 merged as `d22f18ef86bbe8516f40462d13fa2207171ddcbc`.
Deployment and the existing six missing-source Reviews remain separate gates.

## 2026-09-10 — Theme 3.2.64 Shared Presentation Editors and Mobile Cards

Homepage desktop/mobile order and Reviews/Journal archive order now reuse the
shared drag and keyboard controls. Order changes retain visibility and the
other Homepage layout. Method and Oscars Portal join the common Site Studio
workflow for Preview changes, Apply changes, Discard changes and revision
history; they do not introduce another save controller.

Method gains bounded published-Review search, Automatic/Manual selection with
retained manual choices, current source artwork, and the shared image chooser.
Replace image, Remove image and Use source image work with focal point, fit and
zoom. The framing guide follows the actual desktop section. Public and private
renderers consume the same values; the decorative backdrop stays hidden through
820px. Existing five-field revisions restore exactly and remove newer overrides.
Legacy public fallback survives until Apply; an applied empty or unavailable
Manual selection hides Method and warns in its editor. Private titles remain
private, late callbacks are rejected, and failed saves preserve unsaved work.

Oscars Portal keeps its existing canonical theme mods, option, revisions and
owner-bound preview tokens inside the shared workspace. Its eleven-section
rail supports drag and keyboard order, direct visibility controls and derived
states: the board is content-driven and navigator visibility follows doors.
The inspector covers existing identity copy and all seven presentation controls.
The active page-oscars.php composer receives the private candidate and section
markers. Covered old forms/writers redirect to Site Studio; supplemental Classic
controls and Academy data tools remain available.

Mobile Journal cards in the legacy homepage layout put stable artwork above
full-width text and readable headlines. Homepage Oscars cards stay within their
panel, show one full card per view, and use original portrait artwork inside a
consistent frame. Arrows and dots sit above the cards. Next reaches the final
card before wrapping, and arrow/keyboard motion respects reduced motion.
Desktop retains its existing landscape presentation. These layout repairs do
not change saved selections or adopt the new Journal carousel automatically.

Homepage Oscar Picks/Facts curation, Review authoring, Journal Desk and Academy
authoring remain later editor migrations. Guide: `docs/PRESENTATION-EDITORS.md`;
standard: `docs/EDITOR-STANDARD.md`; implementation plan:
`docs/superpowers/plans/2026-09-10-presentation-editor-migration.md`.
Release gates and deployment status are recorded in `docs/SESSION-LOG.md`.

## 2026-09-08 — Theme 3.2.63 Shared Carousel Editing

Hero Carousel and Journal Carousel now use the common Site Studio controller
for Preview changes, Apply changes, Discard changes and revision history.
The carousel adapter owns selection and fields; it no longer implements a
second save/preview workflow. Failed saves retain the draft, edits mark previews
stale, and discarded or restored candidates reject late picker/search responses.
If Preview interrupts a metadata read, the editor resumes it after the request
finishes; restored settings cannot remain stuck on cached or loading artwork.

Automatic shows the actual six newest eligible stories with artwork and dates.
Use this lineup in Manual explicitly copies that lineup and confirms replacement
of an existing list. Manual rows have thumbnails, drag ordering, Move up/down,
Remove story and expandable image/text controls. Shared image controls offer
Media Library replacement, source reset, click/keyboard focal position, fit and
zoom. The framing guide follows the private page preview's image dimensions when
available; copy previews update while typing. No changes rewrite source articles.

Editor metadata and public delivery use the same canonical artwork resolver.
Hero keeps the Review Image Studio hero backdrop, with card artwork as a fallback
only when the automatic hero slot has no image. Explicit off and empty custom
image choices are respected. Requested unavailable attachments clear stale
editor URLs; inaccessible unpublished titles remain generic. Reads and private
previews preserve saved presentation until Apply; each carousel keeps independent
settings and exact revision restore. Public playback and layout remain unchanged.

This is the first editor migration. Other Site Studio panels share the action
labels and workflow; remaining presentation/media fields and the Review, Journal
Desk and Academy authoring editors migrate in later releases. Lunara Method and
Oscars composition are unchanged. Guide: `docs/HOMEPAGE-CAROUSELS.md`; standard:
`docs/EDITOR-STANDARD.md`; implementation plan:
`docs/superpowers/plans/2026-09-08-shared-editor-controls.md`.

Validation: 92 theme contract scripts; final combined carousel gate with 40
settings/metadata, 149 editor browser, 26 delivery and 29 public browser checks;
seven mutations plus the final timing regression verified failing before its
fix; repository syntax and both task/final code reviews passed. Authenticated
WordPress acceptance and the public canary follow Dalton's manual deployment.

## 2026-09-07 — Theme 3.2.62 Independent Homepage Carousels

Theme-only candidate. Site Studio > Homepage gains separate Hero Carousel and
Journal Carousel panels. Automatic selects the six newest eligible published
articles; Manual preserves an ordered selection with image, framing and copy
overrides. Hero includes reviews and Journal; Journal includes Journal only.
Seven-second autoplay is independently configurable. Apply is the explicit
adoption boundary; legacy presentation and stored settings survive until then,
with private previews and exact revision restore through the existing Studio.

The applied Journal lane uses consistent three/two/one-card layouts. Both
carousels support keyboard, arrows, swipe, pause/play and reduced motion.
Unavailable selections are retained in the editor but skipped publicly; empty
manual sections hide and single stories remain static. Missing artwork uses a
shared placeholder. The hero preload follows the same adopted source, including
empty/single decks. Request memoization is invalidated on content/settings edits;
there is no new persistent payload cache. Legacy carousel controls redirect to
the new owner after adoption. Lunara Method and Oscars composition are unchanged.

Implementation and acceptance: `docs/superpowers/plans/2026-09-07-home-carousels.md`.
Runtime contracts cover delivery, settings, preview isolation, revision restore,
the editor and responsive browser behavior. Release identity advances to 3.2.62.

The adopted hero keeps maximum-length headlines readable on mobile and the story
button inside the hero. The existing Studio workspace test now holds mocked
requests open until its busy-state assertions finish; this removes timing races
without changing product behavior or weakening those assertions. The control
guide is `docs/HOMEPAGE-CAROUSELS.md`.

## 2026-09-07 — Theme 3.2.61 Oscars Portal Studio Presentation Controls

Theme release. No companion plugin release.

- **The Studio reaches presentation parity with the archive studios.** Reviews
  and Journal each carry seven presentation settings; the Oscars Portal Studio
  carried three. It now carries seven: the existing section gap, hero minimum
  height and card minimum height, plus a **winner portrait minimum width**
  (the 3:4 grid 3.2.59 introduced) and three rhythm choices — **grid density**
  (standard / compact / showcase), **hero prominence** (balanced / feature the
  copy / feature the image) and **poster wall rhythm** (standard / gallery /
  dense, moving the 2:3 tile floor between 150 and 230 pixels). The poster
  wall, the hero and the winner portraits were all built in 3.2.57–3.2.59 and
  could until now only be changed by editing CSS and shipping a release.
- **`card_min_height` was an inert control and had been since it shipped.** It
  was stamped onto the portal root by two separate emitters and read by
  nothing: no seed rule, no route rule, no template. Moving the slider
  validated, saved, wrote a custom property, and changed no pixel. It now
  governs the minimum height of the link, spotlight and research card grids.
  This is the same defect class as the winner map that never reached the
  portal in 3.2.53 — a value produced and never consumed — and the contract
  now pins every emitted property as also consumed, so it cannot recur
  silently.
- **Rhythm choices map to custom properties, not to class-multiplied rules.**
  Each choice resolves through a small value map in
  `inc/oscars-portal-critical.php` to exactly one declaration on
  `#primary.lunara-oscars-portal`. A ruleset per choice would have multiplied
  the route sheet, which sits under a hard 56 KB ceiling with roughly 4 KB
  free. The Oscars ledger route already used this approach; the portal now
  matches it. The **route sheet is unchanged at 53,293 bytes**; only the
  route seed grew, by 413 bytes.
- **One emitter, not two.** `inc/oscars-portal-critical.php` and
  `page-oscars.php` each carried their own copy of the property list and the
  provenance gate, so a new control had to be added twice and any divergence
  between them would have been silent. Both now call
  `lunara_oscars_portal_variable_declarations()`; the template stamps the
  string it returns and the seed wraps the same string in its selector. The
  contract pins that the template carries no second copy.
- **Fail-closed, unchanged.** Variables still emit only inside an authorized
  private preview or after an explicit Studio save, and the emitter is
  all-or-nothing: one missing, non-scalar or unmappable value emits nothing at
  all, so a site falls back to the shipped clamp geometry rather than a
  half-stamped root. An unrecognized rhythm choice is rejected by validation
  rather than stored, because a stored-but-unmappable choice would blank every
  other saved setting.
- **Contracts.** `tests/oscars-portal-fluid-contract.ps1` now pins, for all
  seven properties, that each is both emitted and consumed; that the Studio's
  offered choices and the seed's value maps are the same sets; and that
  `page-oscars.php` holds no second property list.
  `tests/oscars-portal-studio-runtime.php` gains the full presentation key
  inventory, the rhythm defaults, per-choice emission for every choice of
  every control, rejection of an unrecognized choice, and refill-from-default
  for an absent one. Eight mutations went red — a property emitted but not
  consumed (twice), `card_min_height` returned to inert, a seed map missing a
  validated choice, a Studio choice the seed cannot map, the template
  regrowing its own list, the sanitizer accepting an unknown choice, and the
  hero prominence property dropped from the emitter — and all were restored
  byte-exact.
- **Not changed.** No template markup, no route stylesheet, no plugin, no
  public copy, no default value: a site that has never saved the Studio
  renders byte-identically to 3.2.60, and a site that has saved one keeps its
  three existing numbers with the four new controls at their shipped defaults.

---

## 2026-09-07 — Theme 3.2.60 Oscars Hero Backdrop

Theme release, one fix. Follows Theme 3.2.59 within hours, because the
live site showed what the offline render could not.

- **The hero now drifts, on the page that is actually live.** 3.2.59 put
  the lighter hero gradient and the `has-backdrop` class into the hero in
  `inc/oscars-portal.php`, and the shell's `lunara-oscars-hero-drift`
  animation keys off that class. But `/oscars/` renders through
  `page-oscars.php`, whose slot composer carries its own hero markup; the
  `inc/oscars-portal.php` renderer is not the live one for this route.
  So 3.2.59 shipped with the old near-opaque 120deg gradient and no
  `has-backdrop` on the hero, and the drift never fired. 3.2.60 moves
  both into `page-oscars.php`: the 112deg gradient that lets the backdrop
  read through its middle, and the class on the `lunara-oscars-portal-slot-hero`
  section when a backdrop is set. `functions.php` still carries a
  `function_exists`-guarded dead copy of the older renderer with the old
  gradient; it is dead code and was left alone, as `CLAUDE.md` warns.
- **Contract.** `tests/oscars-portal-fluid-contract.ps1` now pins the
  template, not just the shell: the hero section must stamp
  `has-backdrop`, must carry the 112deg gradient, and must not keep the
  120deg one. The prior pin only proved the shell had a keyframe to run.
- **How it was found.** 3.2.59 went live at 17:36 UTC
  (`3.2.59+20260907-173613`); the canary returned GO on all three reads
  and both sentinels. The live HTML then showed 28 art spans on the
  board, `FRONT RUNNER` labels, backdrop and poster-backdrop classes on
  the rotation, and zero plugin hub duplicates (Academy Awards Database
  2.7.83 live), but a hero section with no `has-backdrop` and the 120deg
  gradient. A computed-style probe of the live HTML rendered offline
  confirmed `animation-name: none` on the hero and, for the record, a
  marquee card at 1,278 of 1,284 pixels, one slide per view.
- **Not changed, deliberately:** Jetpack Boost's inline critical CSS for
  the route is still the pre-3.2.58 snapshot (135,541 bytes, nine
  `1180px !important` rules) and still needs regenerating from Jetpack
  Boost → Critical CSS. Also unchanged: everything else in 3.2.59.

## 2026-09-07 — Theme 3.2.59 Oscars Portal Poster Wall

Theme release. No companion plugin release; Oscars Ledger 2.7.83 (already
on `main`) remains the plugin side of this portal.

- **The prediction board is a poster wall.** Theme 3.2.58 made the board a
  grid of text tiles. Dalton looked at it and said the page needed pictures
  and dynamism, not blocks of text and negative space. Each pick is now a
  2:3 poster tile with the art behind the copy: the status chip top-right,
  the category beneath it, the call at the foot over a legibility gradient.
  Tiles lift on hover, a won pick gets a gold ring, a lost pick desaturates.
  The tile art is resolved in `inc/oscars-portal.php` by
  `lunara_oscars_pick_visuals()` in this order: the pick's own thumbnail
  (pick photo), then the person's headshot (portrait) from the Academy
  Awards Database's local `nm…-profile` attachments, then the film's poster
  from its local `tt…-poster` attachment, then the thumbnail of a matched
  review or movie post. Nothing on the render path ever fetches remotely;
  every lookup reads local attachments and the plugin's existing caches,
  and the result is memoised in a 12-hour transient keyed to the picks'
  modified times, invalidated when a pick is saved or the plugin imports.
- **Picks can pin their IMDb ids.** The pick editor gains two fields,
  `_lunara_pick_imdb_id` (a `tt` id) and `_lunara_pick_person_id` (an `nm`
  id), sanitised by `lunara_oscar_pick_sanitize_imdb_id()`. When they are
  empty the resolver falls back to the ids in the pick's Oscar entity URL,
  then to a person-name index built from the last eight ceremonies'
  rollups and ballot ledgers, then to an exact-title match against the
  site's movie and review posts. Saving a pick schedules a one-shot warm
  30 seconds later so its art is ready before the next anonymous view.
  The status label now reads `FRONT RUNNER`, not `FRONT_RUNNER`.
- **Ceremony winners are portraits.** The 98th Academy Awards block was a
  row of tiny headshots beside text. Each winner card is now a 3:4 portrait
  with the category, name and film laid over the lower third; winners
  without a photo keep a plate at the same size so the grid never staggers.
  Six across on desktop, auto-filled at 150 pixels on tablet, two across on
  a phone. Rules are scoped to `.lunara-ceremony-winners-grid` so the
  homepage winner cards are untouched.
- **The rotation is a marquee.** "Ceremony Winners in Rotation" showed
  three tall, mostly empty cards per view. It is now one 21:9 slide per
  view: the film's TMDB backdrop across the whole slide (or its poster,
  blurred, when no backdrop is cached), the winner's portrait inset at 3:4,
  the copy over the image. The existing carousel script steps one slide at
  a time and autoplays above 900 pixels, so the block finally moves on its
  own. The rotation card in `page-oscars.php` hands the image to CSS
  through `--lunara-card-backdrop` via `esc_url`. Where the shell's
  three-up flex basis outranked the route sheet, the marquee rules now
  carry the section class so they win on specificity, not on hope.
- **The hero drifts.** The hero backdrop gradient was so dark the image
  behind it never read. It is lighter across the middle, the section gets
  a `has-backdrop` class when an image is set, and the shell animates the
  background position over 46 seconds (`lunara-oscars-hero-drift`), off
  under reduced motion. The four ledger doors zoom their backdrop on hover.
- **A daily warm for the images that were never there.** Hero, door and
  rotation backdrops were blank on the live page because the plugin's TMDB
  cache is only filled when `$allow_remote` is true, which only the admin
  importers pass. `lunara_oscars_portal_warm_visuals()` now runs daily by
  WP-Cron, collects up to 60 title ids from the doors, the home snapshot,
  the rotation showcase and the picks, fetches each large visual package
  with remote allowed, rebuilds the person-name index, and invalidates the
  board-art and home-snapshot transients. The render path still never
  fetches; the warm fills the caches it reads.
- **Contracts.** `tests/oscars-portal-fluid-contract.ps1` now pins the
  190-pixel poster tiles, the 2:3 positioned row and the absolute art layer
  in both the route sheet and the critical seed, the stacked
  status-category-call areas in both, the portrait winners, the marquee's
  one-slide flex basis and backdrop variable, the hero drift and its
  reduced-motion stop, the daily warm hook and schedule, and that the
  render-path resolver never passes `true` for a remote fetch.
  `tests/fixtures/oscars-portal-board-harness.php` gains a seventh case,
  `board-art-src-escaped`: a stubbed visuals helper hands the renderer
  poster, portrait, `javascript:` and quote-breakout sources plus a hostile
  kind, and the harness proves the `javascript:` source is emptied, the
  quote never breaks the attribute, the kind collapses to a letters-only
  class token, and artless picks emit no art span.
  `tests/oscars-portal-board-contract.ps1` pins that every `src` the
  renderer emits routes through `esc_url`. Four mutations went red
  (marquee flex basis removed, art src unescaped, seed row back to
  side-by-side, warmer without remote) and were restored byte-exact.
- **Route sheet ceiling raised from 45 KB to 56 KB.** Three image-led
  blocks each need their own layer rules; the route sheet went from 44,120
  to 53,293 bytes, so both `tests/oscars-portal-fluid-contract.ps1` and
  `tests/oscars-portal-studio-contract.ps1` now hold it at 57,344. The
  critical seed is 5,973 of 6,144 bytes, the shell 185,822 of 204,800.
- **Verified by rendering.** The 3.2.57 live page was patched to the 3.2.59
  markup (art spans on the board, backdrop classes on the rotation, a hero
  backdrop) with images the asset manifest already held, then it was
  rendered offline in the container's Chromium at 390, 768, 1440, 1920
  and 2560 pixels with the modified stylesheets and a regenerated seed. No
  horizontal overflow at any width. The page is taller than 3.2.58 on
  purpose: 9,901 pixels at 1440 (was 8,764) because 28 poster tiles at 2:3
  take more room than 28 text tiles; 14,122 at 390 (was 13,117). The
  probes that found the shell rules capping the marquee track, the winner
  photo at 180 pixels and the category column under the chip are the
  reason those three are now fixed rather than assumed.
- **Not changed, deliberately:** Jetpack Boost's inline critical CSS for
  this route is a snapshot taken before 3.2.58 and carries nine
  `1180px !important` rules; it must be regenerated from Jetpack Boost →
  Critical CSS after this release lands, which is a derived-file
  regeneration, not a cache clear. Also unchanged: the Image CDN
  `quality=100` setting, the research shell, and the doors' copy.

## 2026-09-05 — Theme 3.2.58 Oscars Portal Fluid Rebuild

Theme release plus a companion plugin release, **Oscars Ledger 2.7.83**.

- **The portal scales to the screen.** The `/oscars/` portal was capped at
  1180 pixels by three authorities that had to move together: the route
  sheet `assets/css/lunara-oscars-portal.css`, the shell authority in
  `assets/css/lunara-shell.css`, and the inline critical seed in
  `inc/oscars-portal-critical.php`. All three now cap at 1720 pixels. On a
  2560-pixel display the content column grows from 1180 to 1720 pixels and
  the hero headline from 64 to 86 pixels; at 1440 the page reads as before.
- **A fluid type scale with floors.** Every portal size that was a fixed rem
  or a viewport clamp with a laptop ceiling is now `clamp(floor, vw-slope +
  rem, ceiling)`: hero title, hero copy, section titles and summaries, card
  headings and copy, kickers, stat labels and values, winner names, the
  navigator pills. The floor is the point: text under 12 pixels on the page
  drops from 85 elements at 2560 to 1.
- **The prediction board is a card grid.** The 27-row list that took a third
  of the desktop page and 5,700 pixels of a phone is now one tile per pick,
  auto-filling the portal width (five across at 1440, six on a monitor, two
  on a phone), category and status chip on top, call beneath. Markup is
  untouched, so `tests/oscars-portal-board-contract.ps1` still holds; the
  board went from 2,326 to 1,039 pixels tall at 1440.
- **One owner per block.** The Academy Awards plugin's landing hub, rendered
  inside the portal's research shell, restated what the portal already
  shows: its Latest Ceremony marquee duplicated the spotlights, its Latest
  Winner Circle duplicated the ceremony winners. Oscars Ledger 2.7.83 adds a
  landing section composer, `aat_landing_route_sections`, mirroring the
  plugin's existing ceremony and category composers; the theme hooks it in
  `inc/oscars-portal.php` and drops those two blocks on the portal page
  only. The hub is byte-identical everywhere else.
- **Poster Highlights are posters.** Earlier compact passes in the shell had
  turned each highlight into a sideways strip: poster in a narrow left
  column, title floating bottom-right, the first two cards spanning three
  tracks. A final block in the shell makes them poster-first cards at 2:3,
  six across on desktop, four on tablet, three and then two on phones, with
  the title and year beneath.
- **Compact-pass caps removed where they were lying.** Stat, fact,
  ceremony-winner, title and door cards carried `max-width` caps of 142 and
  148 pixels from old compact passes, which is why "75 ceremonies" clipped in
  Oscar Deep Cuts and why the ceremony winner cards sat 142 pixels wide in
  428-pixel columns. The caps are gone for those cards; winner cards without
  a photo collapse to a single column so producers' lists stop stacking one
  word per line. Metric tiles lose their forced 150-pixel height.
- **Verified by rendering, not by hope.** The live page was rebuilt offline
  from its unbundled HTML and assets and rendered offline in the container's
  Chromium at 390, 768, 1440, 1920, and 2560 pixels with the modified
  stylesheets and a regenerated critical seed, scrolling through so the
  reveal-on-scroll sections fired. Page height at 1440 went from 11,962 to
  8,764 pixels, at 390 from 17,357 to 13,117. No horizontal overflow at any
  width.
- **Budgets held.** Route sheet 41,835 to 44,120 bytes (contract ceiling
  45,000), shell 181,501 to 184,028 (ceiling 204,800; the shell also lost a
  3,985-byte duplicate of the board rules), critical seed 5,163 to 5,544
  (ceiling 6,144). The release identity contract moved to
  `tests/release-identity-3-2-58.ps1`.
- **Not changed, deliberately:** the spotlight and winner images still arrive
  with `quality=100` in their CDN URLs. That parameter is not in theme or
  plugin markup; it comes from Jetpack Boost's Image CDN quality setting,
  which is a wp-admin control. Also not changed: the rotating winners
  carousel's tall empty cards, and the doors and research sections, which
  Dalton can now reorder or hide from the Oscars Portal Studio.

## 2026-09-04 — Journal Foundation 1.2.14 and Dispatch 3.2.8 Journal Voice

Plugin-only release. No theme change.

**Journal Foundation 1.2.14** (`7a77042510d95e6b8fad5f3bbbbaabc9730afcff`)

- The Control Plane prompt compiler now carries the full LUNARA Journal
  register as code-owned defaults under `editorial.voice`: `register`,
  `principles`, `structure`, `headline_rules`, `contrast_examples` (Not this /
  This pairs), `drift_catalog`, `expertise_poison_phrases`, and
  `engagement_close`. The compiled system prompt went from roughly 40 lines
  with a one-sentence voice to a full register statement with nine worked
  contrast pairs, ASCII-only, about 2,500 tokens.
- Why: the compiled prompt is the only prompt the model sees while Foundation
  is active. The rich voice prompt in Dispatch `class-prompts.php` is a
  fallback that never executes on the live stack. Every Dispatch draft since
  config 1.0.25 shares prompt hash `8b1b180c…`, and every one reads the same
  way: paragraph one restates the source, paragraph two pivots on "not just X,
  it is Y", paragraph three announces "the real story is". The voice Dalton
  wants is documented in the `lunara-journal` skill and none of it reached the
  model.
- The new keys are filled from code on every read because
  `sanitize_config()` deep-merges defaults into every stored version. A
  configuration created before 1.2.14 compiles with the full voice while
  keeping its admin-edited summary, refinement note, and banned phrases. The
  refinement note now lands after the principles and carries the "freshest
  steering, cannot override facts or formatting" framing the Dispatch fallback
  already had.
- The user directive now states the angle-first rule, fan before critic, first
  person allowed, and a landing sentence on every entry. The engagement
  question is conditional: added only when the entry has a genuine fork the
  reader could take the other side of, roughly one entry in three. Dalton's
  call after discussion: a mandatory question on automated volume becomes a
  format within a week, and a model with reasoning off produces the poll
  version the prompt forbids. The first cut of this release made it mandatory
  on every entry; that was corrected in a follow-up commit before any PR was
  opened.
- The validator reports `expertise_poison_phrases` as warnings ("House tell
  found, cut on sight"), never as errors, so a draft is flagged for a human
  without being pushed into `validation_failed`.
- Contracts added and wired into `lint.yml`:
  `tests/prompt-compiler-voice-runtime.php` (sections present and ordered,
  ASCII-only prompt, half-formed contrast pairs dropped, pre-1.2.14 stored
  config still compiles the voice, directive ends at the news-data boundary,
  ChatGPT editor instructions inherit it) and
  `tests/validator-house-tells-runtime.php` (warnings not errors; banned
  phrases still fail).
- Version pins, OpenAPI release versions, README, and the Site Studio runtime
  stub moved to 1.2.14. Protocol and schema versions stay at 1.2.2: no key
  was renamed or removed and Dispatch reads the compiled strings, not the keys.

**Dispatch 3.2.8** (`254a7605823053e91be5f51069ffa6a0928fd2d2`)

- Fallback system prompt and user directive aligned with the compiled voice:
  first person, opinion in paragraph one, performed-expertise phrases and
  "the real story is" / "the takeaway is simple" banned, template headlines
  ("X Turns Y Into Z") banned, landing sentence on every entry with an
  engagement question only when there is a real fork. The old "Do not force
  a question" phrasing is gone; the new rule says when a question earns its
  place instead of treating it as a formula or a foul.
- OpenAI Responses requests send `text.verbosity: medium` instead of `low`.
  Low is an explicit terseness instruction, which is the wire-service register
  the Journal exists to reject. `reasoning.effort` stays `none`: reasoning
  tokens count against the 2,200 `max_output_tokens` cap and would truncate a
  two-entry run. Output cost is bounded by the same cap either way; input
  grows by about 2,500 cacheable tokens per run, which at the gpt-5.4-mini
  cached rate is a fraction of a cent. `openai-cost-guard-runtime.php` pins
  the new pair and explains the choice inline.
- `Lunara_Dispatch_Post_Builder::normalize_typographic_punctuation()` folds
  curly quotes, em and en dashes, ellipses, no-break and thin spaces, and their
  HTML entities to ASCII at the top of `split_into_individual_posts()`, before
  titles are derived. Three of the four drafts inspected this session carried
  Foundation's "non-ASCII" warning purely from the model's curly apostrophes.
  Accented characters in names are left alone so that warning still means
  something.
- Contract added and wired into `lint.yml`: `tests/journal-voice-runtime.php`
  (fallback prompt agreement, normalizer output byte-for-byte, normalizer runs
  before extraction).
- Version pins and the three release-aligned user agents moved to 3.2.8.

**Not changed, deliberately**

- The Dispatch quality gate's `has_originality_signal()` list rewards "not
  just", "the signal", "the pattern", "reads like": the exact tics the new
  prompt tells the model to drop. It is a skip filter, not a generator, and
  its list is broad enough ("studio", "filmmaker") that clean copy still
  passes. Logged in the session log for a separate pass.
- The deck-equals-first-paragraph duplication carried from 2026-09-02.
- Provider and model. Dispatch stays on `gpt-5.4-mini`. Switching provider or
  raising the output cap to allow reasoning is a cost decision for Dalton.

## 2026-09-02 — Theme 3.2.57 Journal Single Lede Parity

- Removed the journal half of the enlarged opening-paragraph rule in
  `style.css`. Reviews keep their lede; journal entries no longer single out
  `p:first-of-type`, so every journal paragraph now takes the same body clamp
  from the single-journal inline guardrail in `inc/frontend.php`.
- Why: on a journal entry the first body paragraph is the hero deck repeated,
  because the Foundation ingest derives the deck from the excerpt and the
  excerpt from the opening of the content. The lede rule then lifted that
  repeated sentence to 20.5px while paragraph two sat at the 16px clamp floor
  at 1280 to 1440px viewports, a 28% step in the same Tiempos Text face. On a
  three-paragraph dispatch it read as the article changing typeface. Both
  rules arrived together in Theme 3.2.18 "Journal reading focus"; the journal
  body clamp was evidently meant to cover all paragraphs and could not, because
  the `> p:first-of-type` selector outranks it on specificity.
- Verified the cascade against the live 3.2.56 CSS bundles and the inline
  guardrail block on a published journal entry before changing anything. The
  stored post content is three bare paragraphs with no markup, so the
  difference was entirely CSS.
- The remaining non-important generic `p:first-of-type` rule at 1.24rem still
  loses to the `!important` journal clamp, so this is a single-selector change
  with no second edit and no cache flush.
- Added `tests/journal-single-lede-parity.ps1` to hold the boundary: reviews
  keep exactly one lede rule, no shipped CSS singles out the first journal
  paragraph, and the shared guardrail clamp stays in place and stays
  `!important`.
- Not changed: the deck-equals-first-paragraph duplication itself. That is
  Dispatch and Journal Foundation ingest behavior, logged in the session log as
  a separate call for Dalton.

## 2026-08-29 — Theme 3.2.56 Site Studio Editorial and Utility Workspaces

- Migrated Reviews Archive, Journal Archive, Review Single, Utility Search &
  Recovery, and Site Footer into the common Site Studio workspace. Each adapter
  reads, validates, previews, saves, snapshots, and restores its existing
  canonical theme or provider state; no second settings database was added.
- Derived archive section order and visibility from the existing canonical
  Reviews and Journal registries. The recognizable left rail now edits the same
  public order, while advanced handoffs retain the full archive tools and Core
  Review Studio remains the owner of individual Review records.
- Extended private preview to the exact Reviews, Journal, Review, Search, and
  Footer routes. Utility Search retains the fixed `q=Lunara` preview query, all
  candidate tokens remain user/owner/route bound, and stable public section
  markers drive the strict same-origin section bridge without wrapping or
  restructuring live page content.
- Added strict state specifications for Review Single, Utility Search, and Site
  Footer plus hardened provider projections for the two archives. Each migrated
  surface retains twelve private revisions, and restore still creates a safety
  snapshot before replacing canonical state.
- Kept the 404-only Primary Return Route in Utility Search's Classic controls;
  the fixed `/search/?q=Lunara` iframe cannot truthfully preview that separate
  route. Search-result and no-result presentation remain previewable in Studio.
- Hardened archive saves and previews to merge only the inspector-owned fields
  into a fresh provider read, so concurrent advanced-tool changes cannot be
  overwritten by a stale browser candidate. Dotted validation errors now focus
  their exact plain-language controls, and invalid legacy theme mods normalize
  to safe defaults before the workspace opens.
- Archive private-preview providers now require a successful transient write
  and exact readback before returning a token. Failed or mismatched records are
  deleted and surface a bounded human error instead of sending the iframe to a
  token that cannot be authorized.
- Added familiar, plain-language controls for density, prominence, spacing,
  mobile geometry, footer language, archive order, and visibility. The same
  workspace now proves real 1440, 768, and 390 preview widths; normal Save Live
  remains confirmation-free while removals and restores require confirmation.
- Prepared plugin-first compatibility releases for Core 0.8.9, Journal
  Foundation 1.2.13, and Dispatch 3.2.7. They contribute inert guided
  destinations and redacted status, make Foundation the authoritative workflow
  owner, and replace Journal's raw source JSON with labeled source rows. Deploy
  all plugins before the theme, with Foundation before Dispatch and Theme.
- Allowed normalized same-origin admin anchors to retain their precise guided
  handoff destination while external, credentialed, control-character, and
  out-of-admin URLs continue to fail closed.
- Removed the legacy version-change whole-domain Rocket purge plus Header and
  Hero Command administration purges and the remaining affirmative purge
  instruction. Public correctness and ordinary administration no longer depend
  on a cache-clearing side effect.
- Added focused PHP/static contracts and a real-Chrome editorial workspace gate
  covering local dirty state, responsive layouts, archive reordering, cancelled
  removals, fixed preview URLs, region-to-inspector focus, ordinary saves, and
  the five new surfaces at representative breakpoints.
- This entry records a local release candidate only. No integration,
  deployment, cache operation, production write, or live canary occurred.

## 2026-08-29 — Theme 3.2.55 Site Studio Foundation and Visual Site Map Pilot

- Added a normalized Site Studio registry and authenticated, nonce-checked,
  capability-aware REST API for registry, state, preview, save, revisions, and
  confirmed restore operations. Contributed surfaces remain redacted,
  dependency-aware, recursion-bounded, and unavailable rather than fatal when
  their owner is missing or invalid.
- Piloted Global Design, Homepage Structure, and Lunara Method through their
  canonical theme storage rather than adding a second settings system. Global
  Design owns the shared palette and font roles; Homepage Structure owns its
  existing order, visibility, preset, and block-composition state; Lunara
  Method owns only its established copy, Review, and backdrop controls.
- Made Homepage saves atomic across managed theme mods and exact front-page
  `post_content`. Validation completes before mutation, failed writes and
  readbacks restore exact prior presence/value/content, unknown blocks remain
  in place, and registry-mode pages are never silently converted to block
  composition.
- Added owner-, route-, surface-, user-, and expiry-bound private preview plus
  a same-origin section bridge. Private responses establish no-store/noindex
  protections before lookup, preview substitutions stay request-local, and
  parent/child messages require the active frame, exact origin, instance, and
  allowlisted surface/section without exposing the preview token.
- Authorized private previews suppress WordPress admin chrome before Core's
  priority-zero initializer can install its toolbar bump, so the 390, 768, and
  1440 preview canvases measure the public page rather than an admin-shifted
  document. Normal and denied requests leave the admin bar untouched.
- Replaced the Control Desk renderer path with a dedicated responsive Site
  Studio workspace: searchable Visual Site Map, candidate-ordered section
  rail, one selected same-origin iframe, contextual inspector, progressive
  disclosures, accessible status/focus/error handling, and true 1440, 768,
  and 390 internal preview widths.
- Kept twelve-entry revision histories with durable readback and a verified
  pre-restore safety snapshot. Homepage revisions preserve the combined mod
  and content transaction, and every restore revalidates current capability,
  dependency, schema, and front-page identity before replacement.
- Revision History now refreshes in place after successful Save and Restore
  adoption. The independent authenticated read is sequence-guarded against
  stale overlap, strictly validates its bounded response, preserves disclosure
  and focus behavior, and leaves the accepted canonical result untouched when
  the refresh itself fails.
- Save and Restore now require complete canonical mutation envelopes at both
  the REST and browser boundaries. Missing or malformed revision identifiers,
  timestamps, changed-section lists, or safety-snapshot metadata fail closed
  without adopting state, navigating the preview, clearing unsaved work, or
  starting a revision refresh.
- This entry records a local release candidate only. No integration,
  deployment, cache operation, production write, or live canary occurred.

## 2026-08-28 — Theme 3.2.54 Public Route Stabilization

- Restored one valid document landmark on Home, Reviews, Journal, and Oscars:
  `header.php` remains the sole canonical `<main>`, while each route retains
  its existing `#primary`, classes, Studio ordering hooks, and theme-version
  marker on a neutral inner wrapper.
- Replaced mobile viewport-derived route/grid widths with parent-relative,
  border-box containment. Removed page, shell, and section overflow masking
  that concealed layout defects while preserving explicit Review rails,
  Journal filter/sort scrollers, Oscars carousels, media crops, and line clamps.
- Both Oscars winner lanes now share a conditional media-link renderer. Visual
  anchors receive an accessible name from canonical winner title/context;
  posterless cards emit no empty media anchor and keep their named text link.
- Design Tokens no longer calls `rocket_clean_domain()`. All visible Control
  Desk cache guidance and save notices now follow the standing rule: never
  clear caches as a fix.
- Added `tests/public-route-stabilization.ps1` plus its portable Playwright
  runtime: four canonical route fixtures at 390, 430, 768, 782, and 1440,
  asserting one main, no document overflow, no action-masking ancestor, local
  scroller containment, and the Oscars anchor contract. The existing Oscars
  winner runtime now executes poster, plugin-markup, and posterless branches.
- Read-only 390px A/A probes confirmed the public site still serves Theme
  3.2.53; no deployment occurred. All four one-pair probes were deliberately
  recorded as `BASELINE_NOISY`, so they are measurements rather than release
  comparisons. Home and Journal used image LCPs (35,374 B and 40,716 B
  transferred); Reviews and Oscars used text LCPs. No live bottleneck change
  was justified from this noisy cohort.

## 2026-08-19 — Theme 3.2.53 Oscars Latest Ceremony Winners Transport

- **The Latest Ceremony Winners section on `/oscars/` had never rendered, on
  any deploy, since it was written.** `lunara_get_home_oscars_snapshot()`
  built a `$winner_map` from the ceremony rollup and then omitted it from the
  array it returned. `page-oscars.php` read `$snapshot['winner_map']`, got
  nothing, passed an empty map to `lunara_build_oscars_ceremony_winner_cards()`,
  which returns early on empty input — so the portal produced zero winner
  cards and the section's render condition was never satisfied. One missing
  array key stood between 12,138 rows of ledger data and the section built to
  display them.
- The defect survived because the *other* consumer looked healthy. The
  homepage rotating showcase rebuilds the map from the rollup itself rather
  than reading the snapshot, so the winner cards visibly worked on `/` while
  the portal's copy was dead. A shared surface with two implementations only
  needs one of them to be right to look right.
- Fixes:
  - Extracted `lunara_build_oscars_winner_map()` — the one reducer both
    surfaces (and now the portal) call, so tie resolution cannot diverge.
    First row per canonical category wins; blank and non-array rows are
    skipped rather than keyed.
  - The snapshot now returns `winner_map`, and its cache version moves
    `v6 → v7`. Adding a key to a cached payload without moving the version
    would have served shape-old snapshots to shape-new readers for the life
    of the TTL — the 3.2.48 failure class, in miniature.
  - `lunara_flush_oscars_home_transients()` clears both `v7` and the retired
    `v6`, so an upgraded site does not leave a dead row to expire on its own.
  - The portal rebuilds the map from `$snapshot['rollup']` when the key is
    absent, so a pre-v7 payload surviving in an object cache across a deploy
    degrades to a rebuild instead of a dark section.
  - The winners lane now reads `_visual` defensively, matching the hardened
    read the rotating lane already used. That path had never executed.
- New contract `tests/oscars-winner-map-runtime.php` pins the transport, not
  the presentation: the reducer's tie and skip rules, the presence and
  contents of `winner_map` on both a cold build and a cache hit, the `v7`
  cache identity, the flush covering both keys, and the portal's pre-v7
  fallback. Verified by mutation — seven separate breakages, each confirmed
  to fail the suite before the fix was restored.
- No CSS shipped: every class in the section is already covered by
  `lunara-oscars-portal.css`, `lunara-shell.css`, and the portal critical CSS.
  The section was fully built and fully styled the whole time; it was starved
  of data, not of design.

---

## 2026-08-19 — Theme 3.2.52 Oscars Navigator Link Integrity

- Fixed a dead in-page anchor on `/oscars/`: the portal navigator emitted a
  "Winners" link gated only on the `lunara_oscars_show_latest_winners`
  visibility dial, while the section itself additionally required ceremony
  winner data, which was resolving empty. The defect was **pre-existing, not
  a 3.2.51 regression**: the same asymmetry is present in the 3.2.43 tree at
  the corresponding lines. It went unseen until the new Oscars coherency
  sentinel looked at the route for the first time.
- **Correction (3.2.53).** This entry originally explained the empty data as
  "a ceremony with nominees recorded but no winners yet." That was wrong.
  Ceremony 97 carries 518 winner rows and always did; the data never reached
  the template. See 3.2.53 for the actual cause. The 3.2.52 fix itself stands
  — an in-page link must not outlive the section it points at, whatever the
  reason that section is absent — but it hardened the symptom, not the cause.
- The winner-card data is now resolved in the template's data-prep block
  rather than at the point of render, because the navigator is emitted well
  above the section and must know whether that section will exist before it
  links to it. Both the link and the section now share one `$has_latest_winners`
  gate, matching the pattern `#oscars-board` already used correctly.
- The Oscars sentinel's anchor census no longer demands `oscars-winners`
  unconditionally — a data-conditional section that correctly declines to
  render is not an incoherent page, and the old expectation would have
  failed a healthy portal. Data-conditional anchors are still held to the
  no-duplicate rule, and a new `portal-navigator-link-integrity` contract
  replaces the lost coverage with a stronger, general invariant: every
  in-page `#oscars-*` link on the route must resolve to a section that
  exists. That catches this entire class on any slot, not just this one.

---

## 2026-08-17 — Theme 3.2.51 Oscars Route-Family Design Pass

- Gave the Oscars route family its first route-owned system, mirroring the
  Reviews 3.2.40 and Journal 3.2.44 pattern. A new family boundary
  (`inc/oscars-family.php`) provides route detectors and a single reader
  around the plugin's 2.7.82 read-path API; the theme's three direct-SQL
  Oscars call sites now consume plugin accessors and degrade to hidden or
  empty — never back to SQL — with a ratchet contract pinning remaining
  direct table references at 22, decrease only.
- The `/oscars/` portal renders through an eleven-slot Oscars Portal Studio
  composer (visibility backed by the existing `lunara_oscars_show_*` theme
  mods as canonical owners, order and geometry in a validated option with
  twelve-snapshot history, restore, and admin-only preview tokens), proven
  byte-identical to the previous template across five visibility states,
  with every `#oscars-*` anchor preserved and the root stamped with
  `data-lunara-theme-version`.
- Site Studio gains an Oscars group: the Portal Studio and the existing
  Oscars Dossier Studio (now context-aware with bounded returns), with
  surface groups derived from the registry.
- Portal CSS consolidated from five owners into one route asset inside a
  45KB budget — the inline priority-1001 emitter is gone, the portal no
  longer loads the 42KB cross-route `oscars.css`, and the head follows the
  proven order: resolver-gated licensed Tiempos Bold preload at 4,
  provenance-gated Studio variables at 6, structural seed with slot order
  neutralization at 7, unaggregated synchronous stylesheet at 8, with full
  Boost/Rocket protections.
- The plugin's ceremony, category, title, and person routes gain a
  conservative theme overlay through the 2.7.82 composer seam: Dossier
  variables at head 6 (value-identical to the preserved legacy emitter), a
  structural seed reserving the plugin's own geometry, and licensed Tiempos
  label/control faces behind a fail-closed Design-Tokens marker — no plugin
  CSS or template changes, zero session state on the anonymous-cacheable
  routes.
- Coverage: a 147-assertion Portal Studio runtime, the Prediction Board's
  first executed contract, an eleven-case ledger overlay contract with
  emitter value-identity proof, the read-path ratchet, and an `/oscars/`
  canonical cache-coherency sentinel cloned from the Journal gate family
  (exact-URL discipline, version binding, live/replay exit separation).

## 2026-08-16 — Theme 3.2.50 Reviews Archive Studio Parity

- Brought the Reviews Archive Studio to full capability parity with the
  Journal Archive Studio via a dedicated `inc/reviews-archive-studio.php`
  module: archive identity, lead curator, automatic-or-curated archive runs
  (up to 24 reviews), a four-lane section composer, public-language label
  ownership with byte-identical defaults, retention cards with optional
  media showcase, an archive gallery (up to 12 images), editorial rhythm and
  geometry controls, twelve-snapshot configuration history with restore and
  audit, and capability-gated private preview tokens.
- Existing WordPress owners stay canonical: identity/order/visibility/
  presentation theme mods are read and written in place, and the archive
  lead still lives only in `_lunara_review_pinned` written through
  `lunara_set_pinned_review_id()`. Validation follows the Journal's raw-token
  discipline — no broad sanitization before allowlist checks; invalid input
  repairs fail-closed to defaults and never replaces the public file.
- Curated runs compose into the query as a stable SQL CASE at priority 19 so
  the existing pinned-lead filter (priority 20) stays untouched: pin first,
  curated order second, native order third, with exact page-unique results.
- Added the Reviews route label-face resolver mirroring the Journal's exact
  raw-token rule, the licensed Tiempos Text Bold preload at head priority 4
  for the default token only, and label/control-scoped route CSS inside the
  45KB budget; the retention slot owns its flex order in both the critical
  seed and the route stylesheet, and the Reviews root now stamps
  `data-lunara-theme-version` for cache-identity verification.
- Director taxonomy archives remain contractually exempt from every Studio
  surface — they read pure defaults unconditionally, and the existing
  composition contract asserts are unchanged.
- Coverage: a 209-assertion Studio runtime harness and a dedicated suite
  contract lock the module roster, validator reachability, revision and
  preview flows, SQL composition, typography discipline, byte budgets, and
  the director exemption.

## 2026-08-16 — Theme 3.2.49 Journal Canonical Cache-Coherency Reissue

- Reissued the independently approved Theme 3.2.48 licensed Journal typography
  product tree after its direct-production canary was automatically rolled
  back: the anonymous no-query `/journal/` response kept serving legacy cached
  archive markup while query-bearing Journal routes, pagination, taxonomies,
  and authenticated requests had advanced to the candidate — a mixed public
  identity and therefore a mandatory hard stop.
- Advanced only the public theme version and matching test version locks so
  this reissue can never be confused with the publicly served, rolled-back
  3.2.48 canary identity; the licensed Tiempos label/control typography, the
  custom Studio bypass (Lora), and the priority 6/7/8 first-paint ordering are
  unchanged from the reviewed candidate tree.
- Stamped the modern Journal archive root with a `data-lunara-theme-version`
  attribute so the served archive HTML carries a cache-borne identity that
  deployment verification can compare against the deployed stylesheet version.
- Added a fail-closed anonymous canonical cache-coherency sentinel
  (`tests/tools/lunara-journal-canonical-coherency-gate.js`, with offline
  runtime and contract coverage) that must pass on the exact no-query public
  `/journal/` URL before any functional or performance continuation: expected
  version binding, exactly one modern archive root and zero legacy roots,
  exactly one lead and eight nonblank cards, structural route CSS before the
  body, no legacy route assets, and Tiempos marker/preload ownership that
  matches the resolved Studio label token. Query-bearing, cache-busted, or
  authenticated variants remain diagnostic only and cannot satisfy the proof.

## 2026-08-16 — Theme 3.2.48 Licensed Journal Typography Recovery

- Restored the Journal label and control voice to Dalton's licensed Tiempos
  Text files only when the resolved Studio label token remains the approved
  `tiempos-text` default; valid custom choices such as Lora remain authoritative.
- Kept the route-owned typography boundary to Journal kickers, filters, sort,
  provenance, calls to action, and pagination while preserving titles, excerpts,
  prose, display typography, media, queries, and editorial state.
- Added route-aware licensed-font delivery with Georgia and Times New Roman as
  stable zero-network fallbacks, plus native, delayed, and forced-missing-font
  lifecycle coverage at 390, 768, and 1440 pixels.
- Preserved exact first-paint ordering at variables priority 6, critical seed
  priority 7, and linked route stylesheet priority 8; retained the bounded
  Journal CTA border correction after settled and dynamic parity remained green.

## 2026-08-15 — Theme 3.2.47 Exact Journal Recovery Reissue

- Reissued the independently approved Theme 3.2.46 Journal product tree after
  its automatic production rollback, with no runtime, layout, query, media,
  Studio, or editorial behavior changes.
- Changed only the public theme version, this changelog entry, and matching test
  version locks so future deployment and rollback evidence cannot confuse the
  recovery candidate with the prior 3.2.46 canary identity.
- Bound release validation to the corrected, immutable Theme 3.2.43 production
  script baseline while keeping responsive media, alt text, root-lead health,
  and route-root integrity as absolute candidate gates rather than parity
  allowances for known legacy defects.

## 2026-08-15 — Theme 3.2.46 Journal Lead First-Paint Recovery

- Preserved the complete Journal Archive Studio and responsive-media system
  while correcting the production-canary interaction that made the page-one
  lead image wait on the deferred shared image-reveal runtime.
- The unpaged root Journal lead now paints synchronously at full opacity with
  no fade in both the critical seed and canonical route stylesheet. Ordinary
  cards, page 2+, taxonomy archives, image selection, `srcset`, and editorial
  ownership remain unchanged.
- Expanded exact-aggregate browser coverage to prove the lead is visible
  without the runtime-loaded class, and instrumented the production gate with
  layout-shift source rectangles plus lead resource/class timing.
- Theme 3.2.45 failed its direct production canary and was automatically rolled
  back to exact Theme 3.2.43. This 3.2.46 recovery remains local until its full
  suite, independent review, CI, and prepared rollback gates are complete.

## 2026-08-15 — Theme 3.2.45 Journal Responsive Media Repair

- Preserved existing native Journal archive card markup byte-for-byte whenever
  the registered route image already supplies a valid responsive source set.
  Attachments missing that set now recover through an uncropped native source
  first, then a bounded HTTPS WordPress.com Image CDN width set when eligible.
- Enforced honest local attachment provenance, intrinsic dimensions, strictly
  ascending candidates, a 768-pixel source-width floor, and fail-closed
  text-led cards for deleted, remote, undersized, non-image, or invalid media.
  The settled 16:10 archive-card chamber and object-fit treatment are unchanged.
- Limited visual lead treatment, lead language, eager loading, and high fetch
  priority to the first card on the unpaged root Journal archive. Paged and
  taxonomy archives retain their existing query order with uniform lazy cards.
- Added an environment-signed payload comparator for matched non-production
  evidence while retaining two absolute production `/journal/` limits:
  190,000 decoded bytes total and 118,000 decoded bytes after subtracting
  exactly one measured Boost critical block. Redirected origins/routes,
  duplicate blocks, or byte/hash drift fail closed and cannot normalize either
  production limit.
- Added isolated PHP, JavaScript, static, and exact-aggregate browser coverage.
  This local theme-only candidate does not alter plugins, content, WordPress
  options, query ordering, cache/CDN settings, global CSS, or route geometry.

## 2026-08-15 — Theme 3.2.44 Journal Archive Studio

- Added a focused Journal Archive Studio that aggregates the archive's existing
  WordPress owners into one bounded editorial surface while preserving those
  owners as canonical storage. Editors can control identity, public labels,
  filter caps, item count, seven-section visibility/order, lead and curated
  files, retention cards, and a page-one archive gallery without changing
  global reading settings.
- Made lead behavior explicit and deterministic across every root Journal sort:
  automatic selects the newest eligible file, shared uses the homepage lead and
  falls back to newest, and manual validates one published Journal file. Curated
  and lead priorities remain unique across pagination, with stable ID
  tie-breakers; taxonomy archives remain query-native.
- Added strict last-valid promotion, bounded revision/audit history, restore,
  and private preview-on-demand with nonce, owner, expiry, 403, and no-store
  protections. Invalid input cannot replace public state, and the Studio does
  not publish, schedule, rewrite, or mutate Journal posts.
- Added three editable retention cards and a bounded, ordered archive-only media
  gallery with attachment validation, responsive intrinsic image markup,
  editorial alt/caption/credit/source/link ownership, visible provenance, and
  local broken-media fallback. Empty or failed media emits no blank chamber.
- Moved Journal archive structure into one route-owned, server-rendered visual
  system while retaining the shared Lunara font tokens. Route CSS is delivered
  synchronously and remains under 40 KiB; generated variables plus the critical
  seed remain under 8 KiB.
- Locked a portable browser regression to the exact Theme 3.2.43 production
  Boost critical CSS and 847,152-byte aggregate. Root Journal, alternate order,
  hidden-Hero, populated/empty media, and taxonomy scenarios at 390, 768, and
  1440 pixels all hold delivery, critical-withdrawal, and seed-removal geometry
  within the one-pixel release gate.
- This is a local theme-only candidate. It does not alter plugins, content,
  WordPress options, Jetpack Boost, cache/CDN state, staging, or production.

## 2026-08-15 — Theme 3.2.43 Reviews Mobile Card Legibility

- Repaired image-less Review support cards at 390 and 782 pixels so their
  single copy child occupies the full archive card instead of being trapped in
  the media-backed 104-pixel poster column.
- Scoped the image-less-card override to the Reviews archive's renderer-owned
  wrapper and uniform grid; media-backed mobile cards retain their poster/copy
  columns and desktop cards retain the existing composition.
- Hid the purely decorative Pairing Desk card numerals below 680 pixels in the
  canonical component asset, eliminating arbitrary role/title collisions on
  both Home and Reviews without reflowing copy or changing tablet/desktop
  treatment.
- Preserved the independently approved 3.2.42 first-paint structural seed
  byte-for-byte, kept the route asset within its 45 KB budget, and added a real
  browser regression covering Home and Reviews at 375, 390, 782, and 1440
  pixels, including text-versus-numeral intersection checks through the
  Reviews first-paint phases.
- This is a local theme-only candidate. It does not alter plugins, content,
  WordPress options, cache, CDN, staging, or production.

## 2026-08-15 — Theme 3.2.42 Reviews First-Paint Stability

- Preserved the reviewed Reviews Archive Studio and composition work from
  3.2.40/3.2.41 while repairing the production-only interaction with stale
  Jetpack Boost critical and aggregate CSS.
- Added an 11,387-byte universal structural guard in `wp_head`, bounded by a
  12,288-byte contract; the full 37,271-byte visual system remains external and
  cacheable instead of returning to the former 43 KB inline cascade.
- Kept the `lunara-review-archive` stylesheet direct, unaggregated, and
  render-blocking through handle-specific Jetpack Boost filters while leaving
  every unrelated stylesheet's optimizer state untouched.
- Moved Archive Studio geometry/order variables to head phase with ID-level
  authority, preserving non-default saved lane order and density before stale
  optimizer CSS is withdrawn.
- Locked every rendered lane, Release Year controls, responsive lead geometry,
  and the complete Pairing Desk containing/card structure without hiding page
  overflow or changing public data/storage.
- Moved the settled route geometry under the renderer-owned `#primary.lra`
  wrapper, so the CPT archive, director
  taxonomy, explicit page template, and slug-selected default page share the
  same first-paint and settled layout without relying on body-class aliases.
- Added an actual-asset browser regression at 1440, 782, and 390 pixels for the
  default, Pairing-first, Hero-hidden, director, explicit-template, and
  slug-selected page compositions. It replays the
  archived 53,864-byte production Boost critical payload and the exact 821 KB
  stale aggregate, then proves deferred dependency delivery, critical removal,
  and the persistent seed each move geometry by no more than one pixel.
- Production approval now explicitly requires a real-iPhone Safari smoke on
  staging because the compact route-owned first-paint guard uses native CSS
  nesting; desktop emulation alone is not sufficient for this release.
- This is a theme-only staging candidate. No plugin, post, production, cache,
  CDN, or WordPress-option changes are part of the release.

## 2026-08-15 — Theme 3.2.41 Reviews Studio Mobile Containment

- Made the Reviews Archive lead label and selector shrink to their Site Studio
  card at 390 px and 375 px without hiding overflow.
- Scoped the repair to the private Site Studio Reviews panel; public rendering,
  lead storage, archive composition, and WordPress options are unchanged.
- Added a portable production-markup/CSS contract plus an actual-CSS browser
  regression that verifies document, workspace, label, and selector widths.

---

## 2026-08-15 — Theme 3.2.40 Reviews Archive Composition

- Added a focused Reviews Archive Studio for canonical copy, bounded lead
  curation, four-lane visibility/order, and existing density geometry.
- Repaired featured-card anchor semantics and made every saved lane position
  truthful, including Review Grid's utility toolbar and Pairing Desk.
- Composed the pinned lead into SQL ordering, added a no-JS Review Year filter,
  preserved pagination/query state, and repaired the one-item last-page pager.
- Preserved native attachment candidates, bounded canonical TMDB delivery to
  `w342`/`w500`/`w780`, and kept below-fold archive media lazy.
- Extracted approximately 42 KB of static Reviews CSS into a route-scoped,
  cacheable asset while retaining under 2 KB of dynamic variables inline.
- No plugin, post, production, cache, CDN, or WordPress option writes are part
  of this release.

---

## 1. Repository map

| Repo | Purpose | Version at end of period |
|---|---|---|
| `lunara-theme-blocks` | The WordPress child theme. Nearly all front-end logic, all Control Desk admin UI, homepage composition, entity dossier templates. | **3.1.53** |
| `lunara-plugin-oscars-ledger` | The Academy Awards database: master table, reporting/derivation tables, admin UI, entity graph builder. | **2.7.73** |
| `lunara-plugin-core` | Shared content models: Reviews CPT, the entity graph (`movie`/`person`/`ledger_entry`), Debrief/Trinity ACF fields, Essay Builder fields. | **0.4.1** |
| `lunara-plugin-imdb-guard` | IMDb/TMDB validation, poster/backdrop sync, local batch poster-import toolkit. | **0.4.0** |
| `lunara-plugin-dispatch` | Journal/dispatch content tooling. | 3.0.15 (untouched this period) |
| `lunara-plugin-ai-assistant-classic` | AI assistant provider integration. | 0.6.0 (untouched this period) |

**Live site:** lunarafilm.com is WordPress.com Atomic with GitHub Deployments.
Dalton Johnson (site owner) deploys each repo's `main` branch manually after
merge — a merged PR is not automatically live. Always confirm deploy status
before assuming a fix is visible to readers.

**Branch convention:** all work in this period happened on
`claude/tmdb-key-rotation-9hsb3b` in every repo, merged to `main` via PR,
generally same-day.

---

## 2. Timeline

### Era 0 — Pre-existing state (before 2026-07-01)
Theme was on an older 3.1.x line; Oscars plugin had the master
`wp_academy_awards` table (Dalton's own uploaded data, ground truth) but no
reporting/derivation layer beyond basic display. No entity graph existed.
Homepage was Customizer/registry-rendered only. No live search, no Essay
Builder, no Hero Command.

### Era 1 — Oscars portal + hero stabilization (2026-07-01 → 07-02)
*Theme 3.1.17 → 3.1.21 · Oscars 2.7.61 → 2.7.66 · IMDb Guard 0.3.0*

- Oscars portal landing page redesigned: carousels, review schema, social
  cards, newsletter capture (theme 3.1.17).
- Portal cinematic layer moved to a critical-path shell block for LCP
  (3.1.18); Reviews page refit with a pinnable lead review (3.1.19);
  Pairing Desk homepage showcase introduced and hardened through several
  passes (3.1.21–3.1.23).
- **Atmosphere V1** shipped (3.1.24): grain, dolly, reduced-motion handling —
  the first deliberate motion-design layer. Still Gallery shot reel (3.1.25),
  reveal-system reconciliation (3.1.26), Pairing Desk copy made editable from
  Control Desk (3.1.27).
- Hero carousel instability surfaced and was chased across three releases
  (3.1.28–3.1.30: deck preload, Atmosphere v2, fail-open mount) before the
  **root cause** was found in 3.1.32: the hero's fade CSS was written for
  Splide v3 semantics but the site runs Splide v4, which fades via
  `translateX` stacking, not `opacity`/`display`. Slides were rendering but
  invisible. Fixed at the CSS layer, not by working around symptoms.
- Oscars side: guide-text repair, local-first imagery so poster/backdrop
  delivery doesn't depend on live TMDB calls, dossier hero posters
  (2.7.61); ceremony and category dossier premium passes (2.7.62–2.7.64);
  poster importer + Portrait Queue unstuck (2.7.65); legacy migration UI
  retired and non-public blocks hidden from the inserter (2.7.66).
- IMDb Guard 0.3.0: one-click "Fill Missing Posters" batch backfill.

### Era 2 — Design Spec 2.0, sprints 1–2 (2026-07-03 → 07-04 early)
*Theme 3.1.31 → 3.1.38*

Dalton supplied `LUNARA_FILM_DESIGN_SPEC 2.0` (19 numbered sections) as the
governing design document for the rest of this period. Work from here
forward is tracked against that spec.

- 3.1.31: block palette cleanup across theme + Oscars + Dispatch (unused
  Gutenberg blocks hidden from the inserter).
- 3.1.32–3.1.34: the hero fade fix (above) plus hero recomposition, Pairing
  Desk archive styling, and an "exclusivity claim" line making Pairing
  Desk's uniqueness legible to first-time visitors.
- **Sprint 1** (3.1.35, §5/§10): star-rating cascade animation, magnetic
  cursor-pull interactions on priority surfaces (fine-pointer only,
  reduced-motion off).
- **Sprint 2** (3.1.36, §2/§7): the Monolith letterbox effect (scroll-driven
  cinematic bars using native CSS scroll-timelines, not GSAP — survives
  script failure) and the "Method" footer curtain reveal.
- GSAP layer proper (3.1.37, §5): character-rise heading animation via
  SplitText, Trinity card fan-out — the two effects that actually needed
  GSAP over native CSS.
- 3.1.38: GSAP asset paths fixed for WP.com's deployer (which excludes
  `vendor/` directories — GSAP moved to `assets/lib/gsap/`), Latest Reviews
  homepage section restored after being silently dropped.

### Era 3 — The entity graph is born (2026-07-04)
*Theme 3.1.39–3.1.43 · Oscars 2.7.67–2.7.72 · Core 0.2.0*

This is the highest-leverage work of the period: turning the Oscars master
table into a real, queryable knowledge graph instead of a flat spreadsheet.

- **Core 0.2.0**: registers `movie`, `person`, `ledger_entry` as first-class
  post types with full ACF schema (release year, studio taxonomy, relational
  directors/cast, runtime, TMDB backdrop, Where-to-Watch repeater per
  spec §4A). Models only — nothing populated yet.
- **Oscars 2.7.67**: the Entity Graph Builder — a resumable, batched
  admin-driven process that derives `movie`/`person`/`ledger_entry` content
  from the master table. Handles tens of thousands of rows via AJAX
  self-looping + chained cron fallback.
- **2.7.68**: accuracy pass. Two real bugs fixed: (a) naive substring
  category matching had misclassified some ART DIRECTION credits as
  DIRECTING — replaced with AMPAS `award_class` + word-boundary regex; (b)
  release years were off by one because the code subtracted 1 from a field
  that already held the correct year.
- **2.7.69 "The Living Graph"**: integrity audit with one-click heal,
  auto-resync on data import, and a daily heartbeat cron that self-heals
  drift between master/reporting/graph without manual intervention.
- **2.7.70–2.7.71**: Winner Flag Backfill — the bundled dataset
  (`data/oscars.csv`) is winner-complete even where the live master table
  isn't; a format-immune matching key (ceremony + normalized category +
  sorted person/film token set) finds and flags the missing winners
  regardless of how differently the two datasets format the same row.
- **2.7.72 Name Repair**: U+FFFD mojibake in imported names (e.g.
  "Chloé Zhao" corrupted to "Chlo?-Zhao") healed by resolving the correct
  name via TMDB's `/find` endpoint against the IMDb bridge ID, then
  byte-exact `REPLACE()` across graph posts, `aat_entities`, and the master
  table.
- **Theme 3.1.39 "Phase 2B"**: the graph gets front-end surfaces — `/film/`
  and `/talent/` dossier templates, archive index pages, JSON-LD (§11/§15).
  3.1.40–3.1.42: archive page-size enforcement (the first attempt used
  `pre_get_posts` priority 99, which ordered correctly but didn't override
  page size — fixed with `PHP_INT_MAX` + explicit `posts_per_archive_page`),
  WP Rocket self-purge on every theme version bump (a real problem: Rocket's
  Remove Unused CSS was serving stale used-CSS after deploys, explaining
  several "it looks different for me" reports).
- **3.1.43**: Oscar award-history ordering flipped to nominations-first,
  win as the finale, per Dalton's direct request.

### Era 4 — Relational Trinity, Hero Command, Phase 4 (2026-07-05 morning)
*Theme 3.1.44–3.1.46 · Core 0.3.0*

- **Core 0.3.0 + Theme 3.1.44**: the Debrief "Pair It With" trinity (Theme
  Echo / Counter-Program / Career Context, spec §13) upgraded from free-text
  fields to real ACF relationship pickers pointing at `movie` entities. The
  renderer tries the relational field first and falls back to the legacy
  text-parsing path when unset — so existing reviews keep rendering
  identically until an editor links a film.
- **Theme 3.1.45 "Hero Command"**: not in the original spec — added because
  Dalton explicitly asked for "total granular control" of the homepage hero
  after finding the overlay/truncation behavior too rigid. An admin-curated,
  ordered slide deck (any post type, any order, any count) with a global +
  per-slide overlay-intensity dial, replacing the old single-checkbox
  "feature this post" workflow as the primary curation surface.
- **Theme 3.1.46 "Phase 4 cutover"**: the entity graph stops being an
  island. Reviews grow a "Film Dossier" rail card linking to the matching
  `/film/` page (matched via the review's IMDb ID against the movie
  entity's IMDb ID — bidirectional bridge); footer gains Film Index /
  Talent Index links, gated on the entity post types actually being
  registered.

### Era 5 — Derivation integrity, the last two winners (2026-07-05)
*Oscars 2.7.73*

- Two documentary winners (*The True Glory*, ceremony 18; *First Steps*,
  ceremony 20) were flagged `winner=1` in master but produced no row in the
  derived facts table — found via the integrity audit's `lost_winner_rows`
  query. **Root cause:** slug-style local-name entity IDs
  (`lnm-the-governments-of-great-britain`, 36 chars) exceeded the reporting
  tables' `varchar(32)` entity-ID columns; strict-mode MySQL silently
  rejected the whole insert.
- **Fix, three layers deep** so this class of bug can't recur silently:
  (1) a versioned schema migration widens all six entity-ID columns to
  `varchar(64)`; (2) every derivation insert is now wrapped in a guard that
  clamps to column width, retries once with invalid UTF-8 stripped, and
  logs (table + row + SQL error) anything that still fails; (3) the
  integrity audit gained a **full derivation census** — every master row
  must produce a facts row, winner or not, not just a winner-only check
  (which had been hiding non-winner losses of the same kind).
- Result after this shipped and the builder re-ran: facts winners
  3,515/3,515, zero rows lost in derivation.

### Era 6 — Design Spec closeout: search, essays, blocks, GEO (2026-07-05 daytime)
*Theme 3.1.47–3.1.51 · Core 0.4.0*

- **3.1.47**: Essay Builder front-end renderer (prose, pull-quote, inset
  frame, video spread, cinematic banner — spec §12) paired with **Core
  0.4.0**'s ACF Flexible Content field registration (capped at 20 modules
  per §19A). Also formalized the spec's §18 fluid-clamp type tokens.
- **3.1.48**: Live Global Search — one public REST endpoint
  (`lunara/v1/search`) sweeping reviews, journal, films, and talent in a
  single query, surfaced through a ⌘K/`/`-triggered command-palette
  overlay (spec §6/§9). JS-off degrades to the normal `/?s=` results page.
- **3.1.49**: GSAP motion extended to the surfaces it hadn't reached yet —
  entity dossier headings, index grids (batched `ScrollTrigger.batch` so
  long grids don't all animate at once), award-record rows, and Essay
  Builder modules (with a slow scale-settle on the cinematic banner).
- **3.1.50 "Hybrid homepage composition"**: resolved Dalton's "I want
  granular control and this doesn't feel like it" complaint about the
  homepage editor showing shortcode-like content instead of real blocks.
  The Home page's Gutenberg blocks now ARE the homepage — reorder by
  dragging, hide/show by delete/insert, every block server-side-rendered
  live in the editor. `front-page.php` forks on whether the front page
  contains any Lunara section block: if yes, blocks render; if no, the old
  Customizer-registry path runs untouched (the built-in rollback). Homepage
  Studio's publication-package presets still work — applying one now
  rewrites the block list to match instead of writing theme_mods only.
  The hero block's render callback was also corrected to call the
  Hero-Command-aware carousel renderer instead of the old static hero.
- **3.1.51**: closed three spec items in one release — JSON-LD `@graph`
  consolidation with stable `@id`s so a Review's `itemReviewed` and its
  film dossier are the same graph node (§11/§15); `/llms.txt` plus
  per-nomination machine-readable award strings for AI-search retrieval
  (§16 GEO); progressive `@view-transition` cross-fades on same-origin
  navigation (§17). A pre-ship unit test caught a real ordinal bug
  ("93th" instead of "93rd") before it shipped.
- **Core 0.4.1**: pure label change. The `movie` CPT surfaced in wp-admin
  as "Movies," which read as duplicate/competing content next to the
  Reviews menu — renamed to "Film Dossiers" (and `person` → "Talent") to
  make the distinction between *your writing* (Reviews) and *the reference
  graph* (Film Dossiers/Talent) legible in the admin UI. No functional
  change — CPT keys, slugs (`/film/`, `/talent/`), and ACF locations are
  untouched.
- **IMDb Guard 0.4.0**: the local TMDB poster-batch PowerShell toolkit
  (previously living only on Dalton's machine, with a hardcoded API key)
  moved into version control with the key removed from every file
  (resolved from an env var, a git-ignored local file, or an interactive
  prompt — never committed) and a one-click manifest exporter added to the
  plugin's admin screen.

### Era 7 — The masthead flash (2026-07-05 evening)
*Theme 3.1.52–3.1.53*

Reader-reported: the homepage's LUNARA FILM wordmark rendered giant and
centered for roughly half a second on load, then snapped down into its
real two-column layout. Diagnosed in two passes, both confirmed against a
screen recording and (for the second) a live browser probe measuring the
logo element's bounding box every animation frame:

- **3.1.52**: gave the logo `<img>` its settled width/height as an inline
  style attribute (via CSS custom properties so responsive breakpoints
  still override it) so no caching/optimization layer could defer it, and
  excluded the front-door style block from WP Rocket's Remove Unused CSS
  pipeline. This fixed the "giant" half of the symptom but not the "snap."
- **3.1.53**: found the real cause — the masthead's two-column
  `grid-template-columns` rule lived in a function literally named
  `..._first_viewport_polish_css` but hooked to `wp_footer` at priority
  135. The browser painted the entire first viewport single-column and
  only reflowed once the parser reached the bottom of a ~500KB document.
  Moved the hook to `wp_head` (verified the CSS has no rendered-content
  dependency that required footer timing) and added it to the same Rocket
  exclusion list. Live probe after 3.1.52 measured a real 475ms single→
  two-column reflow; re-verification of 3.1.53 once deployed is the open
  item (see §4 below).

---

## 3. Current state (as of last commit in this period)

- **Design Spec 2.0 completion: 14 of 19 sections fully shipped, 5 in
  documented polish** (clamp-token migration across legacy call sites,
  mobile HUD formal audit, homepage rhythm coherence pass, and two backlog
  items — Atmosphere v3, content-ops tooling — that were never numbered
  spec sections to begin with).
- The Oscars data is canonically correct: master table winner-complete at
  3,515 rows, facts table matching exactly, 5,249 `movie` posts / 8,427
  `person` posts / 12,118 `ledger_entry` posts, daily self-healing
  integrity heartbeat active.
- All shortcode-stored page content was migrated to native block markup
  (`academy_awards` → `academy-awards/database`, `lunara_awards_tracker_v2`
  → `academy-awards/tracker-v2`, `lunara_reviews` → `lunara/reviews`) via
  direct content edits — no code change required, since the target blocks
  already existed and simply weren't being used by those pages.
- Homepage composition is hybrid: blocks own the page, Studio packages
  write through to the same blocks.

## 4. Open items / next up

1. **Verify 3.1.53 live.** A live browser probe (Playwright against the
   real homepage, sampling the masthead logo's bounding box per animation
   frame) was built and run once against 3.1.52's fix — it caught the
   footer-hook bug. The same probe needs to run again once 3.1.53 is
   deployed; expected result is a single unchanging geometry sample.
2. **Clamp-token migration.** §8/§18's fluid-type tokens
   (`--lunara-display-text`, `--lunara-header-text`, `--lunara-body-text`)
   exist and are used by new surfaces (Essay Builder); legacy `font-size`
   declarations elsewhere in `style.css` haven't been migrated onto them
   yet. Do this in 2–3 bounded passes with before/after screenshots at
   375/768/1440px — not one big sweep — so any regression is attributable.
3. **Mobile HUD formal audit** (§9/§14): a scripted 390px sweep across all
   template types checking `touch-action`/`overscroll-behavior` on every
   horizontal rail and tap-target sizing. Not started.
4. **Homepage coherence pass**: one deliberate read of the fully-composed
   front door at three widths for rhythm/spacing/duplicate-signal issues.
   Not started.
5. **Atmosphere v3** (not a numbered spec item, a standing backlog entry):
   Tracking Shot, Dust Motes, Hero Breath — the remaining motion-design
   pieces from the original Atmosphere roadmap.
6. **Content-ops tooling** (recommended, not requested): a Trinity backfill
   screen to bulk-convert legacy Pair-It-With text into the new relational
   picker fields, and an auto-grow-on-publish hook so a review with an
   unrecognized IMDb ID spawns its own `movie` entity instead of waiting
   for the next full graph rebuild.
7. **Reliability tooling + the Blocksy exit** (recommended, discussed with
   Dalton, not started): a deploy-truth panel in Control Desk showing
   GitHub `main` version vs. live version per repo; CI lint/smoke gates;
   and — as a larger, explicitly staged project — building a Lunara-owned
   header/nav to replace the last real Blocksy dependency, ending on a
   one-line `Template:` removal from `style.css` (safe because theme_mods
   are keyed to the stylesheet directory name, not the parent).

## 5. Standing operational notes

- **Security**: the TMDB API key that was hardcoded in Dalton's local
  `.bat` launchers (now fixed in `imdb-guard` 0.4.0 — key never committed)
  should be rotated at themoviedb.org and re-entered in IMDb Guard's
  settings screen. Unconfirmed whether this has been done.
- **Deploys are manual.** A merged PR is not live until Dalton deploys that
  repo's `main` via WP.com's GitHub Deployments. Do not assume a fix is
  visible to readers from a merge notification alone — check the live
  version (`style.css` header for the theme; there is no external version
  probe for the plugins) or ask.
- **Data provenance**: `wp_academy_awards` (the master table) is Dalton's
  own manually uploaded data and is ground truth. He is the sole uploader.
  Never treat the bundled `data/oscars.csv` dataset in the Oscars repo as
  more authoritative than the live master table — it's a supplementary
  winner-completeness reference used only for format-immune backfill
  matching, not a replacement source.
- **Rollback pattern used throughout this period**: every additive
  feature (Hero Command, hybrid homepage composition, the Trinity
  relational fields) was built to fall back to its pre-existing behavior
  when unconfigured/unpopulated, rather than requiring a flag flip or code
  revert to undo. Preserve this pattern in future work on this codebase.
