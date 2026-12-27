'use strict';
/* The window "Film scene" of the block editor (assets/js/lunara-scenes-editor.js), from the words that an editor marks
 * to the text that inc/page-scenes-films.php reads. React and WordPress are small copies here: an element is its name,
 * its props and its children, and a rich text is its letters with the formats of each one. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { execFileSync } = require('node:child_process');

const root = path.resolve(__dirname, '..');
const source = fs.readFileSync(path.join(root, 'assets/js/lunara-scenes-editor.js'), 'utf8');
const MARK = 'lunara/scene';
const plain = value => JSON.parse(JSON.stringify(value)); // The script has an Array and an Object of its own.

/** An editor with the script. `show` draws a component, and draws it again after each change. */
function editor(answers = {}, onPage = true) {
    const states = new Map(), effects = new Map(), waits = [], asked = [], formats = {};
    let place = '', turn = 0, todo = [], drawn = [], draw = () => {};
    const hook = () => `${place}#${turn++}`;
    const element = {
        createElement: (type, props, ...children) => ({ type, props: props || {}, children }),
        useState: first => { const key = hook(); if (!states.has(key)) states.set(key, first); return [states.get(key), value => { states.set(key, value); draw(); }]; },
        useEffect: (run, on) => {
            const key = hook(), before = effects.get(key);
            if (before && on.every((one, i) => one === before.on[i])) return;
            effects.set(key, { on });
            todo.push(() => { if (before && before.stop) before.stop(); effects.get(key).stop = run(); });
        },
    };
    const walk = (node, at) => {
        if (Array.isArray(node)) return node.flatMap((one, i) => walk(one, `${at}.${one && one.props && one.props.key || i}`));
        if (node === null || node === undefined || node === false) return [];
        if (typeof node !== 'object') return [String(node)];
        if (typeof node.type !== 'function') return [{ type: node.type, props: node.props, children: walk(node.children, at) }];
        const here = [place, turn];
        [place, turn] = [`${at}/${node.type.name}`, 0];
        const inside = node.type(node.props);
        [place, turn] = here;
        return walk(inside, `${at}/${node.type.name}`);
    };
    const own = { id: 12, url: 'https://example.test/own.jpg', width: 2000, height: 1000 };
    const wp = {
        element,
        i18n: { __: text => text },
        components: Object.assign(Object.fromEntries(['Button', 'FocalPointPicker', 'Modal', 'Notice', 'Popover', 'Spinner', 'TextControl', 'ToolbarButton'].map(name => [name, name])), { BaseControl: { VisualLabel: 'label' } }),
        blockEditor: { BlockControls: 'BlockControls', MediaUploadCheck: 'MediaUploadCheck', MediaUpload: function MediaUpload(props) { return props.render({ open: () => props.onSelect(own) }); }, useBlockEditContext: () => ({ name: wp.block }) },
        url: { addQueryArgs: (address, args) => `${address}?${new URLSearchParams(args)}` },
        apiFetch: ({ path: address }) => { asked.push(address); return address in answers ? Promise.resolve(answers[address]) : Promise.reject(new Error('The film database does not answer now.')); },
        richText: {
            registerFormatType: (name, settings) => { formats[name] = settings; },
            useAnchor: () => null,
            applyFormat: (value, format, start, end) => ({ ...value, formats: value.formats.map((list, i) => i < start || i >= end ? list : [...(list || []).filter(one => one.type !== format.type), format]) }),
            removeFormat: (value, type, start, end) => ({ ...value, formats: value.formats.map((list, i) => i < start || i >= end ? list : (list || []).filter(one => one.type !== type)) }),
        },
        block: 'core/paragraph',
    };
    const window = { wp, LunaraScenesOnPage: onPage || undefined, setTimeout: run => waits.push(run), clearTimeout: id => { waits[id - 1] = null; } };
    vm.runInNewContext(source, { window, Object, String, Number, Math });

    const all = (nodes = drawn) => nodes.flatMap(node => typeof node === 'string' ? [node] : [node, ...all(node.children)]);
    const words = node => all([node]).filter(one => typeof one === 'string').join(' ');
    const find = (type, text = '') => all().filter(node => node.type === type && [words(node), node.props.label, node.props['aria-label']].some(one => String(one || '').includes(text)));
    return {
        wp, asked, formats, window, find,
        show(component, props) {
            draw = () => { // One drawing at a time. A change during it starts the next one.
                drawn = walk({ type: component, props: props(), children: [] }, '');
                const now = todo;
                todo = [];
                now.forEach(run => run());
            };
            draw();
        },
        press(text) { const [button] = [...find('Button', text), ...find('ToolbarButton', text)]; assert.ok(button, `There is a button "${text}".`); button.props.onClick(); },
        /** The time that a search waits, and its answer. */
        async rest() { waits.splice(0).forEach(run => { if (run) run(); }); await new Promise(done => setImmediate(done)); },
        says: () => all().filter(one => typeof one === 'string').join(' '),
        type(text) { find('TextControl', 'Name of the film')[0].props.onChange(text); },
    };
}

