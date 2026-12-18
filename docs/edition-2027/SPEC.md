# LUNARA FILM · Edition 2027 · SPEC

This file is the contract between the design foundation and the PHP templates.
Print the markup in this file exactly. Then the page looks like the prototypes.

- Base sheet: `lunara-theme-blocks/assets/css/lunara-edition-base.css` (39.8 KB, limit 40 KB)
- Home sheet: `lunara-theme-blocks/assets/css/lunara-edition-home.css` (24.4 KB, limit 28 KB)
- Script: `lunara-theme-blocks/assets/js/lunara-edition.js` (5.9 KB, limit 6 KB)
- Prototypes: `home.html`, `components.html` (and its `components-frame-*.html` state pages), in this folder.
  Served at `http://127.0.0.1:8881/_edition/<file>.html`.
- `home.html` is the reference markup for Home. `components.html` is the reference markup for every shared part.

Contents: 1 Rules · 2 Tokens · 3 Page skeleton · 4 Header · 5 Footer · 6 Search overlay ·
7 Type classes · 8 Layout · 9 Shared components · 10 Surfaces · 11 Prose · 12 Script hooks ·
13 Title tier and stamp size · 14 Home blocks and Site Studio slots · 15 Route sheets ·
16 Base-sheet requests · 17 Known limits

---

## 1. Rules

1. Every class starts with `ed-`. Every custom property starts with `--ed-`.
2. Do not use a classic class (`lunara-*`, `aat-*`, `lle-*`, `ct-*`, `wp-*`) for style.
3. The body has `class="lunara-edition lunara-edition-2027 lunara-edition-route-<slug>"`. The reset only applies under `.lunara-edition-2027`.
4. No `!important`. No id selector in a stylesheet. No `border-radius` other than 0.
5. No text under 13px. Bebas labels are 15px or more, in ink or gold. Reading copy is 17px or more.
6. A link, button, input or summary is at least 44px in one dimension and 24px in the other. A link in a sentence is exempt.
7. Colours come from the tokens only. Terracotta and steel blue are for the Debrief pairings only.
8. A content picture is an `<img>` with `width` and `height`. Use `loading="lazy" decoding="async"`, except the one lead image, which has `fetchpriority="high"`. No CSS background picture.
9. A missing picture gets the typographic plate (9.6), or the text notice (9.10) for a news story. Never a grey box.
10. Motion uses `transform` and `opacity` only, inside `@media (prefers-reduced-motion:no-preference)`. Content is visible with no script and no scroll.
11. No star glyph, no icon font, no emoji. Arrows are the inline SVGs in 9.14.
12. The visible name is "Lunara Film" or "LUNARA FILM". The logo is an `<img>`. Do not recolour it.
13. Never invent content. A pull quote, a caption, a score or a count prints only when the data has it.
14. Mobile first. Media queries: `min-width` 640, 900, 1200. A phone-only rule sits in `@media not all and (min-width:Npx)`.

---

## 2. Tokens

All tokens are set on `body.lunara-edition-2027`.

### Colour

| Token | Value | Use |
|---|---|---|
| `--ed-ground` | `#0a1520` | page ground; text on gold and on ink |
| `--ed-surface` | `#0f1d2e` | bands (desk strip, Debrief, fact), overlay panel |
| `--ed-raise` | `#14273d` | plates, input ground (a shade of surface) |
| `--ed-deep` | `#060d15` | header, footer (a shade of ground) |
| `--ed-gold` | `#c9a961` | labels, stamps, buttons, rules of weight |
| `--ed-gold-light` | `#e0c481` | the take, italic title phrase, hover |
| `--ed-ink` | `#fafbfc` | text, the letter board |
| `--ed-muted` | `#a8a8b8` | deks in lists, captions (7.8:1 on ground) |
| `--ed-terracotta` | `#c8735a` | Debrief: Counter Program only |
| `--ed-steel` | `#7fa3c7` | Debrief: Career Context only |
| `--ed-rule`, `--ed-hair` | transparent ink | rule (strong), hairline |
| `--ed-wash`, `--ed-veil` | transparent gold, transparent deep | hover ground, overlay veil |

### Contextual tokens

Components read these. An inverted surface (section 10) points them at other colours. Use them in route sheets, not the raw colours.

| Token | On ground | Meaning |
|---|---|---|
| `--ed-fg` | ink | text |
| `--ed-fg-2` | muted | second text |
| `--ed-accent` | gold | labels, marks |
| `--ed-accent-2` | light gold | emphasis, hover |
| `--ed-line`, `--ed-line-2` | hairline, rule | border colours |
| `--ed-b`, `--ed-b-2` | `1px solid` line, line-2 | border shorthands |
| `--ed-ring` | light gold | focus ring |
| `--ed-solid`, `--ed-on-solid` | gold, ground | solid fill and its text (stamp, button, chip) |

### Type

| Token | Value | Use |
|---|---|---|
| `--ed-f-title` | GT Sectra Display, Georgia | film titles, section titles, pairing titles, pull quotes, the take (italic) |
| `--ed-f-num` | Canela Deck | numerals and the Ledger title. Nothing else |
| `--ed-f-news` | Tiempos Headline, Georgia | news headlines in lists |
| `--ed-f-text` | Tiempos Text, Georgia | reading copy, deks, captions |
| `--ed-f-label` | Bebas Neue, Arial Narrow | labels, navigation, credits, stamp numeral, letter board |
| `--ed-fs-min` | 13px | the floor |
| `--ed-fs-small` | 15px | captions, meta |
| `--ed-fs-label` / `-label-l` | 15px / 17px | Bebas labels / navigation and buttons |
| `--ed-fs-body` | 17px, 18px from 900 | body |
| `--ed-fs-read` | 19px, 20px from 900 | prose |
| `--ed-fs-dek` | 19 to 23px | dek |
| `--ed-fs-news` | 20 to 24px | news headline |
| `--ed-fs-film` | 21 to 26px | film title at card size |
| `--ed-fs-h3` | 24 to 34px | sub-head, index film title on desktop |
| `--ed-fs-take` | 24 to 40px | the take |
| `--ed-fs-section` | 36 to 80px | section title |
| `--ed-fs-num` | 64 to 160px | numeral |
| `--ed-fs-room` | 144 to 384px | room-scale numeral |
| `--ed-fs-t-xl` / `-l` / `-m` / `-s` | phone `19vw` / `13vw` / `9.6vw` / `7.6vw`; from 900 `13vw` / `7vw` / `5.6vw` / `4.2vw`, each clamped | lead title tiers (section 13) |
| `--ed-track` | `.06em` | Bebas tracking |

