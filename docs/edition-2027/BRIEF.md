# LUNARA FILM — Edition 2027 — final design brief (revision 2, binding)

Three complete directions were prototyped and three independent judges scored
them (see `../JUDGES.md`). All three judges ranked MARQUEE first. This brief is
the decision of the design lead after the judges. It replaces every earlier
brief.

- `../marquee/` — THE LEAD. Its page architecture, header, lead frames, title
  cards, stamp, billing block, Journal letter board, Debrief and footer are the
  base of the final design.
- `../cinematheque/` — THE OSCARS DONOR AND THE TYPE RULE. Its ceremony strip,
  decade index, forecast board, typographic plate, desk counts, phone header and
  its strict "one face, one job" rule are grafted in.
- `../broadsheet/` — THE SAFETY NET FOR REAL CONTENT. Its dated wire, day
  headers, whole-sentence deks, captions, ratings index and phone reflow are
  grafted in.

Each folder has `DIRECTION.md`, 4 pages, `styles.css`, `shots/` and `ov/`
(downscaled full pages). Read all three `DIRECTION.md` files, read
`../JUDGES.md` in full, and look at the screenshots before you write CSS. Avoid
every defect the judges list.

## 1. What never changes

- Name: "LUNARA FILM" / "Lunara Film". Never "Lunara" alone in visible copy.
- Logo: the gold wordmark image, used as `<img>`. Never redrawn or recoloured.
- Palette: ground `#0a1520`, surface `#0f1d2e`, gold `#c9a961`, light gold
  `#e0c481`, ink `#fafbfc`, muted ink `#a8a8b8`. Pairing accents only inside the
  Debrief: terracotta `#c8735a` (Counter Program), steel blue `#7fa3c7` (Career
  Context), gold (Theme Echo). Everything else is a shade or a transparency of
  these. No new hue.
- Square corners on every public surface. The logo is the only curve.
- No text under 13px. Bebas labels and role words are 15px to 16px, in ink or
  gold, not in muted grey. Reading copy is 17px or more. Touch targets are 44px
  or more.
- Motion uses transform and opacity only. All motion is off under
  `prefers-reduced-motion: reduce`. Content is visible without JavaScript and
  without scroll.
- No background-image for content pictures. Pictures are `<img>` with real
  width and height, `srcset` and a `sizes` value that matches the frame.
- No star glyphs, no icon font, no emoji. Arrows and marks are CSS or inline SVG.
- No fake data. Every number, date, quote and caption on a page is real.

## 2. The idea

LUNARA FILM is a cinema at night. Every page opens like a title card over a
widescreen frame. Credits are set the way a one-sheet sets its billing block.
The score lands as a stamp. One left hang line, one palette and one billing
face hold the three desks together. Each desk owns ONE signature surface, so
nobody mistakes one desk for another:

| Desk | Signature surface | Headline face |
|---|---|---|
| Reviews: the feature presentation | The scope frame with the notched title card | GT Sectra Display |
| Journal: the lobby letter board and the wire | The ink-white letter board (the only light surface on the site) | Bebas Neue on the board, Tiempos Headline in the wire |
| Oscars: the awards-night marquee and the archive | The gold-leaf band (solid gold, navy type) and room-scale numerals | Canela Deck numerals |

Inverted surfaces are limited to these two: the white letter board and the gold
leaf. The owner asked three times for "more dynamic" and "not plain". Be bold.

## 3. Type roles (one face, one job; never break this rule)

