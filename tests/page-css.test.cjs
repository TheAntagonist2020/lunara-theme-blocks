'use strict';

// Theme 5.19.0: the CSS files of each type of page (tests/tools/build-page-css.cjs, route-css-words.cjs).
// A rule may go only when the code of the page cannot print a name in its selector.

const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const test = require('node:test');
const postcss = require('postcss');
const { BLOCKS_OF, PARTS, PARTS_OF, keepPossible, pageTypes, runPages, write } = require('./tools/build-page-css.cjs');
const { canWrite, pageWords, readTheme } = require('./tools/route-css-words.cjs');

const root = path.resolve(__dirname, '..');

/** The rules that stay on a page that can print these names. */
function kept(css, names, type = 'journal') {
    const canPrint = name => names.includes(name);
    return write(keepPossible(postcss.parse(css), { type, canPrint, canPrintOnBody: canPrint }), 'style.css');
}

test('the committed files fit the sources', () => {
    for (const name of Object.keys(runPages(true))) {
        assert.doesNotThrow(() => postcss.parse(fs.readFileSync(path.join(root, 'assets/css/generated', name), 'utf8')), name);
    }
});

test('each type of page has templates that exist, and no template has two types', () => {
    const templates = Object.values(pageTypes()).flat();
    assert.deepEqual(templates.filter((name, index) => templates.indexOf(name) !== index), []);
    assert.deepEqual(templates.filter(name => !name.includes('/') && !fs.existsSync(path.join(root, name))), []);
});

// A name that the code puts together from a wide start, such as 'lunara-' . $name, fits nearly each class of the site.
// Then every page keeps nearly every rule, and nothing but the size of the files shows it.
test('no type of page keeps most of the shared rules', () => {
    const all = PARTS.core.map(file => write(postcss.parse(fs.readFileSync(path.join(root, file), 'utf8')), file)).join('').length;
    for (const type of Object.keys(pageTypes())) {
        const own = fs.statSync(path.join(root, `assets/css/generated/page-${type}-core.css`)).size;
        assert.ok(own < all / 2, `${type}: ${own} of ${all} bytes. Look for a new name with a wide start in the code that this page loads.`);
    }
});

test('a rule stays when the page can print its names, or when nobody knows', () => {
    for (const selector of [
        '.lunara-card',
        '.lunara-card.is-open>.wp-block-image img',
        'body.single-journal .lunara-card',
        'body:not(.single-journal) .lunara-card',
        ':is(.lunara-gone,.lunara-card) a',
        ':not(.lunara-gone)>a',
        '[class*="lunara-gone"]',
        '#lunara-panel:target',
        '.jp-relatedposts',
    ]) {
        assert.equal(kept(`${selector} { color: red; }`, ['lunara-card', 'lunara-panel']), `${selector}{color:red}`);
    }
});

test('a rule goes when each branch needs a name that the page cannot print', () => {
    for (const selector of ['.lunara-gone', '.lunara-card .lunara-gone::before', '#lunara-gone', 'body.single-review .lunara-card', 'body.home', ':is(.lunara-gone, .lunara-lost) a', '.lunara-gone, .lunara-lost']) {
        assert.equal(kept(`@media (max-width: 9px) { ${selector} { color: red; } }`, ['lunara-card']), '', selector);
    }
    assert.equal(kept('.lunara-gone, .lunara-card { color: red; }', ['lunara-card']), '.lunara-card{color:red}');
    // A browser that does not know one branch drops the whole rule, so such a rule is not shortened.
    assert.equal(kept('.lunara-gone::-webkit-scrollbar, .lunara-card { color: red; }', ['lunara-card']), '.lunara-gone::-webkit-scrollbar,.lunara-card{color:red}');
    // The plugin prints the names aat- and lle- on its own pages. They can all be there.
    assert.equal(kept('.aat-row { color: red; }', []), '');
    assert.equal(kept('.aat-row { color: red; }', [], 'ledger'), '.aat-row{color:red}');
});

test('the rules that stay keep their order, and nothing but comments and spaces goes from them', () => {
    const css = `
        @font-face { font-family: "A  B"; src: url("assets/a.woff2") format("woff2"); }
        /* one */
        .lunara-card { width: calc( 100% - 2px ); --lunara-x:  1px 2px ; background: url( 'data:image/svg+xml;a  b' ) }
        .lunara-gone { color: red; }
        @supports (display: grid) { .lunara-card, a > b { color: blue !important; } }
        @keyframes turn { from { opacity: 0; } to { opacity: 1; } }
        .lunara-card { color: gold; content: "/* two  */"; }`;
    assert.equal(kept(css, ['lunara-card']), '@font-face{font-family:"A  B";src:url("../../a.woff2") format("woff2")}'
        + '.lunara-card{width:calc( 100% - 2px );--lunara-x:1px 2px;background:url( \'data:image/svg+xml;a  b\' )}'
        + '@supports (display:grid){.lunara-card,a>b{color:blue!important}}'
        + '@keyframes turn{from{opacity:0}to{opacity:1}}.lunara-card{color:gold;content:"/* two  */"}');
});

/** A theme of a few lines: file name => source. Returns the test for the names of one type of page. */
function sample(files, page) {
    const folder = fs.mkdtempSync(path.join(os.tmpdir(), 'lunara-page-css-'));
    try {
        for (const [name, source] of Object.entries({ 'inc/a.php': '<?php', 'header.php': '', 'footer.php': '', 'functions.php': '<?php', ...files })) {
            fs.mkdirSync(path.dirname(path.join(folder, name)), { recursive: true });
            fs.writeFileSync(path.join(folder, name), source);
        }
        const { words, onBody } = pageWords(readTheme(folder), page);
        return { canPrint: canWrite(words), onBody };
    } finally {
        fs.rmSync(folder, { recursive: true, force: true });
    }
}

