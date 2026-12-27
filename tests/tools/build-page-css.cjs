'use strict';

/**
 * Development only. The CSS files of each type of page, and the small copies of the other stylesheets.
 * build-route-css.cjs runs this file: `node tests/tools/build-route-css.cjs [--check]`.
 *
 * A type of page is a list of templates (lunara_css_page_types() in inc/css-delivery.php). Its files hold the
 * shared stylesheets in the order in which a page loads them. A rule stays, except when each branch of its
 * selector needs
 *
 * - a class that WordPress gives to the body of another type of page, or
 * - a class or an id of the site that the code of this type of page cannot print (route-css-words.cjs).
 *
 * Every other name counts as possible: those of WordPress, of its blocks, of Jetpack and of the plugins, and
 * the state names that scripts add (`is-open`). So a change in the templates or the scripts can change these
 * files: run the build after it.
 */

const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');
const { phpUnits, readTheme, pageWords, canWrite } = require('./route-css-words.cjs');

const root = path.resolve(__dirname, '../..');
const OUT = 'assets/css/generated';
const CSS = 'assets/css';

/**
 * The parts of a page's CSS, and the sources of each part in the order of the page. Between two parts stand the
 * stylesheets of one page or one plugin, so two parts cannot be one file.
 */
const PARTS = {
    core: [`${CSS}/lunara-block-canvas.css`, `${CSS}/lunara-base.css`, 'style.css'],
    shell: [`${CSS}/lunara-shell.css`],
    late: [`${CSS}/lunara-public-guardrails.css`, `${CSS}/lunara-editorial-cinema.css`],
};

/** A review prints the choices of its editor between the two last stylesheets (inc/frontend.php, wp_head 1008 and 1009). */
const PARTS_OF = {
    review: { ...PARTS, late: [PARTS.late[0]], last: [PARTS.late[1]] },
};

/** The functions that register the blocks of a type of page. The text of any other page has no block of the site. */
const BLOCKS_OF = {
    home: ['lunara_register_homepage_blocks', 'lunara_register_latest_reviews_block', 'lunara_register_direction_d_homepage_blocks'],
};

/** On these types the plugin prints most of the page. Its names are not in this repository, so they all count. */
const LEDGER_TYPES = ['oscars', 'ledger'];

/** The names that the site owns. The class of a poster from the plugin can stand on any page. */
const isOwn = (name, type) => (LEDGER_TYPES.includes(type) ? /^lunara-/ : /^(?:lunara|aat|lle)-/).test(name) && name !== 'aat-poster-img';

/**
 * Body classes that belong to some types of page only. WordPress makes them from the address and the template. When
 * the code of the theme gives one to another type of page too, the build finds that; the names of the site are
 * complete here.
 */
const BODY_CLASSES = new Map(Object.entries({
    home: ['home'],
    'page-template-front-page': ['home'],
    'lunara-front-page': ['home'],
    'single-review': ['review'],
    'post-type-archive-review': ['reviews'],
    'page-template-page-debrief': ['reviews'],
    'page-template-page-reviews': [],
    'tax-film_genre': [],
    'tax-film_director': [],
    'tax-release_year': [],
    'single-journal': ['journal'],
    'post-type-archive-journal': ['journal'],
    'page-template-page-journal': [],
    'page-template-page-journal-desk': [],
    'single-post': [],
    'lunara-oscars-portal-page': ['oscars'],
    'page-template-page-oscars': ['oscars'],
    'lunara-oscars-route': LEDGER_TYPES,
    'single-movie': ['films'],
    'single-person': ['films'],
    'post-type-archive-movie': ['films'],
    'post-type-archive-person': ['films'],
    'single-lunara_oscar_pick': ['films'],
    'post-type-archive-lunara_oscar_pick': ['films'],
    'search-results': ['pages'],
    'search-no-results': ['pages'],
    error404: ['pages', 'ledger'],
    'wp-admin': [],
}));

/** Stylesheets that no visitor's page loads as they are: the tools of the editor, and the sources of the parts above that have wide files. */
const NOT_COPIED = [
    'lunara-carousel-admin.css', 'lunara-control-desk.css', 'lunara-customizer-controls.css', 'lunara-editor-controls.css',
    'lunara-homepage-editor.css', 'lunara-oscar-night.css', 'lunara-site-studio.css', 'lunara-site-studio-carousels.css',
    'lunara-public-guardrails.css', 'lunara-shell.css', 'lunara-shell-non-portal.css',
];