| Role | Face | Notes |
|---|---|---|
| Film titles, section titles, pairing titles, pull quotes | GT Sectra Display Regular / Medium | Lead title up to `clamp(…, 13vw, 13.5rem)`. Four length tiers chosen by character count: xl (up to 9), l (up to 16), m (up to 32), s (longer). Short two- or three-word titles may stack one word to a line. |
| The take (review subtitle), emphasis phrase in a section title | GT Sectra Display Regular Italic | Light gold or ink. |
| Numerals and the plain words of the Ledger title ONLY | Canela Deck Light / Regular | Never for film or person names: the web cut has no quotes, dashes, parentheses or fractions. |
| News headlines in lists and cards | Tiempos Headline Semibold | Journal only. |
| The Journal nameplate and the letter-board headline | Bebas Neue | Navy capitals on the ink-white board. Size tiers by headline length so an 80-character headline never passes four lines. |
| Reading copy, deks, captions | Tiempos Text Regular / Italic / Semibold | 17px phone, 18px to 20px desktop, measure about 33em (62 to 70 characters), line-height 1.62 to 1.7. Deks are whole sentences. Never cut a dek in the middle of a word or with an ellipsis. |
| Labels, nav, credits, dates, table heads, the stamp numeral | Bebas Neue 400, caps, tracked 0.08em to 0.14em | 15px to 16px labels; billing block = small role word + larger name. |

Font budget: at most 6 font files on a page. Canela loads only where numerals
appear (Home, Oscars). The base sheet declares every face; a page downloads
only the faces it uses.

## 4. Grid

- Mobile first. Page gutter `clamp(20px, 4.5vw, 72px)`. 12 columns from 900px,
  gap `clamp(16px, 2vw, 32px)`, measure about 1360px. Breakpoints: 640, 900,
  1200.
- One hang line: everything starts on the left gutter. Nothing is centered.
- Asymmetry by rule: display type takes columns 1 to 8, reading copy starts at
  column 4, meta lives in a narrow left rail or a right column of 4. A rail
  exists only where it has content. No empty rail.
- Full-bleed bands (stills, the letter board, the gold leaf, numerals, rails)
  ignore the gutter on one or both sides. Rails run off the right edge.
- Aspect tokens named after film formats: scope 2.39/1, flat 1.85/1, wide 16/9,
  academy 4/3, news 3/2, one-sheet 2/3.
- Phone: one column, 20px gutters. Stills are full-bleed (5:4 lead). Tables
  become ruled rows. Filter chips wrap. No sideways rail for lists that a
  reader must scan (forecast picks, winners): use stacked ruled rows. Keep the
  phone Home page under about 10,000px.

## 5. The devices (the final set)

1. **Header (Marquee).** One row on desktop: logo left; a Bebas strip right:
   REVIEWS, JOURNAL, OSCARS with their counts as small gold numerals (262, 317,
   98), then DEBRIEF, ABOUT, a rule, SEARCH. The current desk has a gold bar.
   No hamburger on desktop. Phone: logo and a MENU button (Debrief, About,
   Search inside), and under them a ruled bar of the three desks with counts.
   The header is not tall. It must be proven at 320px and 360px.
2. **The scope frame and the notch (Marquee).** Home and the single review open
   with a full-bleed still. The height is capped so that, at 1440x900, the title
   card, the dek and the top of the three-desk strip with its headline lines
   are on the first screen. The film title sits in a ground-coloured notch cut
   into the lower-left corner of the frame. Hard square cut. No gradient veil.
   The notch never covers more than about 60% of the frame width. A caption
   line sits under the frame (film title and year; a credit only when the
   content rules allow one).
3. **The title card.** Film title in GT Sectra Display, the take under it in
   Sectra Italic, then the billing block row (DIRECTED BY, RELEASED, WHERE TO
   WATCH, REVIEWED).