/** The toolbar button on a text. A capital letter is a letter with the first mark, a digit one with the second. */
function onText(app, letters, start, end = start) {
    const film = number => `tt100000${number} /still-${number}.jpg 1920x1080 50,40 1974 Film ${number}`;
    const now = { value: { text: letters, start, end, formats: [...letters].map(one => /[A-Z]/.test(one) ? [{ type: MARK, attributes: { scene: film(1) } }] : /\d/.test(one) ? [{ type: MARK, attributes: { scene: film(2) } }] : undefined) } };
    app.show(app.formats[MARK].edit, () => {
        const mark = ((now.value.formats[start] || now.value.formats[start - 1] || []).filter(one => one.type === MARK))[0];
        return { value: now.value, isActive: !!mark, activeAttributes: mark ? mark.attributes : {}, contentRef: { current: null }, onChange: value => { now.value = value; } };
    });
    /** The letters that a text of a mark has. */
    now.marked = text => [...letters].map((one, i) => (now.value.formats[i] || []).some(format => format.attributes.scene === text) ? one : '-').join('');
    return now;
}

const answers = {
    '/lunara/v1/scene-films?search=salt': [{ id: 'movie/2', poster: '/p.jpg', film: 'Salt “Road” & Sea', year: 1974 }, { id: 'tv/4', poster: '', film: 'Salt', year: 0 }],
    '/lunara/v1/scene-films?search=nothing': [],
    '/lunara/v1/scene-films/movie/2': { tt: 'tt1000002', film: 'Salt “Road” & Sea', year: 1974, stills: [['/a-1.jpg', 3840, 2160], ['/b_2.jpg', 1920, 1080]] },
    '/lunara/v1/scene-films/tv/4': { tt: '-', film: 'Salt', year: 0, stills: [] },
};
const written = []; // Each text that the window made. The PHP side has to read them all.

