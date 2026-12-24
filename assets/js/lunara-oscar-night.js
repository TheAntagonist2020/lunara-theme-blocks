/*
 * The night of the Oscars, for the editor (see inc/ballot-night.php).
 *
 * A race opens on its names. One tap sets the winner and closes the race;
 * another name replaces it, and a tie has a button of its own. Each answer goes
 * out after the one before it, so two quick taps never cross. Until the show
 * begins nothing leaves this page.
 */
(function () {
    'use strict';

    const root = document.querySelector('.lunara-oscar-night');
    if (!root) return;

    const PATH = '/lunara/v1/ballot';
    const races = Array.from(root.querySelectorAll('[data-race]'));
    const state = root.querySelector('.lunara-oscar-night-state');
    const score = root.querySelector('.lunara-oscar-night-score');
    const word = root.querySelector('.lunara-oscar-night-word');
    const opens = Number(root.dataset.opens) * 1000;
    let live = false, waiting = 0, queue = Promise.resolve(), quiet = 0;

    const names = function (race) { return Array.from(race.querySelectorAll('[data-key]')); };
    const won = function (race) { return names(race).filter(function (name) { return name.getAttribute('aria-pressed') === 'true'; }); };
    const keyOf = function (name) { return name.dataset.key; };

    /** One line at the lower edge of the screen, where the thumb is. A fault stays until the next tap. */
    function say(words, fault) {
        word.textContent = words;
        word.classList.toggle('is-fault', Boolean(fault));
        window.clearTimeout(quiet);
        if (!fault) quiet = window.setTimeout(function () { word.textContent = ''; }, 6000);
    }

    /** Show the winners of a race, and what they make of the call. */
    function draw(race, keys) {
        names(race).forEach(function (name) { name.setAttribute('aria-pressed', String(keys.includes(keyOf(name)))); });
        const winners = won(race), right = winners.some(function (name) { return name.classList.contains('is-call'); });
        race.classList.remove('is-tie');
        race.classList.toggle('is-won', winners.length > 0);
        race.classList.toggle('is-right', right);
        race.querySelector('summary b').textContent = winners.map(function (name) { return name.querySelector('b').textContent; }).join(' and ');
        race.querySelector('[data-do="tie"]').hidden = winners.length !== 1;
        race.querySelector('[data-do="clear"]').hidden = !winners.length;

        const decided = races.filter(function (one) { return won(one).length; }).length;
        const hits = races.filter(function (one) { return one.classList.contains('is-right'); }).length;
        score.textContent = decided ? hits + ' of ' + decided + (decided === races.length ? ' calls right' : ' calls right, ' + (races.length - decided) + ' to go') : '';
    }

    /** Take a winner: on this page at once, and for the readers when the show is on. */
    function decide(race, keys) {
        const before = won(race).map(keyOf);
        draw(race, keys);
        race.open = false;
        race.querySelector('summary').focus({ preventScroll: true });
        if (!live) {
            say('Practice: nothing is saved.');
            return;
        }
        waiting += 1;
        race.classList.add('is-saving');
        say('Saving…');
        queue = queue.then(function () {
            return window.wp.apiFetch({ path: PATH, method: 'POST', data: { race: race.dataset.race, keys: keys } });
        }).then(function () {
            say('Saved. All ballots show it in about 20 seconds.');
        }, function (error) {
            draw(race, before);
            race.open = true;
            say(race.querySelector('summary span').textContent + ' is not saved. Tap the winner again. (' + (error && error.message || 'No answer') + ')', true);
        }).then(function () {
            waiting -= 1;
            race.classList.remove('is-saving');
        });
    }

    /** What the site has now: this page can be open for hours, and on 2 devices. */
    async function read() {
        try {
            const winners = (await window.wp.apiFetch({ path: PATH })).winners;
            if (!waiting) races.forEach(function (race) { draw(race, winners[race.dataset.race] || []); });
        } catch (error) { /* The taps still work, and each one says if it is saved. */ }
    }

    /** Practice ends when the show begins. */
    function watch() {
        if (live || Date.now() < opens) return;
        live = true;
        root.classList.add('is-live');
        races.forEach(function (race) { draw(race, []); });
        state.textContent = 'The show is on. Tap a race, and then its winner.';
        read();
    }

    root.addEventListener('click', function (event) {
        const button = event.target.closest('button'), race = button && button.closest('[data-race]');
        if (!race) return;
        const keys = won(race).map(keyOf);
        if (button.dataset.do === 'clear') decide(race, []);
        else if (button.dataset.do === 'tie') {
            race.classList.add('is-tie');
            button.hidden = true;
            say('Tap the second winner.');
        } else if (race.classList.contains('is-tie')) decide(race, Array.from(new Set(keys.concat(keyOf(button)))));
        else if (keys.length === 1 && keys[0] === keyOf(button)) race.open = false;
        else decide(race, [keyOf(button)]);
    });
    root.addEventListener('toggle', function (event) {
        if (!event.target.open) event.target.classList.remove('is-tie');
    }, true);
    document.addEventListener('visibilitychange', function () {
        watch();
        if (live && !document.hidden && !waiting) read();
    });

    races.forEach(function (race) { draw(race, won(race).map(keyOf)); });
    state.textContent = 'The show begins on ' + new Intl.DateTimeFormat('en-US', { month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit', timeZoneName: 'short' }).format(opens) + '. Until then, tap for practice: nothing is saved.';
    watch();
    window.setInterval(watch, 2000);
}());