### Space, grid, shape, motion

| Token | Value |
|---|---|
| `--ed-s1` … `--ed-s9` | 4, 8, 12, 16, 24, 32, 48, 64, 96px |
| `--ed-section` | 48 to 112px: block padding of a section |
| `--ed-max` | 1360px: width of the 12 columns |
| `--ed-gutter` | 20 to 72px |
| `--ed-gap` | 16 to 32px: column gap |
| `--ed-edge` | the left hang line. Works only as padding or a grid track of a full-width box |
| `--ed-bar` / `--ed-tabs` | header row 52px (64px from 900) / phone desk tabs 46px |
| `--ed-ar-scope` `-flat` `-wide` `-academy` `-news` `-sheet` | 2.39/1, 1.85/1, 16/9, 4/3, 3/2, 2/3 |
| `--ed-bw-bar` | 3px: weight of a bar rule |
| `--ed-ease`, `--ed-dur`, `--ed-dur-slow` | `cubic-bezier(.2,.7,.2,1)`, .28s, .8s |

---

## 3. Page skeleton

`inc/edition.php` enqueues `lunara-edition-base`, then one `lunara-edition-<route>` sheet, then the script `lunara-edition` in the footer with `defer`.

```html
<!doctype html>
<html lang="en-US">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>…</title>
<meta name="theme-color" content="#060d15">
<link rel="preload" href="/wp-content/uploads/lunara-fonts/v1/GTSectraDisplayLCG-Regular.subset.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/wp-content/themes/lunara-theme-blocks/assets/fonts/bebas-neue-latin-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/wp-content/themes/lunara-theme-blocks/assets/css/lunara-edition-base.css">
<link rel="stylesheet" href="/wp-content/themes/lunara-theme-blocks/assets/css/lunara-edition-<route>.css">
<script defer src="/wp-content/themes/lunara-theme-blocks/assets/js/lunara-edition.js"></script>
</head>
<body class="lunara-edition lunara-edition-2027 lunara-edition-route-<slug>">
<a class="ed-skip" href="#main">Skip to content</a>
<header class="ed-header" data-ed-header> … section 4 … </header>
<main id="main" class="ed-main">
  <h1>…</h1>            <!-- exactly one h1 per page -->
  … route blocks …
</main>
<footer class="ed-footer" data-lunara-site-studio-section="footer"> … section 5 … </footer>
<div class="lunara-search-overlay" id="lunara-search-overlay" hidden …> … section 6 … </div>
</body>
</html>
```

Landmarks: one `header`, one `main`, one `footer`. Each `nav` has an `aria-label`. Each `section` has `aria-labelledby` or `aria-label`.
Keep the hooks `#main`, `[data-lunara-search-open]` and `#lunara-search-overlay`.

**The h1 on Home.** Home prints `<h1 class="ed-vh">Lunara Film: reviews, news, and the Oscars</h1>` as the first child of `main`. The lead film title is an `h2`. Reason: the h1 names the page. The lead film changes with each review, and it is one item of three desks. A film title as the h1 tells a search engine and a screen reader that Home is a page about Clayface. The logo link in the header already carries the name as image alt text, so the h1 is not shown twice to the eye. Every other route shows its h1 (the film title on a review, the headline on an article, "Reviews" on the archive).

Heading order on Home: h1 (hidden) → h2 per block (lead film, Just filed, Journal, Reviews, Debrief, Ledger, Sweep Watch, Oscar fact) → h3 inside a block → h4 in the wire and pairings. Footer column heads are h2.

---

## 4. Header

Purpose: logo, three desks with counts, Debrief, About, Search. One row on desktop. On a phone: a logo row with MENU, then three desk tabs.

```html
<header class="ed-header" data-ed-header>
  <div class="ed-header__bar">
    <a class="ed-header__brand" href="/" rel="home"><img src="/wp-content/uploads/2026/10/lunara-e1792782462292.png?w=400" width="1663" height="490" alt="Lunara Film"></a>
    <button class="ed-header__menu" type="button" data-ed-menu aria-expanded="false" aria-controls="ed-menu">Menu</button>
    <nav class="ed-nav" aria-label="Primary">
      <ul class="ed-nav__desks">
        <li><a class="ed-nav__desk" href="/reviews/" aria-current="page">Reviews <span class="ed-nav__count">262</span></a></li>
        <li><a class="ed-nav__desk" href="/journal/">Journal <span class="ed-nav__count">317</span></a></li>
        <li><a class="ed-nav__desk" href="/oscars/">Oscars <span class="ed-nav__count">98</span></a></li>
      </ul>
      <ul class="ed-nav__more" id="ed-menu">
        <li><a class="ed-nav__link" href="/the-debrief/">Debrief</a></li>
        <li><a class="ed-nav__link" href="/about/">About</a></li>
        <li><a class="ed-nav__link ed-nav__link--search" href="/search/" data-lunara-search-open><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><circle cx="8.5" cy="8.5" r="6" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m13 13 5.5 5.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>Search</a></li>
      </ul>
    </nav>
  </div>
</header>
```

- **Current desk.** Put `aria-current` on one link. Use the value of `lunara_header_link_current($url)`: `page` on the desk index, `location` on a page inside the desk. No attribute elsewhere. The current desk gets gold text and a 3px gold bar.
- **Counts.** Reviews: `wp_count_posts('review')->publish`. Journal: `wp_count_posts('journal')->publish`. Oscars: ceremonies from `lunara_get_home_ledger_band_data()`.
- **Links.** `lunara_header_nav_links()` gives the URLs. Search `href` is `lunara_search_command_url()`.
- **States.**
  - `.is-compact` on `.ed-header`: the script sets it when `scrollY > 60`. Desktop: the logo scales to 84% and the bottom rule turns gold. Phone: the logo row scrolls away, the desk tabs stay, MENU moves into the tab bar. A count that does not fit wraps out of sight (under 360px wide).
  - MENU opened: `aria-expanded="true"` on the button. The panel shows Debrief, About, Search as 60px rows.
  - No script: MENU is hidden. Debrief, About and Search show as a third ruled row. The header is not sticky on a phone.