(async () => {
    // A film for a whole paragraph: the caret stands in it, and nothing is marked.
    let app = editor(answers), text = onText(app, 'some words', 4);
    assert.equal(app.find('Modal').length + app.find('Popover').length, 0, 'Nothing is open.');
    app.press('Film scene');
    app.type('s');
    await app.rest();
    assert.deepEqual(app.asked, [], 'One letter is no search.');
    app.type('sal');
    app.type('salt');
    await app.rest();
    assert.deepEqual(app.asked, ['/lunara/v1/scene-films?search=salt'], 'Somebody who types asks one time, at the end.');
    app.press('Salt “Road” & Sea 1974');
    await app.rest();
    assert.equal(app.find('img').length, 2, 'The stills of the film show.');
    app.press('Salt “Road” & Sea 1974, 2');
    app.find('FocalPointPicker')[0].props.onChange({ x: 0.704, y: 0.3 });
    app.press('Another still');
    app.press('Salt “Road” & Sea 1974, 1');
    app.find('FocalPointPicker')[0].props.onChange({ x: 0.704, y: 0.3 });
    app.press('Use this still');
    written.push('tt1000002 /a-1.jpg 3840x2160 70,30 1974 Salt “Road” & Sea');
    assert.equal(text.marked(written[0]), 'some words', 'The film goes on the whole paragraph.');
    assert.equal(app.find('Modal').length, 0, 'And the window closes.');

    // A film for the marked words only. The window looks for them at once.
    app = editor(answers);
    text = onText(app, 'the salt road', 4, 8);
    app.press('Film scene');
    await app.rest();
    assert.deepEqual(app.asked, ['/lunara/v1/scene-films?search=salt'], 'The marked words are the first search.');
    app.press('The 3 films of the newest Debrief');
    assert.equal(text.marked('debrief'), '----salt-----', 'The mark stands on these words only.');

    // The still of a mark: it shows beside its words, another one takes its place, and it goes.
    const [one, two] = [1, 2].map(number => `tt100000${number} /still-${number}.jpg 1920x1080 50,40 1974 Film ${number}`);
    app = editor(answers);
    text = onText(app, 'xABCD12x', 2);
    assert.match(app.says(), /Film 1 1974/, 'The still that stands there shows with its film.');
    app.press('Change');
    assert.equal(app.find('FocalPointPicker')[0].props.url, 'https://image.tmdb.org/t/p/w780/still-1.jpg', 'The window opens with that still.');
    app.find('FocalPointPicker')[0].props.onChange({ x: 1.2, y: 0 });
    app.press('Use this still');
    written.push('tt1000001 /still-1.jpg 1920x1080 100,0 1974 Film 1');
    assert.deepEqual([text.marked(written[1]), text.marked(two)], ['-ABCD---', '-----12-'], 'The new point goes on the whole mark, and not on the one beside it.');
    app = editor(answers);
    text = onText(app, 'xABCD12x', 7);
    app.press('Take it away');
    assert.deepEqual([text.marked(one), text.marked(two)], ['-ABCD---', '--------'], 'Only the mark at the caret goes.');

    // A picture of the media library, with and without the name of a film.
    app = editor(answers);
    text = onText(app, 'words', 0);
    app.press('Film scene');
    app.press('A picture from the media library');
    assert.equal(app.find('FocalPointPicker')[0].props.url, 'https://example.test/own.jpg');
    app.press('Use this still');
    written.push('- #12 2000x1000 50,40 -');
    assert.equal(text.marked(written[2]), 'words', 'An own picture needs no film.');
    app = editor(answers);
    text = onText(app, 'words', 0);
    app.press('Film scene');
    app.press('A picture from the media library');
    app.type('  My  Film ');
    app.find('TextControl', 'Year')[0].props.onChange('1999');
    app.press('Use this still');
    written.push('- #12 2000x1000 50,40 1999 My Film');
    assert.equal(text.marked(written[3]), 'words', 'Or it says which film it is.');

    // What the window says when there is nothing to choose.
    app = editor(answers);
    onText(app, 'words', 0);
    app.press('Film scene');
    app.type('nothing');
    await app.rest();
    assert.match(app.says(), /No film with this name has a still/);
    app.type('silent');
    await app.rest();
    assert.match(app.find('Notice').map(node => node.children.join(' ')).join(' '), /does not answer/, 'The answer of the server says what is wrong.');
    app.type('salt');
    await app.rest();
    assert.equal(app.find('Notice').length, 0, 'The next search starts anew.');
    app.press('Salt');
    app = editor(answers);
    onText(app, 'words', 0);
    app.press('Film scene');
    app.type('salt');
    await app.rest();
    app.find('Button').find(node => node.children.length === 1 && node.children[0].type === 'span').props.onClick();
    await app.rest();
    assert.match(app.says(), /no still that is large enough/, 'A film without a large still says so, and the way back stays.');
    app.press('Another film');
    assert.equal(app.find('TextControl')[0].props.value, 'salt', 'The search is as it was.');

    // The button is there for words only, and only on a page that can show scenes.
    app = editor(answers);
    app.wp.block = 'core/button';
    onText(app, 'words', 0);
    assert.equal(app.find('ToolbarButton').length, 0, 'A button block has no film.');
    assert.deepEqual(editor(answers, false).formats, {}, 'A review keeps its own pictures.');
    assert.deepEqual(plain([app.formats[MARK].tagName, app.formats[MARK].className, app.formats[MARK].attributes]), ['span', 'lunara-scene', { scene: 'data-scene' }], 'The mark is the one that the page looks for.');

    // The same window in the sidebar of a block.
    app = editor(answers);
    const { Field, read, write } = app.window.LunaraFilmPicker;
    let value = '';
    app.show(Field, () => ({ label: 'Opening: picture', help: 'The still that Lunara Film chose', value, onChange: next => { value = next; } }));
    assert.equal(app.find('img').length, 0, 'An empty field shows no picture.');
    app.press('Opening: picture: choose a still');
    app.type('salt');
    await app.rest();
    app.press('Salt “Road” & Sea 1974');
    await app.rest();
    app.press('Salt “Road” & Sea 1974, 2');
    app.press('Use this still');
    written.push('tt1000002 /b_2.jpg 1920x1080 50,40 1974 Salt “Road” & Sea');
    assert.equal(value, written[4], 'The field has the text of the still.');
    assert.equal(app.find('img').length, 1, 'And shows it.');
    app.press('Take it away');
    assert.equal(value, '', 'An empty field means the still of the page again.');

    // Both sides know the same text.
    assert.deepEqual(written.map(one => write(read(one))), written, 'A text that the window opens and saves stays as it is.');
    assert.deepEqual(['', 'debrief', 'tt1 /a.jpg 1x1 1,1 2000 X', 'tt1000001 a.jpg 1x1 1,1 2000 X'].map(one => read(one)), [null, null, null, null], 'Another text has no still.');
    const php = JSON.parse(execFileSync('php', ['tests/page-scenes-runtime.php', '--read'], { cwd: root, encoding: 'utf8', input: JSON.stringify(written) }));
    assert.deepEqual(php, [['a-1.jpg', 0.7, 0.3, 1974, 'Salt “Road” & Sea'], ['still-1.jpg', 1, 0, 1974, 'Film 1'], ['own.jpg', 0.5, 0.4, 0, ''], ['own.jpg', 0.5, 0.4, 1999, 'My Film'], ['b_2.jpg', 0.5, 0.4, 1974, 'Salt “Road” & Sea']], 'The page reads each text that the window writes.');
    console.log('The window for a film scene passed.');
})().catch(error => { console.error(error); process.exit(1); });
