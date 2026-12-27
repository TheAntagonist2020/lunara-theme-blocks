'use strict';

/**
 * Development only. Which class names of the theme can a type of page print?
 *
 * build-page-css.cjs asks this file before it leaves a rule out of the CSS of a page. The answer comes from the
 * sources, not from a sample of pages:
 *
 * 1. The reader starts at the PHP templates of the type, at header.php and footer.php, and at the code that
 *    every file in inc/ runs when it loads.
 * 2. It follows each function that this code names: a call, a callback in quotes, a class.
 * 3. It leaves out a branch only when its condition is false on that type of page by definition. For example,
 *    the type "journal" never answers is_singular( 'review' ).
 * 4. Every word in the text and the HTML of the reached code is a name that the page can print. The page
 *    scripts that this code loads add their words.
 * 5. A name that the code puts together at run time is a pattern. A pattern keeps every name that fits it.
 *
 * Blocks and shortcodes in the text of a post are not counted. A page whose text holds one of them keeps the
 * wide files at run time (lunara_css_page_type() in inc/css-delivery.php).
 */

const fs = require('node:fs');
const path = require('node:path');

const ANY = '\u0001'; // Stands for a value that the code puts in at run time.
const BREAK = '\n';

/* ------------------------------------------------------------------ PHP ---- */

const PHP_TOKEN = new RegExp([
    '\\s+',
    '/\\*[\\s\\S]*?\\*/',
    '(?://|#(?!\\[))(?:(?!\\?>)[^\\n])*',
    '\\?>\\n?',
    "'(?:[^'\\\\]|\\\\[\\s\\S])*'",
    '"(?:[^"\\\\]|\\\\[\\s\\S])*"',
    '<<<[ \\t]*([\'"]?)(\\w+)\\1\\r?\\n[\\s\\S]*?\\n[ \\t]*\\2\\b',
    '\\$\\w+',
    '[\\\\\\w]+',
    '\\.\\.\\.|\\?->|->|=>|::|\\|\\||&&|\\.=|[=!]==?|<=>|[<>]=',
    '[\\s\\S]',
].join('|'), 'y');