- **Accessibility.** MENU is a real button with `aria-expanded` and `aria-controls`. Escape closes the panel and returns focus to MENU. The panel also closes on a click outside, on a link click, and when focus leaves the header. The desk counts are read with the desk name ("Reviews 262").
- Do not add a fourth desk tab. A longer label will break the 320px phone bar.

---

## 5. Footer

```html
<footer class="ed-footer" data-lunara-site-studio-section="footer">
  <div class="ed-wrap">
    <p class="ed-footer__line">Reviews, news, and the Oscars. One film desk in Dallas.</p>
    <div class="ed-footer__grid">
      <a class="ed-footer__brand" href="/" rel="home"><img src="/wp-content/uploads/2026/10/lunara-e1792782462292.png?w=400" width="1663" height="490" alt="Lunara Film" loading="lazy" decoding="async"></a>
      <nav class="ed-footer__nav" aria-label="Footer">
        <div class="ed-footer__col">
          <h2 class="ed-footer__h">Editorial</h2>
          <ul>
            <li><a href="/reviews/">Reviews <span>262</span></a></li>
            <li><a href="/journal/">Journal <span>317</span></a></li>
            <li><a href="/the-debrief/">The Debrief</a></li>
            <li><a href="/about/">About</a></li>
          </ul>
        </div>
        <div class="ed-footer__col"> … Oscars: The Oscar Ledger, Ceremonies <span>98</span>, Categories <span>66</span>, Explorer … </div>
        <div class="ed-footer__col"> … Desk: Search (data-lunara-search-open), Contact, RSS, Privacy … </div>
      </nav>
    </div>
    <p class="ed-footer__billing">Lunara Film <b>·</b> Reviews 262 <b>·</b> Journal 317 <b>·</b> Oscars 98 ceremonies, 12,138 nominations, 3,516 wins</p>
    <p class="ed-footer__legal">&copy; 2026 Lunara Film</p>
  </div>
</footer>
```

- Data: `ed-footer__line` is the mod `lunara_footer_tagline`. Columns come from `lunara_site_studio_footer_navigation_resolved_columns()`. `ed-footer__legal` is the mod `lunara_footer_copyright`. A `<span>` in a link is an optional count.
- One `nav` holds all columns. On a phone the columns sit two across. A last odd column spans both and sets its list in two columns. From 640px there are three columns.
- The billing line is real counts only. Leave a part out if its count is not known.

---

## 6. Search overlay

Print the classic markup with no change. `assets/js/lunara-live-search.js` drives it. The base sheet styles it through attribute selectors under `.lunara-edition-2027`, so the classic class names carry no edition style.

```html
<div class="lunara-search-overlay" id="lunara-search-overlay" hidden role="dialog" aria-modal="true" aria-label="Site search">
  <div class="lunara-search-overlay-veil" data-lunara-search-close aria-hidden="true"></div>
  <div class="lunara-search-overlay-panel">
    <form class="lunara-search-overlay-form" action="/search/" method="get" role="search">
      <input type="search" name="q" id="lunara-search-overlay-input" class="lunara-search-overlay-input" placeholder="Search films, reviews, talent, the journal…" autocomplete="off" aria-label="Search"/>
      <button type="button" class="lunara-search-overlay-close" data-lunara-search-close aria-label="Close search">&times;</button>
    </form>
    <div class="lunara-search-overlay-results" id="lunara-search-overlay-results" aria-live="polite"></div>
    <p class="lunara-search-overlay-hint">Esc to close · ↑↓ to move · Enter to open</p>
  </div>
</div>
```

What the sheet relies on: an id that ends in `search-overlay`; a first child with `data-lunara-search-close` (the veil); a second child `div` (the panel); a `[role=search]` form with an `input` and a `button[data-lunara-search-close]`; an id that ends in `overlay-results`; a `p` after the results (the hint). Inside the results the script prints: `div` (chips, or suggestions with a `p` label and `button`s), `section > h3` and `section > a > span + span` (title and meta), a direct child `a` ("See every result"), a direct child `p` (empty state). State classes: `.is-open` on the overlay, `.is-active` on a chip or a hit. If the script changes this shape, change section 07 of the base sheet with it.

The opened state with results is in `components-frame-search.html`.

---

## 7. Type classes

| Class | Face | Use |
|---|---|---|
| `ed-title`, `ed-title--xl`, `--l`, `--s` | Sectra | the lead film title. Tier by character count (section 13). No modifier = tier m |
| `ed-take` | Sectra italic, light gold | the take line under a title |
| `ed-film` | Sectra | a film title at card size. `<em>` inside it is the take, italic |
| `ed-news` | Tiempos Headline 600 | a news headline in a list |
| `ed-dek` | Tiempos Text | a dek. A whole sentence. Never cut with an ellipsis |
| `ed-meta` | Tiempos Text 15px, muted | small notes |
| `ed-label`, `ed-label--ink` | Bebas 15px, gold / ink | a label. A `<span>` in `ed-head__label` or `ed-home-*__kicker` is ink |
| `ed-letters`, `ed-letters--xl`, `--s` | Bebas | letter-board capitals. `--xl`: the Journal nameplate. Default: a board headline to 60 characters. `--s`: a longer headline |
| `ed-numeral`, `ed-numeral--room`, `ed-numeral--outline` | Canela Light, gold | a ceremony numeral or a count. `--room`: room scale. `--outline`: a forecast, not yet on record (the 99) |
| `ed-ledger` | Canela Light, ink | the words "The Oscar Ledger". Nothing else |

---

## 8. Layout

| Class | What it does |
|---|---|
| `ed-wrap` | pads a full-width box to the left hang line and the same right margin |
| `ed-section`, `ed-section--rule` | block padding `--ed-section`; `--rule` adds a top rule |
| `ed-grid` | 12 columns from 900px. A child sets its span: `style="--ed-span:8"`. One column on a phone |
| `ed-bleed`, `ed-bleed__full` | the 12 columns plus two outer tracks to the viewport edges. A plain child takes columns 1 to 12 (`grid-column:2 / 14`). A child with `ed-bleed__full` runs edge to edge. Line numbers: 1 and 15 are the viewport edges, 2 to 14 bound the 12 columns |
| `ed-split`, `ed-split__rail`, `ed-split__main` | a rail of 3 columns and a main of 9, from 900px. Use a rail only where it has content |
| `ed-main` | marks `main`. No style |
| `ed-vh` | hidden from the eye, kept for a screen reader |
| `ed-skip` | the skip link. It shows on focus |