test('the build finds each way in which a page can get a name', () => {
    const { canPrint, onBody } = sample({
        'single-journal.php': `<main class="lunara-main <?php echo $dark ? 'lunara-dark' : ''; ?>">
            <?php lunara_head( 'lunara-lead' ); require __DIR__ . '/part.php'; get_template_part( 'parts/end' ); ?></main>`,
        'part.php': '<p id="lunara-part">',
        'inc/a.php': `<?php
            // lunara-in-a-comment
            add_action( 'wp_footer', 'lunara_foot' );
            add_filter( 'body_class', function ( $classes ) { $classes[] = 'lunara-on-body'; return $classes; } );
            function lunara_head( $class ) {
                printf( '<h1 class="%s lunara-head-%d">', $class, 3 );
                echo '<b class="lunara-tone-' . $class . '-x">';
                array_map( array( 'Lunara_Row', 'show' ), array() );
            }
            class Lunara_Row { static function show() { echo "<i class='lunara-row lunara-is-{$x}'>"; } }
            function lunara_foot() { wp_enqueue_script( 'x', '/assets/js/lunara-x.js' ); return; echo 'lunara-after-return'; }
            function lunara_never() { echo 'lunara-never'; }`,
        'assets/js/lunara-x.js': 'const a = document.querySelector(".lunara-only-asked"); a.innerHTML = `<b class="lunara-js ${open ? "lunara-js-open" : ""} lunara-js-${n}-tile">`; a.classList.add("lunara-added");',
    }, { type: 'journal', templates: ['single-journal.php'] });
    for (const name of ['lunara-main', 'lunara-dark', 'lunara-lead', 'lunara-part', 'lunara-head-3', 'lunara-tone-any-x', 'lunara-row', 'lunara-is-open', 'lunara-js', 'lunara-js-open', 'lunara-js-7-tile', 'lunara-added', 'lunara-on-body']) {
        assert.ok(canPrint(name), `${name} can stand on the page`);
    }
    for (const name of ['lunara-in-a-comment', 'lunara-only-asked', 'lunara-after-return', 'lunara-never', 'lunara-other']) {
        assert.ok(!canPrint(name), `${name} cannot stand on the page`);
    }
    assert.ok(onBody.has('lunara-on-body') && !onBody.has('lunara-main'));
});

test('a branch counts, unless its question is about another type of page or the admin', () => {
    const files = {
        'single-journal.php': '<?php lunara_show();',
        'inc/a.php': `<?php
            const LUNARA_KIND = 'review';
            add_action( 'admin_menu', 'lunara_admin' );
            function lunara_admin() { echo 'lunara-admin'; }
            function lunara_show() {
                if ( is_singular( 'journal' ) ) { echo 'lunara-journal'; } elseif ( is_singular( LUNARA_KIND ) ) { echo 'lunara-review'; } else { echo 'lunara-else'; }
                if ( ! is_singular( 'review' ) ) : echo 'lunara-not-review'; endif;
                if ( is_singular( $any ) || lunara_open() ) { echo 'lunara-open'; }
                if ( is_front_page() && lunara_open() ) { echo 'lunara-home'; }
                if ( ! is_singular( 'journal' ) && ! is_singular( 'review' ) ) { return; }
                echo 'lunara-end';
            }`,
    };
    const journal = sample(files, { type: 'journal', templates: ['single-journal.php'] }).canPrint;
    assert.deepEqual(['journal', 'review', 'else', 'not-review', 'open', 'home', 'end', 'admin'].filter(name => journal(`lunara-${name}`)), ['journal', 'else', 'not-review', 'open', 'end']);
    const films = sample(files, { type: 'films', templates: ['single-journal.php'] }).canPrint;
    assert.deepEqual(['journal', 'review', 'else', 'end'].filter(name => films(`lunara-${name}`)), ['else']);
});

test('Home counts the blocks of its sections, and no other type counts a block of the site', () => {
    const theme = readTheme(root);
    const text = name => theme.units.get(name).flatMap(unit => unit.tokens).filter(token => token.type === 'text').map(token => token.text);
    const blocks = text('lunara_home_section_block_map').filter(word => word.startsWith('lunara/'));
    const registered = new Set(BLOCKS_OF.home.flatMap(text));
    assert.ok(blocks.length > 5);
    assert.deepEqual(blocks.filter(name => !registered.has(name)), [], 'Each block of a Home section is registered by a function that the build reads (BLOCKS_OF).');
    assert.deepEqual(Object.keys(BLOCKS_OF), ['home']);
});

test('the last two stylesheets are one file only where nothing between them sets the same thing', () => {
    // inc/frontend.php prints the image positions of the review cards at wp_head 1009. The second sheet stood after them.
    for (const type of Object.keys(pageTypes())) {
        const [, second] = (PARTS_OF[type] || PARTS).late;
        if (second) {
            postcss.parse(fs.readFileSync(path.join(root, second), 'utf8')).walkDecls(/^--lunara-review-.*-image-focus$/, decl => {
                assert.fail(`${second} sets ${decl.prop}, so on the type "${type}" it has to stay a file of its own (PARTS_OF).`);
            });
        }
    }
});
