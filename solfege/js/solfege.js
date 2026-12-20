/* Solfege invoer + afspelen voor qtype_music. Eén instantie per vraag, geen globale variabelen. */
(function(w) {
    'use strict';

    var DOTTED = {24: 16, 12: 8, 6: 4, 3: 2};
    var ORDER = [32, 24, 16, 12, 8, 6, 4, 3, 2, 1];
    var PITCHES = ['C,', 'D,', 'E,', 'F,', 'G,', 'A,', 'B,', 'C', 'D', 'E', 'F', 'G', 'A', 'B',
                   'c', 'd', 'e', 'f', 'g', 'a', 'b', "c'"];
    var NOTE_IMG = {32: 'HeleNoot', 16: 'HalveNoot', 8: 'KwartNoot', 4: 'AchtsteNoot', 2: 'ZestiendeNoot', 1: 'TweeEnDertigsteNoot'};
    var REST_IMG = {32: 'HeleRust', 16: 'HalveRust', 8: 'KwartRust', 4: 'AchtsteRust', 2: 'ZestiendeRust', 1: 'TweeEnDertigsteRust'};

    function barUnits(ts) {
        var p = ts.split('/');
        return Math.round(parseInt(p[0], 10) * 32 / parseInt(p[1], 10));
    }

    // ---- Maatrooster (maatwisselingen) -----------------------------------------------
    // Eén object dat voor elke maat in het maatraster (index 0 = de eerste maat; bij een opmaat de maat waarin de opmaat staat)
    // de maatsoort, telverdeling en lengte kent. Zonder wisselingen is het één maatsoort en rekent alles zoals voorheen.
    // list: [{ts: '4/4', g: ''}, ...] of leeg (dan geldt cfg.timesignature voor alle maten).
    function makeRoster(cfg) {
        var list = (cfg.rooster && cfg.rooster.length) ? cfg.rooster : null, R = {lens: [], tss: [], grs: [], tempos: [], keys: [], starts: [0], uniform: !list}, acc = 0;
        if (!list) { list = [{ts: cfg.timesignature || '4/4', g: cfg.beatgrouping || ''}]; }
        list.forEach(function(r) {
            var len = barUnits(r.ts);
            R.lens.push(len); R.tss.push(r.ts); R.grs.push(r.g || '');
            if (r.tu) { R.mu = r.tu; }
            R.tempos.push(r.tempo === undefined ? null : r.tempo); R.keys.push(r.key === undefined ? null : r.key);   // voorbereid: tempo en toonsoort per maat (nog niet in gebruik)
            acc += len;
            R.starts.push(acc);
        });
        R.n = R.lens.length;
        // Tempowisselingen: R.tempos = kwartnoten per minuut per maat (null = geen); unit0 = seconden per 1/32 bij het begintempo.
        R.tempoVary = R.tempos.some(function(t) { return t !== null && t !== R.tempos[0]; });
        var baseMs = (cfg._baseMs > 0) ? cfg._baseMs : cfg.msPerMeasure;   // het tempo van de vraag, zonder de regelaar van de leerling
        R.unit0 = (baseMs > 0) ? baseMs / 1000 / barUnits(list[0].ts) : (cfg.tempo > 0 ? 60 / cfg.tempo / 8 : 0);
        R.ts = cfg.tscale > 0 ? cfg.tscale : 1;   // tijdfactor van de tempo-regelaar van de leerling (2 = twee keer zo langzaam)
        /** Seconden per 1/32 in maat i. */
        R.unitSecAt = function(i) {
            var t = R.tempoVary ? R.tempos[Math.min(Math.max(i, 0), R.n - 1)] : null;
            return (t > 0 ? 60 / t / 8 : R.unit0) * R.ts;
        };
        /** Seconden vanaf het begin van het maatraster tot plaats u (in 1/32), met het tempo van elke maat. */
        R.secAt = function(u) {
            var s = 0, i = 0, take;
            while (u > 0 && i < R.n) { take = Math.min(u, R.lens[i]); s += take * R.unitSecAt(i); u -= take; i++; }
            return u > 0 ? s + u * R.unitSecAt(R.n - 1) : s;
        };
        /** Lengte van maat i (de laatste lengte geldt voor alle latere maten). */
        R.lenAt = function(i) { return R.lens[Math.min(Math.max(i, 0), R.n - 1)]; };
        R.tsAt = function(i) { return R.tss[Math.min(Math.max(i, 0), R.n - 1)]; };
        R.tempoAt = function(i) { return R.tempos[Math.min(Math.max(i, 0), R.n - 1)]; };
        R.keyAt = function(i) { return R.keys[Math.min(Math.max(i, 0), R.n - 1)]; };
        R.grAt = function(i) { return R.grs[Math.min(Math.max(i, 0), R.n - 1)]; };
        /** Begin van maat i in 1/32. */
        R.startOf = function(i) {
            if (i <= 0) { return 0; }
            return i <= R.n ? R.starts[i] : R.starts[R.n] + (i - R.n) * R.lens[R.n - 1];
        };
        /** Nummer van de maat waarin plaats pos valt. */
        R.idx = function(pos) {
            var i, last = R.lens[R.n - 1];
            if (pos <= 0) { return 0; }
            if (R.n === 1) { return Math.floor(pos / last); }
            for (i = 0; i < R.n; i++) { if (pos < R.starts[i + 1]) { return i; } }
            return R.n + Math.floor((pos - R.starts[R.n]) / last);
        };
        R.inbar = function(pos) { return pos - R.startOf(R.idx(pos)); };
        R.left = function(pos) { var i = R.idx(pos); return R.lenAt(i) - (pos - R.startOf(i)); };
        return R;
    }

    /** Index van de maat waarin pos valt; bar is een getal (vaste maatlengte) of een rooster. */
    function barIndex(bar, pos) { return (bar && typeof bar === 'object') ? bar.idx(pos) : Math.floor(pos / bar); }

    var ROSTER_TS = ['2/4', '3/4', '4/4', '5/4', '6/4', '7/4', '2/2', '3/2', '3/8', '4/8', '5/8', '6/8', '7/8', '8/8', '9/8', '10/8', '11/8', '12/8'];

    /**
     * Bouwt het rooster uit de tekstvorm van de maatwisselingen (zelfde regels als solfege_helper::build_roster in PHP).
     * spec: "5:3/4;9:*7/8,8/8@3-3-2" (N = het maatnummer dat de leerling ziet; * = herhalend patroon).
     * Geeft [{ts, g}, ...] voor de maten in het raster, of null bij een fout.
     */
    function rosterFromSpec(spec, first, firstg, firstbar, pickup, nbars, keySpec, firstKey, tempoSpec, firstTempo, tempoUnit) {
        var rows = [], out = [], i, n, cur, k, count = nbars + (pickup ? 1 : 0), ok = true, krows = [], kcur, trows = [], tcur, tlen = ({q: 8, e: 4, dq: 12, h: 16})[tempoUnit] || 8;
        String(tempoSpec || '').split(';').forEach(function(p) {
            var tm = /^\s*(\d+):(\d+)\s*$/.exec(p);
            if (tm) { trows.push({from: parseInt(tm[1], 10), tempo: parseInt(tm[2], 10) * tlen / 8}); }
        });
        String(keySpec || '').split(';').forEach(function(p) {
            var km = /^\s*(\d+):(\S+)\s*$/.exec(p);
            if (km) { krows.push({from: parseInt(km[1], 10), key: km[2]}); }
        });
        String(spec || '').split(';').forEach(function(part) {
            var m, items = [];
            part = part.trim();
            if (part === '') { return; }
            m = /^(\d+):(\*?)(.+)$/.exec(part);
            if (!m) { ok = false; return; }
            m[3].split(',').forEach(function(it) {
                var x = it.trim().split('@');
                if (ROSTER_TS.indexOf(x[0]) < 0) { ok = false; return; }
                items.push({ts: x[0], g: normGrouping(x[0], x[1] || '')});
            });
            if (!items.length || (m[2] === '' && items.length !== 1)) { ok = false; return; }
            rows.push({from: parseInt(m[1], 10), repeat: m[2] === '*', items: items});
        });
        if (!ok) { return null; }
        firstbar = isNaN(parseInt(firstbar, 10)) ? 1 : parseInt(firstbar, 10);
        for (i = 0; i < Math.max(1, count); i++) {
            n = firstbar + i - (pickup ? 1 : 0);
            cur = {ts: first, g: normGrouping(first, firstg || '')};
            rows.forEach(function(r) {
                if (n < r.from) { return; }
                cur = r.repeat ? r.items[(n - r.from) % r.items.length] : r.items[0];
            });
            if (pickup && i === 0) { cur = {ts: first, g: normGrouping(first, firstg || '')}; }
            kcur = firstKey || null;
            if (!(pickup && i === 0)) { krows.forEach(function(r) { if (n >= r.from) { kcur = r.key; } }); }
            tcur = trows.length ? (firstTempo || null) : null;
            if (trows.length && !(pickup && i === 0)) { trows.forEach(function(r) { if (n >= r.from) { tcur = r.tempo; } }); }
            out.push({ts: cur.ts, g: cur.g, key: kcur, tempo: tcur, tu: tempoUnit});
        }
        return out;
    }

    function decompose(n) {
        var out = [];
        ORDER.forEach(function(u) {
            while (n >= u) { out.push(u); n -= u; }
        });
        return out;
    }

    // Hoeveel noten een antimetrische figuur standaard vervangt: (3 = 3 in de tijd van 2, enz. (ABC-standaard, eenvoudige maat).
    var TUPLET_Q = {2: 3, 3: 2, 4: 3, 5: 2, 6: 2, 7: 2, 8: 3, 9: 2};

    /**
     * Body => lijst van events. Een antimetrische figuur "(p:q:r noten" wordt één event (group: true) met de noten
     * in inner (gewone notenwaarden) en de werkelijke lengte in dur (een geheel aantal 1/32). Zo rekent de rest
     * van de code gewoon door met hele getallen.
     */
    function parse(body) {
        var re = /\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,']*|[zx])(\d*)(-?)/g, m, ev = [], g = null, e, p, nom;
        function close() {
            nom = g.inner.reduce(function(s, x) { return s + x.dur; }, 0);
            ev.push({rest: false, pitch: '(', blank: false, group: true, p: g.p, q: g.q, inner: g.inner,
                     dur: Math.max(1, Math.round(nom * g.q / g.p)), tie: false, from: g.from, to: g.inner[g.inner.length - 1].to});
            g = null;
        }
        while ((m = re.exec(body || '')) !== null) {
            if (m[0].charAt(0) === '(') {
                if (g && g.inner.length) { close(); }
                p = Math.max(1, parseInt(m[1], 10));
                g = {p: p, q: m[2] ? Math.max(1, parseInt(m[2], 10)) : (TUPLET_Q[p] || 2),
                     left: m[3] ? Math.max(1, parseInt(m[3], 10)) : p, inner: [], from: m.index};
                continue;
            }
            e = {rest: m[4] === 'z' || m[4] === 'x', pitch: (m[4] === 'z' || m[4] === 'x') ? null : m[4], blank: m[4] === 'x',
                 dur: m[5] === '' ? 1 : parseInt(m[5], 10), tie: m[6] === '-', from: m.index, to: m.index + m[0].length};
            if (g) {
                g.inner.push(e);
                if (--g.left <= 0) { close(); }
            } else {
                ev.push(e);
            }
        }
        if (g && g.inner.length) { close(); }
        return ev;
    }

    /** Tekst van één event; een antimetrische figuur komt als "(p:q:r noot noot ...". */
    function eventToken(e, display) {
        if (e.group) {
            return '(' + e.p + ':' + e.q + ':' + e.inner.length + ' ' + e.inner.map(function(i) {
                return (i.blank ? (display ? 'z' : 'x') : (i.rest ? 'z' : i.pitch)) + i.dur + (i.tie && !i.rest ? '-' : '');
            }).join(' ');
        }
        return (e.blank ? (display ? 'z' : 'x') : (e.rest ? 'z' : e.pitch)) + e.dur + (e.tie && !e.rest ? '-' : '');
    }

    function el(tag, attrs, parent) {
        var e = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function(k) {
            if (k === 'text') { e.textContent = attrs[k]; } else { e.setAttribute(k, attrs[k]); }
        });
        if (parent) { parent.appendChild(e); }
        return e;
    }

    function fmt(text, vals) {
        return String(text).replace(/\{(\w+)\}/g, function(m, k) { return vals[k] !== undefined ? vals[k] : m; });
    }

    // ---- Volume ----------------------------------------------------------------------

    var VOLUME_KEY = 'qtypeSolfegeVolume';
    var DEFAULT_VOLUME = 60;      // 0-100; 60 komt overeen met 1,8 maal de oorspronkelijke sterkte

    function volumeToGain(v) { return (v / 100) * 3; }

    function currentVolume() {
        if (w.qtypeSolfegeVolume === undefined) {
            var v = DEFAULT_VOLUME;
            try {
                var stored = parseInt(w.localStorage.getItem(VOLUME_KEY), 10);
                if (!isNaN(stored) && stored >= 0 && stored <= 100) { v = stored; }
            } catch (e) { /* localStorage niet beschikbaar */ }
            w.qtypeSolfegeVolume = v;
        }
        return w.qtypeSolfegeVolume;
    }

    /** Zet het volume (0-100) voor alle geluid op de pagina en synchroniseert alle regelaars. */
    function setVolume(v) {
        w.qtypeSolfegeVolume = v;
        try { w.localStorage.setItem(VOLUME_KEY, String(v)); } catch (e) { /* niets */ }
        var ctx = w.qtypeSolfegeAudio;
        if (ctx && ctx.qtypeMaster) { ctx.qtypeMaster.gain.value = volumeToGain(v); }
        (w.qtypeSolfegeSliders || []).forEach(function(sl) { sl.value = v; });
    }

    /**
     * Eén AudioContext voor alle afspeelbeurten op de pagina. abcjs onthoudt het context van de eerste beurt;
     * een context dat we daarna afsluiten of vervangen, maakte latere beurten stil (en een browser staat
     * maar een beperkt aantal contexten tegelijk toe).
     * De muziek (abcjs en de toon bij een pianotoets) loopt via één hoofdregelaar voor het volume: we laten
     * context.destination naar die regelaar wijzen, die zelf naar de echte uitgang gaat. Het aftellen en de
     * tikken gaan rechtstreeks naar de echte uitgang (ctx.qtypeRealDest) en volgen het volume dus niet.
     */
    function sharedAudioContext() {
        var AC = w.AudioContext || w.webkitAudioContext;
        if (!w.qtypeSolfegeAudio || w.qtypeSolfegeAudio.state === 'closed') {
            var ctx = new AC();
            try {
                var real = ctx.destination, master = ctx.createGain();
                master.gain.value = volumeToGain(currentVolume());
                master.connect(real);
                ctx.qtypeRealDest = real;   // tikken en aftellen gaan hier direct heen, buiten het volume om
                Object.defineProperty(ctx, 'destination', {configurable: true, get: function() { return master; }});
                ctx.qtypeMaster = master;
            } catch (e) { /* zonder volumeregeling */ }
            w.qtypeSolfegeAudio = ctx;
        }
        return w.qtypeSolfegeAudio;
    }

    /** Breedte van de notenbalk zodat de tekening (balk + 2x15 marge) binnen het vak past, ook op smallere schermen. */
    function fitWidth(box) {
        var cw = box && box.clientWidth;
        if (!(cw > 0)) { return 740; }
        return Math.max(280, Math.min(740, cw - 20 - 30 - 4));
    }

    function whenAbc(fn, tries) {
        if (w.ABCJS) { fn(); return; }
        if ((tries || 0) > 100) { return; }
        setTimeout(function() { whenAbc(fn, (tries || 0) + 1); }, 100);
    }

    /** ABC => tune-object voor de synthesizer, ook als renderAbc('*') niets teruggeeft. */
    function parseTune(abc) {
        var tune = null;
        // abcjs 6.x maakt van "K: style=rhythm" (ritmenotatie) geen hoorbare noten; voor het geluid is gewoon C-groot genoeg.
        // De notatie op het scherm wordt apart getekend en houdt style=rhythm.
        abc = String(abc).replace(/^K:[ \t]*style=rhythm[ \t]*$/m, 'K:C');
        try {
            var res = w.ABCJS.renderAbc('*', abc);
            tune = res && res[0] ? res[0] : null;
        } catch (e) { tune = null; }
        if (tune) { return tune; }
        // Terugval: teken in een onzichtbaar blok en gooi dat daarna weg.
        var tmp = document.createElement('div');
        tmp.style.cssText = 'position:absolute;left:-9999px;top:0;width:800px;visibility:hidden';
        document.body.appendChild(tmp);
        try {
            var res2 = w.ABCJS.renderAbc(tmp, abc);
            tune = res2 && res2[0] ? res2[0] : null;
        } finally {
            document.body.removeChild(tmp);
        }
        return tune;
    }

    // ---- Toonhoogte en piano --------------------------------------------------------

    var SEMIS = {C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11};
    var KEY_SIGNATURES = {C: 0, G: 1, D: 2, A: 3, E: 4, B: 5, F: -1, Bb: -2, Eb: -3, Ab: -4, Db: -5,
                          Am: 0, Em: 1, Bm: 2, Dm: -1, Gm: -2, Cm: -3, Fm: -4,
                          'F#': 6, 'C#': 7, Gb: -6, Cb: -7, 'F#m': 3, 'C#m': 4, 'G#m': 5, 'D#m': 6, 'A#m': 7, Bbm: -5, Ebm: -6, Abm: -7};
    var SHARP_ORDER = ['F', 'C', 'G', 'D', 'A', 'E', 'B'];
    var FLAT_ORDER = ['B', 'E', 'A', 'D', 'G', 'C', 'F'];
    var BLACK_PC = [1, 3, 6, 8, 10];

    function mod12(n) { return ((n % 12) + 12) % 12; }

    /** Voortekens van een toonsoort: letter => -1, 0 of 1. */
    function keyAlterations(key) {
        var n = KEY_SIGNATURES[key] || 0, alt = {A: 0, B: 0, C: 0, D: 0, E: 0, F: 0, G: 0}, i;
        for (i = 0; i < Math.abs(n); i++) {
            if (n > 0) { alt[SHARP_ORDER[i]] = 1; } else { alt[FLAT_ORDER[i]] = -1; }
        }
        return alt;
    }

    // ---- Modulatie: de toonsoort per maat komt uit het rooster (R.keyAt); 'none' = geen toonsoort (alles met voortekens) ----
    function barKey(cfg, R, i) {
        var k = (R && R.keyAt) ? R.keyAt(i) : null;
        return k || (cfg && cfg.key) || 'C';
    }
    /** [K:..] voor de weergave als de toonsoort van maat i anders is dan die van de maat ervoor. */
    function keyMark(R, i) {
        var a, b;
        if (!R || R.uniform || i < 1 || !R.keyAt) { return ''; }
        a = R.keyAt(i);
        b = R.keyAt(i - 1);
        return (a && a !== b) ? '[K:' + (a === 'none' ? 'C' : a) + ']' : '';
    }
    /** Body met [M:..], [K:..] en [Q:..] bij elke wissel (voor de weergave); R = rooster, off = verschuiving door de opmaat. */
    function displayBody(body, R, off) {
        var acc = off || 0, out = [], pend = null;
        parse(body).forEach(function(e) {
            if (pend) { out.push(pend); pend = null; }
            out.push(eventToken(e, true));
            acc += e.dur;
            if (R.inbar(acc) === 0) {
                out.push('|');
                pend = barMarks(R, R.idx(acc));
            }
        });
        return out.join(' ');
    }

    /** Tempo-aanduidingen (♩ = 100) van abcjs verbergen binnen een element met de klasse qtype-hide-tempo (de aanduiding is optioneel voor de leerling). */
    function hideTempoMarks(host, hide) {
        if (!host) { return; }
        if (hide && !document.getElementById('qtype-hide-tempo-style')) {
            var st = document.createElement('style');
            st.id = 'qtype-hide-tempo-style';
            st.textContent = '.qtype-hide-tempo .abcjs-tempo { display: none; }';
            document.head.appendChild(st);
        }
        if (hide) { host.classList.add('qtype-hide-tempo'); } else { host.classList.remove('qtype-hide-tempo'); }
    }

    // ---- Tempo door de leerling (I4) ----------------------------------------------------------------------------
    // Per vraag (sleutel tempoAdjust.key) een gedeelde stand: alle onderdelen van de vraag (speler, invoer, antwoord, Playback)
    // volgen dezelfde regelaar. u = tempo in de eenheid van de docent; f = u / begintempo (2 = twee keer zo snel).
    var TEMPOS = {};
    function tempoStateFor(ta) {
        return TEMPOS[ta.key] || (TEMPOS[ta.key] = {ta: ta, u: ta.base, f: 1, cfgs: [], fns: [], uis: []});
    }
    function tempoSyncCfg(st, cfg) {
        cfg.tscale = 1 / st.f;
        if (cfg._baseMs > 0) { cfg.msPerMeasure = cfg._baseMs / st.f; }
    }
    /** Meldt een onderdeel van de vraag aan bij de tempo-regelaar; fn(f) wordt aangeroepen bij elke wijziging. */
    function registerTempo(cfg, fn) {
        var ta = cfg && cfg.tempoAdjust, st;
        if (!ta) { return null; }
        st = tempoStateFor(ta);
        if (st.cfgs.indexOf(cfg) < 0) {
            if (!(cfg._baseMs > 0)) { cfg._baseMs = cfg.msPerMeasure; }
            st.cfgs.push(cfg);
            tempoSyncCfg(st, cfg);
        }
        if (fn) { st.fns.push(fn); fn(st.f); }
        return st;
    }
    function tempoSet(st, v) {
        var ta = st.ta, u = Math.round(parseFloat(v));
        if (isNaN(u)) { u = st.u; }
        u = Math.max(ta.min, Math.min(ta.max, u));
        st.u = u; st.f = u / ta.base;
        st.cfgs.forEach(function(c) { tempoSyncCfg(st, c); });
        st.fns.forEach(function(fn) { fn(st.f); });
        st.uis.forEach(function(ui) { ui.show(); });
    }
    /** De tempo-regelaar (schuif, getal en knop 'terug'); null als de docent dit niet heeft aangezet. */
    function tempoRow(parent, cfg, extra) {
        var ta = cfg && cfg.tempoAdjust, st, row, sl, nb, rs, pct, S;
        if (!ta) { return null; }
        st = registerTempo(cfg, extra);
        S = ta.strings || {};
        row = document.createElement('div');
        row.style.cssText = 'display:inline-flex;align-items:center;gap:6px;white-space:nowrap';
        row.appendChild(document.createTextNode((S.label || 'Tempo') + ' '));
        sl = document.createElement('input');
        sl.type = 'range'; sl.min = String(ta.min); sl.max = String(ta.max); sl.step = '1'; sl.value = String(st.u);
        sl.title = S.label || 'Tempo'; sl.setAttribute('aria-label', S.label || 'Tempo');
        sl.style.cssText = 'vertical-align:middle;width:140px';
        row.appendChild(sl);
        nb = document.createElement('input');
        nb.type = 'number'; nb.min = String(ta.min); nb.max = String(ta.max); nb.step = '1'; nb.value = String(st.u);
        nb.style.cssText = 'width:64px'; nb.setAttribute('aria-label', (S.label || 'Tempo') + ' (' + ta.unitName + ')');
        row.appendChild(nb);
        row.appendChild(document.createTextNode(' ' + ta.unitName + ' '));
        rs = document.createElement('button');
        rs.type = 'button'; rs.textContent = '\u21ba'; rs.title = S.reset || ''; rs.setAttribute('aria-label', S.reset || 'Reset');
        rs.style.cssText = 'padding:0 6px';
        row.appendChild(rs);
        pct = document.createElement('span');
        pct.style.cssText = 'font-size:12px;color:#666;display:inline-block;min-width:3em;white-space:nowrap';   // vaste breedte: de regel verspringt niet als het percentage verschijnt
        row.appendChild(pct);
        function show() {
            if (document.activeElement !== nb) { nb.value = String(st.u); }
            sl.value = String(st.u);
            pct.textContent = (st.u !== ta.base) ? Math.round(st.f * 100) + '%' : '';
            pct.title = (st.u !== ta.base) ? String(S.pct || '{pct}').replace('{pct}', Math.round(st.f * 100) + '%') : '';
        }
        st.uis.push({show: show});
        sl.addEventListener('input', function() { tempoSet(st, sl.value); });
        nb.addEventListener('change', function() { tempoSet(st, nb.value); nb.value = String(st.u); });
        nb.addEventListener('keydown', function(ev) { if (ev.key === 'Enter') { ev.preventDefault(); tempoSet(st, nb.value); nb.value = String(st.u); } });
        rs.addEventListener('click', function() { tempoSet(st, ta.base); });
        show();
        parent.appendChild(row);
        return row;
    }

    /** ABC-aanduiding van een tempo in kwartnoten per minuut, bv. "1/4=100". */
    function qMark(t, mu) {
        var len = ({q: 8, e: 4, dq: 12, h: 16})[mu] || 8, nm = ({8: '1/4', 4: '1/8', 12: '3/8', 16: '1/2'})[len];
        return nm + '=' + (Math.round(t * 800 / len) / 100);   // tempo staat intern in kwartnoten; de aanduiding volgt de gekozen eenheid
    }
    /** [Q:..] voor de weergave en het geluid als het tempo van maat i anders is dan dat van de maat ervoor. */
    function tempoMark(R, i) {
        if (!R || !R.tempoVary || i < 1) { return ''; }
        return R.tempoAt(i) !== R.tempoAt(i - 1) ? '[Q:' + qMark(R.tempoAt(i), R.mu) + ']' : '';
    }
    /** Wat er voor de eerste noot van maat i moet staan bij een wissel van maatsoort en/of toonsoort (null = niets). */
    function barMarks(R, i) {
        var m = (R && !R.uniform && i >= 1 && R.tsAt(i) !== R.tsAt(i - 1)) ? '[M:' + R.tsAt(i) + ']' : '', k = keyMark(R, i), q = tempoMark(R, i);
        var all = [m, k, q].filter(function(x) { return x; });
        return all.length ? all.join(' ') : null;
    }

    /** MIDI-nummer van een natuurlijke ABC-toon: "C" = 60, "c" = 72, "C," = 48. */
    function baseMidi(base) {
        var m = /^([A-Ga-g])([,']*)$/.exec(base || '');
        if (!m) { return 60; }
        var oct = (m[1] === m[1].toLowerCase() ? 5 : 4) + (m[2].split("'").length - 1) - (m[2].split(',').length - 1);
        return 12 * (oct + 1) + SEMIS[m[1].toUpperCase()];
    }

    /** ABC-grondtoon (zonder voorteken) voor letter + verhoging op een bepaalde MIDI-hoogte. */
    function abcBase(letter, alter, midi) {
        var oct = Math.floor((midi - alter - SEMIS[letter]) / 12) - 1, i, out;
        if (oct >= 5) {
            out = letter.toLowerCase();
            for (i = 5; i < oct; i++) { out += "'"; }
        } else {
            out = letter;
            for (i = 4; i > oct; i--) { out += ','; }
        }
        return out;
    }

    /** Hoe wordt deze toets in de toonsoort geschreven als de noot er bij hoort? null = niet diatonisch. */
    function diatonicSpelling(midi, keyalt) {
        var pc = mod12(midi), found = null;
        Object.keys(SEMIS).forEach(function(l) {
            if (mod12(SEMIS[l] + keyalt[l]) === pc) { found = {letter: l, alter: keyalt[l]}; }
        });
        return found;
    }

    /**
     * Schrijfwijze van een toets. override: '' (automatisch), '^' (kruis) of '_' (mol).
     * Automatisch: diatonisch volgens de toonsoort, anders een kruis (of mol bij een toonsoort met mollen).
     * Resultaat: {letter, alter, midi, diatonic}
     */
    function spellKey(midi, keyalt, flatKey, override) {
        var pc = mod12(midi), dia = diatonicSpelling(midi, keyalt), found = null, black = BLACK_PC.indexOf(pc) >= 0;
        function viaLetter(delta) {
            var r = null;
            Object.keys(SEMIS).forEach(function(l) { if (mod12(SEMIS[l] + delta) === pc) { r = {letter: l, alter: delta}; } });
            return r;
        }
        if (override === '^') { found = viaLetter(1); }      // bv. C = B-kruis, F = E-kruis
        if (override === '_') { found = viaLetter(-1); }     // bv. B = C-mol, E = F-mol
        if (!found) { found = dia; }
        if (!found) { found = black ? viaLetter(flatKey ? -1 : 1) : viaLetter(0); }
        return {letter: found.letter, alter: found.alter, midi: midi, diatonic: !!dia};
    }

    /** Welke verhoging geldt nu voor deze grondtoon, gegeven de noten die al in deze maat staan? */
    function contextAlter(events, bar, keyalt, base, off) {
        var carry = {}, pos = off || 0, last = -1, i, e, m, b, idx;
        for (i = 0; i < events.length; i++) {
            e = events[i];
            idx = barIndex(bar, pos);
            if (idx !== last) { carry = {}; last = idx; }
            if (!e.rest && e.pitch && (m = /^([\^_=]*)([A-Ga-g])([,']*)$/.exec(e.pitch)) && m[1] !== '') {
                b = m[2] + m[3];
                carry[b] = (m[1].indexOf('=') >= 0) ? 0 : (m[1].split('^').length - 1) - (m[1].split('_').length - 1);
            }
            pos += e.dur;
        }
        if (barIndex(bar, pos) !== last) { carry = {}; }
        if (typeof keyalt === 'function') { keyalt = keyalt(pos); }   // modulatie: de toonsoort van de maat van de nieuwe noot
        return carry[base] !== undefined ? carry[base] : keyalt[base.charAt(0).toUpperCase()];
    }

    /** ABC-notatie van een gespelde toets: alleen een voorteken als de toonsoort of de maat dat nodig maakt. */
    function pitchToken(spelling, events, bar, keyalt, off) {
        var base = abcBase(spelling.letter, spelling.alter, spelling.midi);
        var ctx = contextAlter(events, bar, keyalt, base, off);
        if (ctx === spelling.alter) { return base; }
        return (spelling.alter > 0 ? '^' : (spelling.alter < 0 ? '_' : '=')) + base;
    }

    /** Naam van een toets, bv. "F\u266F" of "C4" (bij een C staat het octaaf erbij). */
    function keyName(spelling) {
        var sym = spelling.alter > 0 ? '\u266F' : (spelling.alter < 0 ? '\u266D' : '');
        var name = spelling.letter + sym;
        if (spelling.letter === 'C' && spelling.alter === 0) {
            name += (Math.floor((spelling.midi - SEMIS.C) / 12) - 1);
        }
        return name;
    }

    function svgEl(tag, attrs, parent) {
        var e = document.createElementNS('http://www.w3.org/2000/svg', tag);
        Object.keys(attrs || {}).forEach(function(k) {
            if (k === 'text') { e.textContent = attrs[k]; } else { e.setAttribute(k, attrs[k]); }
        });
        if (parent) { parent.appendChild(e); }
        return e;
    }

    /**
     * Tekent een pianoklavier van midi lo t/m hi. o = {names, enabled(midi), label(midi), title(midi), onKey(midi)}.
     * Het klavier schaalt mee met het aantal toetsen: een groter bereik geeft een breder klavier.
     */
    function buildPianoSvg(parent, lo, hi, o) {
        var W = 30, H = 120, BW = 18, BH = 74, whiteIndex = {}, count = 0, m, keys = [];
        for (m = lo; m <= hi; m++) {
            if (BLACK_PC.indexOf(mod12(m)) < 0) { whiteIndex[m] = count++; }
        }
        var minX = 0, maxX = count * W, blackX = {};
        for (m = lo; m <= hi; m++) {
            if (BLACK_PC.indexOf(mod12(m)) >= 0) {
                var x = (whiteIndex[m - 1] !== undefined) ? (whiteIndex[m - 1] + 1) * W - BW / 2 : whiteIndex[m + 1] * W - BW / 2;
                blackX[m] = x;
                minX = Math.min(minX, x);
                maxX = Math.max(maxX, x + BW);
            }
        }
        var width = maxX - minX;
        var svg = svgEl('svg', {viewBox: minX + ' 0 ' + width + ' ' + (H + 2), role: 'group',
                                style: 'width:100%;max-width:' + Math.round(width) + 'px;height:auto;display:block'}, parent);
        function addKey(midi, isBlack) {
            var x = isBlack ? blackX[midi] : whiteIndex[midi] * W;
            var g = svgEl('g', {style: 'cursor:pointer'}, svg);
            var rect = svgEl('rect', {x: x, y: 1, width: isBlack ? BW : W, height: isBlack ? BH : H,
                                      stroke: '#333', 'stroke-width': 1, rx: 2}, g);
            var title = svgEl('title', {}, g);
            var text = svgEl('text', {x: x + (isBlack ? BW : W) / 2, y: isBlack ? BH - 6 : H - 8, 'text-anchor': 'middle',
                                      'font-size': isBlack ? 9 : 12, 'font-family': 'sans-serif',
                                      fill: isBlack ? '#fff' : '#222', 'pointer-events': 'none'}, g);
            g.addEventListener('click', function() {
                if (!o.enabled(midi)) { return; }
                var old = rect.getAttribute('fill');
                rect.setAttribute('fill', '#9cc8f0');
                setTimeout(function() { rect.setAttribute('fill', old); }, 160);
                o.onKey(midi);
            });
            keys.push({midi: midi, black: isBlack, rect: rect, title: title, text: text, g: g});
        }
        for (m = lo; m <= hi; m++) { if (BLACK_PC.indexOf(mod12(m)) < 0) { addKey(m, false); } }
        for (m = lo; m <= hi; m++) { if (BLACK_PC.indexOf(mod12(m)) >= 0) { addKey(m, true); } }   // zwart bovenop wit
        function refresh() {
            keys.forEach(function(k) {
                var on = o.enabled(k.midi);
                k.rect.setAttribute('fill', k.black ? (on ? '#222' : '#8a8a8a') : (on ? '#fff' : '#e3e3e3'));
                k.g.style.cursor = on ? 'pointer' : 'not-allowed';
                // Een zwarte toets die niet te gebruiken is (geen voortekens gevraagd) toont geen kruis of mol.
                var show = o.names && (!k.black || on);
                k.title.textContent = (k.black && !on) ? '' : o.title(k.midi);
                k.text.textContent = show ? o.label(k.midi) : '';
            });
        }
        refresh();
        return {svg: svg, refresh: refresh};
    }

    /** Lengte van één tel in 1/32 (zelfde regels als solfege_helper::beat_units in PHP). */
    function beatUnits(ts) {
        var p = ts.split('/'), n = parseInt(p[0], 10), d = parseInt(p[1], 10);
        if (!d) { return 8; }
        if (d === 8 && n > 3 && n % 3 === 0) { return 12; }
        return Math.max(1, Math.floor(32 / d));
    }

    // ---- Telverdeling en groeperen van noten (balken) --------------------------------
    // Maatsoorten zonder vaste indeling krijgen een verdeling in groepen van 2 en 3 (kwarten of achtsten).
    // Dezelfde regels staan in solfege_helper::beat_pattern (PHP), voor de beoordeling per tel.
    var GROUPINGS = {'5/4': ['2-3', '3-2'], '7/4': ['2-2-3', '2-3-2', '3-2-2'], '4/8': ['2-2'], '5/8': ['2-3', '3-2'],
                     '7/8': ['2-2-3', '2-3-2', '3-2-2'], '8/8': ['3-3-2', '3-2-3', '2-3-3'], '9/8': ['3-3-3', '2-2-2-3'],
                     '10/8': ['3-3-2-2', '2-3-3-2', '2-2-3-3', '3-2-3-2'], '11/8': ['3-3-3-2', '2-3-3-3', '3-2-3-3', '3-3-2-3']};
    var DEFAULT_GROUPING = {'4/8': '2-2', '5/8': '2-3', '7/8': '2-2-3', '8/8': '3-3-2', '10/8': '3-3-2-2', '11/8': '3-3-3-2'};

    /** Geldige verdeling voor de maatsoort: de gekozen of anders de standaard ('' = gelijke tellen). */
    function normGrouping(ts, g) {
        g = g || '';
        if (g && (GROUPINGS[ts] || []).indexOf(g) >= 0) { return g; }
        return DEFAULT_GROUPING[ts] || '';
    }

    /** Lengtes (1/32) van de groepen in een maat, of null als de maatsoort geen eigen verdeling heeft. */
    function groupUnits(ts, g) {
        g = normGrouping(ts, g);
        var den = parseInt(String(ts).split('/')[1], 10), unit = den === 4 ? 8 : (den === 8 ? 4 : 0);
        if (!g || !unit) { return null; }
        return g.split('-').map(function(n) { return parseInt(n, 10) * unit; });
    }

    /** Lengtes van de tellen in een maat (voor de tik, het aftellen en de beoordeling per tel). */
    function beatList(ts, g) {
        var gu = groupUnits(ts, g), b, n, out = [], i;
        if (gu) { return gu; }
        b = beatUnits(ts);
        n = Math.max(1, Math.round(barUnits(ts) / b));
        for (i = 0; i < n; i++) { out.push(b); }
        return out;
    }

    /** Lengtes van de groepen waarbinnen achtsten en kleinere noten aan elkaar komen (balken). */
    function beamList(ts, g) {
        var p = String(ts).split('/'), n = parseInt(p[0], 10), d = parseInt(p[1], 10), gu = groupUnits(ts, g), out = [], i, cnt;
        if (d === 8) {
            if (gu) { return gu; }
            if (n % 3 === 0) {
                for (i = 0; i < n / 3; i++) { out.push(12); }
                return out;
            }
            for (i = 0; i < n; i++) { out.push(4); }
            return out;
        }
        cnt = Math.max(1, Math.round(barUnits(ts) / 8));
        for (i = 0; i < cnt; i++) { out.push(8); }
        return out;
    }

    /**
     * Haalt de spaties weg tussen noten die in dezelfde groep horen, zodat abcjs er balken van maakt. Alleen
     * noten korter dan een kwart (met vlaggetje) worden samengevoegd; rusten, maatstrepen en een groepsgrens
     * onderbreken de balk. De volgorde van de noten verandert niet.
     */
    function beamify(body, ts, grouping, off) {
        // ts: de maatsoort (tekst) of een rooster (maatwisselingen); per maat gelden eigen groepen.
        var R = (ts && typeof ts === 'object') ? ts : makeRoster({timesignature: ts, beatgrouping: grouping}), cache = {};
        function boundsOf(i) {
            var acc = 0, b = [];
            if (!cache[i]) {
                beamList(R.tsAt(i), R.grAt(i)).forEach(function(g) { acc += g; b.push(acc); });
                cache[i] = b;
            }
            return cache[i];
        }
        if (!boundsOf(0).length || !R.lenAt(0)) { return body; }
        function groupEnd(x, bi) {
            var i, bounds = boundsOf(bi);
            for (i = 0; i < bounds.length; i++) { if (x < bounds[i]) { return bounds[i]; } }
            return R.lenAt(bi);
        }
        var re = /\[[A-Za-z]:[^\]]*\]|\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,']*|[zx])(\d*)(-?)/g, m, last = 0, out = '', pos = off || 0, prev = null, dur, pitched, between, at, bi, join, g = null, p, q;
        while ((m = re.exec(body || '')) !== null) {
            between = body.slice(last, m.index);
            if (m[0].charAt(0) === '[') {
                // [M:..] of [K:..]: geen noot (de letters erin tellen niet mee); een balk wordt hier afgebroken.
                out += between + m[0];
                prev = null;
                last = re.lastIndex;
                continue;
            }
            if (m[0].charAt(0) === '(') {
                // Antimetrische figuur: de noten erin worden onderling samengebonden, nooit met noten ervoor of erna.
                p = Math.max(1, parseInt(m[1], 10));
                g = {p: p, q: m[2] ? Math.max(1, parseInt(m[2], 10)) : (TUPLET_Q[p] || 2), left: m[3] ? Math.max(1, parseInt(m[3], 10)) : p, nom: 0};
                out += between + m[0];
                prev = null;
                last = re.lastIndex;
                continue;
            }
            dur = m[5] === '' ? 1 : parseInt(m[5], 10);
            pitched = m[4] !== 'z' && m[4] !== 'x';
            if (g) {
                join = prev && pitched && prev.pitched && prev.dur < 8 && dur < 8 && /^\s*$/.test(between);
                out += (join ? '' : between) + m[0];
                prev = {pitched: pitched, dur: dur, at: 0};
                g.nom += dur;
                if (--g.left <= 0) {
                    pos += Math.round(g.nom * g.q / g.p);
                    g = null;
                    prev = null;
                }
                last = re.lastIndex;
                continue;
            }
            bi = R.idx(pos);
            at = pos - R.startOf(bi);
            join = prev && pitched && prev.pitched && prev.dur < 8 && dur < 8 && /^\s*$/.test(between) && at !== 0 &&
                   prev.bi === bi && groupEnd(prev.at, bi) === groupEnd(at, bi) && at + dur <= groupEnd(at, bi);
            out += (join ? '' : between) + m[0];
            prev = {pitched: pitched, dur: dur, at: at, bi: bi};
            pos += dur;
            last = re.lastIndex;
        }
        return out + body.slice(last);
    }

    /** Zet na elke `perLine` maten een regeleinde, zodat de notatie op een nieuwe regel verdergaat. */
    function breakLines(body, perLine, pickup, keyBreak) {
        perLine = parseInt(perLine, 10);
        if (!(perLine >= 1)) { return body; }
        var n = pickup ? -1 : 0;   // een opmaat telt niet mee: de eerste regel krijgt de opmaat en daarna de volle maten
        // keyBreak (alleen het kiesveld voor lege plekken): bij een toonsoortwissel (modulatie) begint een nieuwe regel, zodat de voortekens leesbaar blijven.
        return String(body || '').replace(/\|(?=\s*[^\s|])/g, function(m, at, str) {
            n++;
            if (keyBreak && /^\s*(\[M:[^\]]*\]\s*)?\[K:/.test(str.slice(at + 1))) { n = 0; return m + '\n'; }
            return (n > 0 && n % perLine === 0) ? m + '\n' : m;
        });
    }

    /**
     * abcjs 5.x tekent losse paden (de notenbalk is vijf paden, een noot is een pad); abcjs 6.x zet alles in een
     * wrapper-<g>, de notenbalk in een <g> en een noot in een <g> met een notenkop en een stok. Deze hulpfuncties
     * maken beide gelijk, zodat de plugin met allebei werkt.
     */
    function flattenStaffWrapper(svg) {
        var wr = svg.querySelector('g.abcjs-staff-wrapper'), ch, i;
        if (!wr || wr.parentNode !== svg) { return; }
        ch = Array.prototype.slice.call(wr.childNodes);
        for (i = 0; i < ch.length; i++) { svg.insertBefore(ch[i], wr); }
        svg.removeChild(wr);
    }
    /** De losse notenbalklijnen (5.x: de .abcjs-staff-paden zelf; 6.x: de paden in de .abcjs-staff-<g>). */
    function staffLines(svg) {
        var out = [], st = svg.querySelectorAll('.abcjs-staff'), i, j, p;
        for (i = 0; i < st.length; i++) {
            if (st[i].tagName.toLowerCase() === 'g') {
                p = st[i].querySelectorAll('path');
                for (j = 0; j < p.length; j++) { out.push(p[j]); }
            } else {
                out.push(st[i]);
            }
        }
        return out;
    }
    /** De 'd'-waarden van de vormen van een noot (5.x: één pad; 6.x: notenkop en stok). */
    function noteShapes(note) {
        var d = note.getAttribute('d'), out = [], p, i;
        if (d) { return [d]; }
        p = note.querySelectorAll('path');
        for (i = 0; i < p.length; i++) {
            if (p[i].getAttribute('d')) { out.push(p[i].getAttribute('d')); }
        }
        return out;
    }

    /**
     * Zet maatnummers boven de notenbalk. Staan alle maten op één regel, dan krijgt elke maat een nummer;
     * anders alleen de eerste maat van elke regel. `first` is het nummer van de eerste maat.
     * Werkt op een met abcjs getekende SVG (renderAbc met add_classes).
     */
    function addBarNumbers(host, first, perLine, extraTop, pickup) {
        var svg = host && host.querySelector ? host.querySelector('svg') : null;
        if (!svg) { return; }
        first = parseInt(first, 10);
        if (isNaN(first)) { first = 1; }
        // abcjs telt de maten per regel opnieuw (abcjs-m0, abcjs-m1, ...); hier tellen we ze door over de hele notatie.
        var all = svg.querySelectorAll('[class*="abcjs-m"]'), cells = {}, lineCount = {}, i, c, mm, ll, bb, m, l;
        for (i = 0; i < all.length; i++) {
            c = all[i].getAttribute('class') || '';
            mm = /abcjs-m(\d+)/.exec(c);
            ll = /abcjs-l(\d+)/.exec(c);
            if (!mm || !ll || /abcjs-staff\b/.test(c) || !all[i].getBBox) { continue; }
            m = parseInt(mm[1], 10);
            l = parseInt(ll[1], 10);
            lineCount[l] = Math.max(lineCount[l] || 0, m + 1);
            if (/abcjs-bar\b/.test(c)) { continue; }
            bb = all[i].getBBox();
            var key = l + ':' + m;
            if (!cells[key] || bb.x < cells[key].x) { cells[key] = {x: bb.x, line: l, m: m}; }
        }
        var staffTop = {}, st = svg.querySelectorAll('.abcjs-staff');
        for (i = 0; i < st.length; i++) {
            ll = /abcjs-l(\d+)/.exec(st[i].getAttribute('class') || '');
            if (!ll) { continue; }
            bb = st[i].getBBox();
            l = parseInt(ll[1], 10);
            staffTop[l] = staffTop[l] === undefined ? bb.y : Math.min(staffTop[l], bb.y);
        }
        // Hoge noten (en hun stokken) steken boven de notenbalk uit: het nummer staat boven de bovenste noot van de regel.
        var nts = svg.querySelectorAll('.abcjs-note');
        for (i = 0; i < nts.length; i++) {
            ll = /abcjs-l(\d+)/.exec(nts[i].getAttribute('class') || '');
            if (!ll || !nts[i].getBBox) { continue; }
            l = parseInt(ll[1], 10);
            bb = nts[i].getBBox();
            if (bb.height > 0 && staffTop[l] !== undefined) { staffTop[l] = Math.min(staffTop[l], bb.y); }
        }
        var lineNos = Object.keys(lineCount).map(Number).sort(function(x, y) { return x - y; });
        var offset = {}, run = 0;
        lineNos.forEach(function(n) { offset[n] = run; run += lineCount[n]; });
        var every = lineNos.length <= 1;
        Object.keys(cells).forEach(function(k) {
            var cell = cells[k];
            if (!every && cell.m !== 0) { return; }
            if (staffTop[cell.line] === undefined) { return; }
            if (pickup && offset[cell.line] + cell.m === 0) { return; }   // de opmaat heeft geen nummer
            var t = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            t.setAttribute('x', Math.max(0, cell.x - 3));
            t.setAttribute('y', extraTop ? staffTop[cell.line] - 4 - extraTop : Math.max(9, staffTop[cell.line] - 4));
            t.setAttribute('data-line', cell.line);
            t.setAttribute('font-size', '10');
            t.setAttribute('font-family', 'sans-serif');
            t.setAttribute('fill', '#555');
            t.setAttribute('stroke', 'none');   // abcjs 6.x geeft de tekening een omlijning mee: die zou het cijfer vet maken
            t.setAttribute('class', 'musictheory-barnumber');
            t.style.pointerEvents = 'none';
            t.textContent = String(first + offset[cell.line] + cell.m - (pickup ? 1 : 0));
            svg.appendChild(t);
        });
    }

    /**
     * Swing bij het afspelen: elk paar gelijke noten dat op een tel van de onderverdeling begint wordt lang-kort.
     * Bij maatsoorten met kwarten of halven als noemer zijn dat twee achtsten op een kwartslag (4 + 4); bij maatsoorten
     * met achtsten (3/8, 6/8, 7/8, ...) twee zestienden op een achtste (2 + 2). $pct is het percentage van die
     * onderverdeling dat de eerste noot duurt (55-75). De weergave en het antwoord veranderen niet.
     */
    // ---- Notennamen bij de noten (melodie) -----------------------------------------------------

    var SOLMI_FIXED = {C: 'do', D: 're', E: 'mi', F: 'fa', G: 'sol', A: 'la', B: 'si'};
    var SOLMI_SHARP = ['do', 'di', 're', 'ri', 'mi', 'fa', 'fi', 'sol', 'si', 'la', 'li', 'ti'];
    var SOLMI_FLAT = ['do', 'ra', 're', 'me', 'mi', 'fa', 'se', 'sol', 'le', 'la', 'te', 'ti'];
    var MAJOR_PCS = [0, 2, 4, 5, 7, 9, 11];

    function accSymbol(alt) {
        return alt === 0 ? '' : (alt === 1 ? '♯' : (alt === -1 ? '♭' : (alt === 2 ? '♯♯' : (alt === -2 ? '♭♭' : ''))));
    }

    /** Pitch class van het "do" bij beweeglijke solmisatie: de grondtoon (bij mineur: la, dus een kleine terts lager). */
    function doPitchClass(key) {
        var m = /^([A-G])([b#]?)(m?)$/.exec(key || 'C'), pc;
        if (!m) { return 0; }
        pc = SEMIS[m[1]] + (m[2] === '#' ? 1 : (m[2] === 'b' ? -1 : 0));
        if (m[3]) { pc += 3; }
        return mod12(pc);
    }

    function noteName(letter, alt, style, key) {
        var pc, iv;
        if (style === 'fixed') { return SOLMI_FIXED[letter] + accSymbol(alt); }
        if (style === 'movable') {
            pc = mod12(SEMIS[letter] + alt);
            iv = mod12(pc - doPitchClass(key));
            if (MAJOR_PCS.indexOf(iv) >= 0) { return SOLMI_SHARP[iv]; }
            return alt > 0 ? SOLMI_SHARP[iv] : SOLMI_FLAT[iv];
        }
        return letter + accSymbol(alt);
    }

    /** De namen van alle noten (in de volgorde van de tekening, rusten en lege plekken geven null). */
    function noteNameList(events, cfg) {
        var keyalt = keyAlterations(cfg.key || 'C'), bar = (cfg._roster = cfg._roster || makeRoster(cfg)), carry = {}, pos = parseInt(cfg.lead, 10) || 0, last = -1, out = [], nkey = cfg.key || 'C';
        (events || []).forEach(function(e) {
            var items = e.group ? e.inner : [e], idx = barIndex(bar, pos);
            if (idx !== last) {
                carry = {}; last = idx;
                nkey = barKey(cfg, bar, idx);
                keyalt = keyAlterations(nkey);
                if (nkey === 'none') { nkey = cfg.key || 'C'; }   // zonder toonsoort geen beweeglijke do: de hoofdtoonsoort
            }
            items.forEach(function(x) {
                var m = (x.rest || !x.pitch) ? null : /^([\^_=]*)([A-Ga-g])([,']*)$/.exec(x.pitch), base, letter, alt;
                if (!m) { out.push(null); return; }
                base = m[2] + m[3];
                letter = m[2].toUpperCase();
                if (m[1] !== '') {
                    alt = (m[1].indexOf('=') >= 0) ? 0 : (m[1].split('^').length - 1) - (m[1].split('_').length - 1);
                    carry[base] = alt;
                } else {
                    alt = carry[base] !== undefined ? carry[base] : keyalt[letter];
                }
                out.push(noteName(letter, alt, cfg.nameStyle, nkey));
            });
            pos += e.dur;
        });
        return out;
    }

    /** Zet de notennamen (cfg.namePos 'below' of 'above') onder of boven de getekende noten. */
    function addNoteNames(host, tune, events, cfg, self) {
        var pos = cfg.namePos, svg = host && host.querySelector('svg'), byLine = {}, ns = 'http://www.w3.org/2000/svg', items = [], hook = cfg.polyHook,
            active = (hook && hook.staffIndex) ? hook.staffIndex() : 0, staffs = [], k;
        if (!cfg.melodic || (pos !== 'below' && pos !== 'above') || !svg || !tune) { return; }
        // Meerstemmig: de namen staan bij alle balken, ook bij de gegeven balken (niet alleen bij de actieve).
        if (hook && hook.count && self) { for (k = 0; k < hook.count(); k++) { staffs.push(k); } } else { staffs.push(active); }
        function lineOf(n) { var m = /abcjs-l(\d+)/.exec((n.getAttribute && n.getAttribute('class')) || ''); return m ? parseInt(m[1], 10) : 0; }
        function key(l, si) { return hook ? l + '_' + si : l; }
        staffs.forEach(function(si) {
            var names, idx = 0, vcls = hook ? 'abcjs-v' + si : '', evs = events;
            if (hook && si !== active && self) { evs = parse(hook.bodyOf(self, si) || ''); }
            names = noteNameList(evs, cfg);
            try {
                (tune.lines || []).forEach(function(line) {
                    var staff = (line.staff || [])[si], voice = staff && (staff.voices || [])[0];
                    (voice || []).forEach(function(elem) {
                        var set, head = null, box, l, i, n, bb;
                        if (elem.el_type !== 'note') { return; }
                        set = ((elem.abselem && elem.abselem.elemset) || []).filter(function(x) { return x && x.getBBox; });
                        if (!set.length) { idx++; return; }
                        l = lineOf(set[0]);
                        for (i = 0; i < set.length; i++) {
                            n = set[i];
                            if (n.classList && n.classList.contains('abcjs-notehead')) { head = n; break; }
                            if (n.querySelector && n.querySelector('.abcjs-notehead')) { head = n.querySelector('.abcjs-notehead'); break; }
                        }
                        box = null;
                        for (i = 0; i < set.length && !hook; i++) {   // meerstemmig: de hoogte komt alleen uit de eigen balk (hieronder)
                            bb = set[i].getBBox();
                            if (bb.height <= 0) { continue; }
                            if (!byLine[key(l, si)]) { byLine[key(l, si)] = {top: 1e9, bottom: -1e9}; }
                            byLine[key(l, si)].top = Math.min(byLine[key(l, si)].top, bb.y);
                            byLine[key(l, si)].bottom = Math.max(byLine[key(l, si)].bottom, bb.y + bb.height);
                        }
                        bb = (head || set[0]).getBBox();
                        if (names[idx]) { items.push({name: names[idx], x: bb.x + bb.width / 2, line: key(l, si)}); }
                        idx++;
                    });
                });
                // Alles wat bij de regel hoort (notenbalk, balken, het cijfer van een antimetrische figuur): de namen komen erbuiten.
                Array.prototype.forEach.call(svg.querySelectorAll('[class*="abcjs-l"]'), function(st) {
                    var c = st.getAttribute('class') || '', l, bb;
                    if (!/abcjs-l\d+/.test(c) || /musictheory-|abcjs-top-of-system/.test(c) || !st.getBBox) { return; }
                    if (vcls && ((' ' + c + ' ').indexOf(' ' + vcls + ' ') < 0 || /abcjs-bar|abcjs-brace/.test(c))) { return; }
                    l = lineOf(st);
                    bb = st.getBBox();
                    if (!(bb.height > 0) && !(bb.width > 0)) { return; }
                    if (!byLine[key(l, si)]) { byLine[key(l, si)] = {top: 1e9, bottom: -1e9}; }
                    byLine[key(l, si)].top = Math.min(byLine[key(l, si)].top, bb.y);
                    byLine[key(l, si)].bottom = Math.max(byLine[key(l, si)].bottom, bb.y + bb.height);
                });
            } catch (e) { /* namen zijn alleen extra */ }
        });
        items.forEach(function(it) {
            var t = document.createElementNS(ns, 'text'), b = byLine[it.line];
            if (!b) { return; }
            t.setAttribute('x', it.x);
            t.setAttribute('y', pos === 'below' ? b.bottom + 11 : b.top - 4);
            t.setAttribute('text-anchor', 'middle');
            t.setAttribute('font-size', '10');
            t.setAttribute('font-family', 'sans-serif');
            t.setAttribute('fill', '#555');
            t.setAttribute('stroke', 'none');
            t.setAttribute('class', 'musictheory-notename');
            t.style.pointerEvents = 'none';
            t.textContent = it.name;
            svg.appendChild(t);
        });
        // Staan de namen boven de noten, dan gaan de maatnummers een rij hoger, boven de namen.
        if (pos === 'above') {
            Array.prototype.forEach.call(svg.querySelectorAll('.musictheory-barnumber'), function(bn) {
                var b = byLine[parseInt(bn.getAttribute('data-line'), 10)];
                if (b) { bn.setAttribute('y', b.top - 4 - 12); }
            });
        }
        fitSvgToContent(svg);
    }

    // Maak het plaatje groot genoeg voor alles wat erin staat (namen en maatnummers kunnen buiten de notenbalk vallen).
    function fitSvgToContent(svg) {
        var vb, bb, minY, maxY, hAttr, wAttr, scale, vx, vw, vy, vh, oldH, newH, par, ph;
        try {
            hAttr = parseFloat(svg.getAttribute('height'));
            wAttr = parseFloat(svg.getAttribute('width'));
            vb = svg.viewBox && svg.viewBox.baseVal;
            if (vb && vb.height > 0) { vx = vb.x; vy = vb.y; vw = vb.width; vh = vb.height; }
            else if (hAttr > 0 && wAttr > 0) { vx = 0; vy = 0; vw = wAttr; vh = hAttr; }   // abcjs 6.x zonder viewBox: eenheden zijn pixels
            else { return; }
            bb = svg.getBBox();
            minY = Math.min(vy, Math.floor(bb.y - 2));
            maxY = Math.max(vy + vh, Math.ceil(bb.y + bb.height + 2));
            // Ruim rekenen vanaf de basislijn van de teksten zelf: lettertypes verschillen per browser (Safari meet kleiner).
            Array.prototype.forEach.call(svg.querySelectorAll('.musictheory-notename, .musictheory-barnumber'), function(tx) {
                var ty = parseFloat(tx.getAttribute('y'));
                if (isNaN(ty)) { return; }
                minY = Math.min(minY, Math.floor(ty - 13));
                maxY = Math.max(maxY, Math.ceil(ty + 10));
            });
            if (minY === vy && maxY === vy + vh) { return; }
            scale = hAttr > 0 ? hAttr / vh : 1;
            oldH = hAttr > 0 ? hAttr : vh;
            newH = (maxY - minY) * scale;
            svg.setAttribute('viewBox', vx + ' ' + minY + ' ' + vw + ' ' + (maxY - minY));
            if (hAttr > 0) { svg.setAttribute('height', String(newH)); }
            if (svg.style && svg.style.height && /px$/.test(svg.style.height)) { svg.style.height = newH + 'px'; }
            // abcjs geeft het vak om het plaatje een vaste hoogte: die moet mee groeien, anders wordt het afgeknipt.
            par = svg.parentElement;
            if (par && par.style && par.style.height && /px$/.test(par.style.height)) {
                ph = parseFloat(par.style.height);
                par.style.height = (ph + (newH - oldH)) + 'px';
            }
            if (par && par.style && par.style.paddingBottom && /%$/.test(par.style.paddingBottom) && vw > 0) {
                par.style.paddingBottom = ((maxY - minY) / vw * 100) + '%';
            }
        } catch (e) { /* laat het plaatje zoals het is */ }
        svg.style.overflow = 'visible';
    }

    function swingAbc(abc, pct, ts, pos0, shift) {
        // ts: de maatsoort (tekst) of een rooster (maatwisselingen); shift: eenheden aftellen die vóór de muziek zijn gezet.
        pct = parseInt(pct, 10) || 0;
        if (pct <= 50 || pct > 80) { return abc; }
        if (/\(\d/.test(abc)) { return abc; }   // met antimetrische figuren (triolen enz.) geen swing
        var R = (ts && typeof ts === 'object' && !ts.uniform) ? ts : null, cfgTs = (ts && typeof ts === 'object') ? ts.tsAt(0) : ts;
        function spanOf(pos) {
            var t = R ? R.tsAt(R.idx(pos - (shift || 0))) : cfgTs;
            return parseInt(String(t).split('/')[1], 10) === 8 ? 4 : 8;
        }
        var m = /^K:[^\n]*\n/m.exec(abc);
        if (!m) { return abc; }
        var cut = m.index + m[0].length, head = abc.slice(0, cut), body = abc.slice(cut);
        var re = /\[[A-Za-z]:[^\]]*\]|([\^_=]*[A-Ga-g][,']*|z)(\d*)(-?)/g, t, toks = [], pos = pos0 || 0;
        while ((t = re.exec(body)) !== null) {
            if (t[1] === undefined) { continue; }   // [M:..] of [K:..]
            var d = t[2] === '' ? 1 : parseInt(t[2], 10);
            toks.push({s: t.index, e: re.lastIndex, p: t[1], d: d, tie: t[3] === '-', pos: pos});
            pos += d;
        }
        // Lengte van de eerste noot als breuk [teller, noemer] bij een onderverdeling van 8; samen is het altijd 8.
        var table = {55: [22, 5], 60: [24, 5], 67: [16, 3], 75: [6, 1]};
        var f = table[pct] || [8 * pct, 100];
        function fmt(n, dd, span) {   // n/dd, geschaald naar de onderverdeling (span / 8)
            var num = n * span, den2 = dd * 8, a = num, b = den2;
            while (b) { var r = a % b; a = b; b = r; }
            num /= a; den2 /= a;
            return String(num) + (den2 > 1 ? '/' + den2 : '');
        }
        var out = '', last = 0, i;
        for (i = 0; i < toks.length; i++) {
            var a1 = toks[i], b1 = toks[i + 1], span = spanOf(a1.pos), half = span / 2;
            var inb = R ? R.inbar(a1.pos - (shift || 0)) : a1.pos;
            if (b1 && a1.d === half && b1.d === half && inb % span === 0 && !a1.tie && !b1.tie) {
                out += body.slice(last, a1.s) + a1.p + fmt(f[0], f[1], span) + ' ' + b1.p + fmt(8 * f[1] - f[0], f[1], span);
                last = b1.e;
                i++;
            }
        }
        return head + out + body.slice(last);
    }

    /** Zet een volledige maat rust voor de muziek (het aftellen klinkt dan binnen dezelfde tijdlijn). */
    function withCountIn(abc, bar, lead, count) {
        // count (standaard aan): een volle maat aftellen; lead: de ongebruikte tellen van de opmaat (rust voor de eerste noot).
        var rest = count === false ? '' : decompose(bar).map(function(u) { return 'z' + u; }).join(' ') + ' | ';
        if (lead > 0) { rest += decompose(lead).map(function(u) { return 'z' + u; }).join(' ') + ' '; }
        return abc.replace(/^(K:[^\n]*\n)/m, function(m) { return m + rest; });
    }

    /**
     * Wanneer klinkt er een tik? measures = aantal maten muziek, bij aftellen komt daar een maat voor.
     * Tijden in seconden vanaf het begin; de eerste tel van elke maat krijgt een accent.
     */
    function clickPlan(o) {
        var plan = [], total = o.measures + (o.countIn ? 1 : 0), m, b, t, acc, off = o.off || 0;
        if (off > 0) {
            // Opmaat: de eerste muziekmaat begint 'off' eenheden voor de eerste noot. De tellen daarvoor klinken zachter (soft).
            var lens = o.beatLens || [], unit = o.unitSec, k, bars0 = o.countIn ? 1 : 0;
            for (m = 0; m < total; m++) {
                var cnt = o.countIn && m === 0, first = m === bars0;
                if (!cnt && !first && !o.click) { continue; }
                acc = 0;
                for (b = 0; b < lens.length; b++) {
                    k = (m * o.barUnits + acc) * unit;
                    if (cnt) {
                        plan.push({t: k, accent: b === 0});
                    } else if (first && acc < off) {
                        plan.push({t: k, accent: b === 0, soft: true});
                    } else if (o.click) {
                        plan.push({t: k, accent: b === 0});
                    }
                    acc += lens[b];
                }
            }
            return plan;
        }
        for (m = 0; m < total; m++) {
            var inCount = o.countIn && m === 0;
            if (!inCount && !o.click) { continue; }
            if (o.beatLens) {
                // Telverdeling met tellen van verschillende lengte: o.unitSec = seconden per 1/32, o.barUnits = lengte van de maat.
                acc = 0;
                for (b = 0; b < o.beatLens.length; b++) {
                    t = (m * o.barUnits + acc) * o.unitSec;
                    plan.push({t: t, accent: b === 0});
                    acc += o.beatLens[b];
                }
                continue;
            }
            for (b = 0; b < o.beatsPerMeasure; b++) {
                plan.push({t: (m * o.beatsPerMeasure + b) * o.beatSec, accent: b === 0});
            }
        }
        return plan;
    }


    /** Tikplan bij maatwisselingen: elke maat heeft zijn eigen tellen. Het aftellen is een maat van de eerste maatsoort. */
    function clickPlanR(o) {
        var R = o.R, plan = [], off = o.off || 0, unit = o.unitSec, base = o.countIn ? R.lenAt(0) : 0, j, b, acc, lens;
        // Tempowisselingen: de tijd van een plaats (1/32) in het maatraster volgt het tempo van elke maat; het aftellen klinkt in het eerste tempo.
        var vary = !!R.tempoVary, baseSec = vary ? base * R.unitSecAt(0) : base * unit;
        function tAt(g) { return vary ? R.secAt(g) : g * unit; }
        if (o.countIn) {
            lens = beatList(R.tsAt(0), R.grAt(0));
            acc = 0;
            for (b = 0; b < lens.length; b++) { plan.push({t: acc * (vary ? R.unitSecAt(0) : unit), accent: b === 0}); acc += lens[b]; }
        }
        for (j = 0; j < o.measures; j++) {
            lens = beatList(R.tsAt(j), R.grAt(j));
            acc = 0;
            for (b = 0; b < lens.length; b++) {
                if (j === 0 && off > 0 && acc < off) {
                    plan.push({t: baseSec + tAt(acc), accent: b === 0, soft: true});   // ongebruikte tellen van de opmaat
                } else if (o.click) {
                    plan.push({t: baseSec + tAt(R.startOf(j) + acc), accent: b === 0});
                }
                acc += lens[b];
            }
        }
        return plan;
    }

    var INSTRUMENT_KEY = 'qtypeSolfegeInstrument';
    var PC_NAMES = ['C', '^C', 'D', '^D', 'E', 'F', '^F', 'G', '^G', 'A', '^A', 'B'];

    /** MIDI-nummer => ABC-toon (met kruis voor zwarte toetsen), bv. 60 => "C", 73 => "^c'". */
    function midiToAbc(m) {
        var name = PC_NAMES[((m % 12) + 12) % 12], oct = Math.floor(m / 12) - 1;
        var acc = name.length > 1 ? '^' : '', letter = name.charAt(name.length - 1), i, out;
        if (oct >= 5) {
            out = letter.toLowerCase();
            for (i = 5; i < oct; i++) { out += "'"; }
        } else {
            out = letter;
            for (i = oct; i < 4; i++) { out += ','; }
        }
        return acc + out;
    }

    /** Zet de gekozen instrument-keuze in de ABC (na de K:-regel). Percussie: kanaal 10 en een vaste slagwerktoon. */
    function applyInstrument(abc, inst) {
        if (!inst) { return abc; }
        var dir, out = abc;
        if (inst.note !== undefined) {
            dir = '%%MIDI channel 10';
            out = out.replace(/B(?=\d)/g, midiToAbc(inst.note));
        } else if (inst.program !== undefined) {
            dir = '%%MIDI program ' + inst.program;
        } else {
            return abc;
        }
        return out.replace(/^(K:[^\n]*\n)/m, function(m) { return m + dir + '\n'; });
    }

    /** Eenvoudige terugvaltoon als er geen soundfont beschikbaar is. */
    function fallbackTone(ctx, midi) {
        var t = ctx.currentTime, f = 440 * Math.pow(2, (midi - 69) / 12);
        var osc = ctx.createOscillator(), g = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.value = f;
        g.gain.setValueAtTime(0.0001, t);
        g.gain.exponentialRampToValueAtTime(0.5, t + 0.01);
        g.gain.exponentialRampToValueAtTime(0.0001, t + 0.7);
        osc.connect(g);
        g.connect(ctx.destination);
        osc.start(t);
        osc.stop(t + 0.75);
    }

    /** Woodblock-achtige tik, opgebouwd uit twee korte klanken (geen geluidsbestanden nodig). */
    function woodblock(ctx, bus, when, accent, soft) {
        var f = soft ? (accent ? 800 : 640) : (accent ? 1250 : 950);   // soft: de ongebruikte tellen van een opmaat, lager en zachter
        function tone(type, freq, peak, decay) {
            var osc = ctx.createOscillator(), g = ctx.createGain();
            osc.type = type;
            osc.frequency.setValueAtTime(freq, when);
            g.gain.setValueAtTime(0.0001, when);
            g.gain.exponentialRampToValueAtTime(peak, when + 0.002);
            g.gain.exponentialRampToValueAtTime(0.0001, when + decay);
            osc.connect(g);
            g.connect(bus);
            osc.start(when);
            osc.stop(when + decay + 0.02);
        }
        tone('sine', f, soft ? 0.45 : 0.9, soft ? 0.06 : 0.09);
        if (!soft) { tone('triangle', f * 2.7, 0.5, 0.03); }
    }

    /** Speelt een enkele toon (MIDI-nummer) met het gegeven instrument; zonder soundfont een eenvoudige toon. */
    function playNote(midi, inst, soundFontUrl) {
        try {
            var ctx = sharedAudioContext();
            var resumed = ctx.state === 'suspended' && ctx.resume ? ctx.resume() : null;
            var api = w.ABCJS && w.ABCJS.synth;
            if (!api || typeof api.CreateSynth !== 'function') { fallbackTone(ctx, midi); return; }
            var use = (inst && inst.program !== undefined) ? inst : null;
            var abc = applyInstrument('X:1\nM:4/4\nL:1/4\nQ:1/4=100\nK:C\n' + midiToAbc(midi) + '2 |\n', use);
            var vis = parseTune(abc);
            if (!vis) { fallbackTone(ctx, midi); return; }
            var synth = new api.CreateSynth();
            var opts = {visualObj: vis, audioContext: ctx, millisecondsPerMeasure: 2400};
            // Factor 1: abcjs 6.x past bij zijn eigen internetmap zelf factor 3 toe, en dat clipt bij akkoorden.
            opts.options = {soundFontVolumeMultiplier: 1};
            if (soundFontUrl) { opts.soundFontUrl = soundFontUrl; opts.options.soundFontUrl = soundFontUrl; }
            Promise.resolve(resumed).then(function() { return synth.init(opts); })
                .then(function() { return synth.prime(); })
                .then(function() { synth.start(); })
                .catch(function() { fallbackTone(ctx, midi); });
        } catch (e) { /* geen geluid is geen ramp */ }
    }

    function Solfege(cfg) {
        this.cfg = cfg;
        this.poly = cfg.polyHook || null;   // meerstemmig (poly.js): tekent de hele partituur in plaats van één balk
        this.root = document.getElementById(cfg.id);
        hideTempoMarks(this.root, cfg.tempoMarks === false);   // de leerling ziet de tempo-aanduiding alleen als de docent dat wil
        this.input = document.getElementById(cfg.inputname);
        if (!this.root || !this.input) { return; }
        registerTempo(cfg, null);   // tempo-regelaar van de leerling: bewaart het tempo van de vraag voordat het rooster wordt gemaakt
        this.R = makeRoster(cfg);   // maatrooster: lengte, maatsoort en telverdeling per maat (één maatsoort zonder wisselingen)
        cfg._roster = this.R;
        if (cfg.tempoAdjust) { var selfR = this; registerTempo(cfg, function(f) { selfR.R.ts = 1 / f; }); }
        this.bar = this.R.lenAt(0);   // lengte van de eerste maat (de opmaat hoort bij de eerste maatsoort)
        // Opmaat: de muziek begint 'lead' eenheden voorbij het begin van de eerste maat; alle maatrekenwerk telt dat erbij op.
        this.pickup = parseInt(cfg.pickup, 10) || 0;
        this.off = (this.pickup > 0 && this.pickup < this.bar) ? this.bar - this.pickup : 0;
        cfg.lead = this.off;
        this.mini = !!cfg.mini;   // klein invoerbalkje (opmaatlengte in het formulier): geen geluidsbalk, geen toetsenbordkoppeling
        // Totale lengte: de volle maten in het raster (bij een opmaat vanaf rastermaat 1); bij het einde van het stuk is de laatste maat korter.
        this.max = cfg.maxUnits ? cfg.maxUnits : (this.R.startOf(cfg.measurecount + (this.off > 0 ? 1 : 0)) - ((this.off > 0 && cfg.pickupEnd) ? this.pickup : 0) - this.off);
        this.events = [];
        this.sel = null;          // aangeklikte noot: {gi, li} (gi = lege plek, li = index van de noot in die lijst)
        this.insertMode = false;  // false = overschrijven, true = invoegen
        this.shiftDown = false;   // Shift houdt de andere stand tijdelijk vast
        this.hit = [];
        this.tupSpan = 8;         // tijd waarin een nieuwe antimetrische figuur valt (in 1/32)
        var tot = 0, self = this;
        // Lege plekken voor de leerling: [[begin, eind], ...] in 1/32. Zonder lege plekken werkt alles zoals altijd.
        this.gaps = (cfg.gaps || []).filter(function(g) { return g && g.length === 2 && g[1] > g[0]; });
        this.gapMode = this.gaps.length > 0;
        if (this.gapMode) {
            this.initGaps();
        } else {
            parse(cfg.initial).some(function(e) {
                if (tot + e.dur > self.max) { return true; }
                self.events.push(e);
                tot += e.dur;
                return false;
            });
            // Maatwisselingen: noten uit een eerdere opgave kunnen over de nieuwe maatstrepen heen lopen; die worden gesplitst.
            if (!this.R.uniform && this.events.length) { this.events = this.layoutLns(this.toLns({list: this.events, start: 0}), 0); }
        }
        this.synths = {};
        this.bars = {};
        this.audio = {};
        this.beatLens = beatList(cfg.timesignature, cfg.beatgrouping);
        this.beatsPerMeasure = this.beatLens.length;
        // Aftellen: 0 = uit, 1 = aan, 2 = aan maar de leerling kan het uitzetten. Tik: aan/uit.
        this.countInMode = parseInt(cfg.countIn, 10) || 0;
        this.clickOn = !!cfg.click;
        // Limieten: 0 = onbeperkt, -1 = niet toegestaan (alleen bij het antwoord).
        this.limits = {exercise: parseInt(cfg.maxPlaysExercise, 10) || 0, answer: parseInt(cfg.maxPlaysAnswer, 10) || 0};
        this.plays = {exercise: parseInt(cfg.playsExercise, 10) || 0, answer: parseInt(cfg.playsAnswer, 10) || 0};
        if (this.poly && this.poly.attach) { this.poly.attach(this); }
        this.build();
        this.redraw();
    }

    Solfege.prototype.header = function() {
        var k = this.cfg.melodic ? 'K:' + (this.cfg.key || 'C') : 'K: style=rhythm';
        return 'X:1\nM:' + this.cfg.timesignature + '\nL:1/32\n' + (this.R.tempoVary ? 'Q:' + qMark(this.R.tempoAt(0), this.R.mu) + '\n' : '') + k + '\n';
    };

    /** Notentekst met de noten per groep aan elkaar (balken), alleen voor de weergave. */
    Solfege.prototype.beamed = function(body) {
        return breakLines(beamify(body, this.R, null, this.off), this.cfg.measuresperline, this.off > 0);
    };

    Solfege.prototype.total = function() {
        return this.events.reduce(function(s, e) { return s + e.dur; }, 0);
    };

    /** Tekst van het antwoord. Een nog lege plek is 'x'; bij display = true een gewone rust (voor tekenen en afspelen). */
    Solfege.prototype.serialise = function(display) {
        var acc = this.off, out = [], R = this.R, pend = null;
        this.events.forEach(function(e) {
            if (pend) { out.push(pend); pend = null; }   // maatwisseling: de nieuwe maatsoort staat vlak voor de eerste noot van de maat
            out.push(eventToken(e, display));
            acc += e.dur;
            if (R.inbar(acc) === 0) {
                out.push('|');
                if (display) { pend = barMarks(R, R.idx(acc)); }
            }
        });
        return out.join(' ');
    };

    // ---- UI ------------------------------------------------------------------------

    // ---- Limiet op het aantal keer afspelen -----------------------------------------

    /** Vraagt de server om een afspeelbeurt. Bij 'exercise' geeft de server ook de ABC-tekst mee. */
    Solfege.prototype.requestPlay = function(key) {
        var cfg = this.cfg, body = new URLSearchParams();
        body.set('sesskey', cfg.sesskey);
        body.set('usageid', cfg.usageid);
        body.set('slot', cfg.slot);
        body.set('kind', key);
        return fetch(cfg.serverUrl, {
            method: 'POST', credentials: 'same-origin', headers: {'Accept': 'application/json'}, body: body
        }).then(function(r) { return r.json(); });
    };

    Solfege.prototype.updateLimitUi = function(key) {
        var btn = key === 'exercise' ? this.playBtn : this.ansBtn;
        var info = key === 'exercise' ? this.infoEx : this.infoAns;
        var lim = this.limits[key];
        if (!btn || !info) { return; }
        if (lim <= 0) { info.textContent = ''; btn.disabled = false; return; }
        var left = Math.max(0, lim - this.plays[key]);
        var s = this.cfg.strings;
        info.textContent = left > 0 ? fmt(s.playsleft, {left: left, max: lim}) : fmt(s.playsnone, {max: lim});
        btn.disabled = (left === 0 && !this.synths[key]);
    };

    Solfege.prototype.countInActive = function() {
        if (this.countInMode === 1) { return true; }
        if (this.countInMode === 2) { return this.countToggle ? this.countToggle.checked : true; }
        return false;
    };

    Solfege.prototype.buildCountToggle = function(parent) {
        var lbl = el('label', {style: 'margin-left:12px'}, parent);
        this.countToggle = el('input', {type: 'checkbox', checked: 'checked'}, lbl);
        lbl.appendChild(document.createTextNode(' ' + this.cfg.strings.countin_short));
    };

    /** Zet de nog geplande tikken van deze beurt stil (het audiocontext zelf blijft open). */
    Solfege.prototype.stopClicks = function(key) {
        if (this.audio[key]) {
            try { this.audio[key].disconnect(); } catch (e) { /* niets */ }
            this.audio[key] = null;
        }
    };

    Solfege.prototype.build = function() {
        var self = this, s = this.cfg.strings;
        this.root.innerHTML = '';

        // Volumeregelaar: geldt voor alle geluid op de pagina en wordt onthouden.
        // Geluidsbalk: volume en instrument op één rij, zoals de knoppenbalk van de andere vraagtypes.
        var bar = el('div', {style: 'display:flex;flex-wrap:wrap;align-items:center;gap:6px 20px;margin:4px 0 10px' + (this.mini ? ';display:none' : '')}, this.root);
        var volRow = el('div', {}, bar);
        volRow.appendChild(document.createTextNode(s.volume + ' '));
        var slider = el('input', {type: 'range', min: '0', max: '100', step: '5', value: String(currentVolume()),
                                  title: s.volume, 'aria-label': s.volume, style: 'vertical-align:middle;width:140px'}, volRow);
        slider.addEventListener('input', function() { setVolume(parseInt(slider.value, 10)); });
        (w.qtypeSolfegeSliders = w.qtypeSolfegeSliders || []).push(slider);
        if (this.cfg.tempoAdjust && !this.cfg.readonly) { tempoRow(bar, this.cfg, null); }   // tempo (alleen als de docent het toestaat)

        // Instrumentkeuze (alleen als de docent er meer dan een heeft aangeboden).
        var insts = this.cfg.instruments || [];
        this.inst = insts.length ? insts[0] : null;
        insts.forEach(function(it) { if (it.value === self.cfg.defaultInstrument) { self.inst = it; } });
        try {
            var saved = w.localStorage.getItem(INSTRUMENT_KEY);
            insts.forEach(function(it) { if (it.value === saved) { self.inst = it; } });
        } catch (e) { /* niets */ }
        if (insts.length > 1) {
            var instRow = el('div', {}, bar);
            instRow.appendChild(document.createTextNode(s.instrument + ' '));
            var sel = el('select', {title: s.instrument, 'aria-label': s.instrument}, instRow);
            insts.forEach(function(it) {
                var o = el('option', {value: it.value, text: it.label}, sel);
                if (self.inst && it.value === self.inst.value) { o.selected = true; }
            });
            sel.addEventListener('change', function() {
                insts.forEach(function(it) { if (it.value === sel.value) { self.inst = it; } });
                try { w.localStorage.setItem(INSTRUMENT_KEY, sel.value); } catch (e) { /* niets */ }
            });
        }

        if (this.cfg.exercise !== false && this.limits.exercise !== -1) {
            var ex = el('div', {}, this.root);
            el('strong', {text: s.exercise + ' '}, ex);
            this.playBtn = el('button', {type: 'button', text: s.play, 'class': 'btn btn-secondary'}, ex);
            this.playBtn.addEventListener('click', function() {
                self.toggle('exercise', self.cfg.abc, self.playBtn, s.play);
            });
            this.infoEx = el('span', {style: 'margin-left:8px'}, ex);
            if (this.countInMode === 2) { this.buildCountToggle(ex); }
            el('hr', {}, this.root);
        }
        this.noAudio = el('div', {text: s.noaudio, style: 'display:none;color:#b00'}, this.root);

        if (this.cfg.exercise !== false) {
            el('strong', {text: s.youranswer}, this.root);
        }
        // De notenbalk staat op een wit vlak met een dunne rand, zoals bij de andere vraagtypes.
        this.out = el('div', {style: 'background:#fff;border:1px solid #ccc;padding:6px 10px;margin:6px 0 10px;max-width:760px;overflow-x:auto'}, this.root);

        if (!this.cfg.readonly) {
            this.out.style.cursor = 'pointer';
            // Een dubbelklik herkennen we zelf: de eerste klik tekent de balk opnieuw, waardoor de browser geen dblclick meer meldt.
            this.out.addEventListener('click', function(ev) {
                var now = Date.now(), lc = self.lastClick;
                if (lc && now - lc.t < 400 && Math.abs(ev.clientX - lc.x) < 8 && Math.abs(ev.clientY - lc.y) < 8 && !self.drawMode(ev)) {
                    self.lastClick = null;
                    self.onOutDbl(ev);
                    return;
                }
                self.lastClick = {t: now, x: ev.clientX, y: ev.clientY};
                self.onOutClick(ev);
            });
            this.buildSpotGuide();
        }
        if (this.gapMode) {
            el('div', {text: s.gaps_legend, style: 'margin:-4px 0 8px'}, this.root);
        }
        if (this.cfg.wrong && this.cfg.wrong.length) {
            el('div', {text: s.wrong_legend, style: 'color:#d32f2f;font-size:90%;margin:-4px 0 8px'}, this.root);
        }
        if (!this.cfg.readonly) {
            this.buildToolbar();
            if (!this.mini) {
                registerBackspace(this);
                registerMidi(this);
            }
        }

        if (this.limits.answer !== -1) {
            this.ansWrap = el('div', {}, this.root);
            this.ansBtn = el('button', {type: 'button', text: s.playanswer, 'class': 'btn btn-secondary'}, this.ansWrap);
            this.ansBtn.addEventListener('click', function() {
                self.toggle('answer', self.poly ? self.poly.playAbc(self) : self.header() + self.serialise(true), self.ansBtn, s.playanswer);
            });
            this.infoAns = el('span', {style: 'margin-left:8px'}, this.ansWrap);
        }

        if (this.cfg.correct) {
            el('hr', {}, this.root);
            el('strong', {text: s.correctanswer}, this.root);
            var c = el('div', {style: 'background:#fff;border:1px solid #ccc;padding:6px 10px;margin:6px 0 10px;max-width:760px;overflow-x:auto'}, this.root);
            var ctunes = w.ABCJS.renderAbc(c, this.header() + this.beamed(this.R.uniform ? this.cfg.correct : displayBody(this.cfg.correct, this.R, this.off)), {scale: 1, staffwidth: fitWidth(c), add_classes: true});
            addBarNumbers(c, this.cfg.firstbar, this.cfg.measuresperline, this.cfg.namePos === 'above' ? 12 : 0, this.off > 0);
            addNoteNames(c, ctunes && ctunes[0], parse(this.cfg.correct), this.cfg);
        }
        this.updateLimitUi('exercise');
        this.updateLimitUi('answer');
    };

    /**
     * Knop met een plaatje. Staat er een ABC-fragment bij (abc), dan wordt de knop met abcjs getekend, in
     * dezelfde notatiestijl als de vragen; zonder abcjs of zonder fragment wordt het PNG-plaatje gebruikt.
     * opts.clef: toon een G-sleutel in plaats van een noot; opts.cross: zet er een rood kruis doorheen.
     * Het teken staat in het midden en alle knoppen zijn even groot.
     */
    // Afmetingen van de knoppen met tekens (in eenheden van abcjs; de notenbalk is 32 hoog).
    // ICON_SCALE bepaalt hoe groot alles getekend wordt: 0.65 = compact, 0.8 = groter (het bijsnijden blijft hetzelfde).
    var ICON_SCALE = 0.8;
    var ICON_W = 46;             // breedte (en lengte van de notenbalklijnen)
    var ICON_TOP = -2;           // beginhoogte ten opzichte van de bovenste notenbalklijn
    var ICON_H_RHYTHM = 48;      // hoogte vanaf ICON_TOP: net voorbij de langste stok (ritme)
    var ICON_H_MELODIC = 52;     // idem bij melodie, waar de noot lager staat

    Solfege.prototype.button = function(parent, img, handler, label, abc, opts) {
        var b = el('button', {type: 'button', title: label || ''}, parent), drawn = false;
        opts = opts || {};
        if (abc && w.ABCJS) {
            try {
                var k = opts.clef ? 'K:C clef=treble' : (this.cfg.melodic ? 'K:C clef=none' : 'K: style=rhythm clef=none');
                var d = el('span', {style: 'display:block;line-height:0;pointer-events:none'}, b);
                w.ABCJS.renderAbc(d, 'X:1\nM:none\nL:1/32\n' + k + '\n' + abc,
                    {scale: 1, staffwidth: ICON_W, paddingtop: 0, paddingbottom: 0, paddingleft: 0, paddingright: 0, add_classes: true});
                var svg = d.querySelector('svg');
                drawn = !!svg;
                if (drawn) {
                    flattenStaffWrapper(svg);
                    var staff = svg.querySelector('g'), st = staffLines(svg), top = 1e9, bot = -1e9;
                    var sbb = staff.getBBox(), kids = [], gl = null, i, bb, c;
                    for (i = 0; i < st.length; i++) {
                        bb = st[i].getBBox();
                        top = Math.min(top, bb.y);
                        bot = Math.max(bot, bb.y + bb.height);
                        // Notenbalklijnen altijd even lang (abcjs maakt ze soms korter).
                        st[i].setAttribute('d', 'M0 ' + bb.y + 'L' + ICON_W + ' ' + bb.y + 'L' + ICON_W + ' ' + (bb.y + bb.height) +
                            'L0 ' + (bb.y + bb.height) + 'Z');
                    }
                    sbb = {x: 0, y: sbb.y, width: ICON_W, height: sbb.height};
                    var ns = 'http://www.w3.org/2000/svg';
                    if (opts.grey) {
                        // Noten grijs, zodat de punt of de verbindingsboog opvalt.
                        var nn = svg.querySelectorAll('.abcjs-note');
                        for (i = 0; i < nn.length; i++) {
                            nn[i].setAttribute('fill', '#a8a8a8');
                            nn[i].setAttribute('stroke', '#a8a8a8');
                        }
                    }
                    if (opts.dot && nn && nn.length) {
                        bb = nn[0].getBBox();
                        var dotEl = document.createElementNS(ns, 'circle');
                        dotEl.setAttribute('cx', bb.x + bb.width + 7);
                        dotEl.setAttribute('cy', bb.y + 2.5);
                        dotEl.setAttribute('r', 2.4);
                        dotEl.setAttribute('fill', '#000');
                        svg.appendChild(dotEl);
                    }
                    // Het teken (alles behalve de notenbalk) naar het midden van de notenbalk schuiven.
                    for (i = 0; i < svg.children.length; i++) {
                        c = svg.children[i];
                        if (c === staff || /^(title|style)$/i.test(c.tagName)) { continue; }
                        kids.push(c);
                        if (c.tagName.toLowerCase() !== 'rect' && c.getBBox && String(c.getAttribute('class') || '').indexOf('top-of-system') < 0) {
                            bb = c.getBBox();
                            if (bb.width > 0 && bb.height > 0) {
                                gl = gl ? {x0: Math.min(gl.x0, bb.x), x1: Math.max(gl.x1, bb.x + bb.width),
                                           y0: Math.min(gl.y0, bb.y), y1: Math.max(gl.y1, bb.y + bb.height)}
                                        : {x0: bb.x, x1: bb.x + bb.width, y0: bb.y, y1: bb.y + bb.height};
                            }
                        }
                    }
                    var cx = sbb.x + sbb.width / 2, cy0 = (top + bot) / 2, k = opts.scale || 1;
                    var gcx = gl ? (gl.x0 + gl.x1) / 2 : cx, gcy = gl ? (gl.y0 + gl.y1) / 2 : cy0;
                    var grp = document.createElementNS(ns, 'g');
                    // Het teken naar het midden schuiven (en eventueel kleiner maken); een sleutel ook verticaal op de balk centreren.
                    grp.setAttribute('transform', 'translate(' + cx + ',' + (opts.scale ? cy0 : 0) + ') scale(' + k + ') translate(' +
                        (-gcx) + ',' + (opts.scale ? -gcy : 0) + ')');
                    kids.forEach(function(n) { grp.appendChild(n); });
                    svg.appendChild(grp);
                    if (opts.cross) {
                        var cy = cy0, r = 11, X = document.createElementNS(ns, 'path');
                        X.setAttribute('d', 'M' + (cx - r) + ' ' + (cy - r) + 'L' + (cx + r) + ' ' + (cy + r) +
                            'M' + (cx + r) + ' ' + (cy - r) + 'L' + (cx - r) + ' ' + (cy + r));
                        X.setAttribute('stroke', '#d32f2f');
                        X.setAttribute('stroke-width', '3.5');
                        X.setAttribute('stroke-linecap', 'round');
                        X.setAttribute('fill', 'none');
                        svg.appendChild(X);
                    }
                    if (opts.bracket) {
                        // Noten zonder balk: haak met het getal erin, netjes onder de noten (abcjs tekent die boven de balk, buiten beeld).
                        var tp = grp.querySelectorAll('.abcjs-triplet'), nt = grp.querySelectorAll('.abcjs-note'), x0 = 1e9, x1 = -1e9, yb = -1e9, j;
                        for (j = 0; j < tp.length; j++) { tp[j].parentNode.removeChild(tp[j]); }
                        for (j = 0; j < nt.length; j++) {
                            bb = nt[j].getBBox();
                            x0 = Math.min(x0, bb.x); x1 = Math.max(x1, bb.x + bb.width); yb = Math.max(yb, bb.y + bb.height);
                        }
                        if (x1 > x0) {
                            var fx0 = cx + k * (x0 - gcx), fx1 = cx + k * (x1 - gcx), ly = yb + 9, mx = (fx0 + fx1) / 2, gap = 7;
                            var br = document.createElementNS(ns, 'path');
                            br.setAttribute('d', 'M' + fx0 + ' ' + (ly - 5) + 'L' + fx0 + ' ' + ly + 'L' + (mx - gap) + ' ' + ly +
                                'M' + (mx + gap) + ' ' + ly + 'L' + fx1 + ' ' + ly + 'L' + fx1 + ' ' + (ly - 5));
                            br.setAttribute('stroke', '#000');
                            br.setAttribute('stroke-width', '1.4');
                            br.setAttribute('fill', 'none');
                            svg.appendChild(br);
                            var tx = document.createElementNS(ns, 'text');
                            tx.setAttribute('x', mx);
                            tx.setAttribute('y', ly + 4);
                            tx.setAttribute('text-anchor', 'middle');
                            tx.setAttribute('font-size', '12');
                            tx.setAttribute('font-weight', 'bold');
                            tx.setAttribute('stroke', 'none');
                            tx.setAttribute('font-family', 'sans-serif');
                            tx.textContent = String(opts.bracket);
                            svg.appendChild(tx);
                        }
                    }
                    var vh = this.cfg.melodic ? ICON_H_MELODIC : ICON_H_RHYTHM;
                    svg.setAttribute('viewBox', sbb.x + ' ' + (top + ICON_TOP) + ' ' + sbb.width + ' ' + vh);
                    // Alles even sterk verkleind: noten en tekens blijven onderling even groot.
                    var sw = Math.round(sbb.width * ICON_SCALE), sh = Math.round(vh * ICON_SCALE);
                    svg.setAttribute('width', sw);
                    svg.setAttribute('height', sh);
                    svg.style.cssText = 'width:' + sw + 'px;height:' + sh + 'px;display:block';
                    b.style.cssText = 'padding:0;vertical-align:top;display:inline-block;width:' + (sw + 10) + 'px;' +
                        'height:' + (sh + 4) + 'px;box-sizing:border-box;text-align:center';
                    svg.style.margin = '0 auto';
                    d.style.height = sh + 'px';   // abcjs laat de omhullende span te hoog; anders komt de naam te ver onder het plaatje
                    b.setAttribute('aria-label', label || img || '');
                } else {
                    b.removeChild(d);
                }
            } catch (e) { drawn = false; if (d && d.parentNode === b) { b.removeChild(d); } }
        }
        if (!drawn) {
            if (img) {
                el('img', {src: this.cfg.imgbase + img + '.png', alt: label || img}, b);
            } else {
                b.textContent = label;
            }
        }
        if (opts.caption && !opts.always && this.cfg.showLabels !== true) {
            b.removeAttribute('title');            // geen zweeftekst als de namen uit staan; wel voor schermlezers
            b.setAttribute('aria-label', label || '');
        }
        if (opts.gapBefore) { b.style.marginLeft = '10px'; }
        if (opts.caption && (opts.always || this.cfg.showLabels === true) && (drawn || img)) {
            var ic = b.querySelector('svg');
            addCaption(b, opts.caption, ic ? parseInt(ic.getAttribute('width'), 10) : 40, ic ? parseInt(ic.getAttribute('height'), 10) : 38);
        }
        b.addEventListener('click', handler);
        return b;
    };

    /** Zet een korte naam onder het plaatje op een knop (de knop wordt dan hoger en zo breed als nodig). */
    function addCaption(b, text, sw, sh) {
        var c = el('span', {style: 'display:block;font-size:' + (text.length > 12 ? '10' : '11') + 'px;line-height:1.2;margin:3px 0 2px;' +
            'pointer-events:none;white-space:normal;min-height:2.4em'}, b), wd = Math.max(78, sw + 12);
        c.textContent = text.replace('Verbindingsboog', 'Verbindings\u00adboog');
        // Alle knoppen met een naam even breed; ruimte voor plaatje plus twee regels tekst.
        b.style.width = wd + 'px';
        b.style.minWidth = wd + 'px';
        b.style.maxWidth = wd + 'px';
        b.style.height = ((sh || 38) + 46) + 'px';
        b.style.padding = '0 2px';
        b.style.boxSizing = 'border-box';
        b.style.overflow = 'visible';
        return c;
    }

    Solfege.prototype.selectDur = function(d) {
        var self = this;
        this.selDur = d;
        Object.keys(this.noteButtons).forEach(function(k) {
            var b = self.noteButtons[k], on = parseInt(k, 10) === d;
            b.style.outline = on ? '3px solid #0f6cbf' : '';
            b.style.outlineOffset = on ? '1px' : '';
            b.style.position = on ? 'relative' : '';   // boven de buurknoppen, zodat het hele kader zichtbaar is
            b.style.zIndex = on ? '2' : '';
            b.style.background = on ? '#dcecfa' : '';
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    };

    Solfege.prototype.buildToolbar = function() {
        var self = this, s = this.cfg.strings, tb = el('div', {style: 'margin:5px 0'}, this.root), row;
        this.tbEl = tb;
        var melodic = !!this.cfg.melodic;
        this.pitch = 'B';              // ritmevragen: alle noten staan op één toonhoogte
        this.noteButtons = {};

        row = el('div', {style: 'margin:5px 0'}, tb);
        var used = this.cfg.usedButtons || null;     // null = alle knoppen; anders de lijsten notes, rests, dot, tie
        var showNote = function(d) { return !used || used.notes.indexOf(d) >= 0; };
        var showRest = function(d) { return !used || used.rests.indexOf(d) >= 0; };
        [32, 16, 8, 4, 2, 1].forEach(function(d) {
            if (!showNote(d)) { return; }
            // Melodie: de nootwaarde wordt gekozen (kader) en de noot komt met een klik op de piano.
            // Ritme: een klik voegt de noot direct toe.
            self.noteButtons[d] = self.button(row, NOTE_IMG[d], function() {
                if (melodic) { self.selectDur(d); } else { self.lastDur = d; self.add(d, false); }
            }, s['dur_' + d], (melodic ? 'B' : 'c') + d, {caption: s['cap_dur_' + d]});
        });
        if (!used || used.dot) {
            this.dotBtn = this.button(row, 'NootMetPunt', function() { self.dot(); }, s.btn_dot, (melodic ? 'B' : 'c') + '8', {grey: true, dot: true, caption: s.btn_dot});
            this.setDotMode(!!this.dotOn);
        }
        if (!used || used.tie) { this.button(row, 'Verbindingsboog', function() { self.tie(); }, s.btn_tie, (melodic ? 'B8-B8' : 'c8-c8'), {grey: true, caption: s.btn_tie}); }
        this.button(row, 'WisNoot', function() { self.removeLast(); }, s.btn_delete, (melodic ? 'B' : 'c') + '4', {cross: true, caption: s.btn_delete, always: true, gapBefore: true});
        this.button(row, 'WisBalk', function() { self.clearAll(); }, s.btn_clear, 'x4', {clef: true, cross: true, scale: 0.6, caption: s.btn_clear, always: true});
        this.buildModeButton(row);

        row = el('div', {}, tb);
        [32, 16, 8, 4, 2, 1].forEach(function(d) {
            if (!showRest(d)) { return; }
            self.button(row, REST_IMG[d], function() { self.add(d, true); }, s['cap_rest_' + d], 'z' + d, {caption: s['cap_rest_' + d]});
        });

        this.buildTupletRow(tb);

        if (melodic) {
            this.selectDur(!used || used.notes.indexOf(8) >= 0 ? 8 : (used.notes[0] || 8));
            this.buildPiano(tb);
        }
    };

    /** Toonsoort (en voortekens) van de maat waarin plaats pos (in het maatraster) valt; zonder pos: waar de volgende noot komt. */
    Solfege.prototype.keyAtPos = function(pos) {
        return barKey(this.cfg, this.R, this.R.idx(pos === undefined ? this.total() + this.off : pos));
    };
    Solfege.prototype.keyaltAt = function(pos) { return keyAlterations(this.keyAtPos(pos)); };
    Solfege.prototype.flatKeyAt = function(pos) { return (KEY_SIGNATURES[this.keyAtPos(pos)] || 0) < 0; };

    Solfege.prototype.spell = function(midi, pos) {
        return spellKey(midi, this.keyaltAt(pos), this.flatKeyAt(pos), this.spellSel ? this.spellSel.value : '');
    };

    Solfege.prototype.buildPiano = function(parent) {
        var self = this, s = this.cfg.strings, cfg = this.cfg;
        this.keyalt = keyAlterations(cfg.key || 'C');
        this.flatKey = (KEY_SIGNATURES[cfg.key || 'C'] || 0) < 0;
        // Het klavier heeft precies het gekozen bereik.
        var ext = 0;
        var lo = baseMidi(cfg.pitchlow || 'C,') - ext, hi = baseMidi(cfg.pitchhigh || "c'") + ext, t;
        if (hi < lo) { t = lo; lo = hi; hi = t; }
        this.midiLo = lo;
        this.midiHi = hi;
        var wrap = el('div', {style: 'margin:8px 0'}, parent);
        this.midiHost = wrap;
        if (cfg.allowAccidentals) {
            var lbl = el('label', {style: 'display:block;margin-bottom:4px'}, wrap);
            lbl.appendChild(document.createTextNode(s.accidental + ': '));
            this.spellSel = el('select', {title: s.accidental}, lbl);
            [['', s.spelling_auto], ['^', '\u266F'], ['_', '\u266D']].forEach(function(o) {
                el('option', {value: o[0], text: o[1]}, self.spellSel);
            });
            this.spellSel.addEventListener('change', function() { if (self.piano) { self.piano.refresh(); } });
        }
        this.piano = buildPianoSvg(wrap, lo, hi, {
            names: cfg.pianoNames !== false,
            enabled: function(midi) { return cfg.allowAccidentals || !!diatonicSpelling(midi, self.keyaltAt()); },
            label: function(midi) { return keyName(self.spell(midi)); },
            title: function(midi) { return keyName(self.spell(midi)); },
            onKey: function(midi) {
                if (cfg.keySound !== false) { self.playKey(midi); }
                self.add(self.selDur, false, midi);
            }
        });
    };

    /** Laat de toon van een pianotoets horen (met het gekozen instrument; terugval: eenvoudige toon). */
    Solfege.prototype.playKey = function(midi) {
        playNote(midi, this.inst, this.cfg.soundFontUrl);
    };

    // ---- Bewerken ------------------------------------------------------------------

    Solfege.prototype.add = function(dur, rest, midi) {
        if (this.addSel(dur, rest, midi)) { return; }
        if (this.gapMode) { this.addGap(dur, rest, midi); return; }
        var self = this;
        dur = this.dotted(dur, this.max - this.total());
        if (this.total() + dur > this.max) { return; }
        var left = this.R.left(this.total() + this.off);
        // Over de maatstreep heen: splits en verbind met een boog.
        var parts = dur <= left ? [dur] : decompose(left).concat(decompose(dur - left));
        var spelling = (!rest && midi !== undefined) ? this.spell(midi) : null;
        parts.forEach(function(d, i) {
            var pitch = null;
            if (!rest) {
                // Per deel bepalen of een voorteken nodig is: na de maatstreep geldt de toonsoort weer.
                pitch = spelling ? pitchToken(spelling, self.events, self.R, function(p) { return self.keyaltAt(p); }, self.off) : self.pitch;
            }
            var ev = {rest: rest, pitch: pitch, dur: d, tie: !rest && i < parts.length - 1};
            if (spelling) { ev.base = abcBase(spelling.letter, spelling.alter, spelling.midi); ev.alt = spelling.alter; }
            self.events.push(ev);
        });
        if (this.spellSel) { this.spellSel.value = ''; if (this.piano) { this.piano.refresh(); } }
        this.redraw();
    };

    /** De puntknop: is er een noot geselecteerd, dan krijgt (of verliest) die een punt; anders zet de klik de punt-schakelaar aan of uit. */
    Solfege.prototype.dot = function() {
        if (this.dotSel()) { return; }
        this.setDotMode(!this.dotOn);
    };

    /** Punt-schakelaar: aan = elke nieuwe noot en rust die wordt ingevoerd krijgt een punt (blauw kader, net als de gekozen nootwaarde). */
    Solfege.prototype.setDotMode = function(on) {
        var b = this.dotBtn;
        this.dotOn = !!on;
        if (!b) { return; }
        b.style.outline = on ? '3px solid #0f6cbf' : '';
        b.style.outlineOffset = on ? '1px' : '';
        b.style.position = on ? 'relative' : '';
        b.style.zIndex = on ? '2' : '';
        b.style.background = on ? '#dcecfa' : '';
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
    };

    /** De duur met punt als de schakelaar aan staat en die erbij past (room = de nog beschikbare ruimte); anders de gewone duur. */
    Solfege.prototype.dotted = function(dur, room) {
        var g = dur * 3 / 2;
        if (!this.dotOn || dur % 2 !== 0 || g > room) { return dur; }
        return g;
    };

    Solfege.prototype.tie = function() {
        if (this.tieSel()) { return; }
        if (this.gapMode) { this.tieGap(); return; }
        var last = this.events[this.events.length - 1];
        if (last && !last.rest) { last.tie = !last.tie; this.redraw(); }
    };

    // ---- MIDI-keyboard ---------------------------------------------------------------------------------

    function midiReady(fn) {
        if (window.mtMidi) { fn(); return; }
        (window.mtMidiQueue = window.mtMidiQueue || []).push(fn);
        if (!window.mtMidiLoading) {
            window.mtMidiLoading = true;
            var sc = document.createElement('script');
            sc.async = true;
            sc.src = ((window.M && window.M.cfg && window.M.cfg.wwwroot) || '') + '/question/type/music/solfege/js/midi_input.js';
            document.head.appendChild(sc);
        }
    }

    function registerMidi(inst) {
        if (inst.cfg.readonly) { return; }
        midiReady(function() {
            window.mtMidi.register({
                el: inst.root,
                alive: function() { return document.body.contains(inst.root); },
                onNote: function(m) { inst.midiNote(m); }
            });
        });
    }

    /** Een noot van het MIDI-keyboard: melodie = die toon met de gekozen nootwaarde; ritme = een noot met de laatst gebruikte waarde. */
    Solfege.prototype.midiNote = function(m) {
        var cfg = this.cfg, dur, why, s = cfg.strings || {};
        dur = cfg.melodic ? this.selDur : (this.lastDur || 8);
        if (cfg.melodic) {
            if (!this.piano || m < this.midiLo || m > this.midiHi) {
                this.midiMessage((s.midi_range || '').replace('{lo}', this.midiName(this.midiLo)).replace('{hi}', this.midiName(this.midiHi)));
                return;
            }
            if (!(cfg.allowAccidentals || diatonicSpelling(m, this.keyaltAt()))) { this.midiMessage(s.midi_nokey || ''); return; }
        }
        // Past de noot nog? (Bij een selectie, gaten of antimetrische figuur beslist de gewone invoer zelf.)
        if (!this.gapMode && !this.selTarget() && this.total() + dur > this.max) {
            why = this.total() >= this.max ? (cfg.measurecount === 1 ? s.midi_full1 : s.midi_full) : s.midi_nofit;
            this.midiMessage(why || '');
            return;
        }
        this.midiMessage('');
        if (cfg.melodic) {
            if (cfg.keySound !== false) { this.playKey(m); }
            this.add(this.selDur, false, m);
        } else {
            this.add(dur, false);
        }
    };

    /** Naam van een MIDI-toon met octaaf, bv. C4 of F\u266F3. */
    Solfege.prototype.midiName = function(m) {
        var sp = this.spell(m);
        return sp.letter + (sp.alter > 0 ? '\u266F' : (sp.alter < 0 ? '\u266D' : '')) + (Math.floor(m / 12) - 1);
    };

    /** Korte melding onder het klavier (of onder de knoppen bij ritme) als een MIDI-toon niet kan; leeg = weghalen. */
    Solfege.prototype.midiMessage = function(text) {
        var self = this, host = this.midiHost || this.tbEl || this.root;
        if (!this.midiMsg) {
            this.midiMsg = el('div', {role: 'status', style: 'display:none;color:#b3261b;font-size:90%;margin:2px 0 6px'}, host);
        }
        clearTimeout(this.midiMsgTimer);
        this.midiMsg.textContent = text || '';
        this.midiMsg.style.display = text ? '' : 'none';
        if (text) { this.midiMsgTimer = setTimeout(function() { self.midiMessage(''); }, 4000); }
    };

    // ---- Pijltjestoetsen: toonhoogte van de geselecteerde noot ----------------------------------------

    /** MIDI-nummer van een noot in de lijst (grondtoon plus verhoging), of null. */
    function lnMidi(ln, keyalt) {
        var m, base = ln.base, alt = ln.alt;
        if (base === undefined && ln.pitch && (m = /^([\^_=]*)([A-Ga-g])([,']*)$/.exec(ln.pitch))) {
            base = m[2] + m[3];
            alt = m[1] === '' ? keyalt[m[2].toUpperCase()] : ((m[1].indexOf('=') >= 0) ? 0 : (m[1].split('^').length - 1) - (m[1].split('_').length - 1));
        }
        if (!base || alt === undefined) { return null; }
        return baseMidi(base) + alt;
    }

    /**
     * Verplaatst de geselecteerde noot. dir = +1 (omhoog) of -1; mode: 'dia' (volgende toon van de toonladder),
     * 'semi' (halve toon) of 'oct' (octaaf). Geeft true als de toets bij een geselecteerde noot hoorde (ook aan de rand van het bereik).
     */
    Solfege.prototype.shiftSel = function(dir, mode) {
        var t = this.selTarget(), ln, cur, m, k, sp, lns;
        if (!t || !this.cfg.melodic || this.cfg.readonly || !this.keyalt) { return false; }
        if (t.li >= t.lns.length) { return false; }
        lns = t.lns;
        ln = lns[t.li];
        if (ln.rest || ln.blank || ln.g) { return false; }
        // De toonsoort van de maat waarin deze noot staat (modulatie).
        var lp = t.r.group ? this.total() + this.off : t.r.start + (t.r.bar ? 0 : this.off), lk;
        if (!t.r.group) { for (lk = 0; lk < t.li; lk++) { lp += lns[lk].dur; } }
        var kalt = this.keyaltAt(lp), kflat = this.flatKeyAt(lp);
        cur = lnMidi(ln, kalt);
        if (cur === null) { return false; }
        if (mode === 'oct') {
            m = cur + 12 * dir;
        } else {
            m = cur;
            for (k = 0; k < 12; k++) {
                m += dir;
                if (mode === 'semi' && this.cfg.allowAccidentals) { break; }
                if (diatonicSpelling(m, kalt)) { break; }
            }
        }
        if (m < this.midiLo || m > this.midiHi) { return true; }
        if (!this.cfg.allowAccidentals && !diatonicSpelling(m, kalt)) { return true; }
        sp = spellKey(m, kalt, kflat, '');
        ln.base = abcBase(sp.letter, sp.alter, sp.midi);
        ln.alt = sp.alter;
        ln.pitch = ln.base;
        if (this.commitLns(t, lns, t.li)) { this.playKey(m); }
        return true;
    };

    /** Heft de selectie op (Escape). True als er een selectie was. */
    Solfege.prototype.clearSel = function() {
        if (!this.sel) { return false; }
        this.sel = null;
        this.redraw();
        return true;
    };

    /** Zet de selectie op de vorige (-1) of volgende (+1) noot. */
    Solfege.prototype.moveSel = function(dir) {
        var t = this.selTarget(), n;
        if (!t || t.li >= t.lns.length) { return false; }
        n = t.li + dir;
        if (n < 0 || n >= t.lns.length) { return true; }
        this.sel.li = n;
        this.redraw();
        return true;
    };

    // ---- Backspace = "laatste noot wissen" ------------------------------------------------------------

    var BS_ROOTS = [];      // roots van invoervelden op deze pagina
    var BS_ACTIVE = null;   // het invoerveld waar het laatst mee gewerkt is
    var BS_BOUND = false;

    function registerBackspace(inst) {
        var root = inst.root;
        root._sfInst = inst;       // bij het opnieuw opbouwen (docenteneditor) verwijst dit naar de nieuwste
        if (BS_ROOTS.indexOf(root) < 0) {
            BS_ROOTS.push(root);
            var act = function() { BS_ACTIVE = root; window.mtBackspaceOwner = 'solfege'; };
            root.addEventListener('pointerdown', act);
            root.addEventListener('focusin', act);
        }
        if (!BS_BOUND) {
            BS_BOUND = true;
            document.addEventListener('keydown', function(ev) {
                if (ev.key !== 'Backspace' || ev.ctrlKey || ev.altKey || ev.metaKey || ev.defaultPrevented) { return; }
                if (window.mtBackspaceOwner === 'canvas' || window.mtBackspaceOwner === 'piano') { return; }
                var t = ev.target, tag = t && t.tagName ? t.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) { return; }
                BS_ROOTS = BS_ROOTS.filter(function(r) { return document.body.contains(r) && r._sfInst && !r._sfInst.cfg.readonly; });
                var root = (BS_ACTIVE && BS_ROOTS.indexOf(BS_ACTIVE) >= 0) ? BS_ACTIVE : (BS_ROOTS.length === 1 ? BS_ROOTS[0] : null);
                if (!root) { return; }
                ev.preventDefault();
                root._sfInst.removeLast();
            });
            // De punttoets (.) of de punt op het numerieke toetsenbord werkt als de puntknop: schakelaar, of de geselecteerde noot.
            document.addEventListener('keydown', function(ev) {
                if (ev.ctrlKey || ev.altKey || ev.metaKey || ev.defaultPrevented || ev.repeat) { return; }
                if (!(ev.key === '.' || ev.code === 'NumpadDecimal' || ev.code === 'Period')) { return; }
                if (window.mtBackspaceOwner === 'canvas' || window.mtBackspaceOwner === 'piano') { return; }
                var t = ev.target, tag = t && t.tagName ? t.tagName.toLowerCase() : '', root, inst;
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) { return; }
                BS_ROOTS = BS_ROOTS.filter(function(r) { return document.body.contains(r) && r._sfInst && !r._sfInst.cfg.readonly; });
                root = (BS_ACTIVE && BS_ROOTS.indexOf(BS_ACTIVE) >= 0) ? BS_ACTIVE : (BS_ROOTS.length === 1 ? BS_ROOTS[0] : null);
                if (!root) { return; }
                inst = root._sfInst;
                if (!inst.dotBtn) { return; }   // geen puntknop in deze invoer
                ev.preventDefault();
                inst.dot();
            });
            document.addEventListener('keydown', function(ev) {
                var k = ev.key, dir = 0, mode = 'dia', inst, root, t, tag, handled = false;
                if (ev.metaKey || ev.defaultPrevented) { return; }
                if (k === 'ArrowUp') { dir = 1; } else if (k === 'ArrowDown') { dir = -1; }
                else if (k === 'PageUp') { dir = 1; mode = 'oct'; } else if (k === 'PageDown') { dir = -1; mode = 'oct'; }
                else if (k !== 'ArrowLeft' && k !== 'ArrowRight' && k !== 'Escape') { return; }
                if (dir && (ev.ctrlKey || ev.altKey)) { mode = 'oct'; } else if (dir && ev.shiftKey) { mode = 'semi'; }
                if (!dir && (ev.ctrlKey || ev.altKey || ev.shiftKey)) { return; }
                if (k === 'Escape' && !BS_ACTIVE) { return; }
                if (window.mtBackspaceOwner === 'canvas' || window.mtBackspaceOwner === 'piano') { return; }
                t = ev.target;
                tag = t && t.tagName ? t.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) { return; }
                BS_ROOTS = BS_ROOTS.filter(function(r) { return document.body.contains(r) && r._sfInst && !r._sfInst.cfg.readonly; });
                root = (BS_ACTIVE && BS_ROOTS.indexOf(BS_ACTIVE) >= 0) ? BS_ACTIVE : (BS_ROOTS.length === 1 ? BS_ROOTS[0] : null);
                if (!root) { return; }
                inst = root._sfInst;
                handled = dir ? inst.shiftSel(dir, mode) : (k === 'Escape' ? inst.clearSel() : inst.moveSel(k === 'ArrowRight' ? 1 : -1));
                if (handled) { ev.preventDefault(); }
            });
        }
    }

    Solfege.prototype.removeLast = function() {
        if (this.deleteSel()) { return; }
        if (this.gapMode) { this.removeLastGap(); return; }
        this.events.pop();
        this.redraw();
    };

    Solfege.prototype.clearAll = function() {
        this.sel = null;
        if (this.gapMode) {
            this.fills = this.gaps.map(function() { return []; });
        } else {
            this.events = [];
        }
        this.redraw();
    };

    Solfege.prototype.redraw = function() {
        if (this.gapMode) { this.rebuildEvents(); }
        this.retoken();
        this.input.value = this.poly ? this.poly.answer(this) : this.serialise();
        if (this.cfg.onChange) { this.cfg.onChange(this.total()); }
        var tunes = w.ABCJS.renderAbc(this.out, this.poly ? this.poly.abc(this) : this.header() + this.beamed(this.serialise(true) || '|'),
                                      {scale: 1, staffwidth: fitWidth(this.out), add_classes: true});
        this.tuneObj = tunes && tunes[0];
        if (this.poly && this.poly.rendered) { this.poly.rendered(this, tunes && tunes[0]); }
        if (this.gapMode) { this.markGaps(tunes && tunes[0]); }
        this.markWrong(tunes && tunes[0]);
        this.collectHit(tunes && tunes[0]);
        var bs = this.blankSlots();
        if (bs.length) { this.paintEvents(tunes && tunes[0], bs, '#aab4be'); }
        var si = this.selFlat();
        if (si.length) { this.paintEvents(tunes && tunes[0], si, '#e08a00'); }
        if (!this.poly && !this.mini) { addBarNumbers(this.out, this.cfg.firstbar, this.cfg.measuresperline, this.cfg.namePos === 'above' ? 12 : 0, this.off > 0); }
        addNoteNames(this.out, tunes && tunes[0], this.events, this.cfg, this);
        if (this.ansWrap) { this.ansWrap.style.display = this.events.length ? '' : 'none'; }
        if (this.piano && !this.R.uniform) { this.piano.refresh(); }   // modulatie: de namen van de toetsen volgen de toonsoort van de volgende maat
    };

    // ---- Een noot aanklikken en vanaf daar verder invoeren ------------------------------

    /** Invoegen (true) of overschrijven (false); Shift draait de gekozen stand tijdelijk om. */
    Solfege.prototype.inserting = function() {
        return this.insertMode !== this.shiftDown;
    };

    /** Past de voortekens aan: elke noot die de leerling zelf maakte krijgt een voorteken als de maat of de toonsoort dat vraagt. */
    Solfege.prototype.retoken = function() {
        if (!this.cfg.melodic || !this.keyalt) { return; }
        var carry = {}, last = -1, pos = this.off, bar = this.R, keyalt = this.keyalt, self = this;
        function note(e, given) {
            var m, b, cur, m2, tok;
            if (e.rest || !e.pitch || !(m = /^([\^_=]*)([A-Ga-g])([,']*)$/.exec(e.pitch))) { return; }
            b = m[2] + m[3];
            cur = carry[b] !== undefined ? carry[b] : keyalt[m[2].toUpperCase()];
            if (e.alt === undefined) {
                e.base = b;
                e.alt = m[1] === '' ? cur : ((m[1].indexOf('=') >= 0) ? 0 : (m[1].split('^').length - 1) - (m[1].split('_').length - 1));
            }
            if (!given) {
                tok = e.base;
                if (cur !== e.alt) { tok = (e.alt > 0 ? '^' : (e.alt < 0 ? '_' : '=')) + e.base; }
                e.pitch = tok;
            }
            m2 = /^([\^_=]*)/.exec(e.pitch);
            if (m2[1] !== '') {
                carry[b] = (m2[1].indexOf('=') >= 0) ? 0 : (m2[1].split('^').length - 1) - (m2[1].split('_').length - 1);
            }
        }
        this.events.forEach(function(e) {
            var idx = barIndex(bar, pos);
            if (idx !== last) { carry = {}; last = idx; keyalt = keyAlterations(barKey(self.cfg, bar, idx)); }
            if (e.group) {
                e.inner.forEach(function(i) { note(i, e.given); });
            } else {
                note(e, e.given);
            }
            pos += e.dur;
        });
    };

    /** Het deel van de invoer waarin de aanwijzer staat: de hele maatreeks, of een lege plek. */
    Solfege.prototype.region = function(gi) {
        if (this.gapMode) {
            var g = this.gaps[gi];
            return {list: this.fills[gi], start: g[0], cap: g[1] - g[0]};
        }
        return {list: this.events, start: 0, cap: this.max};
    };

    /** Voegt de delen van een noot die over een maatstreep is gesplitst weer samen: een lijst hele noten. */
    Solfege.prototype.toLns = function(r) {
        var self = this, out = [], pos = r.start + (r.bar ? 0 : this.off), bar = r.bar || 0;
        function inb(p) { return bar ? p % bar : self.R.inbar(p); }
        r.list.forEach(function(e, i) {
            var prev = out[out.length - 1];
            if (prev && prev.tie && !prev.rest && !e.rest && inb(pos) === 0 && prev.alt === e.alt && prev.base === e.base) {
                prev.dur += e.dur;
                prev.tie = e.tie;
                prev.n++;
            } else {
                out.push({rest: e.rest, blank: e.blank, pitch: e.pitch, base: e.base, alt: e.alt, dur: e.dur, tie: !!e.tie, first: i, n: 1, g: e.group ? e : null});
            }
            pos += e.dur;
        });
        return out;
    };

    /** Zet hele noten weer om in delen die niet over een maatstreep gaan (met een boog ertussen). */
    Solfege.prototype.layoutLns = function(lns, start, bar) {
        var self = this, out = [], pos = start + (bar ? 0 : this.off);
        function leftOf(p) { return bar ? bar - (p % bar) : self.R.left(p); }
        lns.forEach(function(ln) {
            var d = ln.dur, parts = [], left, p;
            if (ln.g) { out.push(ln.g); pos += ln.dur; return; }   // een antimetrische figuur blijft heel
            while (d > 0) {
                left = leftOf(pos);
                p = Math.min(d, left);
                if (p === ln.dur || ORDER.indexOf(p) >= 0) { parts.push(p); } else { parts = parts.concat(decompose(p)); }
                pos += p;
                d -= p;
            }
            parts.forEach(function(p2, i) {
                out.push({rest: ln.rest, blank: ln.blank, pitch: ln.pitch, base: ln.base, alt: ln.alt, dur: p2, tie: !ln.rest && (i < parts.length - 1 || ln.tie)});
            });
        });
        return out;
    };

    function lnTotal(lns) { return lns.reduce(function(s, l) { return s + l.dur; }, 0); }

    /** Nieuwe noot of rust over de plek van lns[li] heen; wat eronder zat verdwijnt, een rest wordt rust. */
    function overwriteAt(lns, li, nl) {
        var rem = nl.dur, j = li, extra = [];
        while (rem > 0 && j < lns.length) {
            if (lns[j].dur <= rem) {
                rem -= lns[j].dur;
            } else {
                decompose(lns[j].dur - rem).forEach(function(d) { extra.push({rest: true, pitch: null, dur: d, tie: false}); });
                rem = 0;
            }
            j++;
        }
        lns.splice.apply(lns, [li, j - li, nl].concat(extra));
    }

    /** De aangeklikte plek, of null. Staat de aanwijzer in een antimetrische figuur, dan is het gebied die figuur (in gewone notenwaarden). */
    Solfege.prototype.selTarget = function() {
        var s = this.sel, gi, r, lns, gl, ilns, ir, nom;
        if (!s) { return null; }
        gi = this.gapMode ? s.gi : -1;
        if (this.gapMode && (gi < 0 || gi >= this.gaps.length)) { this.sel = null; return null; }
        r = this.region(gi);
        lns = this.toLns(r);
        if (s.gl !== undefined) {
            gl = lns[s.gl];
            if (!gl || !gl.g) { this.sel = null; return null; }
            nom = gl.g.inner.reduce(function(a, x) { return a + x.dur; }, 0);
            ir = {list: gl.g.inner, start: 0, cap: nom, bar: 1e9, group: gl.g, gl: s.gl};
            ilns = this.toLns(ir);
            if (s.li > ilns.length) { s.li = ilns.length; }
            return {gi: gi, r: ir, lns: ilns, li: s.li, outer: {r: r, lns: lns}};
        }
        if (s.li > lns.length) { s.li = lns.length; }
        return {gi: gi, r: r, lns: lns, li: s.li};
    };

    /** Past de nieuwe lijst toe. Geeft false (en verandert niets) als een antimetrische figuur dan over een maatstreep zou lopen. */
    Solfege.prototype.commitLns = function(t, lns, li) {
        var ev, pos, R = this.R, ok = true;
        if (t.r.group) {
            t.r.group.inner = this.layoutLns(lns, 0, t.r.bar);
            if (lns.every(function(x) { return !x.blank; }) && li >= lns.length) {
                // Figuur vol: verder na de figuur (staat hij laatst, dan komt er niets meer geselecteerd te staan en wordt er toegevoegd).
                this.sel = (t.r.gl + 1 < t.outer.lns.length) ? {gi: t.gi, li: t.r.gl + 1} : null;
            } else {
                this.sel = {gi: t.gi, li: li, gl: t.r.gl};
            }
            this.redraw();
            return true;
        }
        pos = t.r.start + this.off;
        lns.forEach(function(ln) {
            if (ln.g && R.inbar(pos) + ln.dur > R.lenAt(R.idx(pos))) { ok = false; }
            pos += ln.dur;
        });
        if (!ok) { return false; }
        ev = this.layoutLns(lns, t.r.start);
        if (this.gapMode) { this.fills[t.gi] = ev; } else { this.events = ev; }
        this.sel = {gi: t.gi, li: li};
        this.redraw();
        return true;
    };

    Solfege.prototype.newLn = function(dur, rest, midi) {
        var sp = (!rest && midi !== undefined) ? this.spell(midi) : null, ln = {rest: rest, dur: dur, tie: false, pitch: null};
        if (!rest) {
            if (sp) {
                ln.base = abcBase(sp.letter, sp.alter, sp.midi);
                ln.alt = sp.alter;
                ln.pitch = ln.base;
            } else {
                ln.pitch = this.pitch;
            }
        }
        return ln;
    };

    /** Nieuwe noot of rust bij de aangeklikte noot. Geeft true terug als de aanwijzer dit afhandelde. */
    Solfege.prototype.addSel = function(dur, rest, midi) {
        var t = this.selTarget(), lns, li, nl, off;
        if (!t) { return false; }
        if (t.li >= t.lns.length) { return !!t.r.group; }   // in een volle figuur valt niets meer bij te voegen
        lns = t.lns;
        li = t.li;
        if (!t.r.group) {
            dur = this.dotted(dur, this.inserting() ? t.r.cap - lnTotal(lns) : t.r.cap - lnTotal(lns.slice(0, li)));
        }
        nl = this.newLn(dur, rest, midi);
        if (this.inserting()) {
            if (lnTotal(lns) + dur > t.r.cap) { return true; }
            lns.splice(li, 0, nl);
        } else {
            off = lnTotal(lns.slice(0, li));
            if (off + dur > t.r.cap) { return true; }
            if (li > 0) { lns[li - 1].tie = false; }
            overwriteAt(lns, li, nl);
        }
        if (this.spellSel) { this.spellSel.value = ''; if (this.piano) { this.piano.refresh(); } }
        this.commitLns(t, lns, li + 1);
        return true;
    };

    // ---- Antimetrische figuren (triolen enz.) ------------------------------------------

    function validNote(d) { return ORDER.indexOf(d) >= 0 || [1, 2, 3, 4, 6, 8, 12, 16, 24, 32].indexOf(d) >= 0; }

    /** Notenwaarde van één plek in een figuur: p noten in de tijd van q, samen `span` lang. Null als dat niet kan. */
    function tupletUnit(q, span) {
        var u = span / q;
        return (u === Math.floor(u) && validNote(u)) ? u : null;
    }

    function newGroup(p, q, span) {
        var u = tupletUnit(q, span), inner = [], i;
        for (i = 0; i < p; i++) { inner.push({rest: true, blank: true, pitch: null, dur: u, tie: false}); }
        return {rest: false, pitch: '(', blank: false, group: true, p: p, q: q, inner: inner, dur: span, tie: false};
    }

    /** Is een figuur "p:q:duur" toegestaan voor deze vraag? */
    Solfege.prototype.tupAllowed = function(p, q, span) {
        return (this.cfg.tuplets || []).indexOf(p + ':' + q + ':' + span) >= 0 && tupletUnit(q, span) !== null;
    };

    /** Zet een nieuwe, nog lege figuur op de aangeklikte plek of aan het einde. */
    Solfege.prototype.addGroup = function(p, q) {
        var span = this.tupSpan, self = this, g, t, lns, li, nl, off, gi, r, used, pos, last;
        if (!this.tupAllowed(p, q, span)) { return; }
        g = newGroup(p, q, span);
        t = this.selTarget();
        if (t && t.r.group) { return; }
        if (t && t.li < t.lns.length) {
            lns = t.lns;
            li = t.li;
            nl = {g: g, rest: false, pitch: '(', dur: span, tie: false};
            if (this.inserting()) {
                if (lnTotal(lns) + span > t.r.cap) { return; }
                lns.splice(li, 0, nl);
            } else {
                off = lnTotal(lns.slice(0, li));
                if (off + span > t.r.cap) { return; }
                if (li > 0) { lns[li - 1].tie = false; }
                overwriteAt(lns, li, nl);
            }
            if (this.commitLns(t, lns, li + 1)) { this.sel = {gi: t.gi, li: 0, gl: li}; this.redraw(); }
            return;
        }
        // Aan het einde.
        if (this.gapMode) {
            gi = (t && t.gi >= 0) ? t.gi : this.activeGap();
            if (gi < 0) { return; }
            used = this.fillLen(gi);
            pos = this.gaps[gi][0] + used;
            if (span > this.gaps[gi][1] - this.gaps[gi][0] - used) { return; }
            if (this.R.inbar(pos + this.off) + span > this.R.lenAt(this.R.idx(pos + this.off))) { return; }
            this.fills[gi].push(g);
            r = this.region(gi);
            this.sel = {gi: gi, li: 0, gl: this.toLns(r).length - 1};
        } else {
            pos = this.total();
            if (pos + span > this.max || this.R.inbar(pos + this.off) + span > this.R.lenAt(this.R.idx(pos + this.off))) { return; }
            this.events.push(g);
            this.sel = {gi: -1, li: 0, gl: this.events.length - 1};
        }
        this.redraw();
    };

    /** Zet de knoppen voor antimetrische figuren aan of uit, afhankelijk van de gekozen tijd. */
    Solfege.prototype.refreshTuplets = function() {
        var self = this;
        if (this.tupHolder) { this.drawTupletTypes(); }
        (this.tupBtns || []).forEach(function(b) {
            var ok = self.tupAllowed(b.p, b.q, self.tupSpan);
            b.el.disabled = !ok;
            b.el.style.opacity = ok ? '' : '0.35';
        });
        (this.tupSpanBtns || []).forEach(function(b) {
            var on = b.span === self.tupSpan;
            b.el.style.background = on ? '#dcecfa' : '';
            b.el.style.outline = on ? '3px solid #0f6cbf' : '';
            b.el.style.outlineOffset = on ? '1px' : '';
            b.el.style.position = on ? 'relative' : '';   // boven de buurknoppen, zodat het hele kader zichtbaar is
            b.el.style.zIndex = on ? '2' : '';
        });
    };

    /** De rij "Antimetrisch": eerst de tijd waarin de figuur valt, dan het soort figuur. */
    Solfege.prototype.buildTupletRow = function(tb) {
        var self = this, s = this.cfg.strings, melodic = !!this.cfg.melodic, pc = melodic ? 'B' : 'c', codes = this.cfg.tuplets || [];
        if (!codes.length) { return; }
        var row = el('div', {style: 'margin:5px 0'}, tb), spans = [], types = [], keepH, keepW, abcOf = {};
        codes.forEach(function(c) {
            var a = c.split(':'), sp = parseInt(a[2], 10), ty = a[0] + ':' + a[1];
            if (spans.indexOf(sp) < 0) { spans.push(sp); }
            if (types.indexOf(ty) < 0) { types.push(ty); }
        });
        spans.sort(function(x, y) { return x - y; });
        types.sort(function(x, y) { return parseInt(x, 10) - parseInt(y, 10); });   // duool, triool, kwartool, ...
        if (spans.indexOf(this.tupSpan) < 0) { this.tupSpan = spans.indexOf(8) >= 0 ? 8 : spans[0]; }
        el('span', {text: s.tup_label || 'Antimetrisch: over', style: 'font-size:13px;color:#444;margin-right:4px;vertical-align:middle'}, row);
        this.tupSpanBtns = [];
        this.tupBtns = [];
        spans.forEach(function(sp) {
            var b = self.button(row, '', function() { self.tupSpan = sp; self.refreshTuplets(); }, s['tup_span_' + sp] || String(sp), pc + sp, {caption: s['tup_span_' + sp]});
            self.tupSpanBtns.push({el: b, span: sp});
        });
        el('span', {style: 'display:inline-block;width:16px'}, row);
        this.tupHolder = el('span', {}, row);
        this.tupTypes = types;
        this.tupPc = pc;
        this.refreshTuplets();
    };

    /** (Her)tekent de knoppen voor het soort figuur: de noten op de knop zijn die van de gekozen tijd (bij een achtste: zestienden, bij een halve: kwarten, enz.). */
    Solfege.prototype.drawTupletTypes = function() {
        var self = this, s = this.cfg.strings, melodic = !!this.cfg.melodic, pc = this.tupPc, holder = this.tupHolder;
        var keepH = melodic ? ICON_H_MELODIC : ICON_H_RHYTHM, keepW = ICON_W;
        while (holder.firstChild) { holder.removeChild(holder.firstChild); }
        this.tupBtns = [];
        if (melodic) { ICON_H_MELODIC = 66; } else { ICON_H_RHYTHM = 60; }
        this.tupTypes.forEach(function(ty) {
            var a = ty.split(':'), p = parseInt(a[0], 10), q = parseInt(a[1], 10), notes = '', i;
            var u = tupletUnit(q, self.tupSpan) || tupletUnit(q, 8) || 4;   // niet mogelijk bij deze tijd: grijs, met een voorbeeld
            for (i = 0; i < p; i++) { notes += pc + u; }
            ICON_W = 64 + (p > 5 ? 14 * (p - 5) : 0);
            var b = self.button(holder, '', function() { self.addGroup(p, q); }, s['tup_' + p + '_' + q] || ty, '(' + p + ':' + q + ':' + p + ' ' + notes, u >= 8 ? {bracket: p, caption: s['tup_' + p + '_' + q]} : {caption: s['tup_' + p + '_' + q]});
            self.tupBtns.push({el: b, p: p, q: q});
        });
        ICON_W = keepW;
        if (melodic) { ICON_H_MELODIC = keepH; } else { ICON_H_RHYTHM = keepH; }
    };

    Solfege.prototype.deleteSel = function() {
        var t = this.selTarget(), lns, li, ln;
        if (!t) { return false; }
        lns = t.lns;
        li = t.li;
        if (li >= lns.length) {
            if (t.r.group) { return true; }
            if (lns.length) { lns.pop(); this.commitLns(t, lns, lns.length); }
            return true;
        }
        ln = lns[li];
        if (t.r.group) {
            // Staat de selectie op een lege plek (of erachter), dan wissen we de laatste ingevulde plek ervoor.
            if (!this.inserting() && ln.blank && li > 0) {
                var pi = li - 1;
                while (pi > 0 && lns[pi].blank) { pi--; }
                if (!lns[pi].blank) { li = pi; ln = lns[pi]; }
            }
            // In een figuur wordt een noot weer een lege plek; zijn alle plekken leeg, dan verdwijnt de hele figuur.
            if (lns.every(function(x) { return x.blank; })) {
                this.sel = {gi: t.gi, li: t.r.gl};
                return this.deleteSel();
            }
            if (this.inserting()) {
                lns.splice(li, 1);
                lns.push({rest: true, blank: true, pitch: null, dur: ln.dur, tie: false});
                this.commitLns(t, lns, li);
            } else {
                lns[li] = {rest: true, blank: true, pitch: null, dur: ln.dur, tie: false};
                this.commitLns(t, lns, li);
            }
            return true;
        }
        if (this.inserting() || li === lns.length - 1) {
            lns.splice(li, 1);
            this.commitLns(t, lns, li);
        } else {
            if (!ln.rest) { lns[li] = {rest: true, pitch: null, dur: ln.dur, tie: false}; }
            this.commitLns(t, lns, li + 1);
        }
        return true;
    };

    Solfege.prototype.dotSel = function() {
        var t = this.selTarget(), lns, li, ln, nd, copy, off;
        if (!t || t.li >= t.lns.length) { return false; }
        lns = t.lns;
        li = t.li;
        ln = lns[li];
        if (ln.g) { return true; }
        nd = DOTTED[ln.dur] ? DOTTED[ln.dur] : (((ln.dur * 3) % 2 === 0) ? ln.dur * 3 / 2 : ln.dur);
        if (nd === ln.dur) { return true; }
        off = lnTotal(lns.slice(0, li));
        if (off + nd > t.r.cap) { return true; }
        copy = {rest: ln.rest, pitch: ln.pitch, base: ln.base, alt: ln.alt, dur: nd, tie: ln.tie};
        if (this.inserting()) {
            if (lnTotal(lns) - ln.dur + nd > t.r.cap) { return true; }
            lns[li] = copy;
        } else {
            overwriteAt(lns, li, copy);
        }
        this.commitLns(t, lns, li);
        return true;
    };

    Solfege.prototype.tieSel = function() {
        var t = this.selTarget();
        if (!t || t.li >= t.lns.length) { return false; }
        if (!t.lns[t.li].rest && !t.lns[t.li].g) {
            t.lns[t.li].tie = !t.lns[t.li].tie;
            this.commitLns(t, t.lns, t.li);
        }
        return true;
    };

    /** Event-indexen => indexen van de getekende noten (een antimetrische figuur bestaat uit meer dan één noot). */
    Solfege.prototype.toFlat = function(list) {
        var map = [], slot = [], starts = [], n = 0, out = [];
        this.events.forEach(function(e, i) {
            var c = e.group ? e.inner.length : 1, j;
            starts[i] = n;
            for (j = 0; j < c; j++) { map.push(i); slot.push(e.group ? j : -1); }
            n += c;
        });
        this.flatMap = map;
        this.flatSlot = slot;
        this.flatStart = starts;
        list.forEach(function(i) {
            var c = (this.events[i] && this.events[i].group) ? this.events[i].inner.length : 1, j;
            for (j = 0; j < c; j++) { out.push(starts[i] + j); }
        }, this);
        return out;
    };

    /** Getekende noten die bij de aangeklikte plek horen (een enkele plek in een figuur, of een hele noot of figuur). */
    Solfege.prototype.selFlat = function() {
        var t = this.selTarget(), ge, k, all;
        if (!t) { return []; }
        all = this.toFlat([]);   // vernieuwt de tabellen
        if (t.r.group) {
            ge = t.outer.r.list[t.outer.lns[t.r.gl].first];
            k = this.events.indexOf(ge);
            return (t.li < t.lns.length && k >= 0) ? [this.flatStart[k] + t.lns[t.li].first] : [];
        }
        return this.toFlat(this.selEvents());
    };

    /** Lege plekken in antimetrische figuren (getekend als grijze rust). */
    Solfege.prototype.blankSlots = function() {
        var out = [];
        this.toFlat([]);
        this.events.forEach(function(e, i) {
            if (e.group) { e.inner.forEach(function(x, j) { if (x.blank) { out.push(this.flatStart[i] + j); } }, this); }
        }, this);
        return out;
    };

    /** Welke events (indexen in de tekening) bij de aangeklikte plek horen. */
    Solfege.prototype.selEvents = function() {
        var t = this.selTarget(), out = [], ln, i, k, pos;
        if (!t) { return out; }
        if (t.li < t.lns.length) {
            ln = t.lns[t.li];
            for (i = 0; i < ln.n; i++) {
                k = this.events.indexOf(t.r.list[ln.first + i]);
                if (k >= 0) { out.push(k); }
            }
        } else if (this.gapMode) {
            pos = 0;
            for (k = 0; k < this.events.length; k++) {
                if (this.events[k].blank && this.gapAt(pos) === t.gi) { out.push(k); break; }
                pos += this.events[k].dur;
            }
        }
        return out;
    };

    /** Onthoudt per event welke svg-elementen erbij horen, om klikken in de buurt van een noot te herkennen. */
    Solfege.prototype.collectHit = function(tune) {
        var hit = [];
        try {
            var si = this.poly ? this.poly.staffIndex(this) : 0;
            (tune && tune.lines || []).forEach(function(line) {
                var staff = (line.staff || [])[si], voice = staff && (staff.voices || [])[0];
                (voice || []).forEach(function(elem) {
                    if (elem.el_type !== 'note') { return; }
                    hit.push(((elem.abselem && elem.abselem.elemset) || []).filter(function(x) { return x && x.getBoundingClientRect; }));
                });
            });
        } catch (e) { hit = []; }
        this.hit = hit;
    };

    /** Dichtstbijzijnde noot of lege plek bij een punt: {best: index of -1, bd: afstand in pixels}. */
    Solfege.prototype.nearHit = function(x, y) {
        var best = -1, bd = 1e9, ba = 1e9;
        this.hit.forEach(function(set, i) {
            var l = 1e9, t = 1e9, r = -1e9, b = -1e9, dx, dy, d, a;
            set.forEach(function(n) {
                var q = n.getBoundingClientRect();
                if (q.width === 0 && q.height === 0) { return; }
                l = Math.min(l, q.left); t = Math.min(t, q.top); r = Math.max(r, q.right); b = Math.max(b, q.bottom);
            });
            if (l > r) { return; }
            dx = Math.max(l - x, 0, x - r);
            dy = Math.max(t - y, 0, y - b);
            d = Math.sqrt(dx * dx + dy * dy);
            a = (r - l) * (b - t);
            if (d < bd || (d === bd && a < ba)) { best = i; bd = d; ba = a; }
        });
        return {best: best, bd: bd};
    };

    // De stand van "noten intekenen met de muis" geldt voor alle invoer op de pagina (zoals de toestemmingen bij Playback).
    var DRAW = {toggle: false, forceOff: false, alt: false, caps: false, subs: []};
    try { DRAW.toggle = w.sessionStorage.getItem('qtype_music_draw') === '1'; } catch (e) { /* niets */ }

    function drawNotify() {
        try { w.sessionStorage.setItem('qtype_music_draw', DRAW.toggle ? '1' : '0'); } catch (e) { /* niets */ }
        DRAW.subs.forEach(function(fn) { fn(); });
    }

    /** Staat de modus "noten intekenen met de muis" aan? Alt ingedrukt, Caps Lock aan, of aangezet met het label. */
    Solfege.prototype.drawMode = function(ev) {
        var changed = false;
        if (ev) {
            if (typeof ev.altKey === 'boolean' && ev.altKey !== DRAW.alt) { DRAW.alt = ev.altKey; changed = true; }
            if (ev.getModifierState) {
                var caps = !!ev.getModifierState('CapsLock');
                if (caps !== DRAW.caps) { DRAW.caps = caps; DRAW.forceOff = false; changed = true; }   // Caps Lock is zelf omgezet: de uitzetknop vervalt
            }
            if (changed) { DRAW.subs.forEach(function(fn) { fn(); }); }   // alle invoer op de pagina volgt
        }
        return !!(DRAW.alt || (!DRAW.forceOff && (DRAW.toggle || DRAW.caps)));
    };

    /** Klik op het label: aan als de modus uit is, anders uit (ook als Caps Lock nog aanstaat; dat kan een pagina niet zelf omzetten). */
    Solfege.prototype.toggleDraw = function() {
        if (this.drawMode()) { DRAW.toggle = false; DRAW.forceOff = DRAW.caps; DRAW.alt = false; }
        else { DRAW.toggle = true; DRAW.forceOff = false; }
        drawNotify();
    };

    /** Past het label, de muisaanwijzer en het hulplijntje aan de stand van de modus aan. */
    Solfege.prototype.refreshDraw = function() {
        var on = this.drawMode(), s = this.cfg.strings || {};
        if (this.drawBadge) {
            this.drawBadge.textContent = (on ? s.draw_on_short : s.draw_off_short) || '';
            this.drawBadge.title = (on ? s.draw_on : s.draw_off) || '';
            this.drawBadge.setAttribute('aria-pressed', on ? 'true' : 'false');
            this.drawBadge.style.background = on ? '#cfe3f7' : '';
            this.drawBadge.style.borderColor = on ? '#1a6fc4' : '';
        }
        if (this.out) { this.out.style.cursor = on ? 'crosshair' : 'pointer'; }
        if (!on && this.drawHide) { this.drawHide(); }
    };

    /** Welke noot of rust hoort bij een klik in de modus? Dichtstbij op de horizontale as, in dezelfde regel; -1 = achteraan. */
    Solfege.prototype.drawTarget = function(x, spot) {
        var best = -1, bd = 1e9, bcx = 0, lastR = -1e9;
        this.hit.forEach(function(set, i) {
            var l = 1e9, t = 1e9, r = -1e9, b = -1e9, cx, cy, d;
            set.forEach(function(n) {
                var q = n.getBoundingClientRect();
                if (q.width === 0 && q.height === 0) { return; }
                l = Math.min(l, q.left); t = Math.min(t, q.top); r = Math.max(r, q.right); b = Math.max(b, q.bottom);
            });
            if (l > r) { return; }
            cy = (t + b) / 2;
            if (cy < spot.top - 6 * spot.sp || cy > spot.bot + 6 * spot.sp) { return; }   // een andere regel
            cx = (l + r) / 2;
            lastR = Math.max(lastR, r);
            d = x >= l && x <= r ? 0 : Math.min(Math.abs(x - l), Math.abs(x - r));
            if (d < bd || (d === bd && Math.abs(x - cx) < Math.abs(x - bcx))) { best = i; bd = d; bcx = cx; }
        }, this);
        if (best < 0 || x > lastR + 20) { return -1; }
        return best;
    };

    Solfege.prototype.onOutClick = function(ev) {
        var x = ev.clientX, y = ev.clientY, h, k, spot, t, e;
        if (this.drawMode(ev) && this.cfg.melodic) {
            this.refreshDraw();
            spot = this.spotAt(x, y);
            if (!spot) { return; }
            if (spot.other !== undefined) {
                if (this.poly.canSwitch && this.poly.canSwitch(spot.other)) { this.poly.switchTo(this, spot.other); }
                return;
            }
            t = this.drawTarget(x, spot);
            this.sel = null;
            if (t >= 0) {
                k = this.flatMap ? this.flatMap[t] : t;
                e = this.events[k];
                if (!e || e.given) { this.redraw(); return; }       // wat gegeven is, blijft staan
                this.pick(k, this.flatSlot ? this.flatSlot[t] : -1);
                if (!this.sel) { return; }
            }
            if (this.cfg.keySound !== false) { this.playKey(spot.midi); }
            this.add(this.selDur, false, spot.midi);
            return;
        }
        h = this.nearHit(x, y);
        if (h.best < 0 || h.bd > 14) {
            if (this.sel) { this.sel = null; this.redraw(); }
            return;
        }
        k = this.flatMap ? this.flatMap[h.best] : h.best;
        this.pick(k, this.flatSlot ? this.flatSlot[h.best] : -1);
    };

    /**
     * Klikken in de balk (melodie): welke toon hoort bij dit punt? Geeft {midi, y, left, right, top, bot, sp} voor een punt op de
     * hoogte van de actieve balk (ruimte voor hulplijnen; de plaats links of rechts doet er niet toe), {other: balk} bij meerstemmig
     * als het punt bij een andere balk hoort, anders null.
     */
    Solfege.prototype.spotAt = function(x, y) {
        if (!this.cfg.melodic || this.cfg.readonly || !this.out || !this.keyalt || this.selDur === undefined) { return null; }
        var si = this.poly ? this.poly.staffIndex(this) : 0, staffs = this.out.querySelectorAll('.abcjs-staff'), best = null, bestD = 1e9;
        Array.prototype.forEach.call(staffs, function(g) {
            var m = /abcjs-v(\d+)/.exec(g.getAttribute('class') || ''), lines = g.querySelectorAll('path'), a, z, r, top, bot, sp, d;
            if (!m || lines.length < 5) { return; }
            a = lines[0].getBoundingClientRect();
            z = lines[lines.length - 1].getBoundingClientRect();
            top = (a.top + a.bottom) / 2;
            bot = (z.top + z.bottom) / 2;
            sp = (bot - top) / 4;
            r = g.getBoundingClientRect();
            if (!(sp > 2)) { return; }
            d = y < top ? top - y : (y > bot ? y - bot : 0);
            if (d < bestD) { bestD = d; best = {voice: parseInt(m[1], 10), top: top, bot: bot, sp: sp, left: r.left, right: r.right}; }
        });
        if (!best || bestD > 3 * best.sp) { return null; }
        if (best.voice !== si) { return this.poly ? {other: best.voice} : null; }   // een andere balk: daar wisselen we eerst naartoe
        var clef = (this.poly && this.poly.clefOf) ? this.poly.clefOf(this) : 'treble';
        // De onderste lijn: E4 (G-sleutel), G2 (bas), C4 (sopraan C1), A3 (C2), F3 (alt C3), D3 (tenor C4); getal = 7 * octaaf + letter (C = 0).
        var base = {bass: 18, C1: 28, C2: 26, C3: 24, C4: 22}[clef] || 30;
        var dia = base + Math.round((best.bot - y) / (best.sp / 2));   // trapsgewijs
        // Modulatie: de toonsoort van de maat waar de muis staat (noot waar de cursor het dichtst bij is; achter de laatste noot: de volgende maat).
        var kalt = this.keyalt, kp, kt;
        if (!this.R.uniform) {
            kt = this.drawTarget(x, best);
            kp = this.off;
            if (kt < 0) { kp += this.total(); } else {
                var cnt = 0, hitDone = false;
                this.events.forEach(function(e) {
                    (e.group ? e.inner : [e]).forEach(function(n) { if (!hitDone && cnt === kt) { hitDone = true; } if (!hitDone) { kp += n.dur; } cnt++; });
                });
            }
            kalt = this.keyaltAt(kp);
        }
        var letter = 'CDEFGAB'.charAt(((dia % 7) + 7) % 7), midi = 12 * (Math.floor(dia / 7) + 1) + SEMIS[letter] + kalt[letter];
        if (midi < this.midiLo || midi > this.midiHi) { return null; }
        return {midi: midi, y: best.bot - (dia - base) * best.sp / 2, left: best.left, right: best.right,
                top: best.top, bot: best.bot, sp: best.sp};
    };

    /** Tekent de voorbeeldnoot (kop, steel, hulplijntjes) in de kleine svg op de plek van de cursor. */
    Solfege.prototype.drawGhost = function(svg, ns, spot, x) {
        var sp = spot.sp, rx = sp * 0.62, ry = sp * 0.45, open = this.selDur >= 16, stem = this.selDur <= 16, up = spot.y > (spot.top + spot.bot) / 2,
            col = 'rgba(15,108,191,.65)', h = '', j, ly, flags, fx, fy, dir, onLine;
        function ln(x1, y1, x2, y2, w, c) { return '<line x1="' + x1 + '" y1="' + y1 + '" x2="' + x2 + '" y2="' + y2 + '" stroke="' + c + '" stroke-width="' + w + '"/>'; }
        svg.style.left = x + 'px';
        svg.style.top = spot.y + 'px';
        for (j = 1; spot.top - j * sp >= spot.y - sp / 4; j++) { ly = spot.top - j * sp - spot.y; h += ln(-rx * 1.7, ly, rx * 1.7, ly, 1, col); }
        for (j = 1; spot.bot + j * sp <= spot.y + sp / 4; j++) { ly = spot.bot + j * sp - spot.y; h += ln(-rx * 1.7, ly, rx * 1.7, ly, 1, col); }
        h += '<ellipse cx="0" cy="0" rx="' + rx + '" ry="' + ry + '" transform="rotate(-20)" fill="' + (open ? 'rgba(255,255,255,.7)' : col) + '" stroke="' + col + '" stroke-width="' + (open ? 1.6 : 1) + '"/>';
        if (stem) { h += up ? ln(rx - 0.5, -0.5, rx - 0.5, -3.5 * sp, 1.2, col) : ln(-rx + 0.5, 0.5, -rx + 0.5, 3.5 * sp, 1.2, col); }
        // Vlaggen: achtste = 1, zestiende = 2, 32e = 3. Steel omhoog: vlag aan de bovenkant naar rechts-omlaag; steel omlaag: onderaan naar rechts-omhoog.
        flags = this.selDur === 4 ? 1 : (this.selDur === 2 ? 2 : (this.selDur === 1 ? 3 : 0));
        for (j = 0; j < flags; j++) {
            fx = up ? rx - 0.5 : -rx + 0.5;
            fy = up ? -3.5 * sp + j * sp * 0.7 : 3.5 * sp - j * sp * 0.7;
            dir = up ? 1 : -1;
            h += '<path d="M' + fx + ' ' + fy + ' C' + (fx + sp * 0.2) + ' ' + (fy + dir * sp * 0.9) + ' ' + (fx + sp * 1.3) + ' ' + (fy + dir * sp * 1.2) + ' ' + (fx + sp * 0.9) + ' ' + (fy + dir * sp * 2.3) +
                '" fill="none" stroke="' + col + '" stroke-width="1.6" stroke-linecap="round"/>';
        }
        // Punt-schakelaar aan: de voorbeeldnoot krijgt een punt (in de ruimte erboven als de kop op een lijn staat).
        if (this.dotOn && this.selDur % 2 === 0) {
            onLine = Math.abs(((spot.y - spot.top) / sp) - Math.round((spot.y - spot.top) / sp)) < 0.2;
            h += '<circle cx="' + (rx + sp * 0.7) + '" cy="' + (onLine ? -sp * 0.5 : 0) + '" r="' + Math.max(1.6, sp * 0.2) + '" fill="' + col + '"/>';
        }
        svg.innerHTML = h;
    };

    /** Noten intekenen met de muis: het label (ook een schakelaar), het hulplijntje met de toonnaam en de markering van de plek. */
    Solfege.prototype.buildSpotGuide = function() {
        var self = this, line = document.createElement('div'), label = document.createElement('div'), ns = 'http://www.w3.org/2000/svg', mark = document.createElement('div'), out = this.out, s = this.cfg.strings || {};
        if (!out || this.cfg.readonly || !this.cfg.melodic) { return; }
        this.drawBadge = el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', style: 'margin:4px 0;font-size:90%;display:block;max-width:100%;height:31px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:left'}, null);
        out.parentNode.insertBefore(this.drawBadge, out);
        this.drawBadge.addEventListener('click', function() { self.toggleDraw(); });
        DRAW.subs.push(function() { self.refreshDraw(); });
        line.style.cssText = 'position:fixed;height:0;border-top:1px solid rgba(15,108,191,.6);pointer-events:none;display:none;z-index:50';
        // Voorbeeldnoot (geen letter: de toonnaam zou een deel van de opgave weggeven): een doorschijnende noot op de plek.
        label = document.createElementNS(ns, 'svg');
        label.setAttribute('width', 1);
        label.setAttribute('height', 1);
        label.style.cssText = 'position:fixed;pointer-events:none;display:none;z-index:50;overflow:visible';
        mark.style.cssText = 'position:fixed;pointer-events:none;display:none;z-index:49;border:2px solid rgba(15,108,191,.6);border-radius:4px';
        document.body.appendChild(line);
        document.body.appendChild(label);
        document.body.appendChild(mark);
        function hide() { line.style.display = label.style.display = mark.style.display = 'none'; }
        this.drawHide = hide;
        out.addEventListener('mousemove', function(ev) {
            var on = self.drawMode(ev), spot, t, set, l = 1e9, tp = 1e9, r = -1e9, b = -1e9, k, e;
            self.refreshDraw();
            if (!on) { return; }
            spot = self.spotAt(ev.clientX, ev.clientY);
            if (!spot || spot.other !== undefined) { hide(); return; }
            line.style.left = spot.left + 'px';
            line.style.width = (spot.right - spot.left) + 'px';
            line.style.top = spot.y + 'px';
            self.drawGhost(label, ns, spot, ev.clientX);
            line.style.display = label.style.display = 'block';
            t = self.drawTarget(ev.clientX, spot);
            mark.style.display = 'none';
            if (t >= 0) {
                k = self.flatMap ? self.flatMap[t] : t;
                e = self.events[k];
                if (e && !e.given) {
                    (self.hit[t] || []).forEach(function(n) {
                        var q = n.getBoundingClientRect();
                        if (q.width === 0 && q.height === 0) { return; }
                        l = Math.min(l, q.left); tp = Math.min(tp, q.top); r = Math.max(r, q.right); b = Math.max(b, q.bottom);
                    });
                    if (l < r) {
                        mark.style.left = (l - 3) + 'px'; mark.style.top = (tp - 3) + 'px';
                        mark.style.width = (r - l + 2) + 'px'; mark.style.height = (b - tp + 2) + 'px';
                        mark.style.display = 'block';
                    }
                }
            }
        });
        out.addEventListener('mouseleave', hide);
        w.addEventListener('scroll', hide, true);
        w.addEventListener('keydown', function(ev) { self.drawMode(ev); self.refreshDraw(); });
        w.addEventListener('keyup', function(ev) { self.drawMode(ev); self.refreshDraw(); });
        w.addEventListener('blur', function() { DRAW.alt = false; self.refreshDraw(); });
        this.refreshDraw();
    };

    /** Dubbelklik op de partituur: springen naar die plek tijdens het afspelen, of afspelen vanaf die plek. */
    Solfege.prototype.onOutDbl = function(ev) {
        var self = this, key = this.synths.answer ? 'answer' : ((this.synths.exercise && this.poly) ? 'exercise' : null), t, bar;
        if (this.drawMode && this.drawMode(ev)) { return; }
        if ((this.limits.answer || 0) !== 0 || (this.limits.exercise || 0) !== 0) { return; }   // springen alleen bij onbeperkt afspelen
        t = timeAtClick(this.tuneObj, this.out, ev, this.cfg.msPerMeasure);
        if (t === null) { return; }
        if (key && this.bars[key]) {
            bar = this.bars[key];
            bar.seek(t + (bar.o.lead || 0));
        } else if (!this.synths.exercise && !this.synths.answer && this.ansBtn && this.events.length) {
            this.startFrom = t;
            this.toggle('answer', this.poly ? this.poly.playAbc(this) : this.header() + this.serialise(true), this.ansBtn, this.cfg.strings.playanswer);
        }
    };

    Solfege.prototype.pick = function(k, slot) {
        var e = this.events[k], gi = -1, idx = -1, lns, li, i, pos, r, sl;
        if (!e) { return; }
        if (this.gapMode) {
            if (e.given) { this.sel = null; this.redraw(); return; }
            if (e.blank) {
                pos = 0;
                for (i = 0; i < k; i++) { pos += this.events[i].dur; }
                gi = this.gapAt(pos);
                if (gi < 0) { return; }
                r = this.region(gi);
                lns = this.toLns(r);
                li = lns.length;
            } else {
                for (i = 0; i < this.gaps.length && idx < 0; i++) {
                    idx = this.fills[i].indexOf(e);
                    if (idx >= 0) { gi = i; }
                }
                if (idx < 0) { return; }
                r = this.region(gi);
                lns = this.toLns(r);
                for (i = 0; i < lns.length; i++) {
                    if (idx >= lns[i].first && idx < lns[i].first + lns[i].n) { li = i; }
                }
            }
        } else {
            r = this.region(-1);
            lns = this.toLns(r);
            for (i = 0; i < lns.length; i++) {
                if (k >= lns[i].first && k < lns[i].first + lns[i].n) { li = i; }
            }
        }
        if (li === undefined) { return; }
        sl = (e.group && slot >= 0 && !e.given) ? slot : undefined;
        if (this.sel && this.sel.gi === gi && this.sel.li === (sl === undefined ? li : sl) && this.sel.gl === (sl === undefined ? undefined : li) && li < lns.length) {
            this.sel = null;
        } else if (sl !== undefined) {
            this.sel = {gi: gi, li: sl, gl: li};
        } else {
            this.sel = {gi: gi, li: li};
        }
        this.redraw();
    };

    /** Toont de stand overschrijven/invoegen op de knop. */
    Solfege.prototype.refreshMode = function() {
        var b = this.modeBtn, on = this.inserting(), s = this.cfg.strings;
        if (!b) { return; }
        if (this.modeSvgs) {
            var cur = b.firstChild, want = on ? this.modeSvgs.ins : this.modeSvgs.over;
            if (cur !== want) { b.replaceChild(want, cur); }
        } else {
            b.textContent = on ? s.btn_insert : s.btn_overwrite;
        }
        if (this.modeCap) { this.modeCap.textContent = on ? s.btn_insert_short : s.btn_overwrite_short; }
        b.style.background = on ? '#cfe3f7' : '';
        b.style.borderColor = on ? '#1a6fc4' : '';
        b.style.outline = on ? '2px solid #1a6fc4' : '';
        b.style.outlineOffset = on ? '-1px' : '';
        b.title = on ? s.btn_insert : s.btn_overwrite;
        b.setAttribute('aria-pressed', this.insertMode ? 'true' : 'false');
        b.setAttribute('aria-label', b.title);
    };

    /** Knop om te wisselen tussen overschrijven en invoegen, getekend in de stijl van de andere knoppen. */
    Solfege.prototype.buildModeButton = function(parent) {
        var self = this, melodic = !!this.cfg.melodic, s = this.cfg.strings, ns = 'http://www.w3.org/2000/svg';
        var b = el('button', {type: 'button'}, parent), tmp;
        b.style.marginLeft = '10px';
        this.modeBtn = b;
        try {
            tmp = el('div', {style: 'position:absolute;left:-9999px;top:0'}, document.body);
            w.ABCJS.renderAbc(tmp, 'X:1\nM:none\nL:1/32\n' + (melodic ? 'K:C clef=none' : 'K: style=rhythm clef=none') + '\n' + (melodic ? 'B8' : 'c8'),
                {scale: 1, staffwidth: ICON_W, paddingtop: 0, paddingbottom: 0, paddingleft: 0, paddingright: 0, add_classes: true});
            var sv = tmp.querySelector('svg'), note = sv.querySelector('.abcjs-note'), nb = note.getBBox();
            var staffs = staffLines(sv), top = 1e9, bot = -1e9, i, bb;
            for (i = 0; i < staffs.length; i++) {
                bb = staffs[i].getBBox();
                top = Math.min(top, bb.y);
                bot = Math.max(bot, bb.y + bb.height);
            }
            var midy = (top + bot) / 2, vh = melodic ? ICON_H_MELODIC : ICON_H_RHYTHM;
            var sw = Math.round(ICON_W * ICON_SCALE), sh = Math.round(vh * ICON_SCALE);
            var mk = function() {
                var svg = document.createElementNS(ns, 'svg'), j, bx, p;
                svg.setAttribute('viewBox', '0 ' + (top + ICON_TOP) + ' ' + ICON_W + ' ' + vh);
                svg.setAttribute('width', sw);
                svg.setAttribute('height', sh);
                svg.style.cssText = 'width:' + sw + 'px;height:' + sh + 'px;display:block;margin:0 auto;pointer-events:none';
                for (j = 0; j < staffs.length; j++) {
                    bx = staffs[j].getBBox();
                    p = document.createElementNS(ns, 'path');
                    p.setAttribute('d', 'M0 ' + bx.y + 'L' + ICON_W + ' ' + bx.y + 'L' + ICON_W + ' ' + (bx.y + bx.height) + 'L0 ' + (bx.y + bx.height) + 'Z');
                    svg.appendChild(p);
                }
                return svg;
            };
            var addNote = function(svg, x, grey) {
                var col = grey ? '#a8a8a8' : '#000', shapes = noteShapes(note), q, p;
                for (q = 0; q < shapes.length; q++) {
                    p = document.createElementNS(ns, 'path');
                    p.setAttribute('d', shapes[q]);
                    p.setAttribute('fill', col);
                    p.setAttribute('stroke', col);
                    p.setAttribute('transform', 'translate(' + (x - nb.x - nb.width / 2) + ',0)');
                    svg.appendChild(p);
                }
            };
            var arrow = function(svg, x0, x1, y, col) {
                var p = document.createElementNS(ns, 'path');
                p.setAttribute('d', 'M' + x0 + ' ' + y + 'L' + x1 + ' ' + y + 'M' + (x1 - 4) + ' ' + (y - 4) + 'L' + x1 + ' ' + y + 'L' + (x1 - 4) + ' ' + (y + 4));
                p.setAttribute('stroke', col);
                p.setAttribute('stroke-width', '2.2');
                p.setAttribute('fill', 'none');
                p.setAttribute('stroke-linecap', 'round');
                p.setAttribute('stroke-linejoin', 'round');
                svg.appendChild(p);
            };
            var over = mk(), ins = mk(), X, cx, cy, r = 5;
            // Overschrijven: de grijze noot (met een rood kruis door de stok) wordt vervangen door de zwarte.
            addNote(over, 9, true);
            addNote(over, 37, false);
            arrow(over, 16, 28, midy + 2, '#444');
            cx = 9 - nb.width / 2 + (melodic ? 2.8 : nb.width - 1.2);
            cy = nb.y + nb.height * (melodic ? 0.68 : 0.34);
            X = document.createElementNS(ns, 'path');
            X.setAttribute('d', 'M' + (cx - r) + ' ' + (cy - r) + 'L' + (cx + r) + ' ' + (cy + r) + 'M' + (cx + r) + ' ' + (cy - r) + 'L' + (cx - r) + ' ' + (cy + r));
            X.setAttribute('stroke', '#d32f2f');
            X.setAttribute('stroke-width', '2.6');
            X.setAttribute('stroke-linecap', 'round');
            X.setAttribute('fill', 'none');
            over.appendChild(X);
            // Invoegen: de noten schuiven op naar rechts (blauwe pijl) en de zwarte noot komt ertussen.
            addNote(ins, 8, true);
            addNote(ins, 22, false);
            addNote(ins, 37, true);
            arrow(ins, 30, 43, top + ICON_TOP + vh - 6, '#1a6fc4');
            this.modeSvgs = {over: over, ins: ins};
            b.appendChild(over);
            b.style.cssText = 'margin-left:0;padding:0;vertical-align:top;display:inline-block;width:' + (sw + 10) + 'px;height:' + (sh + 4) + 'px;box-sizing:border-box;text-align:center';
            this.modeCap = addCaption(b, s.btn_overwrite_short, sw, sh);
            tmp.parentNode.removeChild(tmp);
        } catch (e) {
            this.modeSvgs = null;
            b.textContent = s.btn_overwrite;
            if (tmp && tmp.parentNode) { tmp.parentNode.removeChild(tmp); }
        }
        b.addEventListener('click', function() {
            self.insertMode = !self.insertMode;
            self.refreshMode();
        });
        if (this.cfg.inputhelp) {
            var h = el('span', {style: 'margin-left:6px;vertical-align:middle'}, parent);
            h.innerHTML = this.cfg.inputhelp;
        }
        var upd = function(ev) {
            var on = !!ev.shiftKey;
            if (on !== self.shiftDown) { self.shiftDown = on; self.refreshMode(); }
        };
        document.addEventListener('keydown', upd);
        document.addEventListener('keyup', upd);
        document.addEventListener('mousedown', upd, true);
        w.addEventListener('blur', function() { self.shiftDown = false; self.refreshMode(); });
        this.refreshMode();
    };

    /** Review: kleurt de foute noten en rusten rood (cfg.wrong = indexen in volgorde van de noten). */
    Solfege.prototype.markWrong = function(tune) {
        this.paintEvents(tune, this.cfg.wrong || [], '#d32f2f');
    };

    /** Kleurt de events met de opgegeven indexen (volgorde van de noten en rusten in de tekening). */
    Solfege.prototype.paintEvents = function(tune, wrong, RED) {
        if (!tune || !wrong.length) { return; }
        function paint(node) {
            var all = [node];
            if (node.querySelectorAll) { all = all.concat(Array.prototype.slice.call(node.querySelectorAll('*'))); }
            all.forEach(function(x) {
                if (!x.getAttribute) { return; }
                var f = x.getAttribute('fill'), st = x.getAttribute('stroke');
                if (f !== 'none') { x.setAttribute('fill', RED); }
                if (st && st !== 'none') { x.setAttribute('stroke', RED); }
            });
        }
        try {
            var idx = 0, si = this.poly ? this.poly.staffIndex(this) : 0;
            (tune.lines || []).forEach(function(line) {
                var staff = (line.staff || [])[si], voice = staff && (staff.voices || [])[0];
                (voice || []).forEach(function(elem) {
                    if (elem.el_type !== 'note') { return; }
                    if (wrong.indexOf(idx) >= 0 && elem.abselem && elem.abselem.elemset) {
                        elem.abselem.elemset.forEach(function(n) { if (n) { paint(n); } });
                    }
                    idx++;
                });
            });
        } catch (e) {
            if (w.console) { w.console.error('solfege: kleuren van foute noten mislukt', e); }
        }
    };

    // ---- Lege plekken voor de leerling ------------------------------------------------

    /** Zet de gegeven noten (template) vast en leest de eerder ingevulde delen uit het antwoord van de leerling. */
    Solfege.prototype.initGaps = function() {
        var self = this, pos = 0;
        this.fixed = [];
        parse(this.cfg.template).forEach(function(e) {
            if (!e.blank) { self.fixed.push({pos: pos, ev: e}); }
            pos += e.dur;
        });
        this.fills = this.gaps.map(function() { return []; });
        pos = 0;
        parse(this.cfg.initial).forEach(function(e) {
            var gi = self.gapAt(pos);
            if (gi >= 0 && !e.blank) {
                var used = self.fillLen(gi), g = self.gaps[gi];
                if (pos === g[0] + used && used + e.dur <= g[1] - g[0]) {
                    self.fills[gi].push({rest: e.rest, pitch: e.pitch, dur: e.dur, tie: e.tie});
                }
            }
            pos += e.dur;
        });
        this.rebuildEvents();
    };

    Solfege.prototype.gapAt = function(pos) {
        var i;
        for (i = 0; i < this.gaps.length; i++) {
            if (pos >= this.gaps[i][0] && pos < this.gaps[i][1]) { return i; }
        }
        return -1;
    };

    Solfege.prototype.fillLen = function(gi) {
        return this.fills[gi].reduce(function(s, e) { return s + e.dur; }, 0);
    };

    /** De eerste lege plek die nog niet vol is (de leerling vult de plekken op volgorde). */
    Solfege.prototype.activeGap = function() {
        var i;
        for (i = 0; i < this.gaps.length; i++) {
            if (this.fillLen(i) < this.gaps[i][1] - this.gaps[i][0]) { return i; }
        }
        return -1;
    };

    /** Laatste ingevulde plek (met inhoud), of -1. */
    Solfege.prototype.lastFilledGap = function() {
        var i;
        for (i = this.gaps.length - 1; i >= 0; i--) {
            if (this.fills[i].length) { return i; }
        }
        return -1;
    };

    /** Bouwt de volledige lijst events: gegeven noten, wat de leerling invulde, en per lege rest een lege plek. */
    Solfege.prototype.rebuildEvents = function() {
        var self = this, out = [], segs = [], R = this.R;
        this.fixed.forEach(function(f) { segs.push({pos: f.pos, ev: f.ev}); });
        this.gaps.forEach(function(g, gi) { segs.push({pos: g[0], gap: gi}); });
        segs.sort(function(a, b) { return a.pos - b.pos; });
        segs.forEach(function(sg) {
            if (sg.ev) {
                var cp = {}, kk;
                for (kk in sg.ev) { if (Object.prototype.hasOwnProperty.call(sg.ev, kk)) { cp[kk] = sg.ev[kk]; } }
                cp.given = true;
                out.push(cp);
                return;
            }
            var gi = sg.gap, g = self.gaps[gi], used = self.fillLen(gi), left = g[1] - g[0] - used, pos = g[0] + used;
            self.fills[gi].forEach(function(e) { e.student = true; out.push(e); });
            while (left > 0) {
                var piece = Math.min(left, R.left(pos + self.off));
                decompose(piece).forEach(function(d) { out.push({rest: true, pitch: null, dur: d, tie: false, blank: true}); });
                pos += piece;
                left -= piece;
            }
        });
        this.events = out;
    };

    /** De events vóór een tijdstip (voor het bepalen van voortekens in de maat). */
    Solfege.prototype.eventsBefore = function(pos) {
        var acc = 0, res = [], i;
        for (i = 0; i < this.events.length; i++) {
            if (acc >= pos) { break; }
            res.push(this.events[i]);
            acc += this.events[i].dur;
        }
        return res;
    };

    Solfege.prototype.addGap = function(dur, rest, midi) {
        var self = this, gi = (this.sel && this.sel.gi >= 0) ? this.sel.gi : this.activeGap();
        if (gi < 0) { return; }
        var g = this.gaps[gi], used = this.fillLen(gi), left = g[1] - g[0] - used;
        dur = this.dotted(dur, left);
        if (dur > left) { return; }
        var pos = g[0] + used, inbar = this.R.left(pos + this.off);
        var parts = dur <= inbar ? [dur] : decompose(inbar).concat(decompose(dur - inbar));
        var spelling = (!rest && midi !== undefined) ? this.spell(midi, pos + this.off) : null;
        var ctx = this.eventsBefore(pos);
        parts.forEach(function(d, i) {
            var pitch = null;
            if (!rest) { pitch = spelling ? pitchToken(spelling, ctx, self.R, function(p) { return self.keyaltAt(p); }, self.off) : self.pitch; }
            var ev = {rest: rest, pitch: pitch, dur: d, tie: !rest && i < parts.length - 1};
            if (spelling) { ev.base = abcBase(spelling.letter, spelling.alter, spelling.midi); ev.alt = spelling.alter; }
            self.fills[gi].push(ev);
            ctx.push(ev);
        });
        if (this.sel) {
            // Na invullen blijft de aanwijzer aan het einde van deze plek, tot die vol is.
            this.sel = this.fillLen(gi) >= g[1] - g[0] ? null : {gi: gi, li: this.toLns({list: this.fills[gi], start: g[0]}).length};
        }
        if (this.spellSel) { this.spellSel.value = ''; if (this.piano) { this.piano.refresh(); } }
        this.redraw();
    };

    Solfege.prototype.removeLastGap = function() {
        var gi = this.lastFilledGap();
        if (gi >= 0) { this.fills[gi].pop(); }
        this.redraw();
    };

    Solfege.prototype.dotGap = function() {
        var gi = this.lastFilledGap();
        if (gi < 0) { return; }
        var list = this.fills[gi], last = list[list.length - 1], g = this.gaps[gi];
        if (DOTTED[last.dur]) {
            last.dur = DOTTED[last.dur];
        } else if ((last.dur * 3) % 2 === 0) {
            var grown = last.dur * 3 / 2, start = g[0] + this.fillLen(gi) - last.dur;
            if (this.R.inbar(start + this.off) + grown <= this.R.lenAt(this.R.idx(start + this.off)) && this.fillLen(gi) - last.dur + grown <= g[1] - g[0]) { last.dur = grown; }
        }
        this.redraw();
    };

    Solfege.prototype.tieGap = function() {
        var gi = this.lastFilledGap();
        if (gi < 0) { return; }
        var list = this.fills[gi], last = list[list.length - 1];
        if (!last.rest) { last.tie = !last.tie; }
        this.redraw();
    };

    /** Kleurt wat de leerling zelf invult blauw en de nog lege plekken grijs. */
    Solfege.prototype.markGaps = function(tune) {
        var mine = [], blank = [];
        this.events.forEach(function(e, i) {
            if (e.blank) { blank.push(i); } else if (e.student) { mine.push(i); }
        });
        this.paintEvents(tune, this.toFlat(mine), '#0f6cbf');
        this.paintEvents(tune, this.toFlat(blank), '#aab4be');
    };

    // ---- Voortgangsbalk en cursor (E9) --------------------------------------------------------------

    function fmtTime(sec) {
        sec = Math.max(0, Math.round(sec));
        return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2);
    }

    /** Tijdstippen (ms in abcjs-tijd) en plekken van alle gebeurtenissen van een getekende partituur. */
    function eventTimings(tune) {
        var all;
        if (!tune) { return []; }
        try { if (!tune.noteTimings || !tune.noteTimings.length) { tune.setTiming(); } } catch (e) { return []; }
        all = tune.noteTimings || [];
        return all.filter(function(x) { return x && x.type !== 'end' && typeof x.left === 'number' && typeof x.top === 'number'; });
    }

    function timeScale(tune, msPerMeasure) {
        var m = 0;
        try { m = tune.millisecondsPerMeasure(); } catch (e) { m = 0; }
        return m > 0 ? msPerMeasure / m : 1;   // echte ms per abcjs-ms
    }

    /** Het tijdstip (seconden) bij een klik op de getekende partituur: de gebeurtenis net links van de klik in die regel. */
    function timeAtClick(tune, host, ev, msPerMeasure) {
        var svg = host && host.querySelector('svg'), tm = eventTimings(tune), r, vb, sx, sy, x, y, best = null, bestLine = null, i, e, d, bd = 1e9;
        if (!svg || !tm.length) { return null; }
        r = svg.getBoundingClientRect();
        vb = svg.viewBox && svg.viewBox.baseVal;
        sx = vb && vb.width ? vb.width / r.width : 1;
        sy = vb && vb.height ? vb.height / r.height : 1;
        x = (ev.clientX - r.left) * sx;
        y = (ev.clientY - r.top) * sy;
        for (i = 0; i < tm.length; i++) {   // eerst de regel (systeem) waarin geklikt is
            e = tm[i];
            d = y < e.top ? e.top - y : (y > e.top + e.height ? y - e.top - e.height : 0);
            if (d < bd) { bd = d; bestLine = e.line; }
        }
        for (i = 0; i < tm.length; i++) {
            e = tm[i];
            if (e.line !== bestLine) { continue; }
            if (!best || e.left <= x + 2) { best = e; }
        }
        return best ? best.milliseconds / 1000 * timeScale(tune, msPerMeasure) : null;
    }

    /**
     * Voortgangsbalk bij het afspelen: naar het begin, slepen of klikken om te springen, tijd, en een cursor in de partituur.
     * o: ctx, synth, host (waar de balk komt), total (seconden, incl. aftellen), lead (seconden aftellen),
     * tune + svgHost (voor de cursor, optioneel), msPerMeasure, alive(), finish(), onSeek(sec), strings.
     */
    function PlayBar(o) {
        var self = this, s = o.strings || {}, box = document.createElement('div'), rew = document.createElement('button'), range = document.createElement('input'), time = document.createElement('span');
        this.o = o;
        this.startAt = o.ctx.currentTime;
        this.drag = false;
        box.className = 'qtype-playbar';
        box.style.cssText = 'display:flex;align-items:center;gap:8px;margin:6px 0;max-width:760px';
        rew.type = 'button';
        rew.className = 'btn btn-sm btn-outline-secondary';
        rew.textContent = '\u23EE';
        rew.title = s.rewind || '';
        range.type = 'range';
        range.min = 0;
        range.max = 1000;
        range.value = 0;
        range.style.cssText = 'flex:1 1 auto;min-width:120px';
        range.title = s.seek_hint || '';
        range.setAttribute('aria-label', s.seek_hint || 'position');
        time.style.cssText = 'font-size:90%;min-width:5.5em;text-align:right';
        box.appendChild(rew);
        box.appendChild(range);
        box.appendChild(time);
        if (o.nobar) { box.style.display = 'none'; }   // beperkt aantal beurten: geen balk en niet springen, alleen de cursor
        o.host.appendChild(box);
        this.box = box; this.range = range; this.time = time;
        rew.addEventListener('click', function() { self.seek(0); });
        range.addEventListener('input', function() { self.drag = true; time.textContent = fmtTime(range.value / 1000 * o.total) + ' / ' + fmtTime(o.total); });
        range.addEventListener('change', function() { self.drag = false; self.seek(range.value / 1000 * o.total); });
        this.timer = w.setInterval(function() { self.tick(); }, 40);
        this.tick();
    }

    PlayBar.prototype.pos = function() { return this.o.ctx.currentTime - this.startAt; };

    PlayBar.prototype.setPos = function(sec) { this.startAt = this.o.ctx.currentTime - sec; };

    PlayBar.prototype.seek = function(sec) {
        var o = this.o;
        if (o.nobar) { return; }
        sec = Math.max(0, Math.min(sec, o.total - 0.05));
        try { o.synth.seek(sec, 'seconds'); } catch (e) { if (w.console) { w.console.error('solfege: springen mislukt', e); } return; }
        this.setPos(sec);
        if (o.onSeek) { o.onSeek(sec); }
        this.tick();
    };

    PlayBar.prototype.tick = function() {
        var o = this.o, p = this.pos();
        if (!o.alive()) { this.destroy(); return; }
        if (p >= o.total + 0.4) { this.destroy(); o.finish(); return; }
        if (!this.drag) { this.range.value = Math.round(Math.max(0, Math.min(1, p / o.total)) * 1000); }
        if (!this.drag) { this.time.textContent = fmtTime(Math.min(p, o.total)) + ' / ' + fmtTime(o.total); }
        this.cursor(p - (o.lead || 0));
    };

    PlayBar.prototype.cursor = function(t) {
        var o = this.o, svg, i, a, b, x, ns = 'http://www.w3.org/2000/svg', ms, tm;
        if (!o.tune || !o.svgHost) { return; }
        svg = o.svgHost.querySelector('svg');
        if (!svg) { return; }
        if (this.tuneRef !== o.tune) {
            this.tuneRef = o.tune;
            this.tm = eventTimings(o.tune);
            this.scale = timeScale(o.tune, o.msPerMeasure);
        }
        tm = this.tm;
        if (!tm.length || t < 0) { if (this.line) { this.line.style.display = 'none'; } return; }
        ms = t * 1000 / this.scale;
        a = tm[0];
        for (i = 0; i < tm.length; i++) { if (tm[i].milliseconds <= ms) { a = tm[i]; b = tm[i + 1]; } else { break; } }
        x = a.left;
        if (b && b.line === a.line && b.milliseconds > a.milliseconds) { x = a.left + (b.left - a.left) * Math.min(1, (ms - a.milliseconds) / (b.milliseconds - a.milliseconds)); }
        if (!this.line || this.line.ownerSVGElement !== svg) {
            this.line = document.createElementNS(ns, 'line');
            this.line.setAttribute('class', 'qtype-cursor');
            this.line.setAttribute('stroke', '#2e7d32');
            this.line.setAttribute('stroke-width', '2');
            this.line.setAttribute('stroke-opacity', '0.8');
            this.line.style.pointerEvents = 'none';
            svg.appendChild(this.line);
        }
        this.line.style.display = '';
        this.line.setAttribute('x1', x);
        this.line.setAttribute('x2', x);
        this.line.setAttribute('y1', a.top);
        this.line.setAttribute('y2', a.top + a.height);
    };

    PlayBar.prototype.destroy = function() {
        w.clearInterval(this.timer);
        if (this.box && this.box.parentNode) { this.box.parentNode.removeChild(this.box); }
        if (this.line && this.line.parentNode) { this.line.parentNode.removeChild(this.line); }
        this.box = null;
        this.line = null;
    };

    // ---- Afspelen ------------------------------------------------------------------

    Solfege.prototype.status = function(msg) {
        if (!this.statusEl) {
            this.statusEl = el('div', {style: 'color:#b00;font-size:90%;margin:3px 0'}, this.root);
        }
        this.statusEl.textContent = msg || '';
    };

    Solfege.prototype.toggle = function(key, abc, btn, label) {
        var self = this, s = this.cfg.strings;
        if (this.synths[key]) {
            try { this.synths[key].stop(); } catch (e) { /* niets */ }
            this.synths[key] = null;
            this.stopClicks(key);
            if (this.bars[key]) { this.bars[key].destroy(); this.bars[key] = null; }
            btn.textContent = label;
            this.status('');
            this.updateLimitUi(key);
            return;
        }
        if (this.loading) { return; }
        this.status('');
        var api = w.ABCJS.synth;
        var version = w.ABCJS.signature || '?';
        if (!api || typeof api.CreateSynth !== 'function') {
            var keys = api ? Object.keys(api).join(', ') : '-';
            this.status(s.nosynth + ' [abcjs: ' + version + '; synth: ' + keys + ']');
            if (w.console) { w.console.error('solfege: geen bruikbare ABCJS.synth', version, keys); }
            return;
        }
        // Niet elke abcjs-versie heeft supportsAudio(); dan controleren we zelf of er een AudioContext is.
        var canAudio = (typeof api.supportsAudio === 'function')
            ? api.supportsAudio() : !!(w.AudioContext || w.webkitAudioContext);
        if (!canAudio) {
            this.noAudio.style.display = '';
            return;
        }
        var lim = this.limits[key] || 0;
        if (lim > 0 && this.plays[key] >= lim) {
            this.updateLimitUi(key);
            return;
        }
        // De AudioContext moet binnen de klik worden gemaakt, anders blokkeert de browser het geluid.
        var ctx, resumed;
        try {
            ctx = sharedAudioContext();
            resumed = ctx.resume();
        } catch (e) {
            this.status(s.error + ': ' + (e && e.message ? e.message : e));
            return;
        }
        // De server beslist over de beurt (en geeft bij de opgave de ABC-tekst mee).
        var useServer = !!this.cfg.serverUrl && (key === 'exercise' || lim !== 0);
        this.loading = true;
        btn.textContent = s.loading;
        var request = useServer ? this.requestPlay(key) : Promise.resolve({allowed: true});
        request.then(function(res) {
            if (res.error) { throw new Error(res.error); }
            if (typeof res.plays === 'number') { self.plays[key] = res.plays; }
            if (!res.allowed) {
                self.loading = false;
                btn.textContent = label;
                self.updateLimitUi(key);
                return null;
            }
            var tune = res.abc || abc;
            if (!tune) { throw new Error('geen ABC ontvangen'); }
            return self.startSynth(key, tune, ctx, resumed, btn, label);
        }).catch(function(err) {
            self.loading = false;
            btn.textContent = label;
            self.updateLimitUi(key);
            var msg = err && (err.message || err.status) ? (err.message || err.status) : String(err);
            self.status(s.error + ': ' + msg);
            if (w.console) { w.console.error('solfege: synth-fout', err); }
        });
    };

    Solfege.prototype.startSynth = function(key, abc, ctx, resumed, btn, label) {
        var self = this, s = this.cfg.strings;
        // Alleen de opgave telt af, niet het afspelen van het eigen antwoord (ritme en melodie).
        var useCount = this.countInActive() && key !== 'answer', useClick = this.clickOn;
        // Opmaat: de ongebruikte tellen van de opmaat klinken als (zachte) tikken vóór de eerste noot; bij het eigen antwoord ook.
        var off = this.off || 0, leadOn = off > 0 && (useCount || useClick);
        var src = (useCount || leadOn) ? withCountIn(abc, this.bar, leadOn ? off : 0, useCount) : abc;
        src = swingAbc(src, this.cfg.swing, this.R, leadOn ? 0 : off, useCount ? this.bar : 0);
        var vis = parseTune(applyInstrument(src, this.inst));
        if (!vis) { throw new Error('ABC kon niet worden verwerkt'); }
        var synth = new w.ABCJS.synth.CreateSynth();
        var initOpts = {visualObj: vis, audioContext: ctx, millisecondsPerMeasure: this.cfg.msPerMeasure};
        // abcjs 5.x leest soundFontUrl bovenaan, 6.x onder 'options': beide meegeven.
        // Factor 1: abcjs 6.x past bij zijn eigen internetmap zelf factor 3 toe, en dat clipt bij akkoorden.
        initOpts.options = {soundFontVolumeMultiplier: 1};
        if (this.cfg.soundFontUrl) { initOpts.soundFontUrl = this.cfg.soundFontUrl; initOpts.options.soundFontUrl = this.cfg.soundFontUrl; }
        return Promise.resolve(resumed).then(function() {
            return synth.init(initOpts);
        }).then(function() {
            return synth.prime();
        }).then(function() {
            self.loading = false;
            self.synths[key] = synth;
            btn.textContent = s.stop;
            self.updateLimitUi(key);
            synth.start();
            var unitSec = self.cfg.msPerMeasure / 1000 / self.bar;
            var musicUnits = (key === 'exercise') ? self.max : (off > 0 ? self.total() : self.R.startOf(self.R.idx(Math.max(self.total(), 1) - 1) + 1));
            var pieceMeasures = Math.max(1, self.R.idx(musicUnits + off - 1) + 1);
            var prefixUnits = (useCount ? self.bar : 0) + (leadOn ? off : 0);
            var lead = prefixUnits * unitSec;
            var total = (musicUnits + prefixUnits) * unitSec;
            if (self.R.tempoVary) {
                // Tempowisselingen: aftellen in het eerste tempo, daarna elke maat in zijn eigen tempo.
                lead = (useCount ? self.bar * self.R.unitSecAt(0) : 0) + (leadOn ? self.R.secAt(off) : 0);
                total = lead + self.R.secAt(musicUnits + off) - self.R.secAt(off);
            }
            var plan = (useCount || useClick) ? (self.R.uniform ? clickPlan : clickPlanR)({
                R: self.R, measures: pieceMeasures, beatsPerMeasure: self.beatsPerMeasure,
                beatSec: self.cfg.msPerMeasure / 1000 / self.beatsPerMeasure,
                beatLens: self.beatLens, barUnits: self.bar, unitSec: self.cfg.msPerMeasure / 1000 / self.bar,
                countIn: useCount, click: useClick, off: off
            }) : [];
            // Tikken en aftellen vanaf een bepaald moment (begin, of na springen) inplannen.
            function scheduleClicks(from) {
                var bus, t0 = ctx.currentTime;
                self.stopClicks(key);
                if (!plan.length) { return; }
                bus = ctx.createGain();
                bus.gain.value = 0.35;   // volume van aftellen en meetikken (was 0.7)
                bus.connect(ctx.qtypeRealDest || ctx.destination);
                self.audio[key] = bus;
                plan.forEach(function(c) { if (c.t >= from - 0.001) { woodblock(ctx, bus, t0 + c.t - from, c.accent, c.soft); } });
            }
            var from = 0;
            if (self.startFrom > 0) {
                from = Math.min(total - 0.1, lead + self.startFrom);
                try { synth.seek(from, 'seconds'); } catch (e) { from = 0; }
            }
            self.startFrom = 0;
            scheduleClicks(from);
            var cursorOk = (key === 'answer') || (key === 'exercise' && !!self.poly);
            if (self.bars[key]) { self.bars[key].destroy(); }
            self.bars[key] = new PlayBar({
                ctx: ctx, synth: synth, host: btn.parentNode, total: total, lead: lead, nobar: (self.limits[key] || 0) !== 0, msPerMeasure: self.cfg.msPerMeasure, strings: s,
                tune: cursorOk ? self.tuneObj : null, svgHost: cursorOk ? self.out : null,
                alive: function() { return self.synths[key] === synth; },
                onSeek: function(sec) { scheduleClicks(sec); },
                finish: function() {
                    if (self.synths[key] === synth) {
                        self.synths[key] = null;
                        self.stopClicks(key);
                        self.bars[key] = null;
                        btn.textContent = label;
                        self.updateLimitUi(key);
                    }
                }
            });
            self.bars[key].setPos(from);
        });
    };

    // ---- Docentenformulier -----------------------------------------------------------

    function initEditor(cfg) {
        var ta = document.getElementById(cfg.bodyfield);
        if (!ta && !cfg.pickupOnly) { return; }   // pickupOnly: willekeurige vraag, alleen het balkje voor de opmaat
        function val(name, def) {
            var e = document.getElementById('id_musictheory_' + name);
            return e && e.value ? e.value : def;
        }
        var pickField = document.getElementsByName('musictheory_pickup')[0] || null;
        var pickEnd = document.getElementById('id_musictheory_pickupend');
        var pickHost = cfg.pickupid ? document.getElementById(cfg.pickupid) : null;
        var rowOf0 = function(n) { return n.closest('.fitem') || n.closest('.form-group') || n.parentNode; };
        function pickupValue() {
            var ts = val('timesignature', '4/4'), p = pickField ? (parseInt(pickField.value, 10) || 0) : 0;
            return (p > 0 && p < barUnits(ts)) ? p : 0;
        }
        var pickChk = document.getElementById('id_musictheory_showpickup');
        function syncPickEnd() {
            var on = !pickChk || pickChk.checked;
            if (pickEnd) { rowOf0(pickEnd).style.display = (on && pickupValue() > 0) ? '' : 'none'; }
            if (pickHost) { rowOf0(pickHost).style.display = on ? '' : 'none'; }
        }
        // Het balkje voor de lengte van de opmaat: een klein ritme-invoerveld (alleen de totale lengte wordt bewaard).
        var pickMini = null, pickDirty = false;
        function buildPickMini() {
            if (!pickHost || !pickField) { return; }
            // Verborgen bouwen geeft verkeerde knopplaatjes (de afmetingen zijn dan nul): pas bouwen als het balkje zichtbaar is.
            if (pickChk && !pickChk.checked) { pickDirty = true; return; }
            pickDirty = false;
            var ts = val('timesignature', '4/4'), bar = barUnits(ts), p, rests = '';
            p = pickupValue();
            if (!p) { pickField.value = '0'; }
            decompose(p).forEach(function(d) { rests += 'c' + d + ' '; });
            pickHost.innerHTML = '';
            var inp = document.createElement('input');
            inp.type = 'hidden';
            inp.id = 'musictheory_pickup_mini_ans';
            pickHost.appendChild(inp);
            var box = document.createElement('div');
            box.id = 'musictheory_pickup_mini';
            pickHost.appendChild(box);
            pickMini = new Solfege({
                id: 'musictheory_pickup_mini', inputname: 'musictheory_pickup_mini_ans', timesignature: ts, key: 'C', melodic: false,
                measurecount: 1, maxUnits: bar - 1, beatgrouping: val('beatgrouping', ''), measuresperline: 1, firstbar: 1,
                msPerMeasure: 2000, pitchlow: 'C', pitchhigh: 'c', readonly: false, exercise: false, mini: true,
                maxPlaysAnswer: -1, usedButtons: {notes: [32, 16, 8, 4, 2, 1], rests: [], dot: true, tie: false}, allowAccidentals: false, swing: 0, initial: rests, imgbase: cfg.imgbase, strings: cfg.strings,
                soundFontUrl: '', showLabels: false, namePos: 'none', nameStyle: 'letters', countIn: 0, click: false,
                onChange: function(total) {
                    var cur = String(parseInt(pickField.value, 10) || 0);
                    if (String(total) === cur) { return; }
                    pickField.value = String(total);
                    syncPickEnd();
                    pickField.dispatchEvent(new w.Event('change', {bubbles: true}));
                }
            });
            syncPickEnd();
        }
        var meterField = document.getElementsByName('musictheory_meterchanges')[0] || null;
        var showMeter = document.getElementById('id_musictheory_showmeter');
        var keyField = document.getElementsByName('musictheory_keychanges')[0] || null;
        var showKeys = document.getElementById('id_musictheory_showkeychanges');
        var tempoField = document.getElementsByName('musictheory_tempochanges')[0] || null;
        var showTempo = document.getElementById('id_musictheory_showtempochanges');
        function rosterNow() {
            var spec = (meterField && (!showMeter || showMeter.checked)) ? meterField.value : '', n, r;
            var kspec = (keyField && (!showKeys || showKeys.checked)) ? keyField.value : '';
            var tspec = (tempoField && (!showTempo || showTempo.checked)) ? tempoField.value : '';
            if (!spec && !kspec && !tspec) { return null; }
            n = parseInt(val('measurecount', '1'), 10) || 1;
            var tu = document.getElementById('id_musictheory_tempounit'), tunit = tu ? tu.value : 'q';
            r = rosterFromSpec(spec, val('timesignature', '4/4'), val('beatgrouping', ''), val('firstbar', '1'), pickupValue() > 0, n, kspec, val('key', 'C'),
                tspec, (parseFloat(val('abctempo', '80')) || 80) * (({q: 8, e: 4, dq: 12, h: 16})[tunit] || 8) / 8, tunit);
            return r;
        }
        function rebuild() {
            var ts = val('timesignature', '4/4');
            var tempoUnit = document.getElementById('id_musictheory_tempounit');
            var tempo = (parseFloat(val('abctempo', '80')) || 80) * (({q: 8, e: 4, dq: 12, h: 16})[tempoUnit ? tempoUnit.value : 'q'] || 8) / 8;
            new Solfege({
                rooster: rosterNow(),
                id: cfg.id, inputname: cfg.bodyfield, timesignature: ts, key: val('key', 'C'),
                melodic: cfg.melodic, measurecount: parseInt(val('measurecount', '1'), 10) || 1, pickup: pickupValue(), pickupEnd: !!(pickEnd && pickEnd.checked), beatgrouping: val('beatgrouping', ''), measuresperline: parseInt(val('measuresperline', '4'), 10) || 4, tuplets: cfg.tuplets,
            firstbar: (isNaN(parseInt(val('firstbar', '1'), 10)) ? 1 : parseInt(val('firstbar', '1'), 10)),
                msPerMeasure: Math.round(barUnits(ts) / 8 * 60000 / tempo),
                pitchlow: val('pitchlow', 'C,'), pitchhigh: val('pitchhigh', "c'"), readonly: false, exercise: false,
                allowAccidentals: true, keySound: true, swing: parseInt(val('swing', '0'), 10) || 0,
                pianoNames: !!(document.getElementById('id_musictheory_pianonames') ? document.getElementById('id_musictheory_pianonames').checked : true),
                initial: ta.value, imgbase: cfg.imgbase, strings: cfg.strings, soundFontUrl: cfg.soundFontUrl,
                showLabels: !!(document.getElementById('id_musictheory_showlabels') && document.getElementById('id_musictheory_showlabels').checked),
                namePos: val('notenamepos', 'none'), nameStyle: val('notenamestyle', 'letters'),
                countIn: (parseInt(val('countin', '0'), 10) > 0) ? 1 : 0,
                click: !!(document.getElementById('id_musictheory_click') && document.getElementById('id_musictheory_click').checked)
            });
        }
        ['timesignature', 'beatgrouping', 'measuresperline', 'firstbar', 'key', 'measurecount', 'abctempo', 'swing', 'countin', 'click', 'pitchlow', 'pitchhigh', 'pianonames', 'showlabels', 'notenamepos', 'notenamestyle'].forEach(function(n) {
            var e = document.getElementById('id_musictheory_' + n);
            if (e && ta) { e.addEventListener('change', rebuild); }
        });
        if (ta) { ta.addEventListener('change', rebuild); }
        if (ta && meterField) { meterField.addEventListener('change', rebuild); }
        if (ta && keyField) { keyField.addEventListener('change', rebuild); }
        if (ta && tempoField) { tempoField.addEventListener('change', rebuild); }
        if (ta && document.getElementById('id_musictheory_tempounit')) { document.getElementById('id_musictheory_tempounit').addEventListener('change', rebuild); }
        if (pickField && ta) { pickField.addEventListener('change', rebuild); }
        if (pickEnd && ta) { pickEnd.addEventListener('change', rebuild); }
        if (pickChk) {
            if (pickupValue() > 0) { pickChk.checked = true; }
            pickChk.addEventListener('change', function() {
                if (!pickChk.checked && pickField && pickField.value !== '0') {
                    // Vinkje uit: geen opmaat meer.
                    pickField.value = '0';
                    if (pickEnd) { pickEnd.checked = false; }
                    buildPickMini();
                    pickField.dispatchEvent(new w.Event('change', {bubbles: true}));
                }
                syncPickEnd();
                if (pickChk.checked && (pickDirty || !pickMini)) { buildPickMini(); }
            });
        }
        var tsSel = document.getElementById('id_musictheory_timesignature');
        if (tsSel && pickHost) { tsSel.addEventListener('change', buildPickMini); }
        var bgSel = document.getElementById('id_musictheory_beatgrouping');
        if (bgSel && pickHost) { bgSel.addEventListener('change', buildPickMini); }
        if (!ta) {
            // Willekeurige vraag: verder niets te tekenen dan het balkje voor de opmaat.
            syncPickEnd();
            buildPickMini();
            syncPickEnd();
            return;
        }
        // "ABC notatie weergeven": het tekstveld wordt verborgen (maar altijd meegestuurd). Staat er een fout, dan tonen we het toch.
        var chk = document.getElementById('id_musictheory_showabc');
        var rowOf = function(n) { return n.closest('.fitem') || n.closest('.form-group') || n.parentNode; };
        var hasError = function(row) {
            var e = row ? row.querySelectorAll('[id^="id_error_"], .invalid-feedback, .form-control-feedback') : null, i;
            for (i = 0; e && i < e.length; i++) { if ((e[i].textContent || '').replace(/\s+/g, '') !== '') { return true; } }
            return false;
        };
        if (chk) {
            var abcRow = rowOf(ta);
            if (hasError(abcRow)) { chk.checked = true; }
            var syncAbc = function() { abcRow.style.display = chk.checked ? '' : 'none'; };
            chk.addEventListener('change', syncAbc);
            syncAbc();
        }
        // Fout bij het invoerveld voor de maten: rode rand eromheen.
        var edBox = document.getElementById(cfg.id);
        if (edBox && hasError(rowOf(edBox))) {
            edBox.style.cssText += ';border:1px solid #ca3120;border-radius:4px;padding:4px';
        }
        if (w.qtypeSolfegeImport) {
            try { w.qtypeSolfegeImport.init(cfg, ta); } catch (e) { if (w.console) { w.console.error('solfege import', e); } }
        }
        if (w.qtypeSolfegeGaps && cfg.gapsid) {
            try { w.qtypeSolfegeGaps.init(cfg, ta); } catch (e) { if (w.console) { w.console.error('solfege gaps', e); } }
        }
        // "Maak een invuloefening van": de selectie van lege plekken (en wat de leerling hoort) staat verborgen tot het vinkje aan staat.
        var gchk = document.getElementById('id_musictheory_showgaps');
        if (gchk && cfg.gapsid) {
            var gEd = document.getElementById(cfg.gapsid), gPlay = document.getElementById('id_musictheory_gapsplay');
            var gField = document.getElementsByName(cfg.gapsfield)[0];
            var gRows = [gEd ? rowOf(gEd) : null, gPlay ? rowOf(gPlay) : null].filter(function(r) { return !!r; });
            if (gField && String(gField.value).replace(/\s+/g, '') !== '') { gchk.checked = true; }
            var syncGaps = function() { gRows.forEach(function(r) { r.style.display = gchk.checked ? '' : 'none'; }); };
            gchk.addEventListener('change', function() {
                syncGaps();
                if (gchk.checked) { ta.dispatchEvent(new w.Event('change', {bubbles: true})); }   // tekent de selectie opnieuw, nu hij zichtbaar is
            });
            if (gchk.form && gField) {
                // Staat het vinkje uit, dan zijn er geen lege plekken.
                gchk.form.addEventListener('submit', function() { if (!gchk.checked) { gField.value = ''; } });
            }
            syncGaps();
        }
        rebuild();
        syncPickEnd();
        buildPickMini();
        syncPickEnd();
    }

    // ---- Toon bij invoer in de andere vraagtypes (noot, interval, toonladder, akkoord schrijven) -----------

    var ENTRY_KEY = 'qtypeSolfegeEntrySound';
    var BASE_PC = {C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11};
    var ALTER = {bb: -2, b: -1, n: 0, '#': 1, x: 2};

    /** Alle noten in een antwoordtekst als MIDI-nummers, bv. "Cn4 E#4" => [60, 65]. */
    function parseNotes(str) {
        var out = [], re = /([A-G])(bb|n|#|b|x)?([1-6])/g, m, kb = /^\s*(\d{1,2})-(\d)\s*$/.exec(String(str || ''));
        if (kb) { return [12 * (parseInt(kb[2], 10) + 1) + parseInt(kb[1], 10)]; }   // pianoinvoer: "toonklasse-register"
        while ((m = re.exec(String(str || '')))) {
            out.push(12 * (parseInt(m[3], 10) + 1) + BASE_PC[m[1]] + (m[2] ? ALTER[m[2]] : 0));
        }
        return out;
    }

    /** Noten die in cur staan maar niet in prev (met aantallen), in volgorde van cur. */
    function addedNotes(prev, cur) {
        var left = prev.slice(), added = [];
        cur.forEach(function(n) {
            var i = left.indexOf(n);
            if (i >= 0) { left.splice(i, 1); } else { added.push(n); }
        });
        return added;
    }

    function initEntrySound(cfg) {
        try { initEntrySoundInner(cfg); } catch (e) { if (w.console) { w.console.error('solfege entrysound', e); } }
    }

    function initEntrySoundInner(cfg) {
        var input = document.getElementById(cfg.inputname);
        if (!input || cfg.readonly) { return; }
        var s = cfg.strings, insts = cfg.instruments || [], inst = insts.length ? insts[0] : null;
        insts.forEach(function(it) { if (it.value === cfg.defaultInstrument) { inst = it; } });
        var on = !!cfg.defaultOn;
        try {
            var st = w.localStorage.getItem(ENTRY_KEY);
            if (st === '1') { on = true; } else if (st === '0') { on = false; }
            var saved = w.localStorage.getItem(INSTRUMENT_KEY);
            insts.forEach(function(it) { if (it.value === saved) { inst = it; } });
        } catch (e) { /* niets */ }
        if (typeof cfg.defaultVolume === 'number' && cfg.defaultVolume >= 0 && cfg.defaultVolume <= 100) { DEFAULT_VOLUME = cfg.defaultVolume; }

        var bar = document.createElement('div');
        bar.style.cssText = 'margin:4px 0';
        var lbl = document.createElement('label');
        var cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = on;
        cb.addEventListener('change', function() {
            on = cb.checked;
            try { w.localStorage.setItem(ENTRY_KEY, on ? '1' : '0'); } catch (e) { /* niets */ }
        });
        lbl.appendChild(cb);
        lbl.appendChild(document.createTextNode(' ' + s.keysound_short));
        bar.appendChild(lbl);
        if (insts.length > 1) {
            var sel = document.createElement('select');
            sel.title = s.instrument;
            sel.style.marginLeft = '10px';
            insts.forEach(function(it) {
                var o = document.createElement('option');
                o.value = it.value;
                o.textContent = it.label;
                if (inst && it.value === inst.value) { o.selected = true; }
                sel.appendChild(o);
            });
            sel.addEventListener('change', function() {
                insts.forEach(function(it) { if (it.value === sel.value) { inst = it; } });
                try { w.localStorage.setItem(INSTRUMENT_KEY, sel.value); } catch (e) { /* niets */ }
            });
            bar.appendChild(sel);
        }
        var vol = document.createElement('span');
        vol.style.marginLeft = '10px';
        vol.appendChild(document.createTextNode(s.volume + ' '));
        var slider = document.createElement('input');
        slider.type = 'range';
        slider.min = '0'; slider.max = '100'; slider.step = '5';
        slider.value = String(currentVolume());
        slider.style.cssText = 'vertical-align:middle;width:120px';
        slider.title = s.volume;
        slider.addEventListener('input', function() { setVolume(parseInt(slider.value, 10)); });
        (w.qtypeSolfegeSliders = w.qtypeSolfegeSliders || []).push(slider);
        vol.appendChild(slider);
        bar.appendChild(vol);

        var anchor = document.getElementById('musictheory_div_canvas_' + cfg.inputname) || input;
        anchor.parentNode.insertBefore(bar, anchor);

        var prev = parseNotes(input.value);
        setInterval(function() {
            var el2 = document.getElementById(cfg.inputname);
            if (!el2) { return; }
            var cur = parseNotes(el2.value);
            var added = addedNotes(prev, cur);
            prev = cur;
            if (on && added.length && added.length <= 4) {
                added.forEach(function(n) { playNote(n, inst, cfg.soundFontUrl); });
            }
        }, 150);
    }

    w.qtypePlayBar = {create: function(o) { return new PlayBar(o); }, timeAtClick: timeAtClick};
    w.qtypeSolfege = {
        init: function(cfg) {
            if (typeof cfg.defaultVolume === 'number' && cfg.defaultVolume >= 0 && cfg.defaultVolume <= 100) { DEFAULT_VOLUME = cfg.defaultVolume; }
            whenAbc(function() { new Solfege(cfg); });
        },
        initEditor: function(cfg) { whenAbc(function() { initEditor(cfg); }); },
        create: function(cfg) { return new Solfege(cfg); },   // voor poly.js (meerstemmig): geeft de instantie terug
        _internals: function() { return {rosterFromSpec: rosterFromSpec, makeRoster: makeRoster, parse: parse, barUnits: barUnits, beamify: beamify, breakLines: breakLines, decompose: decompose}; },
        entrySound: function(cfg) { whenAbc(function() { initEntrySound(cfg); }); },
        beamify: beamify, breakLines: breakLines, addBarNumbers: addBarNumbers,
        audio: {applyInstrument: applyInstrument, parseTune: parseTune, midiToAbc: midiToAbc},
        displayBody: displayBody,
        hideTempoMarks: hideTempoMarks,
        tempoRow: tempoRow,
        registerTempo: registerTempo,
        rosterOf: function(cfg) { return makeRoster(cfg); },
        qMark: qMark,
        clickPlanR: clickPlanR,
        beatList: beatList,
        formRoster: function(spec, first, firstg, firstbar, pickup, nbars, keySpec, firstKey, tempoSpec, firstTempo, tempoUnit) {
            var list = (spec || keySpec || tempoSpec) ? rosterFromSpec(spec, first, firstg, firstbar, pickup, nbars, keySpec, firstKey, tempoSpec, firstTempo, tempoUnit) : null;
            return makeRoster({timesignature: first, beatgrouping: firstg, rooster: list, tempo: firstTempo});
        },
        iconButton: function(parent, abc, label, handler, opts, cfg) {
            // Knop met hetzelfde plaatje en dezelfde afmetingen als de nootknoppen van de invoer (voor het formulier van de docent).
            return Solfege.prototype.button.call({cfg: cfg || {}}, parent, null, handler, label, abc, opts || {});
        },
        _test: {clickPlanR: clickPlanR, makeRoster: makeRoster, beatList: beatList, beamList: beamList, groupUnits: groupUnits, beamify: beamify, swingAbc: swingAbc, clickPlan: clickPlan, withCountIn: withCountIn, beatUnits: beatUnits, keyAlterations: keyAlterations,
                baseMidi: baseMidi, abcBase: abcBase, spellKey: spellKey, pitchToken: pitchToken, keyName: keyName,
                contextAlter: contextAlter, diatonicSpelling: diatonicSpelling, sharedAudioContext: sharedAudioContext,
                volumeToGain: volumeToGain, setVolume: setVolume, currentVolume: currentVolume,
                midiToAbc: midiToAbc, applyInstrument: applyInstrument, parseNotes: parseNotes, addedNotes: addedNotes}
    };
})(window);