To make a band that starts at the hang line and runs off the left edge (the notch, the board), give the element a `::before` with `position:absolute; inset:0 100% 0 auto; width:100vmax; background:<same colour>`. See `.ed-home-lead__card` and `.ed-home-journal__board`.

---

## 9. Shared components

The arrow and the out-arrow used below:

```html
<!-- ARROW -->
<svg viewBox="0 0 24 12" aria-hidden="true" focusable="false"><path d="M0 6h22M17 1l5 5-5 5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
<!-- OUT -->
<svg viewBox="0 0 12 12" aria-hidden="true" focusable="false"><path d="M2 10 10 2M4 2h6v6" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
```

### 9.1 Section head — `ed-head`

Purpose: opens a block. A label line, a Sectra title with one italic phrase, optional copy, optional "all" link.

```html
<header class="ed-head">
  <p class="ed-head__label">Reviews <span>262 on file</span></p>
  <h2 class="ed-head__title" id="ed-home-reviews-title">Every film gets <em>a number out of five</em>.</h2>
  <p class="ed-head__copy">Optional copy.</p>
  <a class="ed-link ed-head__all" href="/reviews/">All 262 reviews ARROW</a>
</header>
```

- Parts: `__label` (gold; a `span` inside is ink), `__title` (`em` = light gold italic), `__copy`, `__all`.
- From 900px the "all" link sits at the right of the title line.
- Accessibility: the section points at the title id with `aria-labelledby`. Use the heading level the outline needs.
- Data: desk name, count, link. The title sentence is interface copy.

### 9.2 Score stamp — `ed-stamp`

Purpose: the one score device. A gold square, a Bebas numeral, the words "Out of 5".

```html
<span class="ed-stamp ed-stamp--lead" role="img" aria-label="2.5 out of 5"><span class="ed-stamp__n">2.5</span><span class="ed-stamp__of">Out of 5</span></span>
```

- Sizes: `ed-stamp--lead` (76 to 132px), no modifier = card (60px), `ed-stamp--row` (52px). The rule for the size is in section 13.
- Values: 0.5 to 5 in halves. A whole score prints with no decimal: `5`, not `5.0`. Print `2.5`, not `2,5`.
- On an inverted surface the stamp turns navy with light text.
- Accessibility: `role="img"` and `aria-label="<score> out of 5"`. Screen readers get one phrase.
- Data: post meta `_lunara_score`. No score: print no stamp.

### 9.3 Billing block — `ed-billing`

Purpose: the credits of a film, as on a poster.

```html
<dl class="ed-billing">
  <div><dt>Directed by</dt><dd>James Watkins</dd></div>
  <div><dt>Released</dt><dd>2026</dd></div>
  <div><dt>Where to watch</dt><dd>Theatrical</dd></div>
  <div><dt>Reviewed</dt><dd><time datetime="2026-11-30">Nov 30, 2026</time></dd></div>
</dl>
```

- Two columns on a phone, one wrapping row from 640px. Leave out a pair with no value.
- Data: `_lunara_director`, `_lunara_year`, the Debrief "where to watch" value, the post date.

### 9.4 Caption line — `ed-caption`

```html
<p class="ed-caption"><span class="ed-caption__credit">Key art</span>Clayface (2026), directed by James Watkins.</p>
```

- `__credit` is optional. Print a credit only when the data has one.
- Under a still inside prose, use `figcaption` (section 11).

### 9.5 Picture frame — `ed-frame`

Purpose: holds one picture at a named aspect ratio. The picture fills the frame.

```html
<span class="ed-frame ed-frame--sheet"><img src="…?resize=216,324" srcset="…?resize=216,324 1x, …?resize=432,648 2x" width="216" height="324" alt="" loading="lazy" decoding="async"></span>
```

- Aspect: no modifier = wide 16:9. `--scope` 2.39:1, `--flat` 1.85:1, `--academy` 4:3, `--news` 3:2, `--sheet` 2:3.
- `--push`: inside a link, the picture pushes in 3.5% on hover.
- Focal point and zoom: `style="--ed-focal:100% 0%;--ed-zoom:1.2"` on the frame. Map the hero slide fields `focal_x`, `focal_y`, `zoom`.
- The frame is `display:block`. Use a `span` inside a link and a `div` elsewhere.
- Alt text: describe the picture. Use `alt=""` when the title is printed beside it in the same link.
- Put a plate (9.6) before the `img` in a poster frame. The plate shows while the picture loads.

### 9.6 Typographic plate — `ed-plate`

Purpose: stands in for missing art, and sits behind a poster while it loads.

```html
<span class="ed-frame ed-frame--sheet">
  <span class="ed-plate" aria-hidden="true"><span class="ed-plate__title">Guardians of the Galaxy Vol. 3</span><span class="ed-plate__by">James Gunn · 2023</span></span>
</span>
```

- Sizes: no modifier = poster. `ed-plate--still` in a still frame. `ed-plate--thumb` in a thumbnail: print the first letter of the title (skip "The", "A", "An") and the year.
- `aria-hidden="true"` when the title is printed in text beside it. Leave it off when the plate is the only place the title shows.
- Inside `ed-poster` the plate title starts under the corner stamp.

### 9.7 Poster card — `ed-poster`

Purpose: one review. A one-sheet with a corner stamp, the title, the take, the credit.

```html
<article class="ed-poster">
  <a class="ed-poster__link" href="/reviews/…/">
    <span class="ed-frame ed-frame--sheet">PLATE<img …></span>
    <div class="ed-poster__body">
      <h3 class="ed-poster__title">Misty Green</h3>
      <p class="ed-poster__take">The Price of Second Acts</p>
      <p class="ed-poster__meta">Chris Rock · 2026</p>
    </div>
    <span class="ed-stamp" role="img" aria-label="2.5 out of 5">…</span>
  </a>
</article>
```

- The stamp is the last child of the link. It sits on the top right corner of the one-sheet.
- No art: print the plate and no `img`.
- Hover and focus: the sheet and the stamp lift 8px; the title turns light gold.
- Data: `lunara_split_review_headline()` gives film and take. `_lunara_score`, `_lunara_director`, `_lunara_year`. Poster 216×324 and 432×648.

### 9.8 Still card — `ed-still`

