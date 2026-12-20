/**
 * Gedeelde MIDI-keyboardinvoer voor de vraagsoorten van de muziektheorie-plugin.
 *
 * Elke vraag meldt zich aan met window.mtMidi.register({el, alive, onNote}). Een binnenkomende noot gaat naar de
 * vraag waar de leerling het laatst op klikte (of naar de enige vraag op de pagina). De browser vraagt zelf
 * toestemming voor MIDI; dat kan alleen in Chrome, Edge en Opera (niet in Safari).
 */
(function(w) {
    'use strict';
    if (w.mtMidi) { return; }

    var targets = [], active = null, started = false, access = null;
    var nl = /^nl/i.test(document.documentElement.lang || '');

    function txt(dutch, english) { return nl ? dutch : english; }

    function alive(t) {
        try { return t.alive ? !!t.alive() : document.body.contains(t.el); } catch (e) { return false; }
    }

    function live() {
        targets = targets.filter(alive);
        return targets;
    }

    function current() {
        live();
        if (active && targets.indexOf(active) >= 0) { return active; }
        return targets.length === 1 ? targets[0] : null;
    }

    function onMessage(ev) {
        var d = ev.data;
        if (!d || d.length < 3) { return; }
        if ((d[0] & 0xf0) === 0x90 && d[2] > 0) {      // note on
            var t = current();
            if (t && t.onNote) {
                try { t.onNote(d[1], d[2]); } catch (e) { /* een fout in één vraag mag de rest niet storen */ }
            }
        }
    }

    function deviceNames() {
        var names = [];
        if (access) {
            access.inputs.forEach(function(i) { if (i.state === 'connected') { names.push(i.name); } });
        }
        return names;
    }

    function badges() {
        var names = deviceNames(), cur = current(), name = names.join(', ');
        live().forEach(function(t) {
            var on = names.length && t === cur;
            if (!t.badge) {
                t.badge = document.createElement('div');
                t.badge.style.cssText = 'font-size:85%;color:#555;margin:2px 0';
                if (t.el.parentNode) { t.el.parentNode.insertBefore(t.badge, t.el); }
            }
            t.badge.style.color = on ? '#0f6cbf' : '#555';
            t.badge.style.fontWeight = on ? 'bold' : 'normal';
            t.badge.textContent = !names.length ? '' : (on ?
                '🎹 ' + txt('MIDI-keyboard actief: ', 'MIDI keyboard active: ') + name :
                '🎹 ' + txt('MIDI-keyboard gedetecteerd: ' + name + ', klik op het notenbeeld om te activeren',
                    'MIDI keyboard detected: ' + name + ', click the notation to activate'));
        });
    }

    function bind() {
        if (!access) { return; }
        access.inputs.forEach(function(i) { i.onmidimessage = onMessage; });
        badges();
    }

    function start() {
        if (started) { return; }
        started = true;
        if (!navigator.requestMIDIAccess) { return; }
        navigator.requestMIDIAccess({sysex: false}).then(function(a) {
            access = a;
            access.onstatechange = bind;
            bind();
        }, function() { /* geen toestemming of geen apparaat */ });
    }

    var SHARP = [['C', 'n'], ['C', '#'], ['D', 'n'], ['D', '#'], ['E', 'n'], ['F', 'n'], ['F', '#'], ['G', 'n'], ['G', '#'], ['A', 'n'], ['A', '#'], ['B', 'n']];
    var FLAT = [['C', 'n'], ['D', 'b'], ['D', 'n'], ['E', 'b'], ['E', 'n'], ['F', 'n'], ['G', 'b'], ['G', 'n'], ['A', 'b'], ['A', 'n'], ['B', 'b'], ['B', 'n']];

    w.mtMidi = {
        register: function(t) {
            var i;
            for (i = 0; i < targets.length; i++) {
                if (targets[i].el === t.el) {      // opnieuw opgebouwde vraag: bijwerken in plaats van dubbel aanmelden
                    targets[i].onNote = t.onNote;
                    targets[i].alive = t.alive;
                    return;
                }
            }
            targets.push(t);
            setTimeout(badges, 0);
            var act = function() { active = t; start(); badges(); };
            t.el.addEventListener('pointerdown', act);
            t.el.addEventListener('focusin', act);
            if (navigator.permissions && navigator.permissions.query) {
                navigator.permissions.query({name: 'midi'}).then(function(p) {
                    if (p.state === 'granted') { start(); }
                }, function() { /* niet ondersteund */ });
            }
        },
        /** MIDI-nummer => {letter, acc: 'n'|'#'|'b', register} (middel-C = 60 = C4). */
        spell: function(midi, preferFlats) {
            var pc = ((midi % 12) + 12) % 12, p = (preferFlats ? FLAT : SHARP)[pc];
            return {letter: p[0], acc: p[1], register: Math.floor(midi / 12) - 1, black: p[1] !== 'n'};
        }
    };

    var queue = w.mtMidiQueue || [];
    w.mtMidiQueue = [];
    queue.forEach(function(fn) { try { fn(); } catch (e) { /* negeren */ } });
}(window));