/* --------------------------------------------------------- Which rules stay ---- */

/** The types of page and their templates, from the PHP source: the page and this build read one list. */
function pageTypes() {
    const file = 'inc/css-delivery.php';
    const unit = phpUnits(fs.readFileSync(path.join(root, file), 'utf8'), file).find(({ name }) => name === 'lunara_css_page_types');
    const types = {};
    let type = '';
    unit.tokens.forEach((token, index) => {
        if (token.type === 'text' && unit.tokens[index + 1].text === '=>') {
            type = token.text;
            types[type] = [];
        } else if (token.type === 'text') {
            types[type].push(token.text);
        }
    });
    return types;
}

const GROUPS = [':is', ':where', ':matches', ':-webkit-any', ':-moz-any', ':has'];

/** Can something on the page match this branch of a selector? */
function branchIsPossible(branch, page) {
    let isBody = false;
    return branch.nodes.every(node => {
        if (node.type === 'combinator') {
            isBody = false;
        } else if (node.type === 'tag') {
            isBody = node.value.toLowerCase() === 'body';
        } else if (node.type === 'class' && BODY_CLASSES.has(node.value)) {
            return BODY_CLASSES.get(node.value).includes(page.type) || Boolean((isBody ? page.canPrintOnBody : page.canPrint)(node.value));
        } else if (node.type === 'class' || node.type === 'id') {
            return !isOwn(node.value, page.type) || Boolean(page.canPrint(node.value));
        } else if (node.type === 'pseudo' && GROUPS.includes(node.value.toLowerCase()) && node.nodes.length) {
            return node.nodes.some(inner => branchIsPossible(inner, page));
        }
        return true;
    });
}