```html
<article class="ed-still ed-still--news">
  <a class="ed-still__link" href="…">
    <span class="ed-frame ed-frame--news ed-frame--push"><img …></span>
    <span class="ed-still__label"><time datetime="2026-10-05T19:37">Oct 5, 2026</time></span>
    <h3 class="ed-still__title">Letterboxd Is Getting Treated Like a Taste Machine</h3>
    <p class="ed-still__dek">One whole sentence.</p>
  </a>
</article>
```

- No modifier: the title is a film or a name, in Sectra. `ed-still--news`: the title is a headline, in Tiempos Headline.
- No art: a film still gets `ed-plate--still`. A news story gets the text notice (9.10) instead of this card.

### 9.9 Rail — `ed-rail`

Purpose: a row of cards that runs off the right edge. A native scroller.

```html
<div class="ed-rail" data-ed-rail>
  <ul class="ed-rail__track" data-ed-rail-track tabindex="0" aria-label="The twelve newest reviews">
    <li class="ed-rail__item"> … one card … </li>
  </ul>
  <div class="ed-rail__ctrl">
    <button class="ed-rail__btn ed-rail__btn--prev" type="button" data-ed-rail-prev aria-label="Previous reviews" hidden>ARROW</button>
    <button class="ed-rail__btn" type="button" data-ed-rail-next aria-label="Next reviews" hidden>ARROW</button>
  </div>
</div>
```

- Put the rail outside `ed-wrap`. It pads itself to the hang line.
- Item width: `--ed-rail-w` on the item (default 148 to 216px).
- The buttons are printed with `hidden`. The script shows them, and sets `aria-disabled="true"` at each end.
- No dots. No autoplay.
- Do not use a rail for a list that a reader must scan (picks, winners). Use ruled rows.
- Accessibility: the track is focusable (`tabindex="0"`) with a label, so the keyboard can scroll it.

### 9.10 Wire — `ed-wire`, and text notice — `ed-notice`

Purpose: one chronology of news. Day stamp, time, headline, whole-sentence dek, thumbnail at right.

```html
<div class="ed-wire">
  <h3 class="ed-wire__day"><time datetime="2026-10-05">Monday, October 5</time> <span>Earlier that day</span></h3>
  <ol class="ed-wire__list">
    <li class="ed-wire__row">
      <time class="ed-wire__time" datetime="2026-10-05T19:37">7:37 PM</time>
      <h4 class="ed-wire__head ed-news"><a href="…">Of Course Robert Eggers Isn’t Modernizing Shakespeare</a></h4>
      <p class="ed-wire__dek">Eggers is making Romeo and Juliet in Elizabethan English. …</p>
      <span class="ed-wire__thumb ed-frame ed-frame--news"><img …300×200…></span>
    </li>
    <li class="ed-notice">
      <p class="ed-notice__label"><time datetime="2026-10-05T15:47">3:47 PM</time></p>
      <h4 class="ed-notice__head"><a href="…">Casablanca and Chinatown Now Share a Landlord</a></h4>
      <p class="ed-notice__text">The opening paragraph of the story.</p>
    </li>
  </ol>
</div>
```

- A row without a picture: leave out `ed-wire__thumb`. The text takes the full width.
- A story without art, used as a feature: print `ed-notice` (an ink bar, a larger headline, the opening paragraph). It can be an `li` in the wire or an `article` on its own. `ed-notice--cols` sets the text in two columns from 900px; use it when the notice spans 8 columns or more.
- The wire reads its own width (a container query at 600px). In a narrow column it keeps the stacked form: time above the headline, a 96px thumbnail at right, the dek under both.
- The whole row is the link (`a::after`). One link per row.
- The dek is never cut.
- Data: `lunara_home_carousel_slides('journal')` or the journal query. Group by day; print one `ed-wire__day` per day.

### 9.11 Ratings index — `ed-index`

Purpose: a list of reviews to scan. A table on a desktop, ruled rows on a phone.

```html
<table class="ed-index" role="table" aria-labelledby="ed-home-index-title">
  <thead role="rowgroup">
    <tr class="ed-index__head" role="row">
      <td role="cell"></td>
      <th role="columnheader" scope="col">Film</th>
      <th role="columnheader" scope="col">Score</th>
      <th role="columnheader" scope="col">Directed by</th>
      <th role="columnheader" scope="col">Year</th>
      <th role="columnheader" scope="col">Filed</th>
    </tr>
  </thead>
  <tbody role="rowgroup">
    <tr class="ed-index__row" role="row">
      <td class="ed-index__thumb" role="cell"><span class="ed-frame ed-frame--sheet"><img …72×108…></span></td>
      <th class="ed-index__film" role="rowheader" scope="row"><a href="…"><span class="ed-film">The End of Oak Street</span><span class="ed-index__take">All Killer, Full Heart</span></a></th>
      <td class="ed-index__score" role="cell"><span class="ed-stamp ed-stamp--row" role="img" aria-label="5 out of 5">…</span></td>
      <td class="ed-index__meta" role="cell">David Robert Mitchell</td>
      <td class="ed-index__meta" role="cell">2026</td>
      <td class="ed-index__meta" role="cell"><time datetime="2026-09-07">Sep 7, 2026</time></td>
    </tr>
  </tbody>
</table>
```

- Print the roles. The sheet sets the table parts to `display:block` and `grid`, and the roles keep the table meaning.
- Six cells per row, in this order. The grid has six fixed tracks.
- No art: `ed-plate--thumb` in the thumb frame.
- No take: leave out the `ed-index__take` span.
- Phone form (under 900px): thumbnail left, stamp right, director and year under the take. The filed date is hidden. See `components-frame-index.html`.
- Home hides the thumbnail in the phone form (a rule in the home sheet). Other routes keep it.
- The whole row is the link.

### 9.12 Data table — `ed-table`

```html
<table class="ed-table ed-table--stack">
  <caption class="ed-vh">Best Picture, the last five winners</caption>
  <thead><tr><th scope="col">Best Picture winner</th><th scope="col">Ceremony</th><th scope="col" class="ed-table__num">Film year</th></tr></thead>
  <tbody>
    <tr><th scope="row">Anora</th><td data-ed-label="Ceremony">97th</td><td data-ed-label="Film year" class="ed-table__num">2024</td></tr>
  </tbody>
</table>
```