4. **The score stamp: the ONE score device.** A solid gold square, navy Bebas
   numeral, "OUT OF 5". Three sizes: lead (straddles the frame edge), card
   (hangs on a poster corner), row (inline in lists and tables). No star rows.
   No five-cell mark. Always include text for assistive technology ("2.5 out of
   5").
5. **The ticket link.** The gold call to action that straddles the bottom edge
   of the frame on the right ("Read the review", "Skip to the Debrief").
6. **The three-desk strip.** Under the Home lead: three ruled columns, one per
   desk: name, count, the newest headline as a link, an arrow.
7. **Section heads (Marquee).** A Bebas label line, then a Sectra title with one
   italic emphasis phrase ("Film news, in the *first person*."), an optional
   "All 262 reviews" link on the right. Do not use a two-tone Canela title on
   every section.
8. **The poster rail and the wall.** One-sheets at 2:3 with a corner stamp. On
   Home a rail runs off the right edge with previous and next buttons; the
   newest poster may hang larger with its excerpt. The typographic plate
   (Cinematheque: title in Sectra, director and year in Bebas, gold hairline
   frame) replaces missing art and is also painted behind every poster as the
   loading state.
9. **The ratings index (Broadsheet).** Ruled rows that preview the archive:
   thumbnail or plate, film + take, stamp, director and year, filed date.
10. **The letter board (Marquee) and the wire (Broadsheet).** The Journal lead
    is an ink-white panel with navy Bebas capitals beside a flat still, with the
    dek and a "From the post" excerpt. Under it ONE chronology: dated rows
    grouped by month with day stamps (and time of day when posts share a date),
    Tiempos Headline, whole-sentence deks, a thumbnail at right. A story
    without art is a deliberate text notice: an ink bar, a larger headline, the
    opening paragraph (two columns on desktop). Never an empty frame.
11. **The gold leaf (Cinematheque + Broadsheet).** On the Oscars portal and the
    Home Oscars block: one solid gold band with navy type where the four totals
    (98 ceremonies, 12,138 nominations, 3,516 wins, 66 categories) are doors
    with a verb each ("Walk the ceremonies", "Browse the categories", "Open the
    explorer", "See the winners"), plus the line about 5,248 films and 8,405
    people. On a phone it is a ledger column.
12. **Ceremony numerals (Marquee).** Canela Deck Light in gold at room scale.
    Solid for the record (98). Outline for a forecast (99).
13. **The ceremony strip and the decade index (Cinematheque).** 98 bars, one per
    ceremony; height = nominations; each bar links to its ceremony; a fixed
    readout names the ceremony on hover and focus. On a phone the strip is a
    picture with one "Open the ceremonies" link (the bars are too narrow to
    tap). The decade index is a table.
14. **The forecast board.** Sweep Watch: the outline 99, two picture picks, then
    every pick as numbered ruled rows 01 to 15 (category, pick, the case). A
    stacked ruled list on a phone.
15. **The Debrief (Marquee).** The one-sheet with the stamp on its corner, the
    year and where to watch, then three colour-ruled columns: Theme Echo (gold),
    Counter Program (terracotta), Career Context (steel blue), each with poster,
    title, argument and IMDb link. Role names are always written in full.
16. **Search as the front door of the Ledger.** A large field with a gold
    button, in the Oscars hero, before the numbers.
17. **The footer as the bottom of a one-sheet (Marquee).** Billing-block type,
    the logo, the navigation columns, the desk counts, one Sectra italic line,
    the legal line.
18. **The marquee ticker.** One slim moving band on Home with the latest item of
    each desk and recent scores. It has a Pause control that does not overlap
    its label. Under reduced motion it is a still strip. It must not repeat the
    rail under it. It is one independent block that can be removed.

## 6. Page plans

**Home (default order; each block is independent and can be reordered or
hidden):** lead frame with notch, stamp, ticket and billing block; three-desk
strip; ticker; Journal block (letter board lead + dated column); Reviews block
(poster rail with stamps, then the ratings index); Debrief block; Oscars block
(Ledger title with search and the room-scale 98; gold leaf with door totals;
ceremony strip; the last five Best Picture winners under Canela ordinals, the
newest larger on desktop and ruled rows on a phone; three Sweep Watch picks
under the outline 99; one Oscar Fact with a Canela numeral and a unit label);
footer.

**Single review:** scope frame, notched title, stamp, take, billing row,
caption; dek; reading column about 33em with a drop cap; breakout pull quote
under a gold rule only when the content has one; a left rail with "After the
credits" (the three pairings as poster thumbnails that jump to the Debrief) and
the one-sheet with a caption; "Skip to the Debrief"; the Debrief; "In the Oscar
Ledger: N nominations, N wins" only when real data links the film; "Also
playing" poster rail, then ratings rows. A no-still variant is required: a
type-only title card on the ground colour with the one-sheet or the plate at
the right. State the score at most twice: the stamp and the Debrief.

**Reviews archive:** a short poster wall of the newest reviews, then the
ratings index, paginated, with sort and filter chips. Plates for films without
art at card size and at thumbnail size.

**Journal front:** Bebas JOURNAL nameplate with the real count and latest date;
filter chips (count only on All); the letter-board lead with a flat still and
"From the post"; then the one chronology (wire). Optional right rail that
sells the newest review and Sweep Watch.

**Journal article:** news typography: Tiempos Headline title, dateline, flat or
news-ratio hero with optional caption, a reading column, a compact "more from
the wire" list. Many articles are short (median 239 words) and many have no
picture: both states must look intended.

**Oscars portal:** Ledger title (plain words in Canela), search field, solid
room-scale 98; the gold leaf with door totals; ceremony strip and decade index;
last five Best Picture winners; Sweep Watch board; facts; the research doors.

**Ledger pages (ceremony, category, film, person, explorer):** table language
with tabular figures, hairline rules, Bebas heads, Sectra film titles, the row
stamp language for winners (a gold WINNER flag with a word, not only colour),
ruled rows on a phone.

## 7. Motion

- Lights down: on load the lead still fades up, the title rises into its notch
  and the stamp lands. Under 1 second, once.
- The ticker runs. Posters lift 8px on hover and focus. Stills push in 3 to 4%
  inside their frame. Link arrows travel 4px.
- Numerals slide a few percent with scroll-driven animation where the browser
  supports it. No backwards fill: an unsupported browser shows the final layout.
- Cross-page: `@view-transition { navigation: auto; }` with a short cross-fade.
- No slider dots, no parallax, no scroll-jacking, no grain, no glow, no
  sprockets, no clapperboards.

## 8. Voice of the interface

Remove admin words: "READ FILE", "ON THE DESK: 317 files", "Lunara Film Review"
as a repeated label, "Rows", "Profile File", "Premium Category", "Enter",
"Updated". Use plain reader words: "Read the review", "All 262 reviews", "Keep
reading", "Open the Ledger", "Search the Ledger".

## 9. Production rules for the CSS (the prototype CSS is the production CSS)

- Class prefix `ed-`. Custom properties prefix `--ed-`. Never reuse a classic
  class name (`lunara-*`, `aat-*`, `lle-*`, `ct-*`).
- Files, flat, in one folder: `lunara-edition-base.css` and one route sheet per
  surface: `lunara-edition-home.css`, `-reviews.css`, `-review.css`,
  `-journal.css`, `-article.css`, `-oscars.css`, `-utility.css`.
- Budget: base under 40 KB, each route sheet under 28 KB.
- Every rule is scoped by an `ed-` class or sits under
  `body.lunara-edition-2027`. Element resets are under that body class.
- No `!important`. No id selectors for style. No `border-radius` other than 0.
- `rem` for type. Nothing under `0.8125rem`.
- Focus: 3px light-gold outline with an offset; navy on the gold and white
  surfaces.
- Contrast: never under 4.5:1 for text. Check navy on gold and navy on white.
- No horizontal overflow at 320, 360, 390, 768, 1024, 1440, 1920.
- JavaScript is optional. One small file `lunara-edition.js` may add: menu
  toggle, ticker pause, rail buttons, strip readout.
- Images: width and height on every image, aspect-ratio boxes,
  `fetchpriority="high"` on the lead still only, lazy for the rest.