/** A browser that does not know one branch leaves out the whole rule. Such a selector stays as it is. */
const RISKY = /::?-(?:moz|ms|webkit|o)-|:has\(|::(?:backdrop|file-selector-button)/i;

/** Takes the rules out of a stylesheet that nothing on the page can match. */
function keepPossible(sheet, page) {
    sheet.walkRules(rule => {
        for (let parent = rule.parent; parent.type !== 'root'; parent = parent.parent) {
            if (parent.type !== 'atrule' || !['media', 'supports', 'layer', 'container'].includes(parent.name.toLowerCase())) {
                return; // The steps of an animation, and nested rules.
            }
        }
        const { nodes } = selectorParser().astSync(rule.selector);
        const possible = nodes.filter(branch => branchIsPossible(branch, page));
        if (!possible.length) {
            rule.remove();
        } else if (possible.length < nodes.length && !RISKY.test(rule.selector)) {
            rule.selector = possible.map(String).join(',');
        }
    });
    return sheet;
}

/* ----------------------------------------------------------------- Writing ---- */

/** Changes a text outside of its strings and addresses. */
function outsideStrings(text, change) {
    return text.split(/("(?:[^"\\]|\\[\s\S])*"|'(?:[^'\\]|\\[\s\S])*'|url\((?:[^)"'\\]|\\[\s\S])*\))/i)
        .map((part, index) => (index % 2 ? part : change(part))).join('');
}

const oneSpace = text => text.replace(/\/\*[\s\S]*?\*\//g, ' ').replace(/\s+/g, ' ');
const shortSelector = text => outsideStrings(text, part => oneSpace(part).replace(/ ?([,>+~]) ?/g, '$1').replace(/\( /g, '(').replace(/ \)/g, ')')).trim();
const shortParams = text => outsideStrings(text, part => oneSpace(part).replace(/ ?, ?/g, ',').replace(/: /g, ':')).trim();

/** The value of a declaration. The address of a file changes with the folder of the stylesheet. */
function shortValue(decl, source) {
    const isVariable = decl.prop.startsWith('--');
    const value = outsideStrings(decl.value, part => (isVariable ? oneSpace(part) : oneSpace(part).replace(/ ?, ?/g, ','))).trim();
    return (value || ' ').replace(/url\(\s*(["']?)(?![a-z]+:|[/#%])([^"')]+)\1\s*\)/gi, (match, quote, address) =>
        `url(${quote}${path.posix.relative(OUT, path.posix.join(path.posix.dirname(source), address))}${quote})`);
}

/** Writes a stylesheet without comments and spaces. An empty rule goes. */
function write(node, source) {
    let text = '';
    for (const child of node.nodes) {
        if (child.type === 'decl') {
            if (/[*_]$/.test(child.raws.before || '')) {
                throw new Error(`An old browser hack in ${source}: ${child.prop}`);
            }
            text += `${child.prop}:${shortValue(child, source)}${child.important ? '!important' : ''};`;
        } else if (child.type === 'rule') {
            const inside = write(child, source);
            text += inside && `${shortSelector(child.selector)}{${inside}}`;
        } else if (child.type === 'atrule' && child.nodes) {
            const inside = write(child, source);
            text += inside && `@${child.name}${child.params ? ` ${shortParams(child.params)}` : ''}{${inside}}`;
        } else if (child.type === 'atrule') {
            throw new Error(`@${child.name} has to stand at the start of a file, and ${source} can stand in the middle of one.`);
        }
    }
    return node.type === 'root' ? text : text.replace(/;$/, '');
}

const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const sha256 = text => crypto.createHash('sha256').update(text).digest('hex');

/** Joins sources to one file. `change` can take rules out of each one. */
function join(sources, title, change = sheet => sheet) {
    const banner = `/* Generated by tests/tools/build-route-css.cjs: ${title}\n${sources.map(file => ` * ${file} ${sha256(read(file))}\n`).join('')} */\n`;
    return `${banner}${sources.map(file => write(change(postcss.parse(read(file), { from: path.join(root, file) })), file)).join('')}\n`;
}

/* ------------------------------------------------------------------- Files ---- */

/** What a type of page can print. */
function readPage(theme, type, templates) {
    const own = templates.filter(template => !template.includes('/')); // The others are in the plugin.
    const { words, onBody } = pageWords(theme, { type, templates: own, blocks: BLOCKS_OF[type] });
    const canPrintOnBody = canWrite(new Set([...onBody].filter(word => !isOwn(word, type))));
    return { type, canPrint: canWrite(words), canPrintOnBody };
}

/** Every generated file and its text. */
function buildAll() {
    const files = new Map();
    const theme = readTheme(root);
    for (const [type, templates] of Object.entries(pageTypes())) {
        const page = readPage(theme, type, templates);
        for (const [part, sources] of Object.entries(PARTS_OF[type] || PARTS)) {
            files.set(`${OUT}/page-${type}-${part}.css`, join(sources, `the page type "${type}" (inc/css-delivery.php). Edit these sources:`, sheet => keepPossible(sheet, page)));
        }
    }
    for (const name of fs.readdirSync(path.join(root, CSS)).filter(file => file.endsWith('.css') && !NOT_COPIED.includes(file)).sort()) {
        files.set(`${OUT}/${name}`, join([`${CSS}/${name}`], 'a small copy. Edit the source:'));
    }
    return files;
}

/** Writes the files, or compares them with what is there. */
function runPages(checkOnly) {
    const files = buildAll();
    const stale = fs.readdirSync(path.join(root, OUT)).map(name => `${OUT}/${name}`).filter(file => /\/(?:page-|lunara-|oscars\.css)/.test(file) && !files.has(file));
    for (const [file, text] of files) {
        const target = path.join(root, file);
        if (!checkOnly) {
            fs.writeFileSync(target, text);
        } else if (!fs.existsSync(target) || fs.readFileSync(target, 'utf8') !== text) {
            stale.push(file);
        }
    }
    if (stale.length) {
        throw new Error(`Generated CSS does not fit its sources: ${stale.join(', ')}. Run node tests/tools/build-route-css.cjs, and delete a file that no source makes.`);
    }
    return Object.fromEntries([...files].map(([file, text]) => [path.posix.basename(file), Buffer.byteLength(text)]));
}

module.exports = { BLOCKS_OF, BODY_CLASSES, PARTS, PARTS_OF, buildAll, branchIsPossible, isOwn, join, keepPossible, pageTypes, readPage, runPages, write };