- `ed-table__num`: right-aligned numbers. Row headers are Sectra.
- `ed-table--stack`: under 640px each row is a ruled block and each `td` prints its `data-ed-label`. The `thead` stays for screen readers.
- The Oscars Ledger plugin uses this table for nominations, with `ed-flag` for a winner (9.19).

### 9.13 Button — `ed-btn`

```html
<a class="ed-btn" href="…">All 262 reviews ARROW</a>
<a class="ed-btn ed-btn--line" href="…">Open the full index ARROW</a>
<button class="ed-btn" type="submit">Search</button>
<span class="ed-btn" aria-disabled="true">No more reviews</span>
```

- Solid gold, or `--line` (outline). 48px tall. The arrow is optional and travels 4px on hover.
- Disabled: `aria-disabled="true"` on a `span` or a `button`.

### 9.14 Ticket link — `ed-ticket`

Purpose: the one gold call to action of a lead frame. One per page.

```html
<a class="ed-ticket" href="…"><span class="ed-ticket__label">Read the review</span><span class="ed-ticket__go">ARROW</span></a>
```

### 9.15 Arrow link — `ed-link`

```html
<a class="ed-link" href="…">All 317 dispatches ARROW</a>
<a class="ed-link ed-link--out" href="https://www.imdb.com/title/tt4614612/">On IMDb<span class="ed-vh">: Peterloo</span> OUT</a>
```

- 44px tall. `--out`: a link that leaves the site; use the OUT svg. Add hidden text when several links read the same.

### 9.16 Pagination — `ed-pages`

```html
<nav class="ed-pages" aria-label="Pages">
  <ul>
    <li><span class="ed-pages__item ed-pages__item--prev" aria-disabled="true"><span class="ed-vh">Previous page</span>ARROW</span></li>
    <li><a class="ed-pages__item" href="…" aria-current="page"><span class="ed-vh">Page </span>1</a></li>
    <li><a class="ed-pages__item" href="…"><span class="ed-vh">Page </span>2</a></li>
    <li><span class="ed-pages__item ed-pages__item--gap" aria-hidden="true">…</span></li>
    <li><a class="ed-pages__item" href="…"><span class="ed-vh">Page </span>11</a></li>
    <li><a class="ed-pages__item ed-pages__item--next" href="…"><span class="ed-vh">Next page</span>ARROW</a></li>
  </ul>
</nav>
```

- States: `aria-current="page"` (solid), `--gap`, `aria-disabled="true"` on a `span` at the first or last page. Items wrap.

### 9.17 Breadcrumbs — `ed-crumbs`

```html
<nav class="ed-crumbs" aria-label="Breadcrumb">
  <ol>
    <li><a href="/">Lunara Film</a></li>
    <li><a href="/reviews/">Reviews</a></li>
    <li><span aria-current="page">Clayface</span></li>
  </ol>
</nav>
```

### 9.18 Filter chips — `ed-chips`, `ed-chip`

```html
<ul class="ed-chips">
  <li><a class="ed-chip" href="…" aria-current="true">All <span class="ed-chip__n">262</span></a></li>
  <li><a class="ed-chip" href="…">4.5</a></li>
  <li><button class="ed-chip" type="button" aria-pressed="false">2026</button></li>
</ul>
```

- A link chip is selected with `aria-current="true"`. A button chip with `aria-pressed="true"`.
- Chips wrap. They never clip and never scroll sideways. `__n` is an optional count.

### 9.19 Field — `ed-field`; tag — `ed-tag`; flag — `ed-flag`

```html
<form class="ed-field" role="search" action="/oscars/explore/" method="get">
  <label class="ed-field__label" for="ed-home-ledger-q">Search the Ledger</label>
  <div class="ed-field__row">
    <input class="ed-field__input" id="ed-home-ledger-q" type="search" name="q" placeholder="A film, a person, a year" autocomplete="off" enterkeyhint="search">
    <button class="ed-btn" type="submit">Search</button>
  </div>
</form>

<span class="ed-tag">Nominee</span>
<span class="ed-flag">Winner</span>
```

- The label is always visible. The form works without script. The Ledger search posts to the explorer base URL with `name="q"`.
- `ed-tag` is an outline. `ed-flag` is solid. A winner is a flag with the word "Winner". Colour alone never marks a winner.

### 9.20 Pull quote — `ed-quote`

```html
<figure class="ed-quote">
  <blockquote><p>The quote, as the content stores it.</p></blockquote>
  <figcaption class="ed-quote__by">From the review of The Odyssey</figcaption>
</figure>
```

- Print it only when the post has a pull quote. No template writes one.

---

## 10. Inverted surfaces

| Class | Ground | Text | Use |
|---|---|---|---|
| `ed-on-board` | ink white | navy | the Journal letter board |
| `ed-on-gold` | gold | navy | the gold leaf |

Add the class to a box. It sets the ground and re-points the contextual tokens. Inside it, every shared component turns navy: text, labels, rules, links, the focus ring, stamps, buttons, chips, tags. A plain link in a `p` or `li` gets an underline. `ed-link` and headline links get an underline on hover.

Contrast: navy on gold is about 8:1. Navy on ink is about 17:1. Do not put gold text on the board, or ink text on the gold leaf. In a route sheet, colour text inside a surface with `var(--ed-fg)`, `var(--ed-fg-2)` and `var(--ed-accent)`, never with `var(--ed-ink)` or `var(--ed-gold)`.

---

## 11. Prose — `ed-prose`

Wrap `the_content()` in `<div class="ed-prose">`. Add `ed-prose--dropcap` for a gold Sectra capital on the first paragraph (reviews).

Styled inside it: `p`, `h2` and `h3` (Sectra), `h4` (Bebas, gold), `a` (light gold, underlined), `ul` (square marks), `ol`, `blockquote` (gold bar, italic), `hr` (a short gold bar), `figure` with `figcaption`, `table` (as `ed-table`), `img` (block, fluid).

Embedded video: wrap the iframe or video in `<div class="ed-embed">`. It is a 16:9 box.

The measure is about 33em. Reading copy is 19px on a phone and 20px from 900px. Links in prose are exempt from the 44px target rule.

A still inside prose:

```html
<figure>
  <span class="ed-frame ed-frame--flat"><img … alt="A description"></span>
  <figcaption>Clayface (2026), directed by James Watkins.</figcaption>
</figure>
```

---

## 12. Script hooks

