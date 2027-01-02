# Lunara Film: public presentation contract

Lunara Film is a film publication and a living Oscar ledger. Its identity comes
from specific criticism, real film imagery, the Lunara Film wordmark, Tiempos,
midnight navy and restrained gold. This contract applies to the existing visitor
features.

## Identity

- The name is always "Lunara Film" ("LUNARA FILM" in capitals), never "Lunara"
  alone, in any copy a person can see: public pages, admin screens, Site
  Studio, the Control Desk, block editor names and descriptions, aria-labels,
  alt text, titles, meta, JSON-LD, feeds, emails, notices and errors. Dalton,
  2026-10-23: it ends the confusion about the name and brands us as FILM.
  Product names follow it as written: Lunara Film Reviews, the Lunara Film
  Journal, The Lunara Film Oscar Ledger, The Lunara Film Debrief, Lunara Film
  Site Studio, the Lunara Film Control Desk. Never "Lunara Film Film".
- Identifiers stay as they are: function, class, block, option and theme-mod
  names, CSS classes and properties, slugs, URLs, the `lunara-film` text domain
  and font-family names. Code does not rewrite saved settings or stored
  content; a stored legacy value is matched at the read boundary and never
  printed, and anything else stored is changed in Site Studio or the editor.
- CI enforces the rule: `tests/brand-name-runtime.php` reads every PHP string
  and template text, every JavaScript string, CSS strings and `theme.json`,
  and fails on a bare "Lunara". Its allowlist is short, and each entry says
  why it is code, not copy.

## Editorial controls

The Home Oscar Forecast uses a centered previous/next and playback control row.
Do not render one pagination marker per forecast record; all records remain
reachable through the arrows, touch scrolling and keyboard navigation.

Lunara Film Site Studio is a first-class daily workspace. Public presentation changes
must preserve its existing controls, saved settings, preview, Apply and history.
Keep relevant content-editor destinations accessible from Studio; do not create
competing settings stores or silently retire controls during visual refinements.
Pairing editors show read-only published-review availability by complete IMDb
identity. Unknown identity and failed lookup are distinct from no published
review. Site Studio's featured-review inspector reports all three saved roles
and links to the owning Review editor. This does not alter pairing content.

## Composition

- Center each page frame, identity/title group, reading column and section heading
  on a shared axis with equal outer gutters. Card rows wrap symmetrically; a
  partial last row is centered. Do not reserve an empty side rail or split a
  masthead into unequal columns. Group actions beneath the centered heading.
  Keep long prose and tabular records readable within those centered frames.
  Check actual box centers at phone and desktop sizes, including odd card counts.
