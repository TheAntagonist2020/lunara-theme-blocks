// "Load this page into blocks" (assets/js/lunara-page-blocks.js), run against a
// small copy of the block editor's store.
const assert = require('assert'), fs = require('fs'), path = require('path'), vm = require('vm');
const source = fs.readFileSync(path.join(__dirname, '../assets/js/lunara-page-blocks.js'), 'utf8');

const spec = (group) => ({ title: 't', description: 'd', icon: 'i', group, fields: {} });
const BLOCKS = {
  'lunara/home-masthead': spec('home'), 'lunara/about-hero': spec('about'), 'lunara/about-method': spec('about'), 'lunara/page-title': spec('page'), 'lunara/review-wall': spec('any'), 'lunara/connect-films': spec('any'),
  'lunara/name-the-film': { ...spec('any'), home: true },
  'lunara/oscar-ballot': { ...spec('any'), home: true },
  'lunara/draw-your-line': { ...spec('any'), home: true, panel: 'Films', fields: { whose: ['Which films', 'select', { '': 'The newest', marvel: 'Marvel' }], films: ['Names', 'textarea', 'One on each line'], title: ['Title', 'text'], film1: ['Picture', 'film', 'The still of the site'] } },
};

function editor(canvas, saved) {
  let next = 0;
  const createBlock = (name, attributes = {}, innerBlocks = []) => ({ clientId: `b${++next}`, name, attributes, innerBlocks });
  const cloneBlock = (b) => createBlock(b.name, { ...b.attributes }, b.innerBlocks.map(cloneBlock));
  const state = { blocks: saved.map(([name, attributes, inner]) => createBlock(name, attributes, inner)), meta: {}, notices: [], registered: {} };
  const start = state.blocks.map((b) => b.clientId);
  const stores = {
    'core/block-editor': { getBlocks: () => state.blocks, getBlockOrder: () => state.blocks.map((b) => b.clientId) },
    'core/editor': { getCurrentPostId: () => 1, getEditedPostAttribute: () => state.meta },
  };
  const actions = {
    'core/block-editor': { replaceBlocks: (ids, blocks) => { state.blocks = blocks; }, insertBlocks: (blocks) => { state.blocks = blocks; } },
    'core/editor': { editPost: ({ meta }) => { state.meta = { ...state.meta, ...meta }; } },
    'core/notices': { createInfoNotice: (text, o) => state.notices.push(o), createSuccessNotice: () => {} },
  };
  const wp = {
    element: { createElement: (type, props, ...children) => ({ type, props, children }) }, i18n: { __: (s) => s }, components: { SelectControl: 'select', TextareaControl: 'textarea', TextControl: 'text', PanelBody: 'panel' }, plugins: null, blockEditor: {},
    hooks: { addFilter: (hook, ns, fn) => { state.filter = fn; } },
    data: { select: (s) => stores[s], dispatch: (s) => actions[s], subscribe: (fn) => { queueMicrotask(fn); return () => {}; }, useSelect: () => false },
    apiFetch: { use: (fn) => { state.middleware = fn; } }, blocks: { createBlock, cloneBlock }, domReady: (fn) => fn(),
  };
  const kit = { attributes: {}, inspector: () => null, shell: () => null, register: (name, settings) => { state.registered[name] = settings; } };
  const window = { wp, LunaraPageBlocks: { blocks: BLOCKS, canvas: { meta: '_c', viewUrl: 'https://example.test/', before: [], after: [], words: null, ...canvas } }, LunaraBlockKit: kit, LunaraFilmPicker: { Field: 'film' }, setInterval: () => {} };
  vm.runInNewContext(source, { window, document: {}, fetch: () => Promise.reject(new Error('offline')), DOMParser: null, MutationObserver: null, URL, Object, Promise });
  return new Promise((resolve) => setTimeout(() => resolve({ state, start }), 5));
}
const names = (blocks) => blocks.map((b) => b.name);
const ids = (blocks) => blocks.flatMap((b) => [b.clientId, ...ids(b.innerBlocks)]);