`lunara-edition.js` has no dependencies. It is safe with `defer`. It is safe to run twice: each element it sets up gets `data-ed-ready`. After new markup arrives, call `window.lunaraEditionInit()`.

| Hook | Behaviour | Without script |
|---|---|---|
| `[data-ed-header]` + `[data-ed-menu]` | MENU toggles `aria-expanded`. Escape closes and returns focus. `.is-compact` when `scrollY > 60` | all links show; no sticky phone bar |
| `[data-ed-ticker]` + `[data-ed-ticker-track]` + `[data-ed-ticker-toggle]` | doubles the list (the copy is `aria-hidden`, out of the tab order), sets `--ed-tick`, adds `.is-running`, shows the Pause button. The button toggles `.is-paused` and its text (`data-ed-pause`, `data-ed-play`). Hover and focus hold it in CSS. Off under reduced motion | a still strip that scrolls by hand |
| `[data-ed-rail]` + `[data-ed-rail-track]` + `[data-ed-rail-prev]` + `[data-ed-rail-next]` | shows the buttons, scrolls 80% of the track width, sets `aria-disabled` at the ends | a native scroller |
| `[data-ed-strip]` + `[data-ed-bar]` + `[data-ed-strip-readout]` + `[data-ed-strip-link]` + `[data-ed-strip-prev]` + `[data-ed-strip-next]` | a bar under the pointer, or the buttons, write that ceremony into the readout and the link, and mark the bar `.is-current` | the readout and the link show the newest ceremony |

Print script-only buttons with the `hidden` attribute.

---

## 13. Title tier and stamp size

**Title tier.** Count the characters of the film title: `mb_strlen( trim( $film ) )`. The film title is the first part from `lunara_split_review_headline()`, without the take.

| Characters | Tier | Title class | Example |
|---|---|---|---|
| 1 to 9 | xl | `ed-title ed-title--xl` | Clayface, Primetime |
| 10 to 16 | l | `ed-title ed-title--l` | The Odyssey, West Side Story |
| 17 to 32 | m | `ed-title` | Guardians of the Galaxy Vol. 3 |
| 33 or more | s | `ed-title ed-title--s` | Do Not Expect Too Much From the End of the World |

On Home, print the same tier on the lead block: `ed-home-lead ed-home-lead--xl` (or `--l`, `--m`, `--s`). The block uses it to size the notch. A title wraps at a space and is never clipped. Tiers xl and l fit one line from 900px for the titles in the archive; a very wide title wraps to two lines and the block grows.

**Stamp size.**

| Where | Class |
|---|---|
| the lead frame of a page (Home lead, Review lead). One per page | `ed-stamp ed-stamp--lead` |
| a poster card, a Debrief film, a card in a grid | `ed-stamp` |
| a row of the ratings index, a ticker or list row | `ed-stamp ed-stamp--row` |

**Board headline.** `ed-letters` to 60 characters, `ed-letters ed-letters--s` above 60.

---

## 14. Home blocks and Site Studio slots

Each block is a direct child of `main`, stands alone, and works in any order. Each carries `data-lunara-site-studio-section="<slug>"` with the classic slot slug. Copy the markup from `home.html`. No block needs a new data module, except the ceremony strip.

| Block | Root | Slot slug | Data |
|---|---|---|---|
| Lead frame and three-desk strip | `div.ed-home-top` > `article.ed-home-lead` + `nav.ed-home-desks` | `hero` | `lunara_get_home_front_door_lead()`, `lunara_split_review_headline()`, hero slide `focal_x`, `focal_y`, `zoom`; `lunara_pillar_desk_items()`; first item of `lunara_get_home_running_order_reviews()` |
| Ticker | `section.ed-home-ticker` | none (prints after `hero`) | `lunara_get_home_running_order_reviews()`, `lunara_pillar_desk_items()`, the first Sweep Watch pick |
| Journal | `section.ed-home-journal` | `dispatch` | `lunara_home_carousel_slides('journal')` or `lunara_get_home_front_door_journal()`; `lunara_home_dispatch_archive_url()` |
| Reviews: rail and ratings index | `section.ed-home-reviews` | `featured` (the index part can serve `latest-reviews`) | `lunara_get_home_running_order_reviews(22)`; meta `_lunara_score`, `_lunara_year`, `_lunara_director`; `lunara_card_excerpt()`; `wp_count_posts('review')->publish` |
| Debrief | `section.ed-home-debrief` | `pairing-desk` | `lunara_home_stills_that_rhyme_set()`, `lunara_home_stills_that_rhyme_copy()`, `lunara_debrief_method_roles()` |
| Ledger: title, search, 98, gold leaf, ceremony strip, Best Picture | `section.ed-home-ledger` | `ledger` | `lunara_get_home_ledger_band_data()`; explorer URL `/oscars/explore/` with `name="q"`; **new:** ceremony strip rows |
| Sweep Watch | `section.ed-home-picks` | `oscar-picks` | `lunara_home_oscar_picks_ceremony_year()`, `lunara_home_oscars_selection('picks', $year)`, `lunara_site_studio_home_oscars_lineup()`, `lunara_home_oscar_artwork()` |
| Oscar fact | `section.ed-home-fact` | `oscar-facts` | `lunara_get_oscar_facts()` |
| Footer | `footer.ed-footer` | `footer` | section 5 |

Notes for each block:

- **Lead.** Children of `article.ed-home-lead`, in this order: `div.ed-home-lead__frame.ed-frame` (the one `fetchpriority="high"` image, `sizes="130vw"`), `div.ed-home-lead__card` (kicker `p.ed-label.ed-home-lead__kicker` + `h2.ed-title`), `p.ed-take.ed-home-lead__take`, the lead stamp, `dl.ed-billing.ed-home-lead__billing`, `a.ed-ticket.ed-home-lead__ticket`, `p.ed-dek.ed-home-lead__dek`, `p.ed-caption.ed-home-lead__caption`. The grid places them. Leave out a part with no data; the layout holds. The frame height keeps the title card and the desk strip on the first screen (`--ed-reserve`).
- **Desk strip.** Three `li.ed-home-desks__item`: a desk link with the count in `<b>` and the arrow, a date (`time.ed-label.ed-home-desks__when`), and one line. The Reviews line is `p.ed-home-desks__line.ed-film` (film, colon, take in `em`). Journal and Oscars lines are `p.ed-home-desks__line.ed-news`. The Oscars line is the `title` of the Oscars item of `lunara_pillar_desk_items()`.
- **Ticker.** `h2.ed-home-ticker__label`, `div.ed-home-ticker__window` > `div.ed-home-ticker__track[data-ed-ticker-track]` > one `ul` of `li > a.ed-home-ticker__item`. In an item: `<span>` = desk, text = title, `<b>` = "2.5 out of 5". Then the toggle button with `hidden`. Label, window and button are three grid cells. They cannot overlap.
- **Journal.** `div.ed-bleed` holds `article.ed-home-journal__lead` (still frame `--flat`, board `div.ed-home-journal__board.ed-on-board` with kicker, `h3.ed-letters` and dek, and `div.ed-home-journal__note` with the first paragraph) and `div.ed-home-journal__wire.ed-wire`. The note shows from 1200px. The wire ends with one `li.ed-notice` when a recent story has no art.
- **Reviews.** The first rail item has `ed-home-reviews__first`, and its card has `ed-home-reviews__feature`, a `p.ed-home-reviews__excerpt` and a `span.ed-link.ed-home-reviews__go[aria-hidden]`. The index holds the next ten reviews.
- **Debrief.** `article.ed-home-debrief__film` (poster with a card stamp, `h3.ed-title`, take, billing with year and where to watch, link) and `ol.ed-home-debrief__pairs` with three `li.ed-home-debrief__pair`: `--echo` (gold), `--counter` (terracotta), `--career` (steel blue). Each pair: role, question, poster frame, `div.ed-home-debrief__what` (`h4.ed-film`, year, IMDb link), and the argument `p.ed-home-debrief__why`. Pick a review that has all three pairings.
- **Ledger.** `div.ed-home-ledger__top` (label, `h2.ed-ledger`, dek, the search field, the room-scale `98`), `div.ed-home-ledger__leaf.ed-on-gold` (four `a.ed-home-ledger__door`: numeral, name, verb with arrow; then the films and people line), the ceremony strip, and `div.ed-home-bp` (the last five Best Picture winners; the newest hangs larger from 900px; ruled rows on a phone).
- **Ceremony strip (new data).** One `<span data-ed-bar style="--ed-n:144" data-ed-name="98th Academy Awards" data-ed-read="2025: 144 nominations. Best Picture: One Battle after Another." data-ed-href="/oscars/ceremony/98/"></span>` per ceremony, oldest first, inside `div.ed-home-strip__bars[role="img"][aria-label]`. `--ed-n` is the nomination count; the tallest bar is 190. The axis prints one `<span style="--ed-i:N">` per decade, where N is the index of that ceremony, counted from 0, and `--ed-count` on the axis is the number of ceremonies. Needed per ceremony: number, year label, nomination count, Best Picture winner. The bars are a picture, not links: a 3px bar cannot be a touch target. The readout and its link carry the action.
- **Sweep Watch.** The outline `99` is the next ceremony number. Three `li.ed-home-picks__pick`. A pick without a picture adds `ed-home-picks__pick--text` and prints `ed-plate--still` in the frame.
- **Oscar fact.** One fact. The large numeral and its unit are printed only when the fact has a number that can stand alone. If not, leave out `p.ed-home-fact__num`.

---

## 15. Route sheets

One sheet per route: `lunara-edition-<route>.css`. It loads after the base sheet.

| Route | Block prefix |
|---|---|
| Home | `ed-home-*` |
| Reviews archive | `ed-reviews-*` |
| Single review | `ed-review-*` |
| Journal index | `ed-journal-*` |
| Single article | `ed-article-*` |
| Oscars (theme pages and the Oscars Ledger plugin) | `ed-oscars-*` |
| Utility pages (About, Debrief, search, 404) | `ed-util-*` |

Rules for a route sheet:

1. Name: `ed-<route>-<block>__<part>` and `ed-<route>-<block>--<variant>`. State classes are `is-*` (`is-compact`, `is-running`, `is-paused`, `is-current`).
2. Do not restyle a base class from outside. To change a base part inside your block, write `.ed-<route>-<block> .ed-<part>` (as Home does for the feature card).
3. Do not use an `ed-home-*` class on another route. Home devices that other routes need (the lead frame with its notch, the letter board, the gold leaf doors, the ceremony strip, the Debrief pairings) are in the home sheet today. Build the route's own block from the tokens and the shared parts, or ask for a promotion (section 16).
4. Use tokens for every colour, size and space. Use the contextual tokens for colour.
5. Follow section 1. Keep a table of contents at the top of the sheet.
6. The Oscars Ledger plugin uses the same tokens and shared classes. It prints `ed-table`, `ed-chips`, `ed-pages`, `ed-crumbs`, `ed-field`, `ed-flag`, `ed-numeral`, and puts its own blocks under `ed-oscars-*`.
7. Custom properties that a block sets for itself start with `--ed-` (for example `--ed-rail-w`, `--ed-focal`, `--ed-n`).

---

## 16. Base-sheet requests

Do not edit `lunara-edition-base.css`. Other routes depend on it, and it has 186 bytes left under 40,000.

To ask for a change, append an entry to `/home/user/_rig/design/final/BASE-REQUESTS.md`:

```
## <date> · <route> · <short title>
Need: what the route cannot do with the current base.
Proposal: class names and the rule, or the token and value.
Cost: bytes added to the base sheet. Bytes it removes from route sheets.
Used by: which routes.
```

A request is accepted when two routes or more need the part, or when it fixes a defect of a shared part. Until then, keep the rule in the route sheet under the route prefix. A promoted part gets a section in this file and a block in `components.html`.

---

## 17. Known limits

- The base sheet is at 39.8 KB. A promotion needs a matching cut.
- The phone Home page is 10,981px at 390px wide. The brief asks for about 10,000px.
- The ceremony strip bars are not links. The readout link and the previous and next buttons give access to each ceremony. Without script only the newest ceremony and "Walk all 98 ceremonies" are linked.
- The ticker has no classic Site Studio slot. It prints with the `hero` slot.
- At 320px the ticker window is about 145px wide between its label and the Pause button.
- At 1024×768 the frame is at its 320px floor, and the last line of the desk-strip headlines is under the fold.
- The Blocksy off-canvas drawer and Blocksy skip link are not styled here: `ct-*` classes are off limits. An edition template must not print them.
- The pull quote in the content pack is cut by the pack. The component prints what the content stores.