/** A text in double quotes, with ANY in the place of each variable. */
function phpDoubleQuoted(text) {
    return text
        .replace(/\{\$(?:[^{}]|\{[^{}]*\})*\}|\$\{[^}]*\}|\$\w+(?:\[[^\]]*\]|->\w+)?/g, ANY)
        .replace(/\\[nrtve]/g, ' ')
        .replace(/\\(["$\\])/g, '$1');
}

/** The tokens of a PHP file: html, text, name, var and op. Comments and spaces are gone. */
function phpTokens(source) {
    const tokens = [];
    const add = (type, text) => tokens.push({ type, text });
    const formatted = text => text.replace(/%(?:\d+\$)?[-+]?\d*(?:\.\d+)?[sdf]/g, ANY);
    let at = 0;
    while (at < source.length) {
        const open = /<\?(?:php\b|=)/g;
        open.lastIndex = at;
        const found = open.exec(source);
        add('html', source.slice(at, found ? found.index : source.length));
        if (!found) {
            break;
        }
        add('open', '');
        PHP_TOKEN.lastIndex = found.index + found[0].length;
        for (;;) {
            const match = PHP_TOKEN.exec(source);
            if (!match) {
                at = source.length;
                break;
            }
            const text = match[0];
            const first = text[0];
            if (text.startsWith('?>')) {
                add('close', '');
                at = PHP_TOKEN.lastIndex;
                break;
            }
            if (/\s/.test(first) || text.startsWith('/*') || text.startsWith('//') || (first === '#' && text !== '#')) {
                continue;
            }
            if (first === "'") {
                add('text', formatted(text.slice(1, -1).replace(/\\(['\\])/g, '$1')));
            } else if (first === '"') {
                add('text', formatted(phpDoubleQuoted(text.slice(1, -1))));
            } else if (text.startsWith('<<<')) {
                const body = text.slice(text.indexOf('\n') + 1, text.lastIndexOf('\n'));
                add('text', formatted(match[1] === "'" ? body : phpDoubleQuoted(body)));
            } else if (first === '$' && text.length > 1) {
                add('var', text);
            } else if (/[\\\w]/.test(first)) {
                add('name', text.replace(/^\\/, ''));
            } else {
                add('op', text);
            }
        }
    }
    return tokens;
}

const CLOSER = { '(': ')', '[': ']', '{': '}' };

/** The index after the bracket that closes the one at `at`. */
function afterBracket(tokens, at, end) {
    let depth = 0;
    for (let i = at; i < end; i++) {
        if (tokens[i].type === 'op') {
            if (CLOSER[tokens[i].text]) {
                depth++;
            } else if (')]}'.includes(tokens[i].text) && --depth === 0) {
                return i + 1;
            }
        }
    }
    return end;
}

const isOp = (token, text) => token !== undefined && token.type === 'op' && token.text === text;
const isName = (token, text) => token !== undefined && token.type === 'name' && token.text.toLowerCase() === text;

/** The functions and classes of a PHP file, plus the code outside of them. */
function phpUnits(source, file) {
    const tokens = phpTokens(source);
    const units = [];
    const outside = { name: `file:${file}`, file, tokens: [] };
    for (let i = 0; i < tokens.length;) {
        const declares = (isName(tokens[i], 'function') || ['class', 'trait', 'interface'].some(word => isName(tokens[i], word)))
            && !isOp(tokens[i - 1], '::') && !isOp(tokens[i - 1], '->') && !isName(tokens[i - 1], 'new');
        const named = declares ? (isOp(tokens[i + 1], '&') ? tokens[i + 2] : tokens[i + 1]) : null;
        if (!named || named.type !== 'name' || ['extends', 'implements'].includes(named.text.toLowerCase())) {
            outside.tokens.push(tokens[i++]);
            continue;
        }
        let body = i;
        while (body < tokens.length && !isOp(tokens[body], '{')) {
            body = isOp(tokens[body], '(') ? afterBracket(tokens, body, tokens.length) : body + 1;
        }
        const end = afterBracket(tokens, body, tokens.length);
        units.push({ name: named.text, file, tokens: tokens.slice(i, end), body: body - i });
        i = end;
    }
    units.push(outside);
    return units;
}

/* ------------------------------------------------ What a type of page rules out ---- */

/** Functions that only hold names for other code. What they name is not on the page because they name it. */
const TABLES = new Set([
    'lunara_page_block_specs', // The blocks of the page editor. The templates call the sections themselves.
    'lunara_site_editor_templates', // The class names by which the Site Editor finds the sections of a finished page.
]);

/** Templates that code names as the way out when WordPress loads the wrong template. WordPress does not. */
const WAY_OUT = new Set(['index.php']);

/** Functions that change a block of the site. Of the pages with their own CSS, only Home can hold such a block. */
const ON_BLOCKS = new Set(['lunara_apply_block_canvas_style']);

/** Hooks that never run while a visitor's page is made. */
const NOT_ON_A_PAGE = new RegExp('^(?:' + [
    'admin_', 'wp_ajax_(?!nopriv_)', 'save_post', 'add_meta_boxes', 'manage_', 'customize_', 'enqueue_block_editor_assets',
    'load-', 'edit_form_', 'edit_post', 'wp_dashboard_setup', 'post_updated_messages', 'plugin_action_links', 'restrict_manage_posts',
    'pre_update_option', 'update_option', 'updated_option', 'add_option', 'wp_insert_post', 'wp_after_insert_post',
    'transition_post_status', 'delete', 'trashed_', 'before_delete', 'wp_update_nav_menu', 'user_register', 'profile_update',
    'show_user_profile', 'edit_user_profile', 'personal_options', 'edited_', 'created_', '.*_row_actions$', '.*_form_fields$',
    'bulk_actions', 'handle_bulk', 'quick_edit', 'network_', 'upgrader_', 'after_switch_theme', 'switch_theme',
    'wp_restore_post_revision', 'cron_schedules', 'block_categories', 'allowed_block_types', 'block_editor_', 'use_block_editor',
    'theme_.*templates', 'default_content', 'display_post_states', 'post_submitbox', 'media_buttons', 'mce_', 'tiny_mce',
].join('|') + ')');

/** The types of page (inc/css-delivery.php) that show a post of this type, or a list of them. */
const SINGULAR = { review: ['review'], journal: ['journal'], movie: ['films'], person: ['films'], lunara_oscar_pick: ['films'], page: ['home', 'reviews', 'oscars', 'pages', 'ledger'] };
const LIST = { review: ['reviews'], journal: ['journal'], movie: ['films'], person: ['films'], lunara_oscar_pick: ['films'] };
const TERM = { oscar_pick_category: ['films'], journal_section: ['journal'], journal_topic: ['journal'], journal_type: ['journal'], lunara_director: ['pages'] };
const TEMPLATE = { 'page-oscars.php': ['oscars'], 'page-debrief.php': ['reviews'], 'page-about.php': ['pages'], 'page-editorial-policy.php': ['pages'] };

/** The types of page where one of the values is right, or null when the code names a value at run time. */
const whereOneOf = (table, other) => values => values && values.flatMap(value => table[value] || other);

/**
 * Where each question of WordPress can have the answer "yes". A type of page has a fixed list of templates, and
 * WordPress loads each of them for one kind of address only. A template that belongs to no type keeps the wide
 * CSS, so its questions have the answer "no" here. A question that is not in this list counts as open. No page
 * with CSS of its own is the admin, a preview, a feed, an embed or the Customizer.
 */
const YES_ON = {
    is_admin: () => [],
    is_feed: () => [],
    is_preview: () => [],
    is_customize_preview: () => [],
    is_embed: () => [],
    is_front_page: () => ['home'],
    is_404: () => ['pages', 'ledger'],
    is_search: () => ['pages'],
    is_author: () => [],
    is_category: () => [],
    is_tag: () => [],
    is_date: () => [],
    lunara_is_search_command_request: () => ['pages'],
    lunara_is_oscars_portal_route: () => ['oscars'],
    lunara_is_oscars_portal_page: () => ['oscars'],
    lunara_is_oscars_ledger_route: () => ['ledger'],
    lunara_is_oscars_route_family: () => ['oscars', 'ledger'],
    is_singular: whereOneOf(SINGULAR, []),
    is_post_type_archive: whereOneOf(LIST, []),
    is_tax: whereOneOf(TERM, []),
    is_page_template: whereOneOf(TEMPLATE, []),
    is_page: whereOneOf({ oscars: ['oscars'], debrief: ['reviews'], about: ['pages'], 'editorial-policy': ['pages'] }, ['home', 'reviews', 'oscars', 'pages', 'ledger']),
};

/** The plain texts in the brackets of a question, or null when it holds something else. */
function plainValues(tokens, from, to, constants) {
    const inner = tokens.slice(from, to)
        .filter(token => !(token.type === 'op' && ',()[]'.includes(token.text)) && !isName(token, 'array'))
        .map(token => (token.type === 'name' && constants.has(token.text) ? { type: 'text', text: constants.get(token.text) } : token));
    return inner.length && inner.every(token => token.type === 'text' && !token.text.includes(ANY)) ? inner.map(token => token.text) : null;
}

/** Is the condition in [from, to) true, false or open (null) on this page? */
function answer(tokens, from, to, page) {
    const parts = operators => {
        const list = [];
        let start = from;
        for (let i = from; i < to; i++) {
            if (tokens[i].type === 'op' && CLOSER[tokens[i].text]) {
                i = afterBracket(tokens, i, to) - 1;
            } else if (operators.includes(tokens[i].text.toLowerCase()) && tokens[i].type !== 'text') {
                list.push([start, i]);
                start = i + 1;
            }
        }
        list.push([start, to]);
        return list;
    };
    if (from >= to || parts(['?', '=', '??', 'xor']).length > 1) {
        return null;
    }
    const either = parts(['||', 'or']);
    if (either.length > 1) {
        const answers = either.map(([a, b]) => answer(tokens, a, b, page));
        return answers.includes(true) ? true : (answers.every(value => value === false) ? false : null);
    }
    const both = parts(['&&', 'and']);
    if (both.length > 1) {
        const answers = both.map(([a, b]) => answer(tokens, a, b, page));
        return answers.includes(false) ? false : (answers.every(value => value === true) ? true : null);
    }
    if (isOp(tokens[from], '!')) {
        const value = answer(tokens, from + 1, to, page);
        return value === null ? null : !value;
    }
    if (isOp(tokens[from], '(') && afterBracket(tokens, from, to) === to) {
        return answer(tokens, from + 1, to - 1, page);
    }
    if (tokens[from].type === 'name' && isOp(tokens[from + 1], '(') && afterBracket(tokens, from + 1, to) === to && YES_ON[tokens[from].text]) {
        const types = YES_ON[tokens[from].text](plainValues(tokens, from + 2, to - 1, page.constants));
        return types && !types.includes(page.type) ? false : null;
    }
    return null;
}

/**
 * The tokens that can run on this page. A branch goes when its condition is false there; the code after a
 * `return` goes when nothing can stop that `return`.
 */
function liveTokens(tokens, from, to, page) {
    const out = [];
    const cut = () => out.push({ type: 'op', text: ';' });
    /** The index after the statement at `at`. */
    const afterStatement = (at, end) => {
        let stop = at;
        while (stop < end && !isOp(tokens[stop], ';') && tokens[stop].type !== 'close') {
            stop = tokens[stop].type === 'op' && CLOSER[tokens[stop].text] ? afterBracket(tokens, stop, end) : stop + 1;
        }
        return stop;
    };
    /** Copies the statements in [at, end). Returns true when they always end in a return. */
    const block = (at, end) => {
        let loops = 0; // Open loops in the form `foreach ( … ) : … endforeach;`. Such a loop can have no turn.
        for (let i = at; i < end;) {
            const token = tokens[i];
            if (['foreach', 'for', 'while', 'switch'].some(word => isName(token, word)) && isOp(tokens[i + 1], '(')) {
                const close = afterBracket(tokens, i + 1, end);
                cut();
                block(i + 2, close - 1);
                cut();
                i = close;
                if (isOp(tokens[i], ':')) {
                    loops++;
                } else if (!isOp(tokens[i], '{')) {
                    const stop = afterStatement(i, end);
                    block(i, stop);
                    i = stop;
                }
                continue;
            }
            if (['endforeach', 'endfor', 'endwhile', 'endswitch'].some(word => isName(token, word))) {
                loops--;
            }
            if (isName(token, 'if') && isOp(tokens[i + 1], '(')) {
                const chain = branches(i, end);
                let ends = false;
                for (const part of chain.parts) {
                    const value = part.test ? answer(tokens, part.test[0], part.test[1], page) : true;
                    if (value === false) {
                        continue;
                    }
                    cut();
                    if (part.test) {
                        block(part.test[0], part.test[1]);
                    }
                    cut();
                    ends = block(part.body[0], part.body[1]) && value === true;
                    cut();
                    if (value === true) {
                        break;
                    }
                }
                if (ends) {
                    return true;
                }
                i = chain.end;
                continue;
            }
            if (isName(token, 'add_action') || isName(token, 'add_filter')) {
                const close = afterBracket(tokens, i + 1, end);
                if (tokens[i + 2].type === 'text' && NOT_ON_A_PAGE.test(tokens[i + 2].text)) {
                    cut();
                    i = close;
                    continue;
                }
            }
            // The names in these brackets are not calls. A shortcode is content, see the head of this file.
            if (isOp(tokens[i + 1], '(') && ['function_exists', 'is_callable', 'remove_action', 'remove_filter', 'has_action', 'has_filter', 'add_shortcode']
                .some(word => isName(token, word))) {
                cut();
                i = afterBracket(tokens, i + 1, end);
                continue;
            }
            if (isOp(token, '{')) {
                const close = afterBracket(tokens, i, end);
                cut();
                block(i + 1, close - 1);
                cut();
                i = close;
                continue;
            }
            if (isName(token, 'return') || isName(token, 'exit') || isName(token, 'die')) {
                const stop = afterStatement(i, end);
                block(i + 1, stop);
                cut();
                // The next `case` of a switch starts again.
                let label = stop;
                while (label < end && !isName(tokens[label], 'case') && !(isName(tokens[label], 'default') && isOp(tokens[label + 1], ':'))) {
                    label = tokens[label].type === 'op' && CLOSER[tokens[label].text] ? afterBracket(tokens, label, end) : label + 1;
                }
                if (label >= end && loops === 0) {
                    return true;
                }
                i = label < end ? label : stop;
                continue;
            }
            out.push(token);
            i++;
        }
        return false;
    };
    /** Reads `if … elseif … else` from `at`, in both ways to write it. */
    const branches = (at, end) => {
        const parts = [];
        let i = at;
        for (;;) {
            const isElse = isName(tokens[i], 'else') && !isName(tokens[i + 1], 'if');
            const open = isName(tokens[i], 'else') && !isElse ? i + 2 : i + 1;
            const close = isElse ? i + 1 : afterBracket(tokens, open, end);
            const test = isElse ? null : [open + 1, close - 1];
            if (isOp(tokens[close], ':')) {
                let depth = 0;
                let stop = close + 1;
                for (; stop < end; stop++) {
                    if (isName(tokens[stop], 'if') && !isName(tokens[stop - 1], 'else') && isOp(tokens[afterBracket(tokens, stop + 1, end)], ':')) {
                        depth++;
                    } else if (isName(tokens[stop], 'endif') && depth-- === 0) {
                        break;
                    } else if (depth === 0 && (isName(tokens[stop], 'elseif') || (isName(tokens[stop], 'else') && (isOp(tokens[stop + 1], ':') || isName(tokens[stop + 1], 'if'))))) {
                        break;
                    }
                }
                parts.push({ test, body: [close + 1, stop] });
                if (stop >= end || isName(tokens[stop], 'endif')) {
                    return { parts, end: Math.min(stop + 1, end) };
                }
                i = stop;
                continue;
            }
            let stop;
            if (isOp(tokens[close], '{')) {
                stop = afterBracket(tokens, close, end);
                parts.push({ test, body: [close + 1, stop - 1] });
            } else {
                stop = close;
                if (isName(tokens[stop], 'if')) {
                    stop = branches(stop, end).end;
                } else {
                    stop = afterStatement(stop, end) + 1;
                }
                parts.push({ test, body: [close, stop] });
            }
            if (!isElse && (isName(tokens[stop], 'elseif') || isName(tokens[stop], 'else'))) {
                i = stop;
                continue;
            }
            return { parts, end: stop };
        }
    };
    block(from, to);
    return out;
}

/* ------------------------------------------------------------------ Words ---- */

/** The index after one value: a text, a variable, a call, something in brackets, with all that hangs on it. */
function afterOperand(tokens, at) {
    let i = at;
    while (isOp(tokens[i], '(') && tokens[i + 1] && tokens[i + 1].type === 'name' && isOp(tokens[i + 2], ')')
        && /^(?:string|int|float|bool|array)$/i.test(tokens[i + 1].text)) {
        i += 3;
    }
    while (isOp(tokens[i], '!') || isOp(tokens[i], '@') || isOp(tokens[i], '-') || isName(tokens[i], 'new')) {
        i++;
    }
    if (!tokens[i]) {
        return at;
    }
    if (tokens[i].type === 'op') {
        return CLOSER[tokens[i].text] && tokens[i].text !== '{' ? hang(tokens, afterBracket(tokens, i, tokens.length)) : at;
    }
    return ['text', 'var', 'name'].includes(tokens[i].type) ? hang(tokens, i + 1) : at;
}

function hang(tokens, at) {
    let i = at;
    for (;;) {
        if (isOp(tokens[i], '(') || isOp(tokens[i], '[')) {
            i = afterBracket(tokens, i, tokens.length);
        } else if (isOp(tokens[i], '->') || isOp(tokens[i], '?->') || isOp(tokens[i], '::')) {
            i += isOp(tokens[i + 1], '{') ? 1 : 2;
        } else {
            return i;
        }
    }
}

/** All that the tokens can write, as one long text. Pieces that PHP joins with a dot stand together. */
function written(tokens) {
    let text = '';
    for (let i = 0; i < tokens.length;) {
        const token = tokens[i];
        if (token.type === 'html') {
            text += token.text;
            i++;
            continue;
        }
        if (token.type === 'open') {
            text += ANY + BREAK;
            i++;
            continue;
        }
        if (token.type === 'close') {
            text += BREAK + ANY;
            i++;
            continue;
        }
        const pieces = [];
        let next = afterOperand(tokens, i);
        if (next > i) {
            pieces.push([i, next]);
            while (isOp(tokens[next], '.')) {
                const after = afterOperand(tokens, next + 1);
                if (after === next + 1) {
                    break;
                }
                pieces.push([next + 1, after]);
                next = after;
            }
        }
        const plain = ([from, to]) => tokens[from].type === 'text' && to === from + 1;
        if (pieces.length > 1 || (pieces.length === 1 && plain(pieces[0]))) {
            text += BREAK + (isOp(tokens[i - 1], '.=') ? ANY : '')
                + pieces.map(piece => (plain(piece) ? tokens[piece[0]].text : ANY)).join('') + BREAK;
            for (const piece of pieces) {
                if (!plain(piece)) {
                    text += BREAK + written(tokens.slice(piece[0], piece[1]).map((part, index) => (index === 0 && part.type === 'op' ? { type: 'op', text: ';' } : part)).slice(tokens[piece[0]].type === 'op' ? 0 : 1)) + BREAK;
                }
            }
            i = next;
            continue;
        }
        i++;
    }
    return text;
}

/** The names in a text. A name after a dot or a # belongs to a CSS selector, not to the page. */
function namesIn(text) {
    const names = new Set();
    for (const match of text.matchAll(/[A-Za-z0-9_\-\u0001]+/g)) {
        const before = text[match.index - 1];
        if (before !== '.' && before !== '#') {
            names.add(match[0].replace(/\u0001+/g, ANY));
        }
    }
    return names;
}

/** The functions, classes, page scripts and templates that the tokens name. */
function mentions(tokens) {
    const names = new Set();
    const scripts = new Set();
    const files = new Set();
    tokens.forEach((token, index) => {
        const loads = token.type === 'name' && /^(?:(require|include)(?:_once)?|locate_template|load_template|get_template_part)$/i.exec(token.text);
        if (loads) {
            const end = loads[1] ? tokens.findIndex((next, at) => at > index && isOp(next, ';')) : afterBracket(tokens, index + 1, tokens.length);
            tokens.slice(index + 1, end < 0 ? tokens.length : end).filter(({ type }) => type === 'text')
                .forEach(({ text }) => files.add(`${text.replace(/^[/\u0001]+|\.php$/g, '')}.php`));
        }
        if (token.type === 'name' && (isOp(tokens[index + 1], '(') || isOp(tokens[index + 1], '::') || isName(tokens[index - 1], 'new') || isName(tokens[index - 1], 'instanceof'))
            && !isOp(tokens[index - 1], '->') && !isOp(tokens[index - 1], '::')) {
            names.add(token.text);
        }
        if (token.type === 'text') {
            if (/^\\?[A-Za-z_]\w*(?:::\w+)?$/.test(token.text)) {
                names.add(token.text.replace(/^\\/, '').replace(/::.*$/, ''));
            }
            for (const script of token.text.matchAll(/([\w.-]+)\.js\b/g)) {
                scripts.add(script[1]);
            }
        }
    });
    return { names, scripts, files };
}

/* ------------------------------------------------------------- JavaScript ---- */

/** The names that a page script can write. */
function scriptWords(source) {
    const token = /\s+|\/\*[\s\S]*?\*\/|\/\/[^\n]*|'(?:[^'\\\n]|\\[\s\S])*'|"(?:[^"\\\n]|\\[\s\S])*"|`|[\w$]+|=>|\+\+|\+=|[\s\S]/y;
    const list = [];
    const read = (at, inTemplate) => {
        token.lastIndex = at;
        let depth = 0;
        for (;;) {
            const start = token.lastIndex;
            const match = token.exec(source);
            if (!match) {
                return source.length;
            }
            const text = match[0];
            const last = list[list.length - 1];
            if (/^\s/.test(text) || text.startsWith('/*') || text.startsWith('//')) {
                continue;
            }
            if (text === '/' && (!last || (last.type === 'op' && !')]}'.includes(last.text)) || (last.type === 'name' && /^(?:return|typeof|case|in|of)$/.test(last.text)))) {
                const expression = /\/(?:[^/\\\n[]|\\.|\[(?:[^\]\\\n]|\\.)*\])+\/\w*/y;
                expression.lastIndex = start;
                const found = expression.exec(source);
                if (found) {
                    list.push({ type: 'var', text: 'expression' });
                    token.lastIndex = expression.lastIndex;
                    continue;
                }
            }
            if (text === '`') {
                let template = '';
                let end = start + 1;
                const inner = [];
                while (end < source.length && source[end] !== '`') {
                    if (source[end] === '\\') {
                        template += source[end + 1] === 'n' ? ' ' : source[end + 1];
                        end += 2;
                    } else if (source.startsWith('${', end)) {
                        const mark = list.length;
                        end = read(end + 2, true);
                        inner.push(...list.splice(mark));
                        template += ANY;
                    } else {
                        template += source[end++];
                    }
                }
                list.push({ type: 'text', text: template });
                if (inner.length) {
                    list.push({ type: 'op', text: ';' }, ...inner, { type: 'op', text: ';' });
                    // The template stays joined to what follows it; its own values are read on their own.
                    list.push({ type: 'var', text: 'template' });
                }
                token.lastIndex = end + 1;
                continue;
            }
            if (inTemplate && text === '}' && depth-- === 0) {
                return token.lastIndex;
            }
            if (inTemplate && text === '{') {
                depth++;
            }
            if (/^['"]/.test(text)) {
                list.push({ type: 'text', text: text.slice(1, -1).replace(/\\n/g, ' ').replace(/\\(.)/g, '$1') });
            } else if (/^[\w$]/.test(text)) {
                list.push({ type: 'name', text });
            } else {
                list.push({ type: 'op', text: text === '+' ? '.' : (text === '+=' ? '.=' : (text === '.' ? '->' : text)) });
            }
        }
    };
    read(0, false);
    return namesIn(written(list));
}

/* ------------------------------------------------------------------ Theme ---- */

/** Reads the theme once: its functions, the code of its files, its constants, and its page scripts. */
function readTheme(root) {
    const units = new Map();
    const files = new Map();
    const constants = new Map();
    const add = (file, isFallback) => {
        for (const unit of phpUnits(fs.readFileSync(path.join(root, file), 'utf8'), file)) {
            unit.tokens.forEach((token, index) => {
                const [, second, third, fourth, fifth] = unit.tokens.slice(index, index + 5);
                if (isName(token, 'const') && isOp(third, '=') && fourth && fourth.type === 'text') {
                    constants.set(second.text, fourth.text);
                } else if (isName(token, 'define') && third && third.type === 'text' && isOp(fourth, ',') && fifth && fifth.type === 'text') {
                    constants.set(third.text, fifth.text);
                }
            });
            if (unit.name.startsWith('file:')) {
                files.set(file, unit);
            } else if (!units.has(unit.name)) {
                units.set(unit.name, [unit]);
            } else if (!isFallback) {
                units.get(unit.name).push(unit); // Two versions behind function_exists(): both count.
            }
        }
    };
    const phpIn = folder => fs.readdirSync(path.join(root, folder)).filter(file => file.endsWith('.php')).sort();
    phpIn('inc').forEach(file => add(`inc/${file}`));
    phpIn('.').filter(file => file !== 'functions.php').forEach(file => add(file));
    add('functions.php', true); // A function that inc/ has is not declared again here.
    return { root, units, files, constants, scripts: new Map() };
}

/**
 * The words that a type of page can print.
 *
 * @param {object} theme  From readTheme().
 * @param {object} page   { type, templates, blocks }: `blocks` names the functions whose blocks the page may hold.
 * @returns {{words: Set<string>, reached: Map<string, string>, scripts: Set<string>, onBody: Set<string>}} `onBody`
 *   has the classes that the theme itself gives to the body.
 */
function pageWords(theme, page) {
    const blocks = page.blocks || [];
    const words = new Set();
    const reached = new Map();
    const scripts = new Set();
    const onBody = new Set();
    const queue = [];
    const go = (unit, from) => {
        const key = `${unit.file}:${unit.name}`;
        if (!reached.has(key)) {
            reached.set(key, from);
            queue.push(unit);
        }
    };
    for (const [file, unit] of theme.files) {
        if (file.startsWith('inc/') || ['functions.php', 'header.php', 'footer.php', ...page.templates].includes(file)) {
            go(unit, 'start');
        }
    }
    while (queue.length) {
        const unit = queue.shift();
        const from = unit.body === undefined ? 0 : unit.body + 1;
        // A function that registers blocks prints nothing itself: the text of a page does, through a block.
        if (TABLES.has(unit.name) || (ON_BLOCKS.has(unit.name) && !blocks.length)) {
            continue;
        }
        if (!blocks.includes(unit.name) && unit.body !== undefined
            && unit.tokens.some((token, index) => isName(token, 'register_block_type') && isOp(unit.tokens[index + 1], '('))) {
            continue;
        }
        const live = liveTokens(unit.tokens, from, unit.tokens.length, { type: page.type, constants: theme.constants });
        namesIn(written(live)).forEach(word => words.add(word));
        const named = mentions(live);
        named.scripts.forEach(script => scripts.add(script));
        for (const name of named.names) {
            (theme.units.get(name) || []).forEach(next => go(next, unit.name));
        }
        named.files.forEach(file => theme.files.has(file) && !WAY_OUT.has(file) && go(theme.files.get(file), unit.name));
        // The code that adds a class to the body.
        live.forEach((token, index) => {
            if (token.type === 'text' && token.text === 'body_class' && isName(live[index - 2], 'add_filter')) {
                const call = live.slice(index, afterBracket(live, index - 1, live.length));
                const added = [call, ...[...mentions(call).names].flatMap(name => (theme.units.get(name) || []).map(({ tokens, body }) =>
                    liveTokens(tokens, body + 1, tokens.length, { type: page.type, constants: theme.constants })))];
                added.forEach(tokens => namesIn(written(tokens)).forEach(word => onBody.add(word)));
            }
        });
    }
    for (const script of scripts) {
        const file = path.join(theme.root, 'assets/js', `${script}.js`);
        if (!theme.scripts.has(script)) {
            theme.scripts.set(script, fs.existsSync(file) ? scriptWords(fs.readFileSync(file, 'utf8')) : new Set());
        }
        theme.scripts.get(script).forEach(word => words.add(word));
    }
    return { words, reached, scripts, onBody };
}

/** A test for one class name or id: can the words make it? */
function canWrite(words) {
    const whole = new Set();
    const patterns = [];
    const endings = [];
    for (const word of words) {
        if (!word.includes(ANY)) {
            whole.add(word);
        } else if (word.replace(/[\u0001_-]/g, '') !== '') {
            const parts = word.split(ANY);
            if (parts[0] === '') {
                endings.push(parts.slice(1));
            } else {
                patterns.push(parts);
            }
        }
    }
    const fits = (parts, name) => {
        let at = 0;
        return parts.every((part, index) => {
            if (index === 0) {
                at = part.length;
                return name.startsWith(part);
            }
            if (index === parts.length - 1) {
                return name.length - part.length >= at && name.endsWith(part);
            }
            const found = name.indexOf(part, at);
            at = found + part.length;
            return found >= 0;
        });
    };
    const known = new Map();
    const test = name => {
        if (known.has(name)) {
            return known.get(name);
        }
        let why = whole.has(name) ? name : '';
        if (!why) {
            const parts = patterns.find(pattern => fits(pattern, name));
            why = parts ? parts.join('*') : '';
        }
        if (!why) {
            // "*-title" needs something that can stand in front of it.
            known.set(name, '');
            for (const parts of endings) {
                const at = parts[0] === '' ? -1 : name.lastIndexOf(parts[0]);
                if (at > 0 && fits(['', ...parts], name)) {
                    const front = test(name.slice(0, at));
                    if (front) {
                        why = `${front} + *${parts.join('*')}`;
                        break;
                    }
                }
            }
        }
        known.set(name, why);
        return why;
    };
    return test;
}

module.exports = { ANY, phpTokens, phpUnits, liveTokens, written, namesIn, scriptWords, readTheme, pageWords, canWrite };
