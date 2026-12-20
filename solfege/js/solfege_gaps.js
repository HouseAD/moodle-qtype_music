/**
 * Lege plekken voor de leerling kiezen (bewerkformulier van de vaste solfegevragen).
 *
 * De docent ziet de ingevoerde maten in een notenbalk en klikt op de noten of rusten die de leerling zelf moet invullen
 * (of op een knop voor een hele maat). De keuze wordt bewaard als tijdsintervallen in 1/32, bv. "32-64,96-104", in het
 * verborgen veld musictheory_gaps. De intervallen volgen de tijd, niet het nummer van de noot.
 *
 * window.qtypeSolfegeGaps = {init, parseBody, toGaps}
 */
(function(w) {
    'use strict';

    var BLUE = '#0f6cbf';

    function barUnits(ts) {
        var p = String(ts).split('/');
        return Math.round(parseInt(p[0], 10) * 32 / parseInt(p[1], 10)) || 32;
    }

    /** Alle noten en rusten van een body met begin, eind en plaats in de tekst. Een antimetrische figuur is één geheel (met n noten). */
    function parseBody(body) {
        var re = /\[[A-Za-z]:[^\]]*\]|\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,']*|[zx])(\d*)(-?)/g, m, out = [], pos = 0, dur, g = null, p, TQ = {2: 3, 3: 2, 4: 3, 5: 2, 6: 2, 7: 2, 8: 3, 9: 2};
        function close() {
            var nom = g.nom, real = Math.max(1, Math.round(nom * g.q / g.p));
            out.push({start: pos, end: pos + real, from: g.from, to: g.to, n: g.n});
            pos += real;
            g = null;
        }
        while ((m = re.exec(body || '')) !== null) {
            if (m[0].charAt(0) === '[') { continue; }   // [M:..] of [K:..]: geen noot
            if (m[0].charAt(0) === '(') {
                if (g && g.n) { close(); }
                p = Math.max(1, parseInt(m[1], 10));
                g = {p: p, q: m[2] ? Math.max(1, parseInt(m[2], 10)) : (TQ[p] || 2), left: m[3] ? Math.max(1, parseInt(m[3], 10)) : p, nom: 0, n: 0, from: m.index, to: m.index};
                continue;
            }
            dur = m[5] === '' ? 1 : parseInt(m[5], 10);
            if (g) {
                g.nom += dur;
                g.n++;
                g.to = m.index + m[0].length;
                if (--g.left <= 0) { close(); }
            } else {
                out.push({start: pos, end: pos + dur, from: m.index, to: m.index + m[0].length, n: 1});
                pos += dur;
            }
        }
        if (g && g.n) { close(); }
        return out;
    }

    function readGaps(str) {
        var re = /(\d+)-(\d+)/g, m, out = [];
        while ((m = re.exec(str || '')) !== null) { out.push([parseInt(m[1], 10), parseInt(m[2], 10)]); }
        return out;
    }

    /** Geselecteerde events (true/false per event) => "begin-eind,begin-eind" met aansluitende events samengevoegd. */
    function toGaps(events, selected) {
        var out = [], cur = null;
        events.forEach(function(e, i) {
            if (!selected[i]) { cur = null; return; }
            if (cur && cur[1] === e.start) { cur[1] = e.end; } else { cur = [e.start, e.end]; out.push(cur); }
        });
        return out.map(function(g) { return g[0] + '-' + g[1]; }).join(',');
    }

    function fmt(text, a) { return String(text || '').replace('%a', a); }

    function init(cfg, ta) {
        var host = w.document.getElementById(cfg.gapsid);
        var field = w.document.querySelector('input[name="' + cfg.gapsfield + '"]');
        var S = cfg.gapstrings || {};
        if (!host || !field || !ta) { return; }
        function val(name, def) {
            var e = w.document.getElementById('id_musictheory_' + name);
            return e && e.value ? e.value : def;
        }
        // Maatwisselingen: de tekst uit het formulier (alleen als het vinkje aanstaat).
        function meterSpec() {
            var f = w.document.getElementsByName('musictheory_meterchanges')[0], c = w.document.getElementById('id_musictheory_showmeter');
            return (f && (!c || c.checked)) ? f.value : '';
        }
        function keySpec() {
            var f = w.document.getElementsByName('musictheory_keychanges')[0], c = w.document.getElementById('id_musictheory_showkeychanges');
            return (f && (!c || c.checked)) ? f.value : '';
        }
        function tempoSpec() {
            var f = w.document.getElementsByName('musictheory_tempochanges')[0], c = w.document.getElementById('id_musictheory_showtempochanges');
            return (f && (!c || c.checked)) ? f.value : '';
        }
        function tempoQuarter() {
            var u = w.document.getElementById('id_musictheory_tempounit');
            return (parseFloat(val('abctempo', '80')) || 80) * (({q: 8, e: 4, dq: 12, h: 16})[u ? u.value : 'q'] || 8) / 8;
        }
        function metersig() { return meterSpec() + '|' + keySpec() + '|' + val('key', 'C') + '|' + tempoSpec() + '|' + val('abctempo', '80') + '|' + val('measurecount', '1'); }
        function formRoster() {
            var pf = w.document.getElementsByName('musictheory_pickup')[0], pk = pf ? (parseInt(pf.value, 10) || 0) : 0;
            if (!w.qtypeSolfege || !w.qtypeSolfege.formRoster) { return {uniform: true, idx: function(p) { return Math.floor(p / barUnits(val('timesignature', '4/4'))); }}; }
            return w.qtypeSolfege.formRoster(meterSpec(), val('timesignature', '4/4'), val('beatgrouping', ''), val('firstbar', '1'),
                pk > 0 && pk < barUnits(val('timesignature', '4/4')), parseInt(val('measurecount', '1'), 10) || 1, keySpec(), val('key', 'C'),
                tempoSpec(), tempoQuarter(), (w.document.getElementById('id_musictheory_tempounit') || {}).value || 'q');
        }
        host.innerHTML = '<div><strong></strong></div><div class="text-muted small"></div>' +
            '<div class="gp-measures" style="display:flex;flex-wrap:wrap;gap:6px;margin:6px 0"></div>' +
            '<div style="width:760px;max-width:100%"><div class="gp-staff" style="background:#fff;border:1px solid #ccc;padding:6px 10px;box-sizing:border-box"></div></div>' +
            '<div class="gp-info small" style="margin-top:4px"></div>';
        host.querySelector('strong').textContent = S.title || '';
        host.querySelector('.small').textContent = S.hint || '';
        var measuresDiv = host.querySelector('.gp-measures'), staff = host.querySelector('.gp-staff'),
            info = host.querySelector('.gp-info'), lastSig = null, tuneRef = null, events = [], selected = [];

        function save() {
            field.value = toGaps(events, selected);
            field.dispatchEvent(new w.Event('change', {bubbles: true}));
            draw();
        }

        function load() {
            var gaps = readGaps(field.value);
            events = parseBody(ta.value);
            selected = events.map(function(e) {
                return gaps.some(function(g) { return e.start >= g[0] && e.end <= g[1]; });
            });
        }

        function paint(tune) {
            if (!tune) { return; }
            try {
                var idx = 0, flat = [];
                events.forEach(function(ev, k) { var c = ev.n || 1, j; for (j = 0; j < c; j++) { flat.push(k); } });
                (tune.lines || []).forEach(function(line) {
                    var st = (line.staff || [])[0], voice = st && (st.voices || [])[0];
                    (voice || []).forEach(function(elem) {
                        if (elem.el_type !== 'note') { return; }
                        if (selected[flat[idx]] && elem.abselem && elem.abselem.elemset) {
                            elem.abselem.elemset.forEach(function(n) {
                                if (!n) { return; }
                                var all = [n].concat(n.querySelectorAll ? Array.prototype.slice.call(n.querySelectorAll('*')) : []);
                                all.forEach(function(x) {
                                    if (!x.getAttribute) { return; }
                                    var f = x.getAttribute('fill'), sk = x.getAttribute('stroke');
                                    if (f !== 'none') { x.setAttribute('fill', BLUE); }
                                    if (sk && sk !== 'none') { x.setAttribute('stroke', BLUE); }
                                });
                            });
                        }
                        idx++;
                    });
                });
            } catch (e) {
                if (w.console) { w.console.error('solfege gaps: kleuren mislukt', e); }
            }
        }

        var drawnW = -1;
        function draw() {
            var ts = val('timesignature', '4/4'), key = val('key', 'C'), bar = barUnits(ts);
            var body = ta.value;
            var R = formRoster();
            var header = 'X:1\nM:' + ts + '\nL:1/32\n' + (R.tempoVary ? 'Q:' + w.qtypeSolfege.qMark(R.tempoAt(0), R.mu) + '\n' : '') + (cfg.melodic ? 'K:' + key + (cfg.clef && cfg.clef !== 'treble' ? ' clef=' + ({C1: 'alto1', C2: 'alto2', C3: 'alto', C4: 'tenor'}[cfg.clef] || cfg.clef) : '') : 'K: style=rhythm') + '\n';
            measuresDiv.innerHTML = '';
            if (!events.length || !w.ABCJS) {
                staff.innerHTML = '';
                info.textContent = S.nobody || '';
                return;
            }
            // Opmaat: de eerste maat is korter; muziek begint 'off' eenheden voorbij het begin van de eerste maat.
            var pf = w.document.getElementsByName('musictheory_pickup')[0], pk = pf ? (parseInt(pf.value, 10) || 0) : 0;
            var off = (pk > 0 && pk < bar) ? bar - pk : 0;
            var total = events[events.length - 1].end, n = R.idx(total + off - 1) + 1, m;
            function mk(i) {
                var b = w.document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-secondary btn-sm';
                b.textContent = (off > 0 && i === 0) ? (S.pickup || 'Pickup') : fmt(S.measure, off > 0 ? i : i + 1);
                b.addEventListener('click', function() {
                    var inside = [];
                    events.forEach(function(e, k) { if (R.idx(e.start + off) === i) { inside.push(k); } });
                    var allOn = inside.length && inside.every(function(k) { return selected[k]; });
                    inside.forEach(function(k) { selected[k] = !allOn; });
                    save();
                });
                measuresDiv.appendChild(b);
            }
            for (m = 0; m < n; m++) { mk(m); }
            var clear = w.document.createElement('button');
            clear.type = 'button';
            clear.className = 'btn btn-outline-secondary btn-sm';
            clear.textContent = S.clear || '';
            clear.addEventListener('click', function() { selected = events.map(function() { return false; }); save(); });
            measuresDiv.appendChild(clear);

            // Noten per groep aan elkaar (balken); de posities van de noten in de tekst verschuiven daardoor.
            var shown = body;
            if (w.qtypeSolfege && w.qtypeSolfege.beamify) {
                var withM = R.uniform ? body : w.qtypeSolfege.displayBody(body, R, off);
                shown = w.qtypeSolfege.breakLines(w.qtypeSolfege.beamify(withM, R.uniform ? ts : R, val('beatgrouping', ''), off), parseInt(val('measuresperline', '4'), 10) || 4, off > 0);
            }
            var shownEvents = parseBody(shown);
            drawnW = staff.clientWidth;
            var tunes = w.ABCJS.renderAbc(staff, header + shown, {
                scale: 1,
                staffwidth: (staff.clientWidth > 0) ? Math.max(280, Math.min(740, staff.clientWidth - 20 - 30 - 4)) : 700,
                add_classes: true,
                clickListener: function(abcelem) {
                    if (!abcelem) { return; }
                    // Welke noot of rust is aangeklikt? Eerst op het object zelf (betrouwbaar), anders op de plaats in de tekst.
                    var k = -1, i = 0, flat = [], at;
                    events.forEach(function(ev, e) { var c = ev.n || 1, j; for (j = 0; j < c; j++) { flat.push(e); } });
                    if (tuneRef) {
                        (tuneRef.lines || []).forEach(function(line) {
                            var st = (line.staff || [])[0], voice = st && (st.voices || [])[0];
                            (voice || []).forEach(function(elem) {
                                if (elem.el_type !== 'note') { return; }
                                if (elem === abcelem && k < 0) { k = flat[i]; }
                                i++;
                            });
                        });
                    }
                    if (k < 0 && typeof abcelem.startChar === 'number') {
                        at = abcelem.startChar - header.length;
                        for (i = 0; i < events.length; i++) {
                            if (shownEvents[i] && at >= shownEvents[i].from && at < shownEvents[i].to) { k = i; break; }
                        }
                    }
                    if (k >= 0) { selected[k] = !selected[k]; save(); } else { draw(); }   // draw wist de rode klikmarkering van abcjs
                }
            });
            tuneRef = tunes && tunes[0];
            // abcjs 6.x: alleen de vorm van de noot zelf is aanklikbaar (5.x had een onzichtbaar vlak om elke noot).
            // Een onzichtbaar vlak in de noot maakt de hele noot weer aanklikbaar.
            Array.prototype.forEach.call(staff.querySelectorAll('g.abcjs-note, g.abcjs-rest'), function(g) {
                var bb, r;
                try {
                    bb = g.getBBox();
                    if (!(bb.width > 0) || g.querySelector('.musictheory-hit')) { return; }
                    r = w.document.createElementNS('http://www.w3.org/2000/svg', 'rect');
                    r.setAttribute('x', bb.x - 2);
                    r.setAttribute('y', bb.y);
                    r.setAttribute('width', bb.width + 4);
                    r.setAttribute('height', bb.height);
                    r.setAttribute('fill', 'none');
                    r.setAttribute('stroke', 'none');
                    r.setAttribute('pointer-events', 'all');
                    r.setAttribute('class', 'musictheory-hit');
                    g.appendChild(r);
                } catch (e) { /* geen probleem: dan is alleen de noot zelf aanklikbaar */ }
            });
            paint(tunes && tunes[0]);
            if (w.qtypeSolfege && w.qtypeSolfege.addBarNumbers) {
                w.qtypeSolfege.addBarNumbers(staff, parseInt(val('firstbar', '1'), 10), parseInt(val('measuresperline', '4'), 10) || 4, 0, off > 0);
            }
            var count = toGaps(events, selected).split(',').filter(function(x) { return x; }).length;
            info.textContent = count ? fmt(S.count, count) : (S.none || '');
        }

        function check() {
            var sig = ta.value + '|' + metersig() + '|' + val('timesignature', '4/4') + '|' + val('key', 'C') + '|' + val('beatgrouping', '') + '|' + val('measuresperline', '4') + '|' + (w.document.getElementsByName('musictheory_pickup')[0] ? w.document.getElementsByName('musictheory_pickup')[0].value : '0') + '|' + val('firstbar', '1');
            if (sig === lastSig) { return; }
            lastSig = sig;
            load();
            // Opruimen: een lege plek die niet meer in de maten past verdwijnt vanzelf bij het opslaan.
            if (field.value !== toGaps(events, selected)) { field.value = toGaps(events, selected); }
            draw();
        }
        check();
        // Was het vak bij het tekenen nog onzichtbaar of is het van breedte veranderd, dan opnieuw tekenen (anders valt de laatste maat buiten beeld).
        w.setInterval(function() {
            check();
            if (staff.clientWidth > 0 && staff.clientWidth !== drawnW) { draw(); }
        }, 700);
    }

    w.qtypeSolfegeGaps = {init: init, parseBody: parseBody, toGaps: toGaps};
}(window));