(async () => {
  const home = { kind: 'home', before: ['lunara/home-masthead'], order: ['lunara/a', 'lunara/b'], replaced: ['lunara/cinematic-hero'], sections: ['lunara/b'] };

  let { state } = await editor(home, [['lunara/b'], ['lunara/cinematic-hero'], ['core/quote', { value: 'kept' }], ['lunara/a', { surface: 'ivory' }]]);
  assert.equal(state.notices.length, 1, 'A fixed-layout page offers the button.');
  assert.deepEqual(state.meta, {}, 'Opening the page changes nothing.');
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/home-masthead', 'core/quote', 'lunara/a', 'lunara/b'], 'Home loads in its visible order, without the hero the masthead replaced.');
  assert.equal(state.blocks[2].attributes.surface, 'ivory', 'A section keeps its settings.');
  assert.deepEqual(state.meta, { _c: true }, 'The canvas turns on with the same save.');

  ({ state } = await editor(home, []));
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/home-masthead', 'lunara/b'], 'A Home page without blocks loads the sections that are switched on.');

  ({ state } = await editor({ ...home, brings: { 'lunara/a': ['lunara/name-the-film', 'lunara/oscar-ballot'], 'lunara/b': [] } }, [['lunara/b'], ['lunara/a']]));
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/home-masthead', 'lunara/a', 'lunara/name-the-film', 'lunara/oscar-ballot', 'lunara/b'], 'A section that prints two others under it becomes three blocks.');

  ({ state } = await editor({ ...home, after: ['lunara/oscar-ballot'] }, [['lunara/b'], ['lunara/a']]));
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/home-masthead', 'lunara/a', 'lunara/b', 'lunara/oscar-ballot'], 'What ends the page stands at its end.');

  ({ state } = await editor({ ...home, brings: { 'lunara/a': ['lunara/name-the-film', 'lunara/ballot'] } }, [['lunara/a']]));
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/home-masthead', 'lunara/a', 'lunara/name-the-film', 'lunara/ballot'], 'And it can print more than one.');

  // A page that opened as blocks stores that with its first save, and with nothing else.
  ({ state } = await editor({ ...home, opens: true }, [['lunara/b']]));
  state.meta = { _c: true };
  const send = (options) => state.middleware(options, (o) => o);
  assert.deepEqual({ ...send({ method: 'PUT', path: '/wp/v2/pages/1?_locale=user', data: { content: 'x' } }).data.meta }, { _c: true }, 'The first save makes the blocks the page.');
  for (const [data, target] of [[{ title: 'x' }, '/wp/v2/pages/1'], [{ content: 'x' }, '/wp/v2/pages/1/autosaves'], [{ content: 'x' }, '/wp/v2/pages/12']]) {
    assert.equal(send({ method: 'POST', path: target, data }).data.meta, undefined, `${target} is left alone.`);
  }
  assert.equal(send({ method: 'POST', path: '/wp/v2/pages/1', data: { content: 'x', meta: { _c: false } } }).data.meta._c, false, 'Turning the blocks off wins.');
  assert.equal((await editor(home, [])).state.middleware, undefined, 'A page with a stored answer needs no help.');

  const about = { kind: 'about', before: ['lunara/about-hero'], after: ['lunara/about-method'], words: { section: 'words', kickerClass: 'k', kicker: 'In Their Words', body: 'body' } };
  let start;
  ({ state, start } = await editor(about, [['core/paragraph', { content: 'Mine' }], ['core/paragraph', { content: '' }], ['lunara/review-wall']]));
  state.notices[0].actions[0].onClick();
  assert.deepEqual(names(state.blocks), ['lunara/about-hero', 'core/group', 'lunara/about-method']);
  const [kicker, body] = state.blocks[1].innerBlocks;
  assert.equal(kicker.attributes.content, 'In Their Words');
  assert.deepEqual(names(body.innerBlocks), ['core/paragraph', 'lunara/review-wall'], 'The page’s words move into their seat with the blocks between them; an empty paragraph does not.');
  assert.equal(body.innerBlocks[0].attributes.content, 'Mine');
  assert(!ids(state.blocks).some((id) => start.includes(id)), 'No replaced block sits inside its own replacement; that freezes the editor.');

  const offered = ({ registered }) => Object.entries(registered).filter(([, s]) => s.supports.inserter).map(([n]) => n);
  assert.deepEqual(offered(state), ['lunara/about-hero', 'lunara/about-method', 'lunara/page-title', 'lunara/review-wall', 'lunara/connect-films', 'lunara/name-the-film', 'lunara/oscar-ballot', 'lunara/draw-your-line'], 'The inserter offers a page its own sections.');
  assert.deepEqual(offered((await editor({}, [])).state), ['lunara/review-wall', 'lunara/connect-films', 'lunara/name-the-film', 'lunara/oscar-ballot', 'lunara/draw-your-line'], 'An article or a template gets the blocks for any page.');
  assert.deepEqual(offered((await editor(home, [])).state), ['lunara/home-masthead', 'lunara/name-the-film', 'lunara/oscar-ballot', 'lunara/draw-your-line'], 'Home has its own Review Wall, and takes a film to name, a ballot and a line to draw.');

  const chosen = {};
  const sidebar = state.registered['lunara/draw-your-line'].edit({ attributes: { whose: 'marvel' }, setAttributes: (change) => Object.assign(chosen, change) }).flatMap((node) => node ? node.children : []).find((node) => node && node.type === 'panel');
  const [whose, films, title, still] = sidebar.children[0];
  assert.equal(sidebar.props.title, 'Films', 'The panel says what it holds.');
  assert.deepEqual([whose.type, whose.props.value, JSON.stringify(whose.props.options)], ['select', 'marvel', '[{"value":"","label":"The newest"},{"value":"marvel","label":"Marvel"}]'], 'The editor chooses the films from a list.');
  whose.props.onChange('');
  assert.deepEqual(chosen, { whose: '' }, 'A choice changes the block.');
  assert.deepEqual([films.props.help, films.props.placeholder, title.props.help, title.props.placeholder], ['One on each line', '', undefined, 'Uses the page’s own words'], 'A field says how to fill it, or what an empty one means.');

  still.props.onChange('a still');
  assert.deepEqual([still.type, still.props.label, still.props.help, still.props.value, chosen.film1], ['film', 'Picture', 'The still of the site', '', 'a still'], 'A picture field opens the window for a film still.');

  const lifted = state.filter({ edit: () => null }, 'academy-awards/leaders');
  assert.equal(lifted.apiVersion, 3, 'A plugin block joins the iframe canvas.');
  const other = { edit: () => null };
  assert.equal(state.filter(other, 'gutenkit/heading'), other, 'Another vendor’s block is untouched.');
  console.log('Page canvas editor runtime passed.');
})().catch((error) => { console.error(error); process.exit(1); });