- A real picture stands wherever the site knows one: the editor's own, else a
  still or the poster of the right film, else the portrait of the right person.
  A wrong picture is worse than none. Without one, the words stand alone: no
  initials, no logo, no title in a box and no empty frame (Dalton, 2026-12-26:
  "I really cannot overstate how much I hate placeholders when images are
  widely available").
- Use one clear heading per section. Do not precede it with a second label that
  repeats its meaning. Preserve a saved editorial label when it adds information.
- Always display the full pairing titles: Theme Echo, Counter Program and Career
  Context. They identify three different critical relationships; never shorten
  their visible titles to Echo, Counter or Context, including on phones. Allow
  natural wrapping without truncating the labels. Keep their full arguments and
  film links. Home and archive summaries use editorial columns. A full Review
  shows the three pairings as compact argument cards standing on the Debrief
  band: a 128px poster (96px on phones) beside the role, its Method question
  and the title, with the complete note and the links beneath at the card's
  width; three across from 1101px (a card is then about 300px), one column
  below, and between 641px and 1100px the poster beside the whole argument. A card is unboxed: a 2px top
  accent in its thread colour (Theme Echo gold, Counter Program terracotta,
  Career Context blue), which the role label shares, and nothing else painted.
  Neither layout uses a painted container inside another.
- The Home masthead opens as a full-bleed (`100vw`) Widescreen Cinema Stage on
  Deep Theater Obsidian (`#050b12`). The lead story starts directly under the
  header. Do not put a news ticker, a dateline bar or a status box above it or
  above the Journal stories: the Live Wire and the Journal desk bar were
  retired in 5.2.2 because they repeated the stories next to them. Inside the
  stage, the brand signature sits top-left — pairing
  the bundled sculpted brushed-gold 5-blade crescent-aperture mark
  (`assets/images/lunara-film-icon-160.png` / `320.png`, overridden only by an
  intentional square/icon `custom_logo` upload and accompanied by the `#020611`
  obsidian-navy `lunara-film-social-icon-512.png` social/publisher/favicon
  emblem) beside custom-typeset `'Bebas Neue'` `LUNARA` and Oscar Gold `FILM`
  (`>= 13px`) — balanced opposite the italic editorial dek on the top-right
  (stacking left through 820px). Now Showing spans the full-bleed backdrop (`sizes="100vw"`,
  high priority) with asymmetric left-aligned feature typography and a
  high-contrast (`>= 10:1` dark-ink-on-gold) primary CTA, anchored above a
  docked three-slate Screening-Room Story Reel (`01 Now Showing`, `02 Journal
  Lead`, `03 Oscar Record`) and an edge-to-edge three-pillar cinema marquee
  (`Reviews`, `Journal`, `Oscars` in `'Bebas Neue'`, lazy door art). Story-reel
  slates, tabs, and filter pills never fill with solid gold over gold text:
  active and hover states illuminate deep slate (`#132438`) with a gold top or
  border indicator and crisp white text (`>= 7:1` contrast).
- The lead picture of Home stands in the light (5.17.1). The logo and the story
  reel are off by default, and then no shade lies over the whole picture. A
  phone shows it free above the words, with the label on its lower edge. A
  computer shows it in the right 76% of the stage, and only its left edge goes
  dark below the words. The words start at the 4vw gutter of the sections below,
  end before the middle of the picture, and stay legible on a white one (`>= 3:1`
  for the headline, `>= 4.5:1` for the rest).
- A film page and a talent page open the same way (5.17.1): a still of the film
  in full light, from edge to edge above the words on an upright screen up to
  1024px, and in the right 66% of the page on a wide one. The poster or the
  portrait stands over its lower edge or on its left. The still is the Backdrop
  Image that the editor chose, else one that the Oscars Ledger knows by the IMDb
  ID. A person stands beside a film that won for them, and the page names that
  film. Without a still the poster stands there whole and larger, in the light of
  its own colors: the same poster once more behind it, so far out of focus that
  only its colors are left (5.20.4). The art of a poster is never cut to a wide
  picture. A film without a poster stands beside the portrait of a nominee, and
  the page names that person (5.18.0).
- The page "not found" opens the same way (5.18.0), on a still of a film about
  somebody who is lost, another one each day. The page names the film. Below it
  stand the newest article, the newest review and the Oscars, each with its
  picture. A list of notes shows only what the editor wrote in Site Studio.
- The four link cards of the Oscars portal each open with a film still in its
  own colors, square on a phone and 16:9 on a wide screen, with the title of the
  film on its lower edge. The two cards at the end of that page open with the
  picture of the newest article and of the newest review (5.18.0).
- A review shows its film (5.20.0; Dalton, 2026-12-26: "I don't like boring text
  no one wants to look at"). It opens on a scene of the film and not on the art
  of the poster: the upload of an editor, else the scene that was chosen by eye
  for the film (the Oscars Ledger keeps that list), else what an import brought.
  Two or three more scenes stand in the text, each beside the words that speak
  of it: as wide as the still at the top, on a phone up to both edges, never
  cut, and never higher than the screen. One line of the review stands below
  each scene in the signature face. The slots Context Shot, Visual Evidence and
  Thematic Echo of the Image Studio go before that list. The column of the text
  keeps its 760px.
- The Journal archive, the Reviews archive, and the Oscars portal each carry
  the same three-pillar desk under the masthead: Journal, Reviews, Oscars.
  The pillar the visitor is reading is the lead: display type at headline
  size, the gold rule, and the surface navy. The other two stay beside it
  as supporting pillars and name the same facts. Each pillar names its
  newest public fact and when it moved. A square freshness mark is solid
  and pulses in opacity when that post moved today, and stays dim when the
  date is older or the Oscars line is "On record". The lead may shift with
  transform. Reduced motion keeps the same lead, rule, and mark with no
  animation. On a phone the lead stacks first. Home keeps the three doors
  and carries the same freshness mark on each door, above the word. The
  desk adds "Updated today" to the Home dateline when the Journal or a
  review landed today.
- Home is a cover: one wordmark on screen at initial paint, the masthead's. The
  site header on Home hides its brand and slims to a 64px bar (56px on phones)
  with centered desktop navigation, search and the menu, and the masthead
  prints no second Search. On desktop, where the header stays fixed, its
  eclipse-ring + `LUNARA FILM` lockup returns once the masthead's lockup has
  scrolled under the bar, and hides again when the masthead lockup is back on
  screen; on phones the header scrolls away instead. The hero carousel opener
  is not a cover (the header keeps its wordmark), and `lunara_home_cover_enabled`
  can turn the cover off.
- The header keeps clear of two things that are not ours: the bar of WordPress for a
  person who is logged in (32px, on a small screen 46px), and the camera of a phone on
  its side.
- Every Home section after the masthead opens on one gold rule with the same
  breathing room: its own one-pixel hairline, or the rule of the panel it
  sits on or follows (below). Its title is set in the signature face at
  regular weight. One rule per seam: no second border from a section's own
  styles. The Oscar Ledger band keeps its own full-bleed rules. The saved
  Section Order decides on phones as it does on desktop; the inline order
  rules the header prints follow the same map. The program's rules are gold
  by their own token, `--lunara-home-rule`, never the site-wide
  `--lunara-border` the Customizer sets.
- Home and Single Reviews stay 100% within Lunara Film's unified dark cinema
  palette (3.4.0 — zero warm-ivory or beige bands). The full-bleed Cinema Hero
  Stage, the Living Oscar Ledger Command Stage and the headlines of the Journal
  sit on Deep Theater Obsidian (`--lunara-theater`, `#050b12`); The Running Order
  (while the Review Wall is not built; the Wall sits on Theater Obsidian) sits on
  Midnight Navy ground (`#0a1520`, `#07111d` on phones) or alternating surface-navy panels
  (`#0f1d2e`) out to both viewport edges. Single reviews follow the cohesive
  dark-cinema three-act arc: Theater Obsidian hero cover and widescreen still,
  Midnight Navy critical reading room (760px centered reading grid in `#f4efe3`
  alabaster ink with gold drop-cap and dark-slate gold-ruled pull-quotes), and
  Midnight Screening-Room Debrief finale. Counting only the sections that
  render, in the saved order, `inc/home-panels.php` marks alternating panels
  so two panels never touch, every seam carries one rule, no plate disappears
  into the surface under it, and the last panel runs down to the footer's rule
  and drops its own. `lunara_home_panels_enabled` turns the panel alternation
  off.
- The Home Debrief showcase (the pairing-desk slot, built as Stills that
  Rhyme) is The Lunara Film Debrief on Home, and Dalton edits it: its kicker,
  headline and supporting line come from the Lunara Film Debrief editor in
  Site Studio, the same fields that head the Pairing Desk on the Reviews
  page, so one edit changes both places. Blank fields fall back to the
  Debrief defaults: "The Lunara Film Debrief", "Every review ends with three
  more films.", and Dalton's line, "Theme Echo, Counter Program, and Career
  Context close every Lunara Film review — the next three movies after the
  credits, each selected individually by me." It reads from the editor's
  Featured Review first (Dalton, 2026-10-26), then the lead story, then the
  newest reviews, and renders the first review that carries all three
  pairings, so the pick in the Debrief editor is what Home features
  (`lunara_home_stills_that_rhyme_review_source` = `lead` puts the lead
  story first).
  The program masthead is Home's opener. The hero carousel is a stored
  alternative (`lunara_home_opener_style` = `cinematic`), not the default, and
  whichever opener renders, the lead story appears once: no second hero below.
- Home runs in the program's order (5.20.13): the masthead with the lead story,
  the Review Wall, the Debrief scene under it, the Journal lane, Stills that
  Rhyme, the Oscar Ledger intermission, then the Oscar lanes. In the season the
  ballot is the last section. The reviews stay near the top: they are what the
  site is known for. The saved Section
  Order (a Studio preset, or a custom order) decides that order in PHP; no
  stylesheet reorders the sections. In block mode the section blocks print
  in that order too, whatever order the Home page stores them in. Phones
  read the same order as desktop.
- The showcase fills the pairing-desk slot with the Debrief as the
  Debrief is: the reviewed film and its three. From 960px up in poster mode,
  the header splits left-to-right (kicker and headline left, Dalton's thesis
  and source review link right) above a horizontal 4-up widescreen marquee:
  the reviewed film's framed dossier poster on the left beside the three
  pairings (`Theme Echo`, `Counter Program`, `Career Context`) across the
  right, each with `"Film, Year."` and its italic Method question. Below
  960px, the reviewed film leads centered above the three posters in one row
  (spanning the screen less 16px gutters with an 8px gap up to 480px so a long
  one-word title stays whole from 360px up). The three share one set of rows
  (role, face, caption), so their faces start on one line whatever their role
  names wrap to. Stills (16:9) are the option, taken only when the reviewed
  film and all three pairings have one; the row then stacks on phones. A film
  with no art keeps its place with its words alone. The set is never cut to one
  pair. Without a review that carries all three, the legacy Pair It With desk
  renders.
- A film's poster comes from what the site already holds first (a Lunara Film
  review of the film, the movie entity), then the Oscars Ledger, then TMDB. A
  failed lookup is never remembered as "no poster".
- The Review Wall (5.3.0): every published review as one small 2:3 poster, in
  columns by score, in columns by release year with the best films on top, or
  newest first. It stands in Home's `featured` slot and at the top of the
  Reviews page, and it is a block for any other page. One card beside the
  posters shows one review: poster, film, year and director, stars, take. "Read
  the review" is the one gold button. One line under the Wall counts what is
  shown. A finger slides from film to film and a second tap opens the review; a
  finger that moves up or down scrolls the page. A mouse picks and a click opens.
  The arrow keys move, Enter opens, and a spoken line names the film. What a
  reader marks as seen stays in that browser.
  The stage and the card have a fixed height, so the start of the script, a
  search and a new film on the card move nothing on the page. The posters take
  the largest size that fits; one that is missing is the first letter of its
  film. Without JavaScript, or without the list of reviews, the newest review,
  a picture of all posters and the links stay, and the tools are hidden.
  On the Reviews page the Wall takes the place of the sort bar, on page 1 in the
  usual order only; a sorted or filtered list keeps the bar. The ground is
  Theater Obsidian; a surface chosen for the block or for the Home section sets
  all its colours. The picked poster lifts above the others, with a gold frame
  and a shadow; no number, frame or shadow marks another one, and no ticker or
  counter runs above the Wall.
  From 1,800px it leaves the column: it runs from edge to edge less the 4vw
  gutter, the stage takes the height that the heading and one row of buttons
  leave, and the card, the posters, the words on the canvas and the lifted
  poster grow with it. Beside other blocks it keeps the sizes of a laptop. The
  page prints a small sheet of posters (56 × 84 each); the script fetches the
  large one (112 × 168) where the posters show larger than that, so a 4K screen
  shows them sharp and a phone does not pay for it.
- The walls of stills show films where the site had plain lists (Dalton,
  2026-12-26: "I don't like boring text no one wants to look at that they click
  away"): the page of a critic, a year of reviews, a category, a tag or a date,
  the Oscar facts, and a search that finds nothing. A film shows the scene that
  stands at the top of its review, in its own colors, cut around its main point.
  No scene stands on a wall two times: the older of two reviews of one film has
  a scene of its own. The words stand on a solid ground beside or below the
  scene, in a dark color of that scene. "Read the review" has a thin line around
  it, in the color of the words. A row of a wall is always full.
  The page of a critic opens with a city: each window is one review, in towers by
  score, by year or by director, or in the order of the colors. One window has
  the light, and its scene fills the sky. The light goes on by itself, a mouse
  or a finger takes it to any window, and a click or a second tap opens the film.
  Below the city stands the wall of all reviews. Its line of colors at the side
  shows the place of the reader, and a finger on it goes to any other place.
  A film opens large over the page, with its words beside or below the scene.
  A year shows its films as strips in the order of their colors, and one strip is
  open. The line of all years is a slider, and each year is also a link.
  An Oscar fact stands beside one large scene, or beside one cut of a scene for
  each film that it names. All other facts follow as pictures. The Oscars page
  shows one fact each day, below its link cards; Site Studio hides both together.
  A search that finds nothing shows the film with the nearest name, also when the
  reader wrote it wrong: with its review, else with its Oscar numbers. Without a
  near name it shows a film with 5 stars.
  Each page prints its words, its first scene and all its links, so nothing is
  lost without JavaScript. With less motion nothing goes on by itself, and each
  change is there at once. A scene that comes later has no empty place: its
  color stands there first.
- Connect two films (5.4.0): one map with every film that the reviews cover,
  and the thread between any two of them. It stands on the Debrief page, where
  the constellation and the recent Debriefs stood, and it is a block for any
  other page; until the first build, and where a server cannot build it, those
  two sections stay. A step of the thread is a Debrief pairing first, then a
  sentence in which a review names the other film, then a director or a person,
  and last a year. Each step says which review it comes from and prints the
  critic's words as they were published; for a person or a year it states the
  fact and nothing more.
  The map stands still while the words run past it, and its camera goes to the
  step that the reader reads: the two posters of that step are large and level,
  the first film on the left. On a phone the words come out from under the map.
  From 860px of room the map has one side of the screen, from under the header
  to the lower edge. While the whole map shows, a mouse or a finger pulls the
  thread to any film, and a click or the lifted finger takes it; a finger that
  goes up or down at once scrolls the page. The keyboard and a screen reader
  use the two search fields, and everything on the map also stands as words.
  The steps have the colours of the Debrief: gold for Theme Echo, coral for
  Counter Program, blue for Career Context, ivory for a sentence, grey for a
  person or a year. The knots of the thread are round, as in "Pair It With".
  "Two other films" is the one gold button.
  A note from a review that tells the ending waits behind a tap, a thread takes
  another way where one is as short, and the page offers no pair that needs one.
  A review ends with three films that it leads to, each with the line of its
  thread. Without JavaScript, or without the list, the thread stands there as
  words. In the block editor the map is a picture and the words are cut short.
- Live names (5.5.0): the people and the films that a review or an article
  names. The first mention of each one is a door with a thin gold line under it,
  and a name is live only while it leads somewhere else than the page it stands
  on. Its card holds what the site has: the portrait or the poster, the number
  of reviews with their average, a sentence of the critic with the name in gold,
  the posters of those reviews with their scores, the Oscar record, and the
  articles by date. The card writes no opinion of its own, and a review that
  tells the ending gives it no sentence.
  Beside the text the card has no box. One thin line stands between the two, with
  a tick for each mention and a small gold diamond at the one that the reader has
  come to, 44% down the screen. A card stays for at least 0.9s while the page
  moves. After a full name the last name alone counts too, and each time a name
  comes back another review speaks about it. The card comes with the first line of
  the text and leaves with the last one, gives up its lesser parts on a low screen,
  and fades before anything wide in the text. On a review with an Oscar record the
  two boxes of the rail stay at the top, and the card starts under them. Where the
  other side of the text has 380px of room, the names of the text stand there and
  roll along like the credits of a film. The arrows move the text to the next
  name; the cross puts the card away on every page until the reader asks for it.
  Everywhere else a tap opens the same card from below. The text moves so that the
  name stands above it, the lower edge holds the name before and the name after
  within reach of a thumb, and the sheet goes down under a finger. Nothing of this
  stays on the screen of a phone. A name on the card opens the card of that
  person, with a way back.
  The keyboard reaches every door, Enter goes on to the card, and Escape goes back
  to the text. Without JavaScript, or without the list, a name with a page of its
  own is a link to that page and the others are plain words.
- Draw your line (5.6.0): the films of a director on one chart, from the oldest
  to the newest. The posters wait on the floor. One movement of the hand from left
  to right lifts them, and each one then stands on the score that the reader gave,
  above the finger and never under it. Until somebody draws, the chart shows how,
  three times. "Show the line of Lunara Film" draws the gold line through the same
  films: every poster moves to the score of the site, a thin line measures each
  gap, and a gold frame marks a film on which both agree, give or take half a
  star. The page counts those films and leads to the review with the biggest gap.
  The line of the reader is blue, the line of the site is gold, and the line of a
  friend is ivory and dashed. The scores of the site stay hidden until the reader
  asks for them. A shared link holds only scores.
  A finger on a poster, or at the left edge of an empty chart, draws at once in any
  direction. In other places a movement to the side draws, a movement up or down
  moves the page, and a finger that rests for 0.22s draws. After the gold line the
  page moves so far that the card, the chart and the result stand on one screen of
  a phone. The stars, the arrow keys and the buttons reach every film too, and a
  list under the chart has all scores in words.
  The chart opens the page of a director with three films or more, in place of the
  sort links, and each review of that director ends with a door to it. The block
  Draw Your Line brings a director, Marvel, or films by name to any page outside
  the Oscars, Home included. A Home that is not loaded into blocks shows it under
  the masthead. Without JavaScript, and in the block editor, each poster stands on
  the score of the site.
- Name the film (5.7.0): the first words of a review, and four posters. The line
  waits as grey bars, and its words come one after the other in the display face,
  each in gold for a moment. The four posters float a little on the light of their
  own colours and turn toward the mouse. A tap on one names the film, at any time;
  fewer words are better. There is no clock and no score to collect. The page says
  how many words the reader needed, and from the second day on how many days in a
  row were right.
  A wrong poster shakes once, turns grey and leaves. The right one takes the place
  of the others, its colours go through the whole section up to both edges of the
  screen, and beside it stand the name, the director, the stars and the title of
  the review. "Read the review" is the one gold button. The section has the same
  height before and after the answer, so nothing under it moves.
  Where the line says the name of its film, a longer bar hides it until the
  answer. The type of the line is as large as its place allows, for every line on
  every screen. A name under a poster breaks between syllables, never in the
  middle of one. On a phone the words stand above the posters, on its side and on
  a wide screen beside them.
  Each day has one film, the same for everybody. "Another film" goes on through
  all reviews. A link to a friend holds the film and the number of words, and the
  friend reads that number first.
  It is not on Home by itself (5.20.13): a quiz about reviews needs readers who know
  them. The block Name the Film brings it to any page outside the Oscars. With less movement all words are there at once. Without JavaScript, and
  in the block editor, the line stands above four links.
- The ballot (5.8.0): from the first calls of a season until eight days after the
  show, a reader marks a winner in each race that Lunara Film calls. One race at a
  time stands on the page, and each name hangs under the complete poster of its film
  (5.10.0): in English, with the title, never cut. A review with another poster of
  the film wins, so a film looks the same on the whole site.
  The posters come one after the other and then float a little; the names stay in
  their place. A phone shows three posters in a row and goes on to the right, with
  the next one cut at the side. A tablet has two rows. A computer has one row in which
  the posters hang at different heights, or two rows from eight names on, and the whole
  section fits on the screen under the header. With a mouse the poster comes to the
  reader and gives its colors to the stage, the others lose light, and all of them
  move a little with the mouse. The box stands before the name, as on paper. A
  long name has smaller type, so that no name lies on another one.
  A name takes a mark as a pen makes it. Then all
  other names leave. The poster of the reader and the poster of the call of Lunara
  Film move beside each other, and the wide picture of the call opens from the sign of
  Lunara Film like the aperture in it. With the same name on both ballots one poster
  stands there. Gold and that sign always mean the call.
  The next race comes by itself after the time that the sentence needs; a tap goes
  on at once, and the mouse on the words holds it. A keyboard and less movement
  get no race by themselves.
  All races have the same place and the same height, so nothing on the page moves.
  After a mark the two posters are as large as the words allow. Long words get
  smaller type first, and then the posters give the room that is still missing.
  At the end all races stand on one sheet of wide
  pictures without gaps, Best Picture four times as large as the others. A gold
  edge means that both agree. The number counts the races that agree; no points,
  no ranks.
  When the show begins, the marks are final and the sheet goes dark. The newest
  winner turns up on the large tile and lights its picture, the older winners
  follow it, and the races that wait come last. The other tiles slide to their new
  places; with less movement nothing floats, slides or turns. All ballots score. On
  Home a ballot that is done, and the night, are one line with a button, about 250px
  high on a phone.
  It takes the place of the prediction board on the front page of the Oscars, and
  stands at the end of Home. The block Oscar Ballot brings it to any other
  page. Without JavaScript, and in the block editor, the sheet of calls stands
  there.
- Oscar night (5.8.0): the screen under Oscar Picks where an editor taps the
  winners. It is dark and made for one thumb: a race is a row of 56px, one tap
  opens it, one tap sets the winner and closes it. What happened to the last tap
  stands at the lower edge. A tie has a button of its own, so two quick taps never
  make one. Before the show the same screen is for practice and saves nothing.
- The Debrief on Home (5.20.15; its first form came with 5.20.13): it must be clear to
  a visitor who never heard of the Debrief. The title is a question and an answer: "Seen
  Babylon? Watch these 3 next." Four films stand apart on the ground, each with its
  scene and its poster, because not everybody knows a scene. A gold line goes from the
  first film to one film after another and names the reason in plain words: "Same idea",
  "The opposite", and for the third one the person whom both films share ("Same actor",
  "Heath Ledger"). The names of the three parts stay as small labels.
  After the lines each film opens in turn with the note of the critic, then all three
  stand together again, and the next film begins. A tap, Pause, the mouse on the scene,
  less movement or a saver of data stops it. The first film leads to its review, and
  "from Lunara Film" beside the stars says whose score they are.
  From 900px the lines go to the side; below that they go down from a trunk at the left
  edge. The stage keeps its height for each film. A long title or note gets smaller, then
  the picture gives it room, and only then a note ends after a whole sentence. A film
  with a review of its own can take the first place ("What goes with it?"), and a row of
  posters with a search offers every reviewed film. The reasons of the 268 notes of 30
  December 2026 were read by eye (`inc/debrief-reasons.php`); a newer review names a
  person only when the reason is sure. A picture is held at the point of
  `inc/oscar-calls-focus.php`. A film without a scene stands in the colors of its poster.
  Without JavaScript the first film stands with its three notes. The block The Debrief,
  Film by Film brings it to any page outside the Oscars.
- The Debrief stage (5.12.0): the verdict on a film and the three films that speak
  with it, on one screen. Under a review the stage stays on the screen while the
  reader scrolls. First the still of the reviewed film fills the frame, with the
  verdict, the score and the places where the film plays now. Then each companion
  dissolves into it from the right with a soft edge, for all three in the same way:
  every film is in conversation with the others (Dalton, 2026-12-24). Nothing else
  moves, gold is the only color, and nothing has a frame or a card. A still from
  900px on fills the frame, and then a poster from 480px on. A smaller poster gives
  only its colors: it is blurred, and the strip shows it complete.
  The strip under the picture holds the four posters and the thread between them. A
  tap on a poster, a swipe to the side and a keyboard go to a film, too. A reader who
  stops between two films gets the nearer one, never half of both.
  A phone shows a square picture above the words, with the film before it at the
  left edge. A wide screen shows the words over the still, and a trace of each
  earlier film stays. The title gets smaller until the words leave room for the
  picture. Where that is not enough (a phone on its side, a window lower than 450px,
  a very long note at 320px), with less movement, on paper and without JavaScript,
  the four parts stand one below the other, complete.
  A reader slides a finger or the mouse over the second row of stars and reads how
  far that score is from the one of Lunara Film. Draw Your Line knows the same score.
  On a phone the record at the Oscars and the film page are a line of the verdict,
  because their boxes would stand between the review and its Debrief.
  It has the same look in four places: under each review whose Debrief names a film;
  on the Debrief page, where the Debrief of a new review each day shows the three
  moves; on the reviews page, for the newest review; and as the block Debrief
  Stage on any page outside the Oscars. In the last two places the reader taps from
  film to film and the page does not hold.
- Where a film plays (5.12.0): "Stream on", "Rent or buy on" and "Opened in U.S.
  theaters" with the day, each a link, from the last answer of TMDB about the film.
  A companion has one line, the place that costs the least. The day of the check
  and the credit for JustWatch and TMDB always stand under it; TMDB asks for both.
  The site asks in the background once a day, never while a page loads. An answer
  from more than 14 days ago is not shown. The words that an editor typed were true
  on the day of the review, so they stand there only on a review from the last 14
  days that has no answer yet. An address that an editor typed always stays, and
  without both a link looks the film up. TMDB knows the first day in theaters, not
  the showtimes of today, so the page never says "now in theaters". It says
  "Returns to U.S. theaters" only about a film that is more than five years old. That line
  leaves when a service has the film for its subscribers, after 45 days when one
  can rent it, and after 90 days in any case. A line has room for about two
  services: first the ones that many readers have, then the free ones, and at the
  end the packages of TV channels (Fubo, Philo). Each service has its own logo,
  also when the film is on its channel inside another service. When the IMDb number
  of a companion leads to another film (another name, or a year more than two away),
  the stage shows no picture, no place and no link for it.
- The pages of the Oscar predictions (5.13.0): `/oscar-picks/` is one wall with
  every call of Lunara Film, each with a film picture. The pictures touch each other
  and the edges of the screen, and no row has a gap: a phone has two columns, a
  computer three, a large screen four, and a row with fewer calls gets larger
  pictures. The next show comes first, its races in the order of the Oscars, and in a
  race the strongest call first; then each older show with its winners. The first
  call of a show is four times as large. The race is gold, the name large, then the
  film and what the call says about it. A pointer brings the first sentence and lets the
  other pictures step back. The wall of one race is the same wall. A link to a wall that
  somebody shares shows the picture of its first call.
  The page of a call has its picture over the whole screen under the header, and the
  words at its lower left beside the complete poster of the film. A small poster and
  a name over the full width stand on a phone. The picture is never cut through a
  face: `inc/oscar-calls-focus.php` holds the point that stays in view, an editor's
  focal point wins, and the words begin under it on every screen. A soft shade behind
  the words keeps them clear on a white dress, too.
  The picture of a call shows its own film, and what the race is about: the person who
  is named, or the work itself (the costume for Costume Design, the set for Production
  Design). Dalton, 2026-12-24: "Make sure all the Oscar pictures correlate to the right
  film and specific artisan."
  A picture under 1200px never fills a screen: there the still of its film does, and its
  own picture stands at the right in its real size. So does a face that fills its picture,
  because the words would cover it. On a phone that own picture is the one at the top.
  A long text comes up over the picture, which stays behind it. On a phone every other
  picture moves with its page, because an iPhone shows nothing behind the lower bar of
  Safari on a page with a part that stays. Behind that bar the first screen ends dark and
  empty. At the end of the screen are the call before and the call after, and then the wall
  of the others.
  A tile grows into its page. From one call to the next the picture dissolves and the
  words go to the side, with an arrow key or a finger. Under the finger the words
  follow at once, and their shade stays. Where the two pages share no picture (from another part of the site, or
  a wall that does not show the tile), the page comes in one soft dissolve, like each page
  of the site: its parts never come one after the other.
  A tap during a change ends the change and counts. On a slow connection
  the picture of the tile stays until the large one is there. When a reader makes the page
  larger with two fingers, a finger moves the page and brings no other call. With less
  movement the pages only change; without JavaScript every link works. A browser without
  view transitions between pages shows the next page at once. On paper the words are dark
  and stand under the picture.
- The Running Order holds Home's `featured` slot until the first build of the
  Review Wall, and where a server cannot build it: a gold letterspaced kicker,
  the GT Sectra line
  "Every review, newest first." and an "All N reviews" link over a wall of 2:3
  poster frames, newest first, skipping the three reviews Now Showing carries.
  Each poster is one link: film in GT Sectra Display at 18px (17px on
  phones), take in Tiempos Text italic at 16px, score beneath. A review
  without a poster is its words alone. Six across from 1200px, four from
  760px, two on phones, so the text has room (Dalton, 2026-10-26: "the text
  needs to be much more legible"); the wall shares the masthead's frame and
  edges. No ordinal numerals.
- The Oscar Ledger band is a full-bleed intermission on the surface navy with
  one gold rule above and one below: the kicker, a GT Sectra headline carrying
  the live ceremony count as digits, a Tiempos record line of Ledger totals,
  and a square gold-ruled door to the portal, beside a strip of five 2:3 Best
  Picture posters, newest ceremony first, each captioned and linking to its
  ceremony. Copy stands beside the strip from 1000px and above it below;
  phones show three posters. A winner without a poster is skipped, never
  framed empty; under three posters the band renders without the strip.
- A Review opens with its centered title group, followed by landscape artwork
  at the Review Studio hero width with a one-line caption. The full heading,
  editorial label, standfirst and credits precede the artwork on every screen.
  Poster artwork stays in the reading column. Credits read as one centered text under
  the title ("Directed by …"), never as a side rail. The film and the author share
  a line on a wide screen and have a line each below 901px. No line begins with a
  slash. The stars, the scoring scale and the button for the reading light stand
  centered on the line below. Each pairing card states its Method question beneath
  the role name.
- Single Reviews own a centered 760px reading frame and below-article navigation.
  The two boxes with the record of the film (the Oscars and its page) stand below
  the text in one form: a heading, the fact as the link, and where it leads. Only
  the fact is underlined.
  A notice about spoilers also has one form: a title, one sentence and the buttons, all
  centered in the column. Before a full spoiler review it is a gate: the text, the
  Debrief and the reviews below wait for one tap on the gold button. A picture stands
  above it. Below a review without spoilers it leads to the full one, and there no
  button is gold.
  The page alone supplies the gutters; nothing inside adds a second one. The
  column is the measure of the text: from 761px the letters have 18.4px to 20px,
  so a line holds about 78 of them, and every part starts at the same edge.
  A Debrief that names a film stands on its stage, over the full width of the
  screen. A Debrief without a film is one composed module in a 1060px frame, on a
  band of the review's own imagery (the hero still, else the poster; blurred, darkened,
  drifting slowly where motion is allowed, flat on phones): the reviewed
  film's poster beside its signature data as a dossier row (no cells), then
  the pairing cards across the same width, one article-grid gap from the
  reading column. The reviews below a Debrief are one row of complete posters
  over the full width of the screen. A gold line on each says why it is there:
  the same director, the same year, or new here. From 900px all posters stand on
  the screen; below that the row slides under the finger. A poster is never
  higher than 62% of the screen, and no word is cut or broken.
  Route CSS owns that geometry; late
  Studio output may change supported presentation choices without restoring a
  side rail. Additional CSS must not be required to hold this layout together.
- Journal leads with headlines; dates and useful taxonomy remain readable
  supporting information. Automatic image/source overlays and visual-source
  badges are absent by default across Journal articles, cards and galleries,
  including older entries. The existing Journal Kicker set exactly to
  "Exclusive" enables public visual credit for that post. Explicit required
  attribution metadata also remains effective. Never infer exclusivity from an
  outlet name, source headline or a passing word in article copy. Keep image
  and source provenance privately for verification; preserve descriptive
  captions, image alt text and editorial links in the article.
- The Journal is a list of large headlines and one picture that follows the reader. The
  headline that is being read is bright, and its picture stands behind it at the right; on
  an upright screen the picture stays at the top and the headlines pass under it. The page
  itself never moves a headline: the reader's scroll, pointer or key does. Every headline is
  complete, on Home too. No kicker, card or frame stands around it.
- An entry without its own picture shows the still of the film, or the portrait of the
  person, that its headline names (never a guess: the name must be complete, and an editor's
  picture always wins). A portrait that is small keeps its size and stands beside the words.
  Without a name, the first sentence stands in the place of the picture. That is an
  intentional text composition, not a failed image placeholder.
- The first page of the Journal has three parts: the newest headlines, "Follow a story", and
  every headline by month with a search. A story is what the headlines say about one person
  or film, together with its reviews, in the order of time; its address is
  `/journal/?story=<name>`. Alternate sorts, taxonomy results and later pages stay uniform
  lists of cards.
- An article opens with the picture that its headline had, and ends with the story so far and
  the next headlines, never with a wall of cards. From a headline to its article the picture
  stays on the screen, and only the words change.
  Responsive image hints and synchronous route geometry must change with layout.
- About, Contact and the Editorial Policy are words beside one large film still, and the
  still follows the words. A film that the text names has its turn while the reader scrolls:
  its words are bright, and its name stands on the still. The words of the page never change
  for it. An editor marks them in the block editor with the button "Film scene", and chooses
  the film, one of its stills and the point that stays in view. Words without a mark keep the
  still before them. On an upright screen the still stays at the top, and the words pass
  under it. A mail address also answers the mouse and the keys, and it is never dark.
- The scoring scale is 5 large stars that the reader slides over. One score at a time stands
  on the page: what it means, the posters of its films (each opens its review), and the still
  of the film in front. `/editorial-policy/#score-4-5` opens one score, and the link under the
  stars of a review leads there. A score without a film says so and shows no picture. Without
  the script the 11 scores stand one under the other, with the names of their newest films.
- Oscar records retain category, film/person, status, evidence and destinations.
  Status has words as well as color. Long names and complete records remain usable.
- Section headings use near-white ink; gold identifies links and small accents.
  Supporting theses use reading type, not a second competing display headline.
  Archive sorting uses a visible underline for selection (the Review Wall fills
  the chosen button instead, as the Oscars Wall does), retaining full touch
  targets and focus outlines. The Oscars portal has a centered masthead followed
  by its supporting Best Picture record, with no decorative light shafts.
- Use whitespace, image proportions, typography and restrained separators for
  hierarchy. Footer navigation is a brief closing strip, with Site Studio owning
  its editable links and signature.
- Section headings share `--lunara-type-section`, the display face, 600 weight
  and 1.18 leading. Reading copy uses the body face at regular weight. Embedded
  Ledger headings inherit those roles; do not introduce another Tiempos alias
  or force reading copy to display weight. Preserve the Ledger navigator.
- Home and archive Debrief columns use bounded portrait artwork, lightly ruled
  argument columns and an attached source-link row. When a published
  Lunara Film review resolves for the paired film, include
  `Read Lunara Film Review` alongside IMDb in that row; do not substitute a
  dossier or an unrelated title match.
  Preserve all three full
  role names and complete arguments. Forecast image, identity and argument
  should form one clear unit without a second painted card.
- Reviews has one continuous index after its lead. Do not split the next four
  records into a companion carousel or reintroduce retired companion labels.
- Public sliders use previous/next arrows and Pause/Play for automatic playback; never render dot, notch or dash pagination. Keep controls in a compact centered row, square 44px arrow targets and a 76px playback button, with the same navy/gold treatment. Preserve swipe, keyboard access, user pause and reduced-motion behavior. Non-automatic galleries have arrows only. Site Studio previews use the public renderer; saved legacy showDots values cannot reinstate pagination.
- The standard footer contains Reviews, Journal, Oscars, Debrief and Contact in
  that order, followed by a small copyright signature. It has no default image
  logo, tagline or group headings. Use one centered link row on desktop and
  centered rows of three and two at 480px and below, retaining 44px targets.
  Site Studio owns labels, destinations, visibility, order, Preview/Apply and
  History. Custom saved lists and optional branding/headings remain editable;
  groups without links and empty branding emit no space. With blank headings,
  concatenate saved groups into one list, preserving every enabled destination.
  Configured Privacy appears once, in navigation or beside the signature.
  The shared guardrails stylesheet owns this layout; route emitters and base
  styles must not add footer padding or reconstruct the retired directory.

## Slider reading pace

- Every enabled public slider uses one shared reading interval: 12 seconds by
  default. Site Studio → Global Design → Slider reading time owns the setting,
  in whole seconds from 8 to 30. Preview, Apply, Discard and History use the
  canonical Global Design option and the normal private-preview path.
- Existing per-slider autoplay on/off choices remain effective. Legacy positive
  interval values only indicate autoplay is enabled; they cannot override the
  shared pace. Retired timing controls must not return in new editors.
- Keep explicit Pause/Play, pointer/focus pause, reduced-motion opt-out and
  manual arrows/swipe. Pause remains in effect until the visitor resumes it.
- Render the shared head metadata synchronously, before any carousel mounts.
  Theme owns this contract for plugin-provided or older saved slider markup.

## Surfaces and type

- Public frames and controls have square corners in every responsive and
  interaction state: artwork, cards, menus, dialogs, buttons, inputs, filters,
  badges and pagination. Update each owning declaration and late PHP emitter;
  do not append a global radius override. Saved legacy surface-radius and media
  rounded attributes cannot restore curves. Their obsolete editor controls retire
  without deleting stored content. The Lunara Film brand seal, its crescent mark and
  relationship-diagram nodes/arcs retain their meaningful circular geometry.
  The third-party carousel loading ring remains a functional progress indicator.
- Verify rendered corners alongside existing browser layout and keyboard tests.
  A CSS edit alone does not prove that saved settings or critical CSS agree.
- This is the site-wide standard, including generic pages, ordinary posts,
  taxonomy/author/date/search results and future content, not a set of selected
  gallery layouts. `theme.json` and the base scaffold own native block defaults;
  `inc/public-geometry.php` adapts legacy inline corners and Site Editor values
  at read time without changing saved articles or other visual settings. Public
  CSS policy checks discover new stylesheets automatically in Theme and Ledger.
  See `docs/PUBLIC-GEOMETRY.md` for the complete ownership and coverage map.
- Ground: `#0a1520`; Home's panels and the Ledger band: `#0f1d2e`; reading
  text: near-white; accent: `#c9a961` or `#e0c481`.
  Saved valid color choices must keep their intended semantics and contrast.
- Tiempos Headline carries editorial headings; Tiempos Text carries reading.
  GT Sectra Display (the Display optical size) carries the film name in a
  Review title, Review pull quotes and Pair It With film titles (Dalton,
  2026-10-21). The take after the title's dash reads in Tiempos Text italic.
  Licensed font files stay in `/wp-content/uploads/lunara-fonts/v1/`, outside Git.
  Font fallback must preserve readable geometry.
- Ordinary reading/card copy is normally 16–18px; functional metadata and controls
  are at least 13px. These are house quality rules, not claims about WCAG pixel
  requirements. Body text uses normal tracking and ordinary case.
- Review text on Home is reading copy: a take or a Method question reads at
  16px or more in the near-white take colour (`--lunara-home-take`, about 13:1
  on the ground), never in muted grey, and a film's name in a caption at 17px
  or more.
- Long prose stays approximately 60–75 characters wide. Phone gutters are
  normally at least 20px, with room for safe areas and text scaling.
- No ornamental radial lighting, grain, repeating stripes, chromatic glow,
  card-within-card frames, decorative ordinal numerals or bouncing labels.
- A local dark scrim behind words on a photograph is functional. Focus outlines,
  selected-state cues, dialogs and purposeful separators remain visible.
- Links use stable geometry and recognizable underline/focus feedback. Controls
  aim for 44px touch targets. Do not animate padding, width or document layout.
- Reduced motion and failed/no JavaScript preserve content and navigation.

## Ownership and delivery

Treat each correction as a complete replacement across its active consumers.
Trace the owning source, shared renderers, defaults, saved-content variants,
editor controls and preview builders. Remove superseded visible wording,
redundant active output and competing definitions as part of the fix. Give each
shared behavior a clear owner. Keep necessary legacy-input compatibility at the
read boundary; it must not reintroduce old public wording. Refresh only affected
previews and checks, followed by required CI on the final commit.

Edit the source that owns a property. Do not add another catch-all override to
the end of `style.css`. Read the PHP enqueue/emission path before editing: Studio
variables, Customizer output and first-paint styles can win over a static file.

| Surface | Canonical owners |
|---|---|
| Ground, shared typography, legacy public primitives | `style.css`, `inc/customizer.php`, `inc/design-tokens.php` |
| Public shell | `assets/css/lunara-shell.css`; generate the non-portal asset with `node tests/tools/build-shell-css.cjs` |
| CSS that a visitor's page loads: the small files of each type of page, and small copies of the other stylesheets | `inc/css-delivery.php`; generate `assets/css/generated/` with `node tests/tools/build-route-css.cjs` after a change in a stylesheet, a template, `inc/` or a page script. Edit the sources, never a generated file |
| Adopted Home carousel presentation | `inc/home-carousels.php`, `assets/css/lunara-home-carousels.css` |
| Home Method/forecast and legacy sections | Live renderers in `functions.php`, `assets/css/lunara-home-modules.css`, `inc/debrief.php` |
| Shared film arguments and review components | `inc/debrief.php`, `assets/css/lunara-review-components.css` |
| Debrief on Home | `inc/debrief-walk.php`, `inc/debrief-reasons.php`, `assets/css/lunara-debrief-walk.css`, `assets/js/lunara-debrief-walk.js` |
| Debrief stage and the places where a film plays | `inc/debrief-stage.php`, `inc/film-facts.php`, `assets/css/lunara-debrief-stage.css`, `assets/js/lunara-debrief-stage.js` |
| Reviews below a Debrief | `inc/more-reviews.php`, `assets/css/lunara-review-single.css` |
| Single Review geometry and saved presentation | `assets/css/lunara-review-single.css`, Review Studio emitter in `inc/frontend.php` |
| Headlines of the Journal: its first page, the list on Home, the block, the opening and the end of an article | `inc/journal-headlines.php`, `inc/journal-article.php`, `assets/css/lunara-headlines.css`, `assets/js/lunara-headlines.js`; from a headline to its article `assets/js/lunara-headlines-change.js` |
| Stories of the Journal, and pictures for entries that have none | `inc/journal-stories.php` (built by a scheduled event); the pictures that somebody chose `inc/journal-pictures.php` |
| Pictures in a text whose file is gone | `inc/lost-pictures.php` |
| Scenes: the words of About, Contact and the Editorial Policy beside a film still | `inc/page-scenes.php` draws them, `inc/page-scenes-films.php` says which film stands beside which words, `assets/css/lunara-scenes.css`, `assets/js/lunara-scenes.js`; the button "Film scene" of the editor `inc/page-scenes-editor.php`, `assets/js/lunara-scenes-editor.js` |
| The scale of the scores, with the films of each score | `inc/page-scenes-scale.php` (the list of films is built after the Review Wall, in `uploads/lunara-scale`), the same style and script |
| Other lists of the Journal archive | `archive-journal.php`, `inc/journal-archive-studio.php`, `assets/css/lunara-journal-archive.css`, `inc/journal-archive-critical.php` |
| Walls of stills: the page of a critic, a year, a category, a tag, a date, the Oscar facts, a search without a result | `inc/frames.php` and `inc/frames-colors.php` (lists of the films and the facts, built by a scheduled event), `inc/frames-pages.php`, `inc/oscar-facts.php`, `assets/css/lunara-frames.css`, `assets/css/lunara-frames-wall.css`; what somebody chose by eye `inc/frames-chosen.php`, `inc/oscar-facts-scenes.php` |
| Footer and shared public inline output | `inc/frontend.php`, `assets/css/lunara-public-guardrails.css` |
| Menu and search | `inc/header-command.php`, `inc/live-search.php`, scoped public CSS |
| Oscars landing page | `page-oscars.php`, `assets/css/lunara-oscars-portal.css`, `inc/oscars-portal-critical.php`; shared shell must not restore the retired split masthead |
| Oscar records and explorer | Ledger plugin templates and public CSS; theme `assets/css/oscars.css` owns integration only |

The Oscars shell owns page framing and shared controls; it must not restate the
Ledger's profile, record-row, filmography or ceremony composition. Dossier Studio
owns saved media fit, focal point, aspect, responsive size limits and density.
Verify those late-emitted choices together with the real Ledger styles and the
early structural seed. Standalone plugin fixtures cannot prove that cascade.

`inc/` normally supplies the live function before guarded duplicates in
`functions.php`, but Home forecast/Method and Journal provenance have live
exceptions. Trace definitions rather than assuming every duplicate is dead.

Do not change stored article copy, selected records, source attribution, URLs or
image-off decisions to satisfy an aesthetic detector. Config changes must round
trip blank and custom values and preserve revision/restore behavior. A cached
payload schema change must follow the cache-version rule in `AGENTS.md`.

## Bounded acceptance

1. Map the change to the retained finding IDs and affected shared owner. Fix all
   its consumers together. Detector matches are leads, not automatic defects.
2. During implementation run only relevant behavior tests after a meaningful
   change. Tests must measure output, interaction or geometry; no text pins.
3. Run one candidate acceptance batch: required CI, desktop/phone composition,
   all carousel records, keyboard/menu/search, empty/missing-art states, saved
   presentation, first/settled paint and reduced motion. Preserve the receipts.
4. Fix the discovered failures in a batch. Confirm changed assertions and their
   affected consumers. Repeat only when new edits or unresolved failures justify
   it. Never rerun the whole site simply to obtain a different detector score.
5. Run the pinned Impeccable detector once on the completed candidate coverage.
   Record each remaining match as fixed, evidenced intentional/false positive,
   or open with its exact blocker. Never suppress an unexplained instance.
6. Dalton reviews the concrete visual result. Plugins merge/deploy before theme;
   the theme currently requires his WordPress.com deploy click after merge.
   Green tests, a PR, a merge and a verified public deployment are separate facts.

The supplied Home and Journal overlays remain the original location authority.
The original `rm`/`lg` findings were traced to installed Reader Mode and Link
Grabber extension code, with exact markup/CSS and manifest hashes retained in the
audit evidence. They remain external findings, with no theme suppression. The
reported eight-curve contour still needs exact provenance. Do not claim complete
overlay closure until that evidence is established.
