/* Playback en check (fase 1): ritme opnemen met de microfoon, aanslagen herkennen en de controle op de server laten doen. */
(function() {
    'use strict';
    var w = window;

    function el(tag, attrs, parent) {
        var e = document.createElement(tag), k;
        attrs = attrs || {};
        for (k in attrs) {
            if (k === 'text') { e.textContent = attrs[k]; }
            else if (k === 'style') { e.style.cssText = attrs[k]; }
            else { e.setAttribute(k, attrs[k]); }
        }
        if (parent) { parent.appendChild(e); }
        return e;
    }
    function fmt(s, o) {
        return String(s).replace(/\{(\w+)\}/g, function(m, k) { return o[k] === undefined ? m : o[k]; });
    }

    var AUDIO_RE = /^[a-f0-9]{24}\.(webm|ogg|mp4)$/;

    // ---- Toonhoogteherkenning (melodie) ----------------------------------------------------------------

    var NOTE_NAMES = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
    /** MIDI-nummer => naam met octaaf, bv. 60 => C4. */
    function midiName(n) {
        n = Math.round(n);
        return NOTE_NAMES[((n % 12) + 12) % 12] + (Math.floor(n / 12) - 1);
    }
    function median(a) {
        var b = a.slice().sort(function(x, y) { return x - y; }), k = b.length;
        if (!k) { return 0; }
        return (k % 2) ? b[(k - 1) / 2] : (b[k / 2 - 1] + b[k / 2]) / 2;
    }

    /**
     * Grondtoon van een stukje geluid met de YIN-methode (autocorrelatie met normalisatie).
     * Geeft {f: frequentie in Hz, c: zekerheid 0..1} of null als er geen duidelijke toon is.
     */
    function yin(buf, sr) {
        var W = buf.length, half = W >> 1, tauMin = Math.max(2, Math.floor(sr / 1500)), tauMax = Math.min(half - 2, Math.floor(sr / 60));
        var d = new Float32Array(tauMax + 2), tau, i, diff, sum, run = 0, thr = 0.15, best = -1;
        for (tau = 1; tau <= tauMax + 1; tau++) {
            sum = 0;
            for (i = 0; i < half; i++) { diff = buf[i] - buf[i + tau]; sum += diff * diff; }
            run += sum;
            d[tau] = run > 0 ? sum * tau / run : 1;   // genormaliseerd verschil
        }
        for (tau = tauMin; tau <= tauMax; tau++) {
            if (d[tau] < thr) {
                while (tau + 1 <= tauMax && d[tau + 1] < d[tau]) { tau++; }
                best = tau;
                break;
            }
        }
        if (best < 0) {
            // geen dal onder de drempel: neem het diepste dal als dat toch redelijk duidelijk is
            var mn = 1, mt = -1;
            for (tau = tauMin; tau <= tauMax; tau++) { if (d[tau] < mn) { mn = d[tau]; mt = tau; } }
            if (mt < 0 || mn > 0.25) { return null; }
            best = mt;
        }
        // parabolische interpolatie voor een nauwkeuriger periode
        var x0 = best > 1 ? d[best - 1] : d[best], x1 = d[best], x2 = best < tauMax ? d[best + 1] : d[best];
        var den = x0 + x2 - 2 * x1, shift = den !== 0 ? 0.5 * (x0 - x2) / den : 0;
        if (shift > 1 || shift < -1) { shift = 0; }
        return {f: sr / (best + shift), c: Math.max(0, 1 - d[best])};
    }

    /** Houdt de laatste stukjes geluid bij en bepaalt om de ~21 ms de toonhoogte; bewaart alle toonhoogtes (frames). */
    function makePitchTracker(sr, BUF) {
        var W = 2048, win, n = 0, frames = [];
        while (W < sr / 60 * 2.1) { W *= 2; }
        win = new Float32Array(W);
        return {
            frames: frames,
            push: function(d, now, minRms) {
                var i, s = 0, start = W >> 1, rms, p, f;
                win.copyWithin(0, BUF);
                win.set(d, W - BUF);
                n++;
                if (n % 2) { return null; }
                for (i = start; i < W; i++) { s += win[i] * win[i]; }
                rms = Math.sqrt(s / (W - start));
                if (rms < minRms) { return null; }
                p = yin(win, sr);
                if (!p || p.c < 0.7) { return null; }
                f = {t: now - W / (2 * sr), m: 69 + 12 * Math.log2(p.f / 440), c: p.c, r: rms};
                frames.push(f);
                return f;
            }
        };
    }

    /**
     * Maakt noten van de aanslagen en de toonhoogte-frames (tijden in ms vanaf maat 1).
     * - Een aanslag zonder klankverschil (legato) die toch een nieuwe toonhoogte heeft, wordt een extra aanslag.
     * - De toonhoogte van een noot is de mediaan van de stabiele frames kort na de aanslag (0 = niet te horen).
     * @return {onsets: [ms], pitches: [MIDI of 0]}
     */
    function buildNotes(frames, onsets) {
        var fr = frames.filter(function(f) { return f.m > 20 && f.m < 120; }).sort(function(a, b) { return a.t - b.t; });
        var runs = [], cur = null, i, f, k;
        for (i = 0; i < fr.length; i++) {
            f = fr[i];
            if (cur && f.t - cur.end <= 50 && Math.abs(f.m - median(cur.m)) <= 0.6) {
                cur.m.push(f.m);
                cur.end = f.t;
            } else {
                if (cur && cur.m.length >= 3) { runs.push(cur); }
                cur = {start: f.t, end: f.t, m: [f.m]};
            }
        }
        if (cur && cur.m.length >= 3) { runs.push(cur); }
        var all = onsets.slice();
        for (k = 1; k < runs.length; k++) {
            var prev = runs[k - 1], r = runs[k];
            if (Math.abs(median(r.m) - median(prev.m)) >= 0.8 && r.start - prev.end <= 80) {
                var near = all.some(function(o) { return Math.abs(o - r.start) <= 100; });
                if (!near) { all.push(r.start - 10); }
            }
        }
        all.sort(function(a, b) { return a - b; });
        // aanslagen die (bijna) op elkaar vallen samenvoegen
        var ons = [];
        all.forEach(function(o) { if (!ons.length || o - ons[ons.length - 1] > 40) { ons.push(o); } });
        var pitches = ons.map(function(o, j) {
            var hi = Math.min(o + 250, j + 1 < ons.length ? ons[j + 1] - 30 : o + 250), vals, from;
            for (from = 40; from >= 0; from -= 30) {
                vals = fr.filter(function(x) { return x.t >= o + from && x.t <= hi; }).map(function(x) { return x.m; });
                if (vals.length >= 2) { return Math.round(median(vals) * 100) / 100; }
            }
            return 0;
        });
        return {onsets: ons.map(function(o) { return Math.round(o); }), pitches: pitches};
    }

    // Toestemming en koptelefoon: alle Playback-vragen van dezelfde toetspoging delen een keuze.
    // Op een pagina toont de bovenste vraag het vinkje, de andere een korte regel; de keuze wordt per
    // toetspoging (usageid) in sessionStorage onthouden, zodat ze ook op de volgende pagina geldt.
    var SH = {};
    function shStore(key, val) {
        try {
            if (val === undefined) { return w.sessionStorage.getItem(key) === '1'; }
            w.sessionStorage.setItem(key, val ? '1' : '0');
        } catch (e) { /* opslag geblokkeerd: dan alleen per pagina */ }
        return false;
    }
    function shHash(t) {
        var h = 0, i;
        for (i = 0; i < t.length; i++) { h = ((h << 5) - h + t.charCodeAt(i)) | 0; }
        return String(h);
    }
    function shRefreshAll() { var k; for (k in SH) { if (SH.hasOwnProperty(k)) { shRefresh(SH[k]); } } }
    function shRefresh(g) {
        g.members.forEach(function(m) {
            var ownerShown = g.owner.label.offsetParent !== null;
            var compact = m !== g.owner && !m.forced && (g.val || ownerShown);
            m.input.checked = g.val;
            m.label.style.display = compact ? 'none' : '';
            m.note.style.display = compact ? '' : 'none';
            m.noteText.textContent = (g.val ? m.texts.ok : m.texts.todo) + ' ';
            m.noteLink.textContent = g.val ? m.texts.change : m.texts.go;
        });
    }
    /** Koppelt een vinkje (input in label) aan de gedeelde keuze met de gegeven naam. */
    function shJoin(c, name, input, label, wrap, texts, onChange) {
        var key = 'qtmt_pb_' + c.usageid + '_' + name, g = SH[key];
        if (!g) { g = SH[key] = {val: shStore(key), members: [], owner: null}; }
        var note = el('div', {style: 'display:none;margin:4px 0;font-size:90%;color:#2e7d32'}, wrap);
        var m = {input: input, label: label, note: note, forced: false, texts: texts};
        m.noteText = el('span', {}, note);
        m.noteLink = el('a', {href: '#', style: 'margin-left:2px'}, note);
        if (!g.owner) { g.owner = m; }
        g.members.push(m);
        input.addEventListener('change', function() {
            g.val = input.checked; shStore(key, g.val); shRefresh(g);
            if (onChange) { onChange(g.val); }
        });
        m.noteLink.addEventListener('click', function(ev) {
            ev.preventDefault();
            if (g.val) { m.forced = true; shRefresh(g); } else if (g.owner.label.scrollIntoView) { g.owner.label.scrollIntoView({block: 'center'}); }
        });
        shRefresh(g);
    }

    function Pb(cfg) {
        this.cfg = cfg;
        this.s = cfg.strings;
        this.root = document.getElementById(cfg.id);
        this.input = document.getElementById(cfg.inputname);
        this.tf = 1;                 // tempofactor van de regelaar van de leerling (2 = twee keer zo snel); alle opgeslagen tijden zijn op het tempo van de vraag
        if (cfg.tempoAdjust && w.qtypeSolfege && w.qtypeSolfege.registerTempo) {
            var selfT = this;
            w.qtypeSolfege.registerTempo(cfg, function(f) { selfT.tf = f; selfT._roster = null; });
        }
        this.attempts = [];          // {onsets: [...], res: {hits, extras, score, offset}}
        this.shown = -1;
        this.busy = false;
        this.plays = {exercise: cfg.playsExercise || 0, answer: cfg.playsAnswer || 0};
        this.inst = this.defaultInst();
        this.srcs = [];
        this.shift = 0;              // halve tonen die het instrument van de leerling anders klinkt dan genoteerd (melodie)
        this.mode = 'mic';           // 'mic' of 'midi': waarmee de leerling nu opneemt
        this.midiNames = [];
        this.midiSupported = !!navigator.requestMIDIAccess;
        this.build();
        var self = this, initial = null;
        try { initial = JSON.parse(cfg.initial || 'null'); } catch (e) { initial = null; }
        var list = (initial && initial.attempts) || [];
        list.forEach(function(a, i) {
            self.attempts.push({onsets: a.onsets || [], pitches: a.pitches, shift: a.shift || 0, res: cfg.attempts[i] || null,
                audio: (typeof a.audio === 'string' && AUDIO_RE.test(a.audio)) ? a.audio : undefined});
        });
        this.renderNotation();
        this.updateList();
        if (this.attempts.length) { this.show(this.attempts.length - 1); }
        if (!cfg.readonly) { this.applyMode(); this.initMidi(); }
        this.refreshAttemptsUi();
        this.updateListenUi();
        this.setStatus(this.s.status_idle);
    }

    Pb.prototype.build = function() {
        var c = this.cfg, s = this.s, self = this, r = this.root;
        r.innerHTML = '';
        r.style.cssText = 'max-width:780px';
        this.notation = el('div', {style: 'overflow-x:auto;margin:6px 0'}, r);
        if (c.hasGaps) { el('div', {text: s.gaplegend, style: 'font-size:90%;color:#1565c0;margin:2px 0 6px'}, r); }
        if (c.maxPlaysExercise !== -1) {
            var eb = el('div', {style: 'margin:6px 0'}, r);
            this.btnEx = el('button', {type: 'button', 'class': 'btn btn-secondary'}, eb);
            this.btnEx.addEventListener('click', function() { self.listen('exercise', self.btnEx, null); });
        }
        if (!c.readonly) {
            if (c.saveAudio) {
                var cw = el('div', {}, r);
                var cl = el('label', {style: 'display:block;margin:4px 0;padding:6px 10px;background:#fff8e1;border:1px solid #e6cf7a;border-radius:6px'}, cw);
                this.consent = el('input', {type: 'checkbox'}, cl);
                cl.appendChild(document.createTextNode(' ' + c.consentText));
                shJoin(c, 'consent' + shHash(c.consentText), this.consent, cl, cw,
                    {ok: s.share_consent_ok, todo: s.share_consent_todo, change: s.share_change, go: s.share_goto},
                    function(val) { self.sendConsent(val).catch(function() { /* de volgende opname probeert het opnieuw */ }); });
            }
            var hpw = el('div', {}, r);
            var hp = el('label', {style: 'display:block;margin:4px 0'}, hpw);
            this.hp = el('input', {type: 'checkbox'}, hp);
            hp.appendChild(document.createTextNode(' ' + s.headphones));
            shJoin(c, 'hp', this.hp, hp, hpw, {ok: s.share_hp_ok, todo: s.share_hp_todo, change: s.share_change, go: s.share_goto});
            if (c.tempoAdjust && w.qtypeSolfege && w.qtypeSolfege.tempoRow) { w.qtypeSolfege.tempoRow(el('div', {style: 'margin:4px 0'}, r), c, null); }
            var opts = el('div', {style: 'margin:4px 0;display:flex;gap:16px;flex-wrap:wrap;align-items:center'}, r);
            this.srcWrap = el('label', {style: 'margin:0;display:none'}, opts);
            this.srcWrap.appendChild(document.createTextNode(s.src_label + ' '));
            this.srcSel = el('select', {style: 'vertical-align:middle'}, this.srcWrap);
            el('option', {value: 'midi', text: s.srcsel_midi}, this.srcSel);
            el('option', {value: 'mic', text: s.srcsel_mic}, this.srcSel);
            this.srcSel.addEventListener('change', function() { self.userSrc = self.srcSel.value; self.applyMode(); });
            this.micEls = [hpw];                 // alleen bij de microfoon zichtbaar
            this.midiEls = [];                  // alleen bij MIDI zichtbaar
            function opt(label, checked, disabled) {
                var l = el('label', {style: 'margin:0'}, opts), i = el('input', {type: 'checkbox'}, l);
                i.checked = !!checked;
                i.disabled = !!disabled;
                l.appendChild(document.createTextNode(' ' + label));
                return i;
            }
            if (c.exampleMode === 0) {
                this.optExample = {checked: false};          // uit: de keuze is er niet voor de leerling
            } else {
                this.optExample = opt(s.optexample, true, c.exampleMode === 1);
            }
            var list = c.instruments || [];
            if (list.length > 1) {
                var il = el('label', {style: 'margin:0'}, opts);
                il.appendChild(document.createTextNode(s.instrument + ' '));
                var isel = el('select', {style: 'vertical-align:middle'}, il);
                list.forEach(function(it, k) {
                    var o = el('option', {value: k, text: it.label}, isel);
                    if (self.inst && it.value === self.inst.value) { o.selected = true; }
                });
                isel.addEventListener('change', function() { self.inst = list[parseInt(isel.value, 10)] || null; });
            }
            if (c.melodic) {
                var tl = el('label', {style: 'margin:0'}, opts);
                tl.appendChild(document.createTextNode(s.transpose + ' '));
                var tsel = el('select', {style: 'vertical-align:middle'}, tl);
                [[0, 'transpose_0'], [-2, 'transpose_m2'], [-3, 'transpose_m3'], [-7, 'transpose_m7'], [-9, 'transpose_m9'],
                    [-12, 'transpose_m12'], [12, 'transpose_p12']].forEach(function(x) {
                    if (c.octaveFree && Math.abs(x[0]) === 12) { return; }   // het octaaf maakt dan niet uit
                    el('option', {value: x[0], text: s[x[1]]}, tsel);
                });
                tsel.addEventListener('change', function() { self.shift = parseInt(tsel.value, 10) || 0; self.tRender(); });
                this.micEls.push(tl);
            }
            if (c.clickMode === 0) {
                this.optClick = {checked: false};            // uit: de keuze is er niet voor de leerling
            } else {
                this.optClick = opt(s.optclick, true, c.clickMode === 1);
            }
            this.optCount = opt(s.optcountin, c.countIn !== 0, c.countIn === 1 || c.countIn === 0);
            this.optHpf = opt(s.opthpf, false);
            this.optHpf.parentNode.title = s.opthpf_help;
            this.micEls.push(this.optHpf.parentNode);
            this.optKeys = opt(s.optkeys, true);
            this.midiEls.push(this.optKeys.parentNode);
            var sl = el('label', {style: 'margin:0'}, opts);
            this.micEls.push(sl);
            sl.appendChild(document.createTextNode(s.sensitivity + ' '));
            this.sens = el('input', {type: 'range', min: 0, max: 10, value: 5, style: 'vertical-align:middle;width:110px'}, sl);
            var bar = el('div', {style: 'margin:6px 0;display:flex;gap:10px;align-items:center'}, r);
            this.btn = el('button', {type: 'button', 'class': 'btn btn-primary', text: s.record}, bar);
            this.btn.addEventListener('click', function() { self.toggle(); });
            this.btnTest = el('button', {type: 'button', 'class': 'btn btn-secondary', text: s.testlevel}, bar);
            this.btnTest.addEventListener('click', function() { self.toggleTest(); });
            this.attInfo = el('span', {style: 'font-size:90%;color:#555'}, bar);
            this.srcInfo = el('div', {style: 'margin:2px 0;font-size:90%;color:#555'}, r);
            this.latEl = el('div', {style: 'margin:2px 0;font-size:90%;color:#555'}, r);
            this.buildMeter(r);
            this.sens.addEventListener('input', function() { self.updateLines(); });
        }
        this.status = el('div', {style: 'margin:4px 0;min-height:1.4em;font-weight:bold', 'aria-live': 'polite'}, r);
        this.timeline = el('div', {style: 'position:relative;height:' + (c.melodic ? '136' : '64') + 'px;margin:8px 0;background:#f6f6f6;border:1px solid #ccc'}, r);
        this.info = el('div', {style: 'margin:4px 0'}, r);
        el('div', {text: c.melodic ? s.legend_melody : s.legend, style: 'font-size:90%;color:#555;margin:4px 0'}, r);
        el('div', {text: s.attempts, style: 'font-weight:bold;margin-top:8px'}, r);
        this.list = el('div', {style: 'margin:4px 0'}, r);
        if (c.maxPlaysAnswer !== -1) {
            this.ansBar = el('div', {style: 'margin:6px 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap'}, r);
            this.btnAns = el('button', {type: 'button', 'class': 'btn btn-secondary'}, this.ansBar);
            this.btnAns.addEventListener('click', function() {
                var a = self.attempts[self.shown];
                if (a && a.res) { self.listen('answer', self.btnAns, a); } else if (self.listening) { self.stopListen(); }
            });
            var cl2 = el('label', {style: 'margin:0'}, this.ansBar);
            this.ansClick = el('input', {type: 'checkbox'}, cl2);
            this.ansClick.checked = true;
            cl2.appendChild(document.createTextNode(' ' + s.withclick));
        }
        this.soundNote = el('div', {style: 'font-size:90%;color:#b00;margin:4px 0'}, r);
        this.audioBox = el('div', {style: 'margin:6px 0'}, r);
    };

    /** Aanslagdetector: krijgt per blok het niveau (rms) en geeft true bij een nieuwe aanslag. */
    function makeDetector() {
        var hist = [], last = -1;
        return function(rms, tBlock, thr, allowed) {
            var min = 1e9, i, hit = false;
            for (i = 0; i < hist.length; i++) { if (hist[i] < min) { min = hist[i]; } }
            var rising = hist.length >= 3 && rms > Math.max(min, 0.0005) * 1.8;
            if (rms > thr && rising && (last < 0 || tBlock - last > 0.09) && allowed) {
                last = tBlock;
                hit = true;
            }
            hist.push(rms);
            if (hist.length > 6) { hist.shift(); }
            return hit;
        };
    }

    function dbpos(v) {
        var db = 20 * Math.log10(Math.max(v, 1e-5));
        return Math.max(0, Math.min(100, (db + 60) / 60 * 100));
    }

    Pb.prototype.buildMeter = function(r) {
        var s = this.s;
        this.stats = {peak: 0, rms: 0, floor: 0, floorSet: false};
        var wrap = el('div', {style: 'margin:6px 0;max-width:440px'}, r);
        var m = el('div', {style: 'position:relative;height:22px;background:#eee;border-radius:4px;overflow:hidden', title: s.level}, wrap);
        this.meterBars = [m];
        var zones = [[0, 60, '#fde2e2'], [60, 90, '#e3f4e3'], [90, 98.3, '#fff1d6'], [98.3, 100, '#f6c4c4']];
        zones.forEach(function(z) {
            el('div', {style: 'position:absolute;top:0;bottom:0;left:' + z[0] + '%;width:' + (z[1] - z[0]) + '%;background:' + z[2]}, m);
        });
        this.mBar = el('div', {style: 'position:absolute;top:5px;bottom:5px;left:0;width:0;background:#3b7dd8;opacity:.85'}, m);
        function line(color) { return el('div', {style: 'position:absolute;top:0;bottom:0;width:2px;left:-5px;background:' + color}, m); }
        this.mFloor = line('#777');
        this.mThr = line('#e08a00');
        this.mPeak = line('#111');
        var lg = el('div', {style: 'font-size:12px;color:#555;margin-top:3px'}, wrap);
        this.meterBars.push(lg);
        [['#3b7dd8', '\u2588', s.lg_level], ['#777', '\u258C', s.lg_floor], ['#e08a00', '\u258C', s.lg_thr], ['#111', '\u258C', s.lg_peak]].forEach(function(x) {
            var sp = el('span', {style: 'color:' + x[0], text: x[1]}, lg);
            lg.appendChild(document.createTextNode(' ' + x[2] + '   '));
        });
        this.mCount = el('div', {style: 'margin-top:4px;font-size:13px;color:#333;min-height:1.2em', 'aria-live': 'off'}, wrap);
        if (this.cfg.melodic) {
            this.buildTuner(wrap);
        }
        this.mAdv = el('div', {style: 'margin-top:6px;padding:6px 10px;border-radius:6px;font-size:14px;background:#eef;border:1px solid #99c;display:none', 'aria-live': 'polite'}, wrap);
        this.meterBars.push(this.mAdv);
    };

    /** Toonhoogtecheck bij "Test het niveau": toon, stemmeter, geschiedenis, noten van de opgave en bereik. */
    Pb.prototype.buildTuner = function(wrap) {
        var c = this.cfg, s = this.s, self = this, tol = Math.max(5, Math.min(50, c.pitchTol || 40));
        var box = el('div', {style: 'margin-top:6px;padding:8px 10px;border:1px solid #ccd;border-radius:6px;background:#fbfbff;max-width:440px'}, wrap);
        var top = el('div', {style: 'display:flex;align-items:center;gap:12px;flex-wrap:wrap'}, box);
        this.tNote = el('div', {text: '\u2013', style: 'font-size:28px;font-weight:bold;color:#1565c0;min-width:3.2em'}, top);
        var mid = el('div', {style: 'flex:1;min-width:180px'}, top);
        this.tMid = mid;
        this.tHz = el('div', {text: s.note_none, style: 'font-size:12px;color:#555;min-height:1.2em'}, mid);
        var g = el('div', {style: 'position:relative;height:14px;background:#eee;border-radius:7px;margin-top:3px'}, mid);
        el('div', {style: 'position:absolute;top:0;bottom:0;border-radius:7px;background:#c8e6c9;left:' + (50 - tol) + '%;width:' + (2 * tol) + '%'}, g);
        el('div', {style: 'position:absolute;top:-2px;bottom:-2px;width:2px;left:50%;background:#555'}, g);
        this.tNeedle = el('div', {style: 'position:absolute;top:-3px;bottom:-3px;width:4px;margin-left:-2px;border-radius:2px;background:#1565c0;display:none'}, g);
        this.tCents = el('div', {style: 'font-size:11px;color:#555;text-align:center;min-height:1.2em'}, mid);
        this.tPlayed = el('div', {style: 'margin-top:6px;font-size:13px;min-height:1.6em'}, box);
        this.tExp = el('div', {style: 'margin-top:4px;font-size:13px'}, box);
        this.tInfo = el('div', {style: 'margin-top:4px;font-size:12px;color:#555'}, box);
        this.tWarn = el('div', {style: 'margin-top:4px;font-size:12px;color:#e65100'}, box);
        this.tReset();
    };

    Pb.prototype.tExpected = function() {
        var seen = {}, out = [], sh = this.shift || 0;
        (this.cfg.expected || []).forEach(function(e) {
            if (typeof e.midi !== 'number') { return; }
            var m = e.midi + sh;
            if (!seen[m]) { seen[m] = true; out.push(m); }
        });
        return out.sort(function(a, b) { return a - b; });
    };

    Pb.prototype.tReset = function() {
        this.tHist = [];
        this.tHeard = {};
        this.tLow = null;
        this.tHigh = null;
        this.tOct = null;
        this.tCand = null;
        this.tLast = null;
        this.tRender();
    };

    Pb.prototype.tRender = function() {
        if (!this.tPlayed) { return; }
        var s = this.s, self = this, c = this.cfg, exp = this.tExpected(), free = c.octaveFree !== false;
        this.tPlayed.innerHTML = '';
        el('span', {text: s.tuner_played + ': ', style: 'color:#555'}, this.tPlayed);
        this.tHist.forEach(function(h) {
            var inEx = exp.some(function(em) { return free ? ((em - h) % 12 === 0) : em === h; });
            el('span', {text: midiName(h), title: inEx ? '' : s.tuner_not_in,
                style: 'display:inline-block;margin:1px 3px 1px 0;padding:0 7px;border-radius:10px;border:1px solid ' + (inEx ? '#2e7d32' : '#ef6c00') +
                    ';background:' + (inEx ? '#e8f5e9' : '#fff3e0')}, self.tPlayed);
        });
        this.tExp.innerHTML = '';
        el('span', {text: s.tuner_in_exercise + ': ', style: 'color:#555'}, this.tExp);
        exp.forEach(function(em) {
            var heard = !!self.tHeard[em];
            el('span', {text: midiName(em),
                style: 'display:inline-block;margin:1px 3px 1px 0;padding:0 7px;border-radius:10px;border:1px solid ' + (heard ? '#2e7d32' : '#bbb') +
                    ';background:' + (heard ? '#a5d6a7' : '#fff') + ';color:' + (heard ? '#1b5e20' : '#777')}, self.tExp);
        });
        this.tInfo.textContent = this.tLow === null ? '' : fmt(s.tuner_range, {low: midiName(this.tLow), high: midiName(this.tHigh)});
        var warn = [];
        if (this.tOct) {
            var n = Math.abs(this.tOct);
            warn.push(fmt(s.tuner_octave, {n: n, unit: n === 1 ? s.tuner_oct1 : s.tuner_octn, dir: this.tOct < 0 ? s.tuner_lower : s.tuner_higher}) +
                ' ' + (free ? s.tuner_oct_free : s.tuner_oct_counts));
        }
        if (exp.some(function(m) { return m < 40 || m > 90; })) { warn.push(s.tuner_outside); }
        this.tWarn.textContent = warn.join(' ');
    };

    /** Een toon die stabiel klinkt wordt aan de geschiedenis toegevoegd. */
    Pb.prototype.tCommit = function(m, nm) {
        if (this.tCand && Math.abs(m - this.tCand.m) < 0.5) { this.tCand.n++; } else { this.tCand = {m: m, n: 1}; }
        if (this.tCand.n < 3 || this.tLast === nm) { return; }
        this.tLast = nm;
        this.tAdd(nm);
    };

    /** Voegt een toon toe aan de geschiedenis van de toonhoogtecheck (ook vanaf een MIDI-keyboard). */
    Pb.prototype.tAdd = function(nm) {
        this.tHist.push(nm);
        if (this.tHist.length > 14) { this.tHist.shift(); }
        this.tLow = this.tLow === null ? nm : Math.min(this.tLow, nm);
        this.tHigh = this.tHigh === null ? nm : Math.max(this.tHigh, nm);
        var free = this.cfg.octaveFree !== false, best = null, self = this, exp = this.tExpected();
        exp.forEach(function(em) {
            if (free ? ((em - nm) % 12 === 0) : em === nm) {
                self.tHeard[em] = true;
                if (best === null || Math.abs(em - nm) < Math.abs(best - nm)) { best = em; }
            }
        });
        this.tOct = (best !== null) ? Math.round((nm - best) / 12) : null;
        this.tRender();
    };

    /** Toont welke toon er nu klinkt (gemiddelde van de laatste frames) en hoe zuiver. */
    Pb.prototype.noteReadout = function(f) {
        if (!this.tNote) { return; }
        var self = this, s = this.s, r = this.recentPitch = this.recentPitch || [];
        r.push(f.m);
        if (r.length > 3) { r.shift(); }
        var now = Date.now();
        if (now - (this.noteAt || 0) < 100) { return; }
        this.noteAt = now;
        var m = median(r), nm = Math.round(m), cents = Math.round((m - nm) * 100), tol = Math.max(5, Math.min(50, this.cfg.pitchTol || 40));
        this.tNote.textContent = midiName(nm);
        this.tHz.textContent = Math.round(440 * Math.pow(2, (m - 69) / 12)) + ' Hz';
        this.tNeedle.style.display = 'block';
        this.tNeedle.style.left = (50 + cents) + '%';
        this.tNeedle.style.background = Math.abs(cents) <= tol ? '#2e7d32' : '#ef6c00';
        this.tCents.textContent = (cents > 0 ? '+' : '') + cents + ' cent';
        if (this.testing) { this.tCommit(m, nm); }
        clearTimeout(this.noteTimer);
        this.noteTimer = setTimeout(function() {
            self.recentPitch = [];
            self.tNote.textContent = '\u2013';
            self.tHz.textContent = s.note_none;
            self.tCents.textContent = '';
            self.tNeedle.style.display = 'none';
            self.tLast = null;
            self.tCand = null;
        }, 2000);
    };

    /** Laat de meter kort oplichten bij een herkende aanslag en telt mee. */
    Pb.prototype.flash = function() {
        var self = this;
        this.stats.count = (this.stats.count || 0) + 1;
        this.mCount.textContent = fmt(this.s.live_count, {n: this.stats.count});
        this.mBar.style.background = '#2e9d4a';
        clearTimeout(this.flashTimer);
        this.flashTimer = setTimeout(function() { self.mBar.style.background = '#3b7dd8'; }, 140);
    };

    Pb.prototype.threshold = function() {
        var sens = parseInt(this.sens.value, 10), floor = this.stats.floor;
        if (sens === 0) {
            // minst gevoelig: 20x de ruis, en minstens 30% van het hoogste niveau uit de laatste test
            return Math.max(0.006, floor * 20, 0.3 * (this.refRms || 0));
        }
        return Math.max(0.006, floor * Math.max(1.5, 7 - 0.7 * sens));
    };

    Pb.prototype.updateLines = function() {
        var st = this.stats;
        this.mFloor.style.left = st.floorSet ? 'calc(' + dbpos(st.floor) + '% - 1px)' : '-5px';
        this.mThr.style.left = st.floorSet ? 'calc(' + dbpos(this.threshold()) + '% - 1px)' : '-5px';
        this.mPeak.style.left = st.peak > 0 ? 'calc(' + dbpos(st.peak) + '% - 1px)' : '-5px';
    };

    Pb.prototype.setMeter = function(rms) {
        this.mBar.style.width = dbpos(rms) + '%';
        this.updateLines();
    };

    Pb.prototype.advise = function() {
        var st = this.stats, s = this.s, key, tone;
        var sens = parseInt(this.sens.value, 10);
        var heard = st.floorSet && st.rms > Math.max(0.006, st.floor * 2);
        if (!heard) { key = 'adv_wait'; tone = 'i'; }
        else if (st.peak >= 0.97) { key = 'adv_clip'; tone = 'e'; }
        else if (st.peak >= 0.5) { key = 'adv_near'; tone = 'w'; }
        else if (st.peak < 0.03) { key = 'adv_soft'; tone = 'e'; }
        else if (st.rms / Math.max(st.floor, 1e-4) < 4) { key = 'adv_noise'; tone = 'w'; }
        else if (st.rms / Math.max(st.floor, 1e-4) >= 12 && sens >= 2) { key = 'adv_strong'; tone = 'g'; }
        else { key = 'adv_good'; tone = 'g'; }
        var c = {i: ['#eef', '#99c'], g: ['#e3f4e3', '#9c9'], w: ['#fff1d6', '#dc9'], e: ['#fde2e2', '#d99']}[tone];
        this.mAdv.style.display = 'block';
        this.mAdv.style.background = c[0];
        this.mAdv.style.borderColor = c[1];
        this.mAdv.textContent = s[key];
    };

    /** Opent de microfoon: bron, optioneel hoogdoorlaatfilter en een verwerker. */
    Pb.prototype.chain = function(ctx, stream, BUF, onblock) {
        var src = ctx.createMediaStreamSource(stream), last = src;
        if (this.optHpf && this.optHpf.checked) {
            var hp = ctx.createBiquadFilter();
            hp.type = 'highpass';
            hp.frequency.value = 120;
            hp.Q.value = 0.707;
            src.connect(hp);
            last = hp;
        }
        var proc = ctx.createScriptProcessor(BUF, 1, 1);
        var mute = ctx.createGain();
        mute.gain.value = 0;
        last.connect(proc); proc.connect(mute); mute.connect(ctx.destination);
        return {src: src, proc: proc};
    };

    Pb.prototype.toggleTest = function() {
        if (this.testing) { this.stopTest(); return; }
        if (this.busy) { return; }
        if (this.mode === 'midi') { this.toggleMidiTest(); return; }
        var self = this, s = this.s, AC = w.AudioContext || w.webkitAudioContext;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !AC) { this.setStatus(s.status_nomic); return; }
        this.testing = true;
        this.busy = true;
        this.btn.disabled = true;
        this.btnTest.textContent = s.teststop;
        this.stats = {peak: 0, rms: 0, floor: 0, floorSet: false, count: 0};
        if (this.tNote) { this.tReset(); }
        this.mCount.textContent = '';
        this.setMeter(0);
        this.mAdv.style.display = 'none';
        this.setStatus(s.status_calibrate);
        var ctx = new AC();
        navigator.mediaDevices.getUserMedia({audio: {echoCancellation: false, noiseSuppression: false, autoGainControl: false}})
            .then(function(stream) {
                var BUF = 512, ch = self.chain(ctx, stream, BUF), noise = [], calibEnd = ctx.currentTime + 0.7, lastAdv = 0, tStop = ctx.currentTime + 30;
                var det = makeDetector(), bufDur = BUF / ctx.sampleRate;
                var pt = self.cfg.melodic ? makePitchTracker(ctx.sampleRate, BUF) : null;
                self.test = {ctx: ctx, stream: stream, ch: ch};
                ch.proc.onaudioprocess = function(ev) {
                    var d = ev.inputBuffer.getChannelData(0), i, sum = 0, pk = 0, a, rms, st = self.stats, now = ctx.currentTime;
                    for (i = 0; i < d.length; i++) { a = Math.abs(d[i]); sum += d[i] * d[i]; if (a > pk) { pk = a; } }
                    rms = Math.sqrt(sum / d.length);
                    var pf = pt ? pt.push(d, now, st.floorSet ? Math.max(0.004, st.floor * 2.5) : 1e9) : null;
                    if (pf) { self.noteReadout(pf); }
                    if (now < calibEnd) { noise.push(rms); self.setMeter(rms); return; }
                    if (!st.floorSet) {
                        noise.sort(function(x, y) { return x - y; });
                        st.floor = noise.length ? noise[Math.floor(noise.length * 0.9)] : 0.003;
                        st.floorSet = true;
                        self.setStatus(s.adv_wait);
                    }
                    if (pk > st.peak) { st.peak = pk; }
                    if (rms > st.rms) { st.rms = rms; }
                    self.refRms = st.rms;
                    if (det(rms, now - bufDur, self.threshold(), true)) { self.flash(); }
                    self.setMeter(rms);
                    if (now - lastAdv > 0.25) { lastAdv = now; self.advise(); }
                    if (now > tStop) { self.stopTest(); }
                };
            })
            .catch(function() { self.endTest(); self.setStatus(s.status_nomic); try { ctx.close(); } catch (e) {} });
    };

    Pb.prototype.stopTest = function() {
        var t = this.test;
        if (t && t.midi) {
            t.off();
            clearTimeout(t.timer);
            try { if (t.ctx) { t.ctx.close(); } } catch (e) {}
        } else if (t) {
            t.ch.proc.onaudioprocess = null;
            try { t.ch.src.disconnect(); t.ch.proc.disconnect(); } catch (e) {}
            t.stream.getTracks().forEach(function(x) { x.stop(); });
            try { t.ctx.close(); } catch (e) {}
        }
        this.test = null;
        this.endTest();
        this.setStatus(this.s.status_idle);
    };

    Pb.prototype.endTest = function() {
        this.testing = false;
        this.busy = false;
        this.btn.disabled = this.attemptsFull();
        this.btnTest.textContent = this.mode === 'midi' ? this.s.testkeyboard : this.s.testlevel;
        this.mBar.style.width = '0';
    };

    /** Toont de speler (of de status) van de opname van een poging. */
    Pb.prototype.showAudio = function(a) {
        var c = this.cfg, s = this.s;
        if (!this.audioBox) { return; }
        this.audioBox.innerHTML = '';
        if (!a) { return; }
        if (a.audio && c.audioBase) {
            el('div', {text: s.audio_title, style: 'font-size:90%;color:#555'}, this.audioBox);
            el('audio', {controls: 'controls', preload: 'none', src: c.audioBase + encodeURIComponent(a.audio), style: 'width:100%;max-width:420px'}, this.audioBox);
        } else if (a.uploading) {
            el('div', {text: s.audio_uploading, style: 'font-size:90%;color:#555'}, this.audioBox);
        } else if (a.audiofail) {
            el('div', {text: s.audio_failed, style: 'font-size:90%;color:#b00'}, this.audioBox);
        }
    };

    function randomHex(n) {
        var a = new Uint8Array(n / 2), i, out = '';
        (w.crypto || w.msCrypto).getRandomValues(a);
        for (i = 0; i < a.length; i++) { out += ('0' + a[i].toString(16)).slice(-2); }
        return out;
    }

    /** Start de opname van het geluid (in stukjes van 30 seconden naar de server) als de docent dat wil. */
    Pb.prototype.startAudio = function(stream) {
        var self = this, c = this.cfg;
        this.aud = null;
        if (!c.saveAudio || !w.MediaRecorder || !this.consent || !this.consent.checked) { return; }
        var mime = '';
        ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'].forEach(function(m) {
            if (!mime && w.MediaRecorder.isTypeSupported && w.MediaRecorder.isTypeSupported(m)) { mime = m; }
        });
        var rec;
        try { rec = mime ? new w.MediaRecorder(stream, {mimeType: mime}) : new w.MediaRecorder(stream); } catch (e) { return; }
        var a = {token: randomHex(24), mime: rec.mimeType || mime || '', seq: 0, chain: Promise.resolve(), ok: true, rec: rec, bytes: 0};
        a.chain = this.ensureConsent().catch(function() { a.ok = false; });
        rec.ondataavailable = function(ev) {
            if (!ev.data || !ev.data.size) { return; }
            var seq = a.seq++;
            a.chain = a.chain.then(function() { return self.uploadChunk(a, seq, ev.data); }).catch(function() { a.ok = false; });
        };
        try { rec.start(30000); } catch (e) { return; }
        this.aud = a;
    };

    // Toestemming voor audio-opnamen vastleggen op de server (per toetspoging): de server neemt opnames alleen aan als dat gebeurd is.
    var CS = {};
    Pb.prototype.sendConsent = function(val) {
        var id = this.cfg.usageid, p = this.post({action: 'consent', granted: val ? 1 : 0}).then(function() { return true; });
        CS[id] = {granted: !!val, promise: p};
        p.catch(function() { if (CS[id] && CS[id].promise === p) { delete CS[id]; } });
        return p;
    };
    /** Zorgt dat de server weet dat er toestemming is (ook als het vinkje op een eerdere pagina is gezet). */
    Pb.prototype.ensureConsent = function() {
        var cs = CS[this.cfg.usageid];
        if (cs && cs.granted) { return cs.promise; }
        return this.sendConsent(true);
    };

    Pb.prototype.post = function(fields, blob) {
        var c = this.cfg, fd = new FormData();
        fd.append('sesskey', c.sesskey);
        fd.append('usageid', c.usageid);
        fd.append('slot', c.slot);
        Object.keys(fields).forEach(function(k) { fd.append(k, fields[k]); });
        if (blob) { fd.append('chunk', blob, 'chunk.bin'); }
        return fetch(c.audioUrl, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r) {
            if (!r.ok) { throw new Error('http'); }
            return r.json();
        }).then(function(j) {
            if (!j || !j.ok) { throw new Error('server'); }
            return j;
        });
    };

    Pb.prototype.uploadChunk = function(a, seq, blob) {
        return this.post({action: 'chunk', token: a.token, seq: seq, mime: a.mime, consent: 1}, blob);
    };

    /** Stopt de opnemer; geeft het opnameobject terug (of null). */
    Pb.prototype.stopAudio = function() {
        var a = this.aud;
        this.aud = null;
        if (!a) { return null; }
        a.done = new Promise(function(resolve) {
            if (a.rec.state === 'inactive') { resolve(); return; }
            a.rec.onstop = function() { resolve(); };
            try { a.rec.stop(); } catch (e) { resolve(); }
        });
        return a;
    };

    /** Wacht tot alle stukjes er zijn en laat de server er één bestand van maken. Geeft de bestandsnaam. */
    Pb.prototype.finalizeAudio = function(a) {
        var self = this;
        return a.done.then(function() { return a.chain; }).then(function() {
            if (!a.ok || !a.seq) { throw new Error('upload'); }
            return self.post({action: 'finalize', token: a.token, mime: a.mime, count: a.seq});
        }).then(function(j) { return j.file; });
    };

    Pb.prototype.setStatus = function(t) { if (this.status) { this.status.textContent = t; } };

    // ---- Instrument, voorbeeld en beluisteren ----------------------------------------------

    Pb.prototype.defaultInst = function() {
        var list = this.cfg.instruments || [], i;
        for (i = 0; i < list.length; i++) {
            if (list[i].value === this.cfg.defaultInstrument) { return list[i]; }
        }
        return list.length ? list[0] : null;
    };

    /** Klinkt het voorbeeld (de hele opgave) tijdens de opname? Anders klinken alleen de gegeven (zwarte) noten. */
    Pb.prototype.exampleOn = function() {
        if (this.cfg.exampleMode === 0) { return false; }
        return this.optExample ? !!this.optExample.checked : true;
    };
    Pb.prototype.useClick = function() { return this.optClick ? !!this.optClick.checked : this.cfg.clickMode !== 0; };
    Pb.prototype.useCount = function() {
        var c = this.cfg;
        return c.countIn === 1 || (c.countIn === 2 && (this.optCount ? !!this.optCount.checked : true));
    };

    /** ABC van wat tijdens de opname of bij "Beluister de opgave" klinkt; leeg = niets. */
    Pb.prototype.exampleAbc = function() {
        var c = this.cfg;
        if (this.exampleOn()) { return c.abc; }
        return c.hasGaps ? c.abcBlack : '';
    };

    /** Bereidt het instrument voor (geluidsbestanden laden en omzetten naar audio); null als dat niet lukt. */
    Pb.prototype.prepareSynth = function(ctx, abc, msPerMeasure) {
        var c = this.cfg, S = w.qtypeSolfege, api = w.ABCJS && w.ABCJS.synth, vis = null;
        if (!api || typeof api.CreateSynth !== 'function' || !S || !S.audio) { return Promise.resolve(null); }
        try { vis = S.audio.parseTune(S.audio.applyInstrument(abc, this.inst)); } catch (e) { vis = null; }
        if (!vis) { return Promise.resolve(null); }
        var synth = new api.CreateSynth(), opts = {visualObj: vis, audioContext: ctx, millisecondsPerMeasure: msPerMeasure};
        // Factor 1: abcjs 6.x past bij zijn eigen internetmap zelf factor 3 toe, en dat clipt bij akkoorden.
        opts.options = {soundFontVolumeMultiplier: 1};
        if (c.soundFontUrl) { opts.soundFontUrl = c.soundFontUrl; opts.options.soundFontUrl = c.soundFontUrl; }
        return Promise.resolve(ctx.resume ? ctx.resume() : null).then(function() {
            return synth.init(opts);
        }).then(function() {
            return synth.prime();
        }).then(function() {
            return (synth.audioBuffers && synth.audioBuffers.length) ? synth : null;
        }).catch(function() { return null; });
    };

    /** Plant de audio van het instrument op een exact moment van de audioklok. */
    Pb.prototype.playBuffers = function(ctx, synth, when) {
        var self = this;
        synth.audioBuffers.forEach(function(buf) {
            var src = ctx.createBufferSource();
            src.buffer = buf;
            src.connect(ctx.destination);
            src.start(when);
            self.srcs.push(src);
        });
    };

    Pb.prototype.stopSources = function() {
        this.srcs.forEach(function(x) { try { x.stop(); } catch (e) { /* al gestopt */ } });
        this.srcs = [];
    };

    /** Laat de server een afspeelbeurt toekennen (en tellen). */
    Pb.prototype.countPlay = function(kind) {
        var c = this.cfg, body = new URLSearchParams();
        body.append('sesskey', c.sesskey);
        body.append('usageid', c.usageid);
        body.append('slot', c.slot);
        body.append('kind', kind);
        return fetch(c.playUrl, {method: 'POST', body: body, credentials: 'same-origin'}).then(function(r) {
            if (!r.ok) { throw new Error('http'); }
            return r.json();
        }).then(function(res) {
            if (res.error) { throw new Error(res.error); }
            return res;
        });
    };

    /** ABC van gespeelde aanslagen (ms vanaf het begin): korte noten met rusten ertussen, 1 eenheid = 10 ms. */
    function onsetAbc(notes, melodic) {
        var out = [], pos = 0, i, u, next, n, S = w.qtypeSolfege, lastm = 71, tok;
        for (i = 0; i < notes.length; i++) {
            u = Math.max(pos, Math.round(Math.max(0, notes[i].t) / 10));
            if (u > pos) { out.push('z' + (u - pos)); }
            next = (i + 1 < notes.length) ? Math.round(Math.max(0, notes[i + 1].t) / 10) : u + 12;
            n = Math.max(1, Math.min(melodic ? 30 : 12, next - u));
            if (melodic) {
                if (notes[i].m > 0) { lastm = notes[i].m; }   // onbekende toonhoogte: de vorige toon
                tok = S && S.audio ? S.audio.midiToAbc(lastm) : 'B';
            } else {
                tok = 'B';
            }
            out.push(tok + n);
            pos = u + n;
        }
        return 'X:1\nM:4/4\nL:1/512\n' + (melodic ? 'K:C' : 'K: style=rhythm') + '\n' + out.join(' ');
    }

    Pb.prototype.exerciseSpec = function() {
        var c = this.cfg, all = this.exampleOn(), sc = this.sc();
        return {abc: this.exampleAbc() || c.abc, ms: c.msPerMeasure, measures: c.barCount || c.measures, totalSec: c.totalMs / 1000 * this.sc(),
            onsets: c.expected.filter(function(e) { return all || !c.hasGaps || !e.gap; }).map(function(e) { return e.ms * sc; }),
            click: this.useClick(), count: this.useCount()};
    };

    Pb.prototype.answerSpec = function(a) {
        var c = this.cfg, res = a.res, barMs = c.barUnits * 60000 / c.tempo / 8 * this.sc(), off = res.offset || 0, sc = this.sc();
        // Alle herkende aanslagen (zonder de vertraging van de opname), met hun toonhoogte bij melodie.
        var notes = (a.onsets || []).map(function(ms, k) {
            return {t: (ms - off) * sc, m: (c.melodic && a.pitches && a.pitches[k] > 0) ? Math.round(a.pitches[k]) : 0};
        }).sort(function(x, y) { return x.t - y.t; });
        var times = notes.map(function(n) { return n.t; });
        var last = times.length ? times[times.length - 1] : 0;
        return {abc: onsetAbc(notes, c.melodic), ms: 5120, measures: Math.max(1, Math.ceil((last + 300 + (c.lead || 0) * barMs / c.barUnits) / barMs)),
            totalSec: Math.max(0.3, (last + 300) / 1000), onsets: times, click: !!(this.ansClick && this.ansClick.checked), count: false};
    };

    Pb.prototype.labelFor = function(kind) {
        var c = this.cfg, lim = kind === 'exercise' ? c.maxPlaysExercise : c.maxPlaysAnswer;
        var base = kind === 'exercise' ? this.s.listen_exercise : this.s.listen_answer;
        return base + (lim > 0 ? ' (' + this.plays[kind] + '/' + lim + ')' : '');
    };

    Pb.prototype.updateListenUi = function() {
        var c = this.cfg, self = this;
        [['exercise', this.btnEx, c.maxPlaysExercise], ['answer', this.btnAns, c.maxPlaysAnswer]].forEach(function(x) {
            var b = x[1];
            if (!b) { return; }
            var playing = self.listening && self.listening.kind === x[0];
            b.textContent = playing ? self.s.listen_stop : self.labelFor(x[0]);
            b.disabled = !playing && x[2] > 0 && self.plays[x[0]] >= x[2];
            b.title = (!playing && b.disabled) ? self.s.limit_reached : '';
        });
        if (this.btnAns && this.ansBar) {
            this.ansBar.style.display = (this.attempts[this.shown] && this.attempts[this.shown].res) ? 'flex' : 'none';
        }
    };

    Pb.prototype.stopListen = function() {
        var L = this.listening;
        this.listening = null;
        clearTimeout(this.listenTimer);
        this.stopSources();
        if (L) { try { L.ctx.close(); } catch (e) { /* al gesloten */ } }
        this.updateListenUi();
    };

    /** Speelt de opgave (kind = exercise) of de herkende aanslagen van een poging (kind = answer) af. */
    Pb.prototype.listen = function(kind, btn, a) {
        var self = this, c = this.cfg, s = this.s, AC = w.AudioContext || w.webkitAudioContext;
        if (this.listening) {
            var same = this.listening.kind === kind;
            this.stopListen();
            if (same) { return; }
        }
        if (this.busy || !AC) { return; }
        var lim = kind === 'exercise' ? c.maxPlaysExercise : c.maxPlaysAnswer;
        if (lim > 0 && this.plays[kind] >= lim) { this.updateListenUi(); return; }
        var ctx = new AC();
        try { ctx.resume(); } catch (e) { /* niets */ }
        var L = this.listening = {kind: kind, ctx: ctx};
        btn.textContent = s.loading_sound;
        this.soundNote.textContent = '';
        var counted = lim > 0 ? this.countPlay(kind) : Promise.resolve({allowed: true});
        counted.then(function(res) {
            if (self.listening !== L) { return null; }
            if (typeof res.plays === 'number') { self.plays[kind] = res.plays; }
            if (!res.allowed) { self.stopListen(); return null; }
            var spec = kind === 'exercise' ? self.exerciseSpec() : self.answerSpec(a);
            return self.prepareSynth(ctx, spec.abc, spec.ms).then(function(synth) {
                if (self.listening === L) { self.startListen(L, spec, synth); }
            });
        }).catch(function() { if (self.listening === L) { self.stopListen(); self.setStatus(s.status_error); } });
    };

    Pb.prototype.startListen = function(L, spec, synth) {
        var self = this, c = this.cfg, ctx = L.ctx, unitSec = 60 / c.tempo / 8 * this.sc(), barSec = c.barUnits * unitSec;
        var t0 = ctx.currentTime + 0.2 + (spec.count ? barSec : 0) + this.leadSec(spec.count, spec.click);
        this.scheduleClicks(ctx, t0, spec.count, spec.click, spec.measures);
        if (synth) {
            this.playBuffers(ctx, synth, t0);
        } else {
            this.soundNote.textContent = this.s.sound_failed;
            spec.onsets.forEach(function(ms) { self.beep(ctx, t0 + ms / 1000, 700, 0.12, 0.45, 'triangle'); });
        }
        this.updateListenUi();
        this.listenTimer = setTimeout(function() {
            if (self.listening === L) { self.stopListen(); }
        }, (t0 - ctx.currentTime + Math.max(spec.totalSec, this.gridSec(this.rosterObj().startOf(spec.measures))) + 1) * 1000);
    };

    /** Seconden van het begin van het maatraster tot plaats u (1/32); volgt de tempowisselingen per maat. */
    Pb.prototype.gridSec = function(u) {
        var R = this.rosterObj();
        return R.tempoVary ? R.secAt(u) : u * 60 / this.cfg.tempo / 8 * this.sc();
    };

    /** Tijdfactor van de tempo-regelaar: 1 = tempo van de vraag, 2 = twee keer zo langzaam. */
    Pb.prototype.sc = function() { return 1 / (this.tf || 1); };

    /** Maatrooster op het tempo van de vraag (voor de tijdlijn, waarin alle tijden op dat tempo staan). */
    Pb.prototype.baseRosterObj = function() {
        if (!this._baseRoster) {
            var c = this.cfg, ts = (/\nM:([^\n]+)\n/.exec(c.abc) || [])[1] || '4/4';
            this._baseRoster = w.qtypeSolfege.rosterOf({timesignature: ts, beatgrouping: c.grouping || '', rooster: c.rooster || [], msPerMeasure: c._baseMs || c.msPerMeasure, tempo: c.tempo, tscale: 1});
        }
        return this._baseRoster;
    };

    Pb.prototype.attemptsFull = function() {
        var lim = this.cfg.maxAttempts;
        return lim > 0 && this.attempts.length >= lim;
    };

    Pb.prototype.refreshAttemptsUi = function() {
        var lim = this.cfg.maxAttempts, s = this.s;
        if (this.btn && !this.busy) { this.btn.disabled = this.attemptsFull(); }
        if (this.attInfo) {
            this.attInfo.textContent = lim > 0 ? fmt(s.attempts_left, {used: Math.min(this.attempts.length, lim), max: lim})
                + (this.attemptsFull() ? ' — ' + s.attempts_limit : '') : '';
        }
    };

    /** Kleurt de noten die de leerling zelf speelt (invuloefening) blauw. */
    Pb.prototype.paintGaps = function() {
        var self = this;
        (this.cfg.gapIdx || []).forEach(function(i) { paint(self.noteEls && self.noteEls[i], '#1565c0'); });
    };

    /** Maatrooster (maatwisselingen): één maatsoort als cfg.rooster leeg is. */
    Pb.prototype.rosterObj = function() {
        if (!this._roster) {
            var c = this.cfg, ts = (/\nM:([^\n]+)\n/.exec(c.abc) || [])[1] || '4/4';
            this._roster = w.qtypeSolfege.rosterOf({timesignature: ts, beatgrouping: c.grouping || '', rooster: c.rooster || [], msPerMeasure: c._baseMs || c.msPerMeasure, tempo: c.tempo, tscale: c.tscale});
        }
        return this._roster;
    };

    Pb.prototype.renderNotation = function() {
        var c = this.cfg, width = Math.max(280, Math.min(740, (this.root.clientWidth || 760) - 50));
        this.notation.innerHTML = '';
        if (!w.ABCJS) { return; }
        var abc = c.abc, S = w.qtypeSolfege;
        if (S && S.beamify && S.breakLines && typeof c.body === 'string' && c.abc.slice(-c.body.length) === c.body) {
            // Achtsten en zestienden worden net als in de rest van de plugin per tel gegroepeerd.
            var ts = (/\nM:([^\n]+)\n/.exec(c.abc) || [])[1] || '4/4', R = this.rosterObj();
            // Maatwisselingen: [M:..] op de goede plekken en balken per maat.
            var shownBody = R.uniform ? c.body : S.displayBody(c.body, R, c.lead || 0);
            abc = c.abc.slice(0, c.abc.length - c.body.length) + S.breakLines(S.beamify(shownBody, R.uniform ? ts : R, c.grouping || '', c.lead || 0), c.perLine || 4, (c.lead || 0) > 0);
        }
        if (S && S.hideTempoMarks) { S.hideTempoMarks(this.notation, c.tempoMarks === false); }   // tempo-aanduiding alleen tonen als de docent dat wil
        w.ABCJS.renderAbc(this.notation, abc, {scale: 1, staffwidth: width, add_classes: true});
        var svg = this.notation.querySelector('svg');
        this.noteEls = svg ? Array.prototype.slice.call(svg.querySelectorAll('.abcjs-note, .abcjs-rest')) : [];
        this.paintGaps();
    };

    function paint(node, color) {
        if (!node) { return; }
        var parts = [node].concat(Array.prototype.slice.call(node.querySelectorAll('path, rect, text, ellipse')));
        parts.forEach(function(p) {
            if (color) {
                p.style.fill = color;
                if (p.getAttribute('stroke') !== 'none') { p.style.stroke = color; }
            } else { p.style.fill = ''; p.style.stroke = ''; }
        });
    }

    /** Toont het resultaat van poging i: kleuren in de notatie en de tijdlijn. */
    Pb.prototype.show = function(i) {
        var a = this.attempts[i], c = this.cfg, s = this.s, self = this;
        this.shown = i;
        this.showAudio(a);
        (this.noteEls || []).forEach(function(n) { paint(n, null); });
        this.paintGaps();
        this.timeline.innerHTML = '';
        this.info.textContent = '';
        if (!a || !a.res) { this.updateList(); return; }
        var res = a.res, total = c.totalMs + 400, hitCount = 0, counted = 0, pitchOk = 0;
        function pos(ms) { return Math.max(0, Math.min(100, (ms + 100) / total * 100)); }
        function esc(t) { return String(t).replace(/&/g, '&amp;').replace(/</g, '&lt;'); }
        function lbl(ms, html, top) {
            var d = el('div', {style: 'position:absolute;top:' + (top || 104) + 'px;transform:translateX(-50%);font-size:12px;text-align:center;white-space:nowrap;line-height:1.25;left:' + pos(ms) + '%'}, self.timeline);
            d.innerHTML = html;
        }
        // maatstrepen
        var unitMs = 60000 / c.tempo / 8, leadMs = (c.lead || 0) * unitMs, R = this.rosterObj(), m, bx;
        for (m = 0; m <= (c.barCount || c.measures); m++) {
            // Opmaat: het maatraster begint 'lead' eerder dan de muziek; de eerste maatstreep valt dan voor de opmaat.
            bx = R.tempoVary ? (R.secAt(R.startOf(m)) - R.secAt(c.lead || 0)) * 1000 : R.startOf(m) * unitMs - leadMs;   // elke maat heeft zijn eigen lengte (en tempo)
            if (bx < -1 || bx > c.totalMs + 1) { continue; }
            el('div', {style: 'position:absolute;top:0;bottom:0;width:1px;background:#bbb;left:' + pos(bx) + '%'}, this.timeline);
        }
        c.expected.forEach(function(e, k) {
            var h = res.hits[k], ok = !!h;
            // Bij een invuloefening tellen alleen de blauwe noten mee; de gegeven (zwarte) noten blijven neutraal.
            var given = c.hasGaps && !e.gap;
            // Melodie: de aanslag valt op de goede plek maar de toonhoogte klopt niet (paars).
            var wrongPitch = ok && c.melodic && h.pok === false;
            if (!given) { counted++; if (ok) { hitCount++; if (!wrongPitch) { pitchOk++; } } }
            var col = given ? '#9e9e9e' : (wrongPitch ? '#7b1fa2' : (ok ? '#2e7d32' : '#d32f2f'));
            if (c.melodic) {
                // Melodie: boven waar de noot hoort te vallen (rood = niet gespeeld), onder wat de leerling speelde.
                // De kleur van de gespeelde streep is de toonhoogte: groen goed, paars fout, grijs niet herkend.
                var expName = midiName(e.midi + (a.shift || 0));
                el('div', {text: expName, style: 'position:absolute;top:2px;transform:translateX(-50%);font-size:11px;color:#777;left:' + pos(e.ms) + '%'}, self.timeline);
                el('div', {style: 'position:absolute;top:18px;height:34px;width:6px;margin-left:-3px;border-radius:1px;background:' +
                    (given ? '#b0bec5' : (ok ? '#455a64' : '#d32f2f')) + ';left:' + pos(e.ms) + '%'}, self.timeline);
                if (!ok) {
                    if (!given) { lbl(e.ms, '<span style="color:#d32f2f">' + esc(s.not_played) + '</span>', 54); }
                } else {
                    var d0 = h.delta, pcol = given ? '#90a4ae' : (!h.pitch ? '#9e9e9e' : (wrongPitch ? '#7b1fa2' : '#2e7d32')),
                        tip0 = Math.round(d0) + ' ms ' + (d0 < 0 ? s.early : s.late);
                    if (h.pitch) {
                        tip0 += ' \u2014 ' + midiName(h.pitch) + (typeof h.pdev === 'number' ? ' (' + (h.pdev >= 0 ? '+' : '') + Math.round(h.pdev * 100) + ' cent)' : '');
                    } else {
                        tip0 += ' \u2014 ' + s.note_none;
                    }
                    el('div', {title: tip0, style: 'position:absolute;top:66px;height:34px;width:6px;margin-left:-3px;border-radius:1px;background:' + pcol + ';left:' + pos(h.played) + '%'}, self.timeline);
                    if (!given && wrongPitch) {
                        lbl(h.played, '<b style="color:#222;font-size:15px">' + esc(expName) + '</b><br><s style="color:#7b1fa2">' + esc(midiName(h.pitch)) + '</s>');
                    } else if (!given && !h.pitch) {
                        lbl(h.played, '<b style="color:#222;font-size:15px">' + esc(expName) + '</b><br><span style="color:#9e9e9e">' + esc(s.no_tone) + '</span>');
                    }
                }
            } else {
            el('div', {style: 'position:absolute;top:6px;height:22px;width:4px;margin-left:-2px;background:' + col + ';left:' + pos(e.ms) + '%'}, self.timeline);
            if (ok) {
                var d = h.delta, tip = Math.round(d) + ' ms ' + (d < 0 ? s.early : s.late);
                el('div', {title: tip,
                    style: 'position:absolute;top:36px;height:22px;width:4px;margin-left:-2px;background:' + (given ? '#90a4ae' : '#1976d2') + ';left:' + pos(h.played) + '%'}, self.timeline);
            }
            }
            if (!given) {
                paint(self.noteEls && self.noteEls[e.idx], wrongPitch ? '#7b1fa2' : (ok ? '#2e7d32' : '#d32f2f'));
            }
        });
        (res.extras || []).forEach(function(ms) {
            if (c.melodic) {
                el('div', {style: 'position:absolute;top:66px;height:34px;width:6px;margin-left:-3px;border-radius:1px;background:#ef6c00;left:' + pos(ms) + '%'}, self.timeline);
                lbl(ms, '<span style="color:#ef6c00">' + esc(s.extra_label) + '</span>');
            } else {
                el('div', {style: 'position:absolute;top:36px;height:22px;width:4px;margin-left:-2px;background:#ef6c00;left:' + pos(ms) + '%'}, self.timeline);
            }
        });
        var txt = fmt(s.hits, {hits: hitCount, total: counted});
        if (c.melodic) { txt += ' \u2014 ' + fmt(s.pitch_hits, {ok: pitchOk, total: counted}); }
        txt += ' \u2014 ' + s.score + ' ' + Math.round(res.score * 100) + '%';
        if (res.extras && res.extras.length) { txt += ' — ' + fmt(s.extra, {n: res.extras.length}); }
        if (res.offset && Math.abs(res.offset) >= 10) { txt += ' \u2014 ' + fmt(s.offset, {ms: Math.round(res.offset)}); }
        if (c.melodic && res.tune && Math.abs(res.tune) >= 10) { txt += ' \u2014 ' + fmt(s.tune, {cents: res.tune}); }
        this.info.textContent = txt;
        this.updateList();
    };

    Pb.prototype.updateList = function() {
        var self = this, s = this.s;
        this.list.innerHTML = '';
        this.updateListenUi();
        if (!this.attempts.length) { this.list.textContent = s.noattempts; return; }
        this.attempts.forEach(function(a, i) {
            var b = el('button', {type: 'button', 'class': 'btn btn-secondary btn-sm',
                style: 'margin:0 6px 4px 0' + (i === self.shown ? ';font-weight:bold;outline:2px solid #1976d2' : ''),
                text: s.attempt + ' ' + (i + 1) + (a.res ? ': ' + Math.round(a.res.score * 100) + '%' : '')}, self.list);
            b.addEventListener('click', function() { self.show(i); });
        });
    };

    Pb.prototype.save = function() {
        if (!this.input) { return; }
        this.input.value = JSON.stringify({attempts: this.attempts.map(function(a) {
            return {onsets: a.onsets, pitches: a.pitches, shift: a.shift, audio: a.audio};
        })});
    };

    Pb.prototype.toggle = function() {
        if (this.busy) { this.stopFlag = true; return; }
        if (this.attemptsFull()) { this.setStatus(this.s.attempts_limit); return; }
        if (this.listening) { this.stopListen(); }
        if (this.mode === 'midi') {
            if (!this.midiSupported) { this.setStatus(this.s.midi_unsupported); return; }
            if (!this.midiNames.length) { this.setStatus(this.s.midi_none); return; }
            this.recordMidi();
            return;
        }
        if (this.cfg.saveAudio && this.consent && !this.consent.checked) { this.setStatus(this.s.needconsent); return; }
        if (!this.hp.checked) { this.setStatus(this.s.needheadphones); return; }
        this.record();
    };

    /** Opmaat: seconden vóór de eerste noot voor de ongebruikte tellen van de opmaat (alleen als er geteld of geklikt wordt). */
    Pb.prototype.leadSec = function(useCount, useClick) {
        var c = this.cfg;
        return (c.lead > 0 && (useCount || useClick)) ? c.lead * 60 / c.tempo / 8 * this.sc() : 0;
    };

    /**
     * Plant het aftellen (een volle maat) en de klik in. t0 = begin van de muziek (eerste noot). Het maatraster begint bij
     * een opmaat 'lead' eenheden eerder; de tellen daarvóór klinken zacht en lager (de ongebruikte tellen van de opmaat).
     */
    Pb.prototype.scheduleClicks = function(ctx, t0, useCount, useClick, bars) {
        var self = this, c = this.cfg, unitSec = 60 / c.tempo / 8 * this.sc(), barSec = c.barUnits * unitSec, lead = c.lead || 0;
        var grid = t0 - this.leadSec(useCount, useClick), m, R = this.rosterObj();
        if (!R.uniform) {
            // Maatwisselingen: elke maat heeft eigen tellen; het aftellen is een maat van de eerste maatsoort.
            if (!useCount && !useClick) { return; }
            w.qtypeSolfege.clickPlanR({R: R, measures: bars, countIn: useCount, click: useClick, off: lead, unitSec: unitSec}).forEach(function(p) {
                var t = grid - (useCount ? barSec : 0) + p.t;
                if (p.soft) { self.beep(ctx, t, p.accent ? 900 : 650, 0.04, 0.2); }
                else { self.beep(ctx, t, p.accent ? 1500 : 1000, useCount && t < grid ? 0.06 : 0.05, t < grid ? 0.5 : 0.3); }
            });
            return;
        }
        if (useCount) {
            c.beatStarts.forEach(function(u, k) { self.beep(ctx, grid - barSec + u * unitSec, k === 0 ? 1500 : 1000, 0.06, 0.5); });
        }
        for (m = 0; m < bars; m++) {
            c.beatStarts.forEach(function(u, k) {
                var t = grid + m * barSec + u * unitSec;
                if (lead > 0 && m === 0 && u < lead) {
                    if (useCount || useClick) { self.beep(ctx, t, k === 0 ? 900 : 650, 0.04, 0.2); }
                } else if (useClick) {
                    self.beep(ctx, t, k === 0 ? 1500 : 1000, 0.05, 0.3);
                }
            });
        }
    };

    Pb.prototype.beep = function(ctx, t, freq, dur, vol, type) {
        var o = ctx.createOscillator(), g = ctx.createGain();
        o.type = type || 'sine';
        o.frequency.value = freq;
        g.gain.setValueAtTime(0, t);
        g.gain.linearRampToValueAtTime(vol, t + 0.003);
        g.gain.exponentialRampToValueAtTime(0.001, t + dur);
        o.connect(g);
        g.connect(ctx.destination);
        o.start(t);
        o.stop(t + dur + 0.02);
    };

    Pb.prototype.record = function() {
        var self = this, c = this.cfg, s = this.s;
        this.busy = true;
        this.stopFlag = false;
        this.btn.textContent = s.stop;
        var AC = w.AudioContext || w.webkitAudioContext;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !AC) {
            this.finish(); this.setStatus(s.status_nomic); return;
        }
        var ctx = new AC();
        this.soundNote.textContent = '';
        navigator.mediaDevices.getUserMedia({audio: {echoCancellation: false, noiseSuppression: false, autoGainControl: false}})
            .then(function(stream) {
                var abc = self.exampleAbc();
                if (abc) { self.setStatus(s.loading_sound); }
                var ready = abc ? self.prepareSynth(ctx, abc, c.msPerMeasure) : Promise.resolve(null);
                return ready.then(function(synth) {
                    if (self.stopFlag) {
                        stream.getTracks().forEach(function(t) { t.stop(); });
                        try { ctx.close(); } catch (e) { /* al gesloten */ }
                        self.finish();
                        self.setStatus(s.status_idle);
                        return;
                    }
                    self.run(ctx, stream, synth, abc);
                });
            })
            .catch(function() { self.finish(); self.setStatus(s.status_nomic); try { ctx.close(); } catch (e) {} });
    };

    Pb.prototype.run = function(ctx, stream, synth, exAbc) {
        var self = this, c = this.cfg, s = this.s;
        var unitSec = 60 / c.tempo / 8 * this.sc();
        var barSec = c.barUnits * unitSec;
        var totalSec = c.totalMs / 1000 * this.sc();
        var useCount = c.countIn === 1 || (c.countIn === 2 && this.optCount.checked);
        var useClick = this.optClick.checked, useExample = this.exampleOn();
        var BUF = 512;
        var ch = this.chain(ctx, stream, BUF);
        var src = ch.src, proc = ch.proc;
        this.startAudio(stream);
        var st = this.stats = {peak: 0, rms: 0, floor: 0, floorSet: false, count: 0};
        this.mCount.textContent = '';
        this.mAdv.style.display = 'none';
        var bufDur = BUF / ctx.sampleRate;
        var calibEnd = ctx.currentTime + 0.7;
        var tCount = calibEnd + 0.1;
        var t0 = tCount + (useCount ? barSec : 0) + this.leadSec(useCount, useClick);      // begin van de muziek (bij een opmaat: de eerste noot van de opmaat)
        var tEnd = t0 + totalSec + 0.4;
        var noise = [], floor = 0, floorSet = false, hist = [], last = -1, onsets = [], peak = 0, maxLvl = 0;
        var sens = parseInt(this.sens.value, 10);
        var phase = 0;
        this.setStatus(s.status_calibrate);

        // geluiden vooruit plannen op de audioklok
        var m, b;
        this.scheduleClicks(ctx, t0, useCount, useClick, c.barCount || c.measures);
        // Het voorbeeld: het hele ritme, of (bij een invuloefening met voorbeeld uit) alleen de gegeven noten.
        if (exAbc) {
            if (synth) {
                this.playBuffers(ctx, synth, t0);
            } else {
                this.soundNote.textContent = s.sound_failed;
                c.expected.forEach(function(e) {
                    if (useExample || !c.hasGaps || !e.gap) { self.beep(ctx, t0 + e.ms / 1000 * self.sc(), 700, 0.12, 0.45, 'triangle'); }
                });
            }
        }

        var det = makeDetector();
        var pt = c.melodic ? makePitchTracker(ctx.sampleRate, BUF) : null;
        this.recentPitch = [];
        proc.onaudioprocess = function(ev) {
            var d = ev.inputBuffer.getChannelData(0), i, sum = 0, rms, pk = 0, a;
            for (i = 0; i < d.length; i++) { a = Math.abs(d[i]); sum += d[i] * d[i]; if (a > pk) { pk = a; } }
            rms = Math.sqrt(sum / d.length);
            var now = ctx.currentTime, tBlock = now - bufDur;          // begin van dit blok (bij benadering)
            self.setMeter(rms);
            var pf = pt ? pt.push(d, now, floorSet ? Math.max(0.004, floor * 2.5) : 1e9) : null;
            if (pf) { self.noteReadout(pf); }
            if (now < calibEnd) { noise.push(rms); return; }
            if (!floorSet) {
                noise.sort(function(a, b2) { return a - b2; });
                floor = noise.length ? noise[Math.floor(noise.length * 0.9)] : 0.003;
                floorSet = true;
                st.floor = floor;
                st.floorSet = true;
                self.setStatus(useCount ? s.status_countin : s.status_play);
            }
            if (phase === 0 && now >= t0) { phase = 1; self.setStatus(s.status_play); }
            var thr = self.threshold();
            if (rms > maxLvl) { maxLvl = rms; }
            if (pk > st.peak) { st.peak = pk; }
            if (rms > st.rms) { st.rms = rms; }
            if (det(rms, tBlock, thr, tBlock >= t0 - 0.15)) {
                onsets.push(Math.round((tBlock + bufDur / 2 - t0) * 1000));
                self.flash();
            }
            if (now >= tEnd || self.stopFlag) {
                proc.onaudioprocess = null;
                self.frameMs = pt ? pt.frames.map(function(f) { return {t: (f.t - t0) * 1000, m: f.m, c: f.c}; }) : [];
                self.stopRecording(ctx, stream, src, proc, onsets, maxLvl, thr);
            }
        };
    };

    Pb.prototype.stopRecording = function(ctx, stream, src, proc, onsets, maxLvl, thr) {
        var self = this, c = this.cfg, s = this.s;
        var aud = this.stopAudio();
        this.stopSources();
        try { src.disconnect(); proc.disconnect(); } catch (e) {}
        stream.getTracks().forEach(function(t) { t.stop(); });
        try { ctx.close(); } catch (e) {}
        this.mBar.style.width = '0';
        this.advise();
        if (this.stopFlag) { this.finish(); this.setStatus(s.status_idle); return; }
        var pitches = null;
        if (c.melodic) {
            var nt = buildNotes(this.frameMs || [], onsets);   // ook nieuwe aanslagen bij een andere toon zonder klankverschil
            onsets = nt.onsets;
            pitches = nt.pitches;
        }
        if (!onsets.length) { this.finish(); this.setStatus(s.status_silent); return; }
        this.submit(onsets, pitches, aud, this.shift);
    };

    /** Stuurt een poging (aanslagen en eventueel toonhoogtes) naar de server en toont het resultaat. */
    Pb.prototype.submit = function(onsets, pitches, aud, shift) {
        var self = this, c = this.cfg, s = this.s;
        this.setStatus(s.status_check);
        // De aanslagen zijn opgenomen op het tempo van de leerling; de server en de tijdlijn rekenen op het tempo van de vraag.
        var tf = this.tf || 1;
        if (tf !== 1) { onsets = onsets.map(function(o) { return Math.round(o * tf); }); }
        var body = new URLSearchParams();
        body.append('sesskey', c.sesskey);
        body.append('usageid', c.usageid);
        body.append('slot', c.slot);
        body.append('src', this.mode === 'midi' ? 'midi' : 'mic');
        body.append('onsets', JSON.stringify(onsets));
        if (pitches) {
            body.append('pitches', JSON.stringify(pitches));
            body.append('shift', String(shift));
        }
        var pri = [];
        this.attempts.forEach(function(a) { if (a.res && a.res.score >= 0.75 && typeof a.res.offset === 'number') { pri.push(a.res.offset); } });
        if (pri.length) {
            pri.sort(function(x, y) { return x - y; });
            var k = pri.length;
            body.append('prior', String(k % 2 ? pri[(k - 1) / 2] : (pri[k / 2 - 1] + pri[k / 2]) / 2));
        }
        fetch(c.serverUrl, {method: 'POST', body: body, credentials: 'same-origin'})
            .then(function(r) { return r.json(); })
            .then(function(res) {
                var att = {onsets: onsets, pitches: pitches || undefined, shift: pitches ? shift : undefined, res: res};
                self.attempts.push(att);
                if (aud) {
                    att.uploading = true;
                    self.finalizeAudio(aud).then(function(name) {
                        att.audio = name;
                        att.uploading = false;
                        self.save();
                        if (self.shown === self.attempts.indexOf(att)) { self.showAudio(att); }
                    }).catch(function() {
                        att.uploading = false;
                        att.audiofail = true;
                        if (self.shown === self.attempts.indexOf(att)) { self.showAudio(att); }
                    });
                }
                self.save();
                self.finish();
                self.setStatus(s.status_idle);
                self.show(self.attempts.length - 1);
            })
            .catch(function() { self.finish(); self.setStatus(s.status_error); });
    };

    // ---- MIDI-keyboard als bron ---------------------------------------------------------------------------

    /** Vraagt toegang tot MIDI (als de docent MIDI toestaat) en houdt bij welke keyboards zijn aangesloten. */
    Pb.prototype.initMidi = function() {
        var self = this;
        if (!(this.cfg.source || 0) || !this.midiSupported) { return; }
        navigator.requestMIDIAccess().then(function(acc) {
            self.midiAccess = acc;
            var upd = function() {
                var names = [];
                acc.inputs.forEach(function(i) { if (i.state !== 'disconnected') { names.push(i.name || 'MIDI'); } });
                self.midiNames = names;
                self.applyMode();
            };
            if (acc.addEventListener) { acc.addEventListener('statechange', upd); }
            upd();
        }).catch(function() { self.midiSupported = false; self.applyMode(); });
    };

    /** Bepaalt waarmee wordt opgenomen (microfoon of MIDI) en laat alleen de bijbehorende onderdelen zien. */
    Pb.prototype.applyMode = function() {
        if (this.cfg.readonly || this.busy || !this.srcWrap) { return; }
        var src = this.cfg.source || 0, s = this.s, have = this.midiSupported && this.midiNames.length > 0, mode = 'mic', info = '';
        if (src === 1) { mode = 'midi'; }
        else if (src === 2 && have) { mode = this.userSrc === 'mic' ? 'mic' : 'midi'; }
        this.mode = mode;
        this.srcWrap.style.display = (src === 2 && have) ? '' : 'none';
        if (src === 2 && have) { this.srcSel.value = mode; }
        if (src === 1 || (src === 2 && have)) {
            if (!this.midiSupported) { info = s.midi_unsupported; }
            else if (!this.midiNames.length) { info = s.midi_none; }
            else { info = fmt(s.midi_found, {name: this.midiNames.join(', ')}); }
        }
        this.srcInfo.textContent = info;
        if (this.latEl && mode !== 'midi') { this.latEl.textContent = ''; }
        this.srcInfo.style.color = (src === 1 && !have) ? '#b00' : '#555';
        var midi = mode === 'midi';
        (this.micEls || []).forEach(function(e) { e.style.display = midi ? 'none' : ''; });
        (this.midiEls || []).forEach(function(e) { e.style.display = midi ? '' : 'none'; });
        (this.meterBars || []).forEach(function(e) { e.style.display = midi ? 'none' : ''; });
        if (this.tMid) { this.tMid.style.display = midi ? 'none' : ''; }
        if (!this.testing) { this.btnTest.textContent = midi ? s.testkeyboard : s.testlevel; }
        if (this.mCount) { this.mCount.textContent = ''; }
        shRefreshAll();
    };

    /** Luistert naar toetsaanslagen van alle aangesloten keyboards; geeft een functie terug die het luisteren stopt. */
    Pb.prototype.midiListen = function(fn) {
        var list = [];
        if (!this.midiAccess) { return function() {}; }
        this.midiAccess.inputs.forEach(function(inp) {
            var h = function(ev) {
                var d = ev.data;
                if (d && d.length >= 3 && (d[0] & 0xF0) === 0x90 && d[2] > 0) { fn(d[1], d[2], ev.timeStamp); }
            };
            try {
                inp.addEventListener('midimessage', h);
                if (inp.open) { inp.open().catch(function() {}); }
            } catch (e) { /* deze ingang slaan we over */ }
            list.push([inp, h]);
        });
        return function() { list.forEach(function(x) { try { x[0].removeEventListener('midimessage', x[1]); } catch (e) {} }); };
    };

    /** Een audiocontext die om de laagste vertraging vraagt (de browser mag dit negeren). */
    Pb.prototype.lowLatencyCtx = function(AC) {
        try { return new AC({latencyHint: 'interactive'}); } catch (e) { return new AC(); }
    };

    /** Geschatte vertraging (ms) tussen een toets en het geluid, als de browser dat kan zeggen; anders null. */
    Pb.prototype.outLatencyMs = function(ctx) {
        var base = (ctx && typeof ctx.baseLatency === 'number') ? ctx.baseLatency : null;
        var out = (ctx && typeof ctx.outputLatency === 'number') ? ctx.outputLatency : null;
        if (base === null && out === null) { return null; }
        var ms = Math.round(((base || 0) + (out || 0)) * 1000);
        return ms > 0 ? ms : null;
    };

    /** Laat in de keyboardtest zien hoe groot de vertraging van het geluid ongeveer is (met een tip als die groot is). */
    Pb.prototype.showLatency = function(ctx) {
        var s = this.s, ms = this.outLatencyMs(ctx);
        if (!this.latEl) { return; }
        if (ms === null) { this.latEl.textContent = ''; return; }
        this.latEl.textContent = fmt(s.midi_latency, {ms: ms}) + (ms > 80 ? ' ' + s.midi_latency_high : '');
        this.latEl.style.color = ms > 80 ? '#b45309' : '#555';
    };

    /** Een eenvoudige toon voor een ingedrukte toets (veel controllers hebben zelf geen geluid). */
    Pb.prototype.keyTone = function(ctx, m, vel) {
        if (!ctx || !this.optKeys || !this.optKeys.checked) { return; }
        try {
            var t = ctx.currentTime, o = ctx.createOscillator(), g = ctx.createGain(), v = 0.12 + 0.28 * (vel || 80) / 127;
            o.type = 'triangle';
            o.frequency.value = 440 * Math.pow(2, (m - 69) / 12);
            g.gain.setValueAtTime(0.0001, t);
            g.gain.exponentialRampToValueAtTime(v, t + 0.003);   // korte aanzet: een tragere aanzet hoor je als vertraging
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.6);
            o.connect(g);
            g.connect(ctx.destination);
            o.start(t);
            o.stop(t + 0.65);
        } catch (e) { /* geen toon is geen ramp */ }
    };

    /** "Test je keyboard": laat zien welke toetsen binnenkomen. */
    Pb.prototype.toggleMidiTest = function() {
        var self = this, s = this.s, AC = w.AudioContext || w.webkitAudioContext, n = 0, ctx = null;
        if (!this.midiSupported) { this.setStatus(s.midi_unsupported); return; }
        if (!this.midiNames.length) { this.setStatus(s.midi_none); return; }
        this.testing = true;
        this.busy = true;
        this.btn.disabled = true;
        this.btnTest.textContent = s.teststop;
        this.mCount.textContent = '';
        if (this.tNote) { this.tReset(); }
        if (AC) { ctx = this.lowLatencyCtx(AC); if (ctx.resume) { ctx.resume(); } }
        this.test = {midi: true, ctx: ctx, timer: setTimeout(function() { self.stopTest(); }, 60000), off: this.midiListen(function(m, vel) {
            n++;
            self.mCount.textContent = fmt(s.midi_count, {n: n});
            self.keyTone(ctx, m, vel);
            if (n === 1 || n % 10 === 0) { self.showLatency(ctx); }
            if (self.tNote) { self.tNote.textContent = midiName(m); self.tAdd(m); }
        })};
        this.setStatus(s.midi_test_hint);
    };

    /** Opnemen met het MIDI-keyboard: aftellen, klik en voorbeeld zoals bij de microfoon, daarna de gespeelde toetsen versturen. */
    Pb.prototype.recordMidi = function() {
        var self = this, c = this.cfg, s = this.s, AC = w.AudioContext || w.webkitAudioContext;
        this.busy = true;
        this.stopFlag = false;
        this.btn.textContent = s.stop;
        this.soundNote.textContent = '';
        if (!AC) { this.finish(); this.setStatus(s.status_error); return; }
        var ctx = this.lowLatencyCtx(AC);
        if (ctx.resume) { ctx.resume(); }
        var abc = this.exampleAbc();
        if (abc) { this.setStatus(s.loading_sound); }
        var ready = abc ? this.prepareSynth(ctx, abc, c.msPerMeasure) : Promise.resolve(null);
        ready.then(function(synth) {
            if (self.stopFlag) {
                try { ctx.close(); } catch (e) { /* al gesloten */ }
                self.finish();
                self.setStatus(s.status_idle);
                return;
            }
            self.runMidi(ctx, synth, abc);
        }).catch(function() { self.finish(); self.setStatus(s.status_error); try { ctx.close(); } catch (e) {} });
    };

    Pb.prototype.runMidi = function(ctx, synth, exAbc) {
        var self = this, c = this.cfg, s = this.s;
        var unitSec = 60 / c.tempo / 8 * this.sc(), barSec = c.barUnits * unitSec, totalSec = c.totalMs / 1000 * this.sc();
        var useCount = c.countIn === 1 || (c.countIn === 2 && this.optCount.checked);
        var useClick = this.optClick.checked, useExample = this.exampleOn();
        var tCount = ctx.currentTime + 0.4;
        var t0 = tCount + (useCount ? barSec : 0) + this.leadSec(useCount, useClick);          // begin van de muziek
        var tEnd = t0 + totalSec + 0.4;
        var played = [], count = 0, phase = 0, m;
        this.mCount.textContent = '';
        if (this.tNote) { this.tReset(); }
        this.setStatus(useCount ? s.status_countin : s.status_midi_play);

        // geluiden vooruit plannen op de audioklok (zoals bij de microfoon)
        this.scheduleClicks(ctx, t0, useCount, useClick, c.barCount || c.measures);
        if (exAbc) {
            if (synth) {
                this.playBuffers(ctx, synth, t0);
            } else {
                this.soundNote.textContent = s.sound_failed;
                c.expected.forEach(function(e) {
                    if (useExample || !c.hasGaps || !e.gap) { self.beep(ctx, t0 + e.ms / 1000 * self.sc(), 700, 0.12, 0.45, 'triangle'); }
                });
            }
        }

        // De klok van de MIDI-gebeurtenissen (performance.now) koppelen aan de audioklok: het moment waarop de leerling de tik hoort.
        function perfAtT0() {
            var ts = ctx.getOutputTimestamp ? ctx.getOutputTimestamp() : null;
            if (ts && ts.contextTime > 0 && ts.performanceTime > 0) { return ts.performanceTime + (t0 - ts.contextTime) * 1000; }
            return performance.now() + (t0 - ctx.currentTime) * 1000;
        }
        var off = this.midiListen(function(note, vel, stamp) {
            var rel = stamp - perfAtT0();
            self.keyTone(ctx, note, vel);
            if (rel < -150) { return; }                      // vóór het begin: even oefenen telt niet mee
            played.push({t: rel, m: note});
            count++;
            self.mCount.textContent = fmt(s.midi_count, {n: count});
            if (self.tNote) { self.tNote.textContent = midiName(note); }
        });
        var timer = setInterval(function() {
            if (!phase && ctx.currentTime >= t0) { phase = 1; self.setStatus(s.status_midi_play); }
            if (ctx.currentTime >= tEnd || self.stopFlag) {
                clearInterval(timer);
                off();
                self.finishMidi(ctx, played);
            }
        }, 40);
    };

    Pb.prototype.finishMidi = function(ctx, played) {
        var self = this, c = this.cfg, s = this.s, groups = [];
        this.stopSources();
        try { ctx.close(); } catch (e) { /* al gesloten */ }
        if (this.stopFlag) { this.finish(); this.setStatus(s.status_idle); return; }
        played.sort(function(a, b) { return a.t - b.t; });
        // toetsen die (bijna) tegelijk worden ingedrukt tellen als één noot; bij melodie telt de hoogste toon
        played.forEach(function(p) {
            var g = groups[groups.length - 1];
            if (g && p.t - g.t < 35) { if (p.m > g.m) { g.m = p.m; } } else { groups.push({t: p.t, m: p.m}); }
        });
        if (!groups.length) { this.finish(); this.setStatus(s.status_midi_silent); return; }
        this.submit(groups.map(function(g) { return Math.round(g.t); }), c.melodic ? groups.map(function(g) { return g.m; }) : null, null, 0);
    };

    Pb.prototype.finish = function() {
        this.busy = false;
        if (this.btn) { this.btn.textContent = this.attempts.length ? this.s.retry : this.s.record; }
        this.refreshAttemptsUi();
    };

    w.qtypePlayback = {
        init: function(cfg) { new Pb(cfg); },
        Pb: Pb,
        _test: {yin: yin, makePitchTracker: makePitchTracker, buildNotes: buildNotes, midiName: midiName, onsetAbc: onsetAbc}
    };
})();
