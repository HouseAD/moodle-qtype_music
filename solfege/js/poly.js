/* Solfège: melodisch meerstemmig (vast) - weergave en afspelen van partituren met 2-4 notenbalken.
 *
 * Staat los van solfege.js (dat blijft één stem). Wordt gebruikt door:
 *  - de leerling:  window.qtypePoly.init(cfg)        (partituur tonen en afspelen)
 *  - de docent:    window.qtypePoly.initEditor(cfg)  (voorbeeld bij het invullen van de ABC-tekst)
 *
 * De bodies van de stemmen staan in één tekst, elke stem begint met een regel "V:1", "V:2", ...
 */
(function(w) {
    'use strict';

    var doc = w.document;

    /** Splits de opgeslagen tekst in een lijst bodies (één per stem). Zonder V:-regels: één stem. */
    function splitVoices(text) {
        var voices = [], cur = null;
        String(text || '').split(/\r?\n/).forEach(function(line) {
            if (/^\s*V:\s*\S+/.test(line)) {
                cur = [];
                voices.push(cur);
            } else if (line.trim() !== '') {
                if (!cur) { cur = []; voices.push(cur); }
                cur.push(line.trim());
            }
        });
        return voices.map(function(v) { return v.join(' '); }).filter(function(v) { return v !== ''; });
    }

    /** Sleutels: 'treble' (G), 'bass' (F) en C1 (sopraan), C2 (mezzosopraan), C3 (alt), C4 (tenor). */
    var CLEFS = ['treble', 'bass', 'C1', 'C2', 'C3', 'C4'];
    var ICON_W = 130, ICON_H = 62;   // afmetingen (px) van het sleutelplaatje
    function normClef(x) {
        x = String(x || '').trim();
        if (x === 'alto') { return 'C3'; }
        if (x === 'tenor') { return 'C4'; }
        return CLEFS.indexOf(x) >= 0 ? x : 'treble';
    }

    /** De naam die abcjs in een V:-regel voor de sleutel verstaat (C1 = alto1, C2 = alto2, C3 = alto, C4 = tenor). */
    function abcClef(x) {
        x = normClef(x);
        return {C1: 'alto1', C2: 'alto2', C3: 'alto', C4: 'tenor'}[x] || x;
    }

    /** ABC voor weergave en geluid: o = {ts, key, clefs[], brace, voices[]}. */
    function buildAbc(o) {
        var n = o.voices.length, head = ['X:1', 'M:' + (o.ts || '4/4'), 'L:1/32'], i, ids = [], clefs = o.clefs || [];
        for (i = 1; i <= n; i++) { ids.push(String(i)); }
        // Tempowisselingen: Q: in de kop (het tempo van maat 1); de wissels staan als [Q:..] in de eerste stem (zie ensureBars).
        if (o.rooster && o.rooster.length && o.rooster.some(function(r) { return r.tempo !== undefined && r.tempo !== null && r.tempo !== o.rooster[0].tempo; })) {
            head.push('Q:' + w.qtypeSolfege.qMark(o.rooster[0].tempo, o.rooster[0].tu));
        }
        if (n > 1) {
            head.push('%%score ' + (o.brace && n === 2 ? '{' + ids.join(' | ') + '}' : ids.join(' | ')));
        }
        for (i = 0; i < n; i++) {
            head.push('V:' + (i + 1) + ' clef=' + abcClef(clefs[i]));
        }
        head.push('K:' + (o.key || 'C'));
        var out = head.join('\n');
        for (i = 0; i < n; i++) {
            out += '\nV:' + (i + 1) + '\n' + o.voices[i];
        }
        return out;
    }

    /** Zet maatstrepen op de maatgrenzen van een stem (ook als ze er al of maar deels stonden), zodat de regels per maat kunnen worden afgebroken. */
    function ensureBars(body, ts, lead, list, vi) {
        body = String(body || '');
        var S = w.qtypeSolfege;
        if (!S || !S._internals) { return body; }
        body = body.replace(/\[[MK]:[^\]]*\]/g, ' ').replace(/\|/g, ' ');   // maat- en toonsoortaanduidingen worden hieronder opnieuw gezet (anders staan ze dubbel)
        // altijd opnieuw per maat zetten, zodat alle stemmen op dezelfde manier worden afgebroken
        var R = rosterFor(ts, list), bar = R.lenAt(0), mark;
        if (!bar) { return body; }
        // Na een maatstreep: bij een andere maatsoort in de volgende maat eerst [M:..] (alleen bij maatwisselingen).
        mark = function(p) {
            var i = R.idx(p);
            var m = (!R.uniform && i > 0 && R.tsAt(i) !== R.tsAt(i - 1)) ? ' [M:' + R.tsAt(i) + ']' : '', k = '';
            if (!R.uniform && i > 0 && R.keyAt(i) && R.keyAt(i) !== R.keyAt(i - 1)) { k = ' [K:' + (R.keyAt(i) === 'none' ? 'C' : R.keyAt(i)) + ']'; }   // modulatie
            if (!vi && !R.uniform && R.tempoVary && i > 0 && R.tempoAt(i) !== R.tempoAt(i - 1)) { k += ' [Q:' + w.qtypeSolfege.qMark(R.tempoAt(i), R.mu) + ']'; }   // tempowissel (alleen in de eerste stem)
            return m + k;
        };
        var TQ = {2: 3, 3: 2, 4: 3, 5: 2, 6: 2, 7: 2, 8: 3, 9: 2};
        var re = /\((\d+)(?::(\d*))?(?::(\d*))?|([\^_=]*[A-Ga-g][,']*|[zx])(\d*)(-?)/g, m, out = '', last = 0, pos = 0, g = null, p, dur;
        pos = lead > 0 ? lead : 0;   // opmaat: de eerste maat begint pas op het maatraster
        while ((m = re.exec(body)) !== null) {
            out += body.slice(last, m.index) + m[0];
            last = re.lastIndex;
            if (m[0].charAt(0) === '(') {
                p = Math.max(1, parseInt(m[1], 10));
                g = {p: p, q: m[2] ? Math.max(1, parseInt(m[2], 10)) : (TQ[p] || 2), left: m[3] ? Math.max(1, parseInt(m[3], 10)) : p, nom: 0};
                continue;
            }
            dur = m[5] === '' ? 1 : parseInt(m[5], 10);
            if (!g && (m[4] === 'z' || m[4] === 'x') && dur > R.left(pos)) {
                // Een rust of lege plek over meer maten (een lege plek van meerdere maten) in stukken per maat: abcjs kan dat niet tekenen.
                out = out.slice(0, out.length - m[0].length);
                var left = dur, part;
                while (left > 0) {
                    part = Math.min(left, R.left(pos));
                    out += (out && !/\s$/.test(out) ? ' ' : '') + m[4] + part + ' ';
                    pos += part;
                    left -= part;
                    if (R.inbar(pos) === 0) { out += '|' + mark(pos) + ' '; }
                }
                continue;
            }
            if (g) {
                g.nom += dur;
                if (--g.left > 0) { continue; }
                pos += Math.round(g.nom * g.q / g.p);
                g = null;
            } else {
                pos += dur;
            }
            if (R.inbar(pos) === 0) { out += ' |' + mark(pos); }
        }
        return out + body.slice(last);
    }

    /** Maatrooster: een maatsoort (tekst) of, bij maatwisselingen, de lijst array(maatsoort, telverdeling) per maat uit het cfg. */
    function rosterFor(ts, list) {
        return w.qtypeSolfege.rosterOf({timesignature: ts || '4/4', beatgrouping: '', rooster: list || []});
    }

    /** Achtsten en zestienden gegroepeerd per tel (balken) en een vast aantal maten per regel; alleen voor het scherm. */
    function beamVoice(body, ts, perLine, lead, list, vi) {
        var S = w.qtypeSolfege;
        if (S && S.beamify && S.breakLines) {
            lead = lead > 0 ? lead : 0;
            try {
                var R = rosterFor(ts, list);
                return S.breakLines(S.beamify(ensureBars(body, ts, lead, list, vi), R.uniform ? ts : R, '', lead), perLine || 4, lead > 0);
            } catch (e) { /* ongegroepeerd tonen */ }
        }
        return body;
    }

    /** Opmaat: de verschuiving (maatlengte min opmaat) en de totale lengte in 1/32 voor een maatsoort, opmaat, aantal maten en einde van het stuk. */
    function leadOf(ts, pickup) {
        var S = w.qtypeSolfege, bar = (S && S._internals) ? S._internals().barUnits(ts || '4/4') : 32, pk = parseInt(pickup, 10) || 0;
        return (pk > 0 && pk < bar) ? bar - pk : 0;
    }
    function totalOf(ts, pickup, measures, pickupEnd, list) {
        var S = w.qtypeSolfege, bar = (S && S._internals) ? S._internals().barUnits(ts || '4/4') : 32, pk = parseInt(pickup, 10) || 0;
        var m = Math.max(1, measures), R, has = pk > 0 && pk < bar;
        if (list && list.length && S && S.rosterOf) {
            // Maatwisselingen: de lengte van de maten uit het rooster (bij een opmaat telt de opmaatmaat als eerste maat).
            R = rosterFor(ts, list);
            if (!has) { return R.startOf(m); }
            return R.startOf(m + 1) - (R.lenAt(0) - pk) - (pickupEnd ? pk : 0);
        }
        return (has && !pickupEnd) ? pk + bar * m : bar * m;
    }
    /** Duur van het hele stuk in ms. */
    function totalMs(cfg) {
        var S = w.qtypeSolfege, bar = (S && S._internals) ? S._internals().barUnits(cfg.timesignature || '4/4') : 32, TR, off;
        if (cfg.rooster && cfg.rooster.length && S && S.rosterOf) {
            // Tempowisselingen: elke maat klinkt in zijn eigen tempo.
            TR = S.rosterOf({timesignature: cfg.timesignature, rooster: cfg.rooster, tscale: cfg.tscale});
            if (TR.tempoVary) {
                off = leadOf(cfg.timesignature, cfg.pickup);
                return cfg.totalUnits > 0 ? (TR.secAt(off + cfg.totalUnits) - TR.secAt(off)) * 1000 : TR.secAt(TR.startOf(Math.max(1, cfg.measurecount))) * 1000;
            }
        }
        return cfg.totalUnits > 0 ? cfg.msPerMeasure * cfg.totalUnits / bar : cfg.msPerMeasure * Math.max(1, cfg.measurecount);
    }

    function whenAbc(fn, tries) {
        if (w.ABCJS) { fn(); return; }
        if ((tries || 0) > 100) { return; }
        setTimeout(function() { whenAbc(fn, (tries || 0) + 1); }, 100);
    }

    function audioContext() {
        var AC = w.AudioContext || w.webkitAudioContext;
        if (!w.qtypeSolfegeAudio || w.qtypeSolfegeAudio.state === 'closed') { w.qtypeSolfegeAudio = new AC(); }
        return w.qtypeSolfegeAudio;
    }

    function fitWidth(box) {
        var cw = box && box.clientWidth;
        return cw > 0 ? Math.max(280, Math.min(900, cw - 50)) : 740;
    }

    /** Tekent de partituur en geeft het tune-object terug. */
    function render(target, abc) {
        var res = w.ABCJS.renderAbc(target, abc, {staffwidth: fitWidth(target.parentNode || target), add_classes: true, responsive: 'resize'});
        return res && res[0] ? res[0] : null;
    }

    /** Eenvoudige speler: één knop, optioneel met beurtenteller via de server (alleen bij de leerling). */
    function Player(cfg, btn, status, abcFn, limitFn) {
        this.cfg = cfg; this.btn = btn; this.status = status; this.abcFn = abcFn; this.limitFn = limitFn || null;
        this.synth = null; this.busy = false; this.timer = null;
        var self = this;
        btn.addEventListener('click', function(e) { e.preventDefault(); self.toggle(); });
    }

    /** Dubbelklik op de partituur: springen tijdens het afspelen, anders afspelen vanaf die plek. */
    Player.prototype.dbl = function(ev) {
        var t = (w.qtypePlayBar && this.tune) ? w.qtypePlayBar.timeAtClick(this.tune, this.scoreEl, ev, this.cfg.msPerMeasure) : null;
        if (t === null || this.btn.disabled || this.busy || this.cfg.maxPlaysExercise) { return; }   // springen alleen bij onbeperkt afspelen
        if (this.synth && this.bar) { this.bar.seek(t); return; }
        this.startFrom = t;
        this.toggle();
    };

    Player.prototype.say = function(t) { this.status.textContent = t || ''; };

    Player.prototype.stop = function() {
        if (this.synth) { try { this.synth.stop(); } catch (e) { /* niets */ } }
        this.synth = null;
        if (this.bar) { this.bar.destroy(); this.bar = null; }
        clearTimeout(this.timer);
        this.btn.textContent = this.cfg.strings.play;
    };

    Player.prototype.toggle = function() {
        var self = this, s = this.cfg.strings;
        if (this.synth) { this.stop(); return; }
        if (this.busy) { return; }
        var api = w.ABCJS && w.ABCJS.synth;
        if (!api || typeof api.CreateSynth !== 'function') { this.say(s.nosynth); return; }
        var ctx, resumed;
        try {
            ctx = audioContext();
            resumed = ctx.resume();
        } catch (e) { this.say(s.error + ': ' + e.message); return; }
        this.busy = true;
        this.btn.textContent = s.loading;
        this.say('');
        var req = this.limitFn ? this.limitFn() : Promise.resolve({allowed: true});
        req.then(function(res) {
            if (res.error) { throw new Error(res.error); }
            if (!res.allowed) { self.busy = false; self.btn.textContent = s.play; self.say(self.limitText(res)); return null; }
            self.say(self.limitText(res));
            var abc = res.abc || self.abcFn();
            var vis = w.ABCJS.renderAbc('*', abc)[0];
            if (!vis) { throw new Error('ABC kon niet worden verwerkt'); }
            var synth = new api.CreateSynth();
            var o = {visualObj: vis, audioContext: ctx, millisecondsPerMeasure: self.cfg.msPerMeasure};
            o.options = {soundFontVolumeMultiplier: 1};
            if (self.cfg.soundFontUrl) { o.soundFontUrl = self.cfg.soundFontUrl; o.options.soundFontUrl = self.cfg.soundFontUrl; }
            return Promise.resolve(resumed).then(function() { return synth.init(o); }).then(function() {
                return synth.prime();
            }).then(function() {
                self.busy = false;
                self.synth = synth;
                self.btn.textContent = s.stop;
                synth.start();
                var total = totalMs(self.cfg) / 1000, from = 0;
                if (self.startFrom > 0) {
                    from = Math.min(total - 0.1, self.startFrom);
                    try { synth.seek(from, 'seconds'); } catch (e) { from = 0; }
                }
                self.startFrom = 0;
                if (w.qtypePlayBar) {
                    if (self.bar) { self.bar.destroy(); }
                    self.bar = w.qtypePlayBar.create({
                        ctx: ctx, synth: synth, host: self.btn.parentNode, total: total, lead: 0, nobar: self.cfg.maxPlaysExercise !== 0 && !!self.cfg.maxPlaysExercise, msPerMeasure: self.cfg.msPerMeasure, strings: s,
                        tune: self.tune || null, svgHost: self.scoreEl || null,
                        alive: function() { return self.synth === synth; },
                        finish: function() {
                            if (self.synth === synth) { self.synth = null; self.bar = null; self.btn.textContent = s.play; }
                        }
                    });
                    self.bar.setPos(from);
                } else {
                    self.timer = setTimeout(function() {
                        if (self.synth === synth) { self.synth = null; self.btn.textContent = s.play; }
                    }, totalMs(self.cfg) + 800);
                }
            });
        }).catch(function(err) {
            self.busy = false;
            self.btn.textContent = s.play;
            self.say(s.error + ': ' + (err && err.message ? err.message : err));
            if (w.console) { w.console.error('poly: synth-fout', err); }
        });
    };

    Player.prototype.limitText = function(res) {
        var s = this.cfg.strings;
        if (!res || typeof res.max !== 'number' || res.max <= 0) { return ''; }
        var left = Math.max(0, res.max - (res.plays || 0));
        return (left > 0 ? s.playsleft : s.playsnone).replace('{left}', left).replace('{max}', res.max);
    };

    function makeUi(host) {
        host.innerHTML = '';
        var score = doc.createElement('div'), bar = doc.createElement('div'),
            btn = doc.createElement('button'), st = doc.createElement('span');
        score.className = 'qtype-poly-score';
        score.style.cssText = 'overflow-x:auto;background:#fff;';
        bar.style.cssText = 'margin-top:6px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;';
        btn.type = 'button';
        btn.className = 'btn btn-secondary';
        st.className = 'small text-muted';
        st.setAttribute('role', 'status');
        st.setAttribute('aria-live', 'polite');
        bar.appendChild(btn);
        bar.appendChild(st);
        host.appendChild(score);
        host.appendChild(bar);
        return {score: score, btn: btn, status: st, bar: bar};
    }

    // ---- Leerling -------------------------------------------------------------------------------------------

    function init(cfg) {
        var host = doc.getElementById(cfg.id);
        if (!host) { return; }
        var ui = makeUi(host), voices = splitVoices(cfg.body);
        if (w.qtypeSolfege && w.qtypeSolfege.hideTempoMarks) { w.qtypeSolfege.hideTempoMarks(host, cfg.tempoMarks === false); }
        if (w.qtypeSolfege && w.qtypeSolfege.tempoRow && !cfg.readonly) { w.qtypeSolfege.tempoRow(ui.bar, cfg, null); }   // tempo-regelaar van de leerling
        var abc = buildAbc({ts: cfg.timesignature, key: cfg.key, clefs: cfg.clefs, brace: cfg.brace, voices: voices, rooster: cfg.rooster});
        var shown = abc;
        ui.btn.textContent = cfg.strings.play;
        var player = null;
        function requestPlay() {
            var fd = new w.FormData();
            fd.append('sesskey', cfg.sesskey);
            fd.append('usageid', cfg.usageid);
            fd.append('slot', cfg.slot);
            fd.append('kind', 'exercise');
            return w.fetch(cfg.serverUrl, {method: 'POST', body: fd, credentials: 'same-origin'}).then(function(r) { return r.json(); });
        }
        whenAbc(function() {
            shown = buildAbc({ts: cfg.timesignature, key: cfg.key, clefs: cfg.clefs, brace: cfg.brace,
                              voices: voices.map(function(v, vi) { return beamVoice(v, cfg.timesignature, cfg.measuresperline, leadOf(cfg.timesignature, cfg.pickup), cfg.rooster, vi); }), rooster: cfg.rooster});
            var shownTune = render(ui.score, shown);
            player = new Player(cfg, ui.btn, ui.status, function() { return abc; },
                                cfg.serverUrl ? requestPlay : null);
            player.tune = shownTune;
            player.scoreEl = ui.score;
            ui.score.addEventListener('dblclick', function(ev) { player.dbl(ev); });
            if (cfg.maxPlaysExercise > 0) {
                ui.status.textContent = player.limitText({max: cfg.maxPlaysExercise, plays: cfg.playsExercise});
            }
            if (cfg.maxPlaysExercise < 0) { ui.btn.disabled = true; }
        });
        // Het antwoordveld krijgt een vaste waarde, zodat de vraag als beantwoord geldt (invoer volgt in een volgende versie).
        var inp = doc.getElementById(cfg.inputname);
        if (inp && !inp.value) { inp.value = 'bekeken'; }
        return host;
    }

    // ---- Docent ---------------------------------------------------------------------------------------------

    /** Docent: de stemmen invoeren met muis, pianotoetsen en MIDI-keyboard (zoals bij de vaste melodie), met knoppen voor stemmen en sleutels. */
    function initEditor(cfg) {
        var host = doc.getElementById('musictheory_solfege_editor');
        var ta = doc.getElementById('id_musictheory_abcbody');
        if (!ta) { return; }
        // "ABC notatie weergeven": het tekstveld staat verborgen (maar wordt altijd meegestuurd); bij een fout tonen we het toch.
        var chkAbc = doc.getElementById('id_musictheory_showabc'), rowAbc = ta.closest('.fitem, .form-group') || ta.parentNode;
        if (chkAbc) {
            var errs = rowAbc.querySelectorAll('[id^="id_error_"], .invalid-feedback, .form-control-feedback'), ei;
            for (ei = 0; ei < errs.length; ei++) { if ((errs[ei].textContent || '').replace(/\s+/g, '') !== '') { chkAbc.checked = true; } }
            var syncAbc = function() { rowAbc.style.display = chkAbc.checked ? '' : 'none'; };
            chkAbc.addEventListener('change', syncAbc);
            syncAbc();
        }
        function fld(name) { return doc.getElementById('id_musictheory_' + name) || doc.getElementsByName('musictheory_' + name)[0] || null; }   // verborgen velden hebben in Moodle geen id
        function val(name) { var el = fld(name); return el ? el.value : ''; }
        function pk() { var f = doc.getElementsByName('musictheory_pickup')[0]; return f ? (parseInt(f.value, 10) || 0) : 0; }
        function pkEnd() { var e = doc.getElementById('id_musictheory_pickupend'); return !!(e && e.checked); }
        /** Rooster uit het formulier (maatwisselingen): lijst array(maatsoort, telverdeling) per maat; leeg als er niets wisselt. */
        function rooster() {
            var f = doc.getElementsByName('musictheory_meterchanges')[0], on = doc.getElementById('id_musictheory_showmeter');
            var kf = doc.getElementsByName('musictheory_keychanges')[0], kon = doc.getElementById('id_musictheory_showkeychanges');
            var S = w.qtypeSolfege, spec = (f && on && on.checked) ? String(f.value || '').trim() : '', R, ts = val('timesignature') || '4/4';
            var kspec = (kf && kon && kon.checked) ? String(kf.value || '').trim() : '';
            var tf = doc.getElementsByName('musictheory_tempochanges')[0], ton = doc.getElementById('id_musictheory_showtempochanges');
            var tspec = (tf && ton && ton.checked) ? String(tf.value || '').trim() : '';
            if ((!spec && !kspec && !tspec) || !S || !S.formRoster) { return []; }
            try {
                R = S.formRoster(spec, ts, '', 1, pk() > 0, parseInt(val('measurecount'), 10) || 1, kspec, val('key') || 'C', tspec, parseFloat(val('abctempo')) || 80, 'q');
            } catch (e) { return []; }
            return R.uniform ? [] : R.tss.map(function(t, i) { return {ts: t, g: R.grs[i], key: R.keys[i], tempo: R.tempos[i]}; });
        }
        function checked(id) { var e = doc.getElementById(id); return !!(e && e.checked); }
        /** Tekst in het ABC-veld => lijst bodies, ook lege stemmen (een nieuwe stem heeft nog geen noten). */
        function splitKeep(text) {
            var out = [], cur = null;
            String(text || '').split(/\r?\n/).forEach(function(line) {
                if (/^\s*V:\s*\S+/.test(line)) { out.push(''); cur = out.length - 1; }
                else if (line.trim() !== '') {
                    if (cur === null) { out.push(''); cur = 0; }
                    out[cur] = (out[cur] + ' ' + line.trim()).trim();
                }
            });
            return out;
        }
        function writeVoices(list) {
            ta.value = list.map(function(b, i) { return 'V:' + (i + 1) + '\n' + b; }).join('\n');
        }
        function clefList(n) {
            var c = val('polyclefs').split(',').map(normClef), i;
            for (i = c.length; i < n; i++) { c.push(i === 0 ? 'treble' : 'bass'); }
            return c.slice(0, n);
        }
        function setClefs(list) {
            var f = fld('polyclefs');
            if (f) { f.value = list.join(','); }
        }
        var n = Math.max(2, splitKeep(ta.value).length), tool = doc.getElementById('musictheory_poly_toolbar'), S = cfg.polystrings || {};
        var skip = false;

        // Wat vult de leerling in: een vinkje per stem en het vinkje "invuloefening". Het (verborgen) keuzeveld "polyentry" en het
        // veld "polyvoices" worden hieruit gevuld (top/bottom/both blijven geldig voor oudere vragen).
        var modeEl = fld('polyentry'), voicesEl = fld('polyvoices'), entered = [], gapsOn = false, gapsBox = null, gapsErr = null;
        (function() {
            var m = modeEl ? modeEl.value : 'top', i, list = voicesEl ? String(voicesEl.value || '').split(',') : [];
            gapsOn = m === 'gaps';
            for (i = 0; i < n; i++) {
                entered[i] = m === 'both' || (m === 'top' && i === 0) || (m === 'bottom' && i === n - 1) ||
                    ((m === 'voices' || m === 'gaps') && list.indexOf(String(i + 1)) >= 0);
            }
            if (modeEl) {
                var mrow = modeEl.closest('.fitem') || modeEl.closest('.form-group');
                if (mrow) { mrow.style.display = 'none'; }
            }
        })();
        function commitEntry() {
            var list = [], nv;
            entered.forEach(function(e, i) { if (e) { list.push(i + 1); } });
            if (voicesEl) { voicesEl.value = list.join(','); }
            nv = gapsOn ? 'gaps' : (list.length ? 'voices' : 'none');
            if (modeEl && modeEl.value !== nv) { modeEl.value = nv; modeEl.dispatchEvent(new w.Event('change', {bubbles: true})); }
        }
        function buildGapsBox() {
            var anchor = doc.getElementById('musictheory_solfege_editor'), l, msg, rowErr;
            if (!anchor || gapsBox) { return; }
            gapsBox = doc.createElement('div');
            gapsBox.style.cssText = 'margin:8px 0';
            l = doc.createElement('label');
            l.style.cssText = 'display:flex;gap:6px;align-items:center;margin:0';
            var cb = doc.createElement('input');
            cb.type = 'checkbox';
            cb.id = 'musictheory_poly_makegaps';
            cb.checked = gapsOn;
            cb.addEventListener('change', function() { gapsOn = cb.checked; commitEntry(); buildTool(); });
            l.appendChild(cb);
            l.appendChild(doc.createTextNode(S.makegaps || 'Make a fill-in exercise'));
            gapsBox.appendChild(l);
            gapsErr = doc.createElement('div');
            gapsErr.style.cssText = 'color:#ca3120;margin-top:2px';
            gapsBox.appendChild(gapsErr);
            anchor.parentNode.insertBefore(gapsBox, anchor.nextSibling);
            // Een foutmelding bij het (verborgen) keuzeveld, bv. "kies minstens één lege plek", staat hier bij het vinkje.
            rowErr = modeEl && (modeEl.closest('.fitem') || modeEl.closest('.form-group'));
            msg = rowErr ? rowErr.querySelector('.invalid-feedback, [id^="id_error_"]') : null;
            if (msg && (msg.textContent || '').trim()) { gapsErr.textContent = msg.textContent.trim(); }
        }

        function voices() {
            var v = splitKeep(ta.value);
            while (v.length < n) { v.push(''); }
            return v.slice(0, n);
        }
        var iconCache = {};
        /** Plaatje van een sleutel op een notenbalk (abcjs), bijgesneden en op vaste grootte. */
        function clefIcon(code) {
            if (iconCache[code]) { return iconCache[code]; }
            var out = '', tmp, svg, bb;
            if (w.ABCJS) {
                tmp = doc.createElement('div');
                tmp.style.cssText = 'position:absolute;left:-9999px;top:0;visibility:hidden';
                doc.body.appendChild(tmp);
                try {
                    w.ABCJS.renderAbc(tmp, 'X:1\nM:none\nL:1/4\nK:C clef=' + abcClef(code) + '\nx16|', {scale: 1, staffwidth: 400, paddingtop: 0, paddingbottom: 0,
                        paddingleft: 0, paddingright: 0, add_classes: true});
                    svg = tmp.querySelector('svg');
                    if (svg) {
                        // Vaste schaal voor alle sleutels: het venster hangt aan de notenbalklijnen (9 lijnafstanden hoog), niet aan de grootte van het teken.
                        var ls = svg.querySelectorAll('.abcjs-staff path'), b0 = ls[0].getBBox(), b4 = ls[4].getBBox(), sp = ((b4.y + b4.height / 2) - (b0.y + b0.height / 2)) / 4;
                        bb = {x: b0.x, y: b0.y + b0.height / 2 - 2.5 * sp, h: 9 * sp, w: 9 * sp * ICON_W / ICON_H};
                        svg.setAttribute('viewBox', [bb.x, bb.y, bb.w, bb.h].join(' '));
                        svg.setAttribute('width', String(ICON_W));
                        svg.setAttribute('height', String(ICON_H));
                        svg.setAttribute('preserveAspectRatio', 'xMinYMid meet');
                        Array.prototype.forEach.call(svg.querySelectorAll('title, desc, style'), function(x) { x.parentNode.removeChild(x); });
                        svg.setAttribute('aria-hidden', 'true');
                        svg.removeAttribute('style');
                        svg.style.cssText = 'display:block;pointer-events:none';
                        out = svg.outerHTML;
                    }
                } catch (e) { out = ''; }
                doc.body.removeChild(tmp);
            }
            iconCache[code] = out;
            return out;
        }
        function clefName(code) {
            return {treble: S.treble, bass: S.bass, C1: S.c1, C2: S.c2, C3: S.c3, C4: S.c4}[code] || code;
        }
        /** Keuzelijst met plaatjes (knop + uitklaplijst, bediening met muis en toetsenbord). */
        function clefPicker(current, onpick) {
            var box = doc.createElement('span'), btn = doc.createElement('button'), menu = doc.createElement('div'), open = false, idx = 0;
            function fill(el, code) {
                el.innerHTML = '<span style="display:inline-block;width:' + ICON_W + 'px;height:' + ICON_H + 'px;overflow:hidden;flex:none">' + clefIcon(code) + '</span>' +
                    '<span style="white-space:nowrap">' + clefName(code) + '</span>';
            }
            function close() { open = false; menu.style.display = 'none'; btn.setAttribute('aria-expanded', 'false'); doc.removeEventListener('mousedown', outside, true); }
            function outside(ev) { if (!box.contains(ev.target)) { close(); } }
            function mark() {
                Array.prototype.forEach.call(menu.children, function(o, i) {
                    var on = i === idx;
                    o.style.background = on ? '#dcecfa' : '#fff';
                    o.style.outline = on ? '2px solid #0f6cbf' : 'none';
                    o.setAttribute('aria-selected', on ? 'true' : 'false');
                });
            }
            function show() {
                open = true; idx = Math.max(0, CLEFS.indexOf(current));
                menu.style.display = 'block'; btn.setAttribute('aria-expanded', 'true'); mark();
                doc.addEventListener('mousedown', outside, true);
            }
            function pick(code) { close(); if (code !== current) { onpick(code); } else { btn.focus(); } }
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary';
            btn.style.cssText = 'display:inline-flex;align-items:center;gap:8px;padding:2px 8px;background:#fff';
            btn.setAttribute('aria-haspopup', 'listbox');
            btn.setAttribute('aria-expanded', 'false');
            fill(btn, current);
            btn.appendChild(doc.createTextNode('\u25BE'));
            menu.setAttribute('role', 'listbox');
            menu.style.cssText = 'display:none;position:absolute;left:0;top:100%;z-index:1000;background:#fff;border:1px solid #8a8f98;border-radius:6px;' +
                'box-shadow:0 3px 10px rgba(0,0,0,.25);margin-top:2px;min-width:240px';
            CLEFS.forEach(function(code, i) {
                var o = doc.createElement('div');
                o.setAttribute('role', 'option');
                o.style.cssText = 'display:flex;align-items:center;gap:10px;padding:2px 14px 2px 8px;cursor:pointer;border-bottom:1px solid #eee';
                fill(o, code);
                o.addEventListener('mouseenter', function() { idx = i; mark(); });
                o.addEventListener('click', function() { pick(code); });
                menu.appendChild(o);
            });
            btn.addEventListener('click', function() { if (open) { close(); } else { show(); } });
            btn.addEventListener('keydown', function(ev) {
                if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    if (!open) { show(); return; }
                    idx = (idx + (ev.key === 'ArrowDown' ? 1 : CLEFS.length - 1)) % CLEFS.length; mark();
                } else if ((ev.key === 'Enter' || ev.key === ' ') && open) {
                    ev.preventDefault(); pick(CLEFS[idx]);
                } else if (ev.key === 'Escape' && open) {
                    ev.preventDefault(); close();
                }
            });
            box.style.cssText = 'display:inline-block';
            box.appendChild(btn);
            box.appendChild(menu);
            return box;
        }
        function buildTool() {
            if (!tool) { return; }
            var clefs = clefList(n), i;
            while (entered.length < n) { entered.push(false); }
            entered.length = n;
            buildGapsBox();
            tool.innerHTML = '';
            tool.style.cssText = 'margin:0 0 6px;display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center';
            function make(k) {
                var wrap = doc.createElement('span'), lab = doc.createElement('span'), del;
                wrap.style.cssText = 'display:inline-flex;gap:8px;align-items:center;border:1px solid #ccc;border-radius:6px;padding:3px 8px;position:relative';
                lab.textContent = (S.voice || 'Voice %a').replace('%a', k + 1);
                wrap.appendChild(lab);
                wrap.appendChild(clefPicker(clefs[k], function(code) {
                    var c = clefList(n);
                    c[k] = code;
                    setClefs(c);
                    rebuild();
                }));
                if (!gapsOn) {   // bij een invuloefening bepalen de lege plekken welke stemmen de leerling invult
                    var el = doc.createElement('label'), ec = doc.createElement('input');
                    el.style.cssText = 'display:inline-flex;gap:5px;align-items:center;margin:0';
                    ec.type = 'checkbox';
                    ec.checked = !!entered[k];
                    ec.addEventListener('change', function() { entered[k] = ec.checked; commitEntry(); });
                    el.appendChild(ec);
                    el.appendChild(doc.createTextNode(S.enter || 'Student enters'));
                    wrap.appendChild(el);
                }
                if (n > 2) {
                    del = doc.createElement('button');
                    del.type = 'button';
                    del.className = 'btn btn-sm btn-outline-secondary';
                    del.textContent = '\u2715';
                    del.title = S.removevoice || '';
                    del.setAttribute('aria-label', S.removevoice || 'remove');
                    del.addEventListener('click', function() {
                        var v = voices(), c = clefList(n);
                        v.splice(k, 1);
                        c.splice(k, 1);
                        entered.splice(k, 1);
                        n--;
                        commitEntry();
                        writeVoices(v);
                        setClefs(c);
                        rebuild();
                        ta.dispatchEvent(new w.Event('input', {bubbles: true}));
                    });
                    wrap.appendChild(del);
                }
                tool.appendChild(wrap);
            }
            for (i = 0; i < n; i++) { make(i); }
            if (n < 4) {
                var add = doc.createElement('button');
                add.type = 'button';
                add.className = 'btn btn-secondary';
                add.textContent = '+ ' + (S.addvoice || 'Add voice');
                add.addEventListener('click', function() {
                    var v = voices(), c = clefList(n);
                    v.push('');
                    c.push('bass');
                    entered.push(false);
                    n++;
                    writeVoices(v);
                    setClefs(c);
                    rebuild();
                    ta.dispatchEvent(new w.Event('input', {bubbles: true}));
                });
                tool.appendChild(add);
            }
        }
        function rebuild() {
            var S2 = w.qtypeSolfege, ts = val('timesignature') || '4/4', v = voices(), clefs = clefList(n), tempoEl = val('abctempo');
            var tempo = parseFloat(tempoEl) || 80, barUnits = S2._internals().barUnits(ts), full;
            buildTool();
            if (!host || !S2 || !S2.create) { return; }
            full = {
                id: 'musictheory_solfege_editor', inputname: 'id_musictheory_abcbody', timesignature: ts, rooster: rooster(), key: val('key') || 'C',
                melodic: true, measurecount: parseInt(val('measurecount'), 10) || 1, pickup: pk(), pickupEnd: pkEnd(), beatgrouping: '',
                measuresperline: parseInt(val('measuresperline'), 10) || 2, tuplets: cfg.tuplets || [], firstbar: 1,
                msPerMeasure: Math.round(barUnits / 8 * 60000 / tempo), pitchlow: 'C,,', pitchhigh: "c''", readonly: false, exercise: false,
                allowAccidentals: true, keySound: true, swing: 0, pianoNames: checked('id_musictheory_pianonames') || !doc.getElementById('id_musictheory_pianonames'),
                initial: '', imgbase: cfg.imgbase, strings: cfg.strings, soundFontUrl: cfg.soundFontUrl,
                showLabels: checked('id_musictheory_showlabels'), namePos: val('notenamepos') || 'none', nameStyle: val('notenamestyle') || 'letters',
                countIn: 0, click: false,
                poly: {voices: v, entered: v.map(function(x, i) { return i; }), gaps: {}, clefs: clefs, brace: checked('id_musictheory_polybrace'),
                       answer: v.map(function(b, i) { return 'V:' + (i + 1) + ' ' + b; }).join(' \n').replace(/ \n/g, '\n'), correct: [], wrong: {}, strings: S}
            };
            full.polyHook = makeHook(full);
            w.qtypeSolfege.create(full);
        }
        var timer = null;
        function later() { clearTimeout(timer); timer = setTimeout(rebuild, 250); }
        ['timesignature', 'key', 'measurecount', 'measuresperline', 'pickup', 'pickupend', 'showmeter', 'meterchanges', 'showkeychanges', 'keychanges', 'showtempochanges', 'tempochanges', 'polyclefs', 'polybrace',
         'abctempo', 'pianonames', 'showlabels', 'notenamepos', 'notenamestyle'].forEach(function(nm) {
            var el = doc.getElementById('id_musictheory_' + nm) || doc.getElementsByName('musictheory_' + nm)[0];
            if (el) { el.addEventListener('change', later); }
        });
        // Het ABC-veld is door iets anders (plakken, import) gewijzigd: opnieuw laden (de eigen invoer stuurt geen change).
        ta.addEventListener('change', function() { n = Math.max(2, splitKeep(ta.value).length); later(); });
        // Foutmelding bij het invoerveld voor de maten: rode rand eromheen.
        if (host) {
            var hrow = host.closest('.fitem') || host.closest('.form-group') || host.parentNode, e2 = hrow ? hrow.querySelectorAll('[id^="id_error_"], .invalid-feedback') : [], j;
            for (j = 0; j < e2.length; j++) {
                if ((e2[j].textContent || '').replace(/\s+/g, '') !== '') { host.style.cssText += ';border:1px solid #ca3120;border-radius:4px;padding:4px'; break; }
            }
        }
        whenAbc(function() { rebuild(); });
        initGapsEditor(cfg, ta, val);
    }

    /** Lege plekken per stem kiezen (E3): per stem een notenbalk waarin de docent noten of maten aanklikt. Opslag: "1:32-64,96-104;2:0-32". */
    function initGapsEditor(cfg, ta, val) {
        var host = doc.getElementById('musictheory_poly_gaps_editor'), field = doc.querySelector('input[name="musictheory_gaps"]'),
            mode = doc.getElementById('id_musictheory_polyentry');
        if (!host || !field || !mode || !w.qtypeSolfegeGaps) { return; }
        var S = cfg.gapstrings || {}, perVoice = {}, built = '', inputs = [];
        String(field.value || '').split(';').forEach(function(part) {
            var m = /^\s*(\d+)\s*:(.*)$/.exec(part);
            if (m) { perVoice[parseInt(m[1], 10) - 1] = m[2].trim(); }
        });
        function clefs() { return val('polyclefs').split(',').map(function(x) { return x.trim(); }); }
        function compose() {
            var out = [];
            inputs.forEach(function(inp, k) { if (inp.value) { perVoice[k] = inp.value; } else { delete perVoice[k]; } });
            Object.keys(perVoice).map(Number).sort(function(a, b) { return a - b; }).forEach(function(k) {
                if (k < inputs.length && perVoice[k]) { out.push((k + 1) + ':' + perVoice[k]); }
            });
            if (field.value !== out.join(';')) { field.value = out.join(';'); field.dispatchEvent(new w.Event('change', {bubbles: true})); }
        }
        function build() {
            var n = splitVoices(ta.value).length, sig = n + '|' + clefs().join(',');
            if (sig === built) { return; }
            built = sig;
            host.innerHTML = '';
            inputs = [];
            var k;
            function mk(k) {
                var box = doc.createElement('div'), head = doc.createElement('div'), ed = doc.createElement('div'), inp = doc.createElement('input');
                box.style.cssText = 'margin:0 0 14px;padding:0 0 6px;border-bottom:1px solid #ddd';
                head.style.cssText = 'font-weight:700;margin:0 0 4px';
                head.textContent = String(S.voice || '%a').replace('%a', k + 1);
                ed.id = 'musictheory_poly_gaps_ed' + k;
                inp.type = 'hidden';
                inp.name = 'mt_polygaps_proxy_' + k;
                inp.value = perVoice[k] || '';
                box.appendChild(head); box.appendChild(ed); box.appendChild(inp);
                host.appendChild(box);
                inputs.push(inp);
                var proxy = {get value() { return splitVoices(ta.value)[k] || ''; }};
                w.qtypeSolfegeGaps.init({gapsid: ed.id, gapsfield: inp.name, gapstrings: S, melodic: true, clef: normClef(clefs()[k])}, proxy);
            }
            for (k = 0; k < n; k++) { mk(k); }
        }
        function sync() {
            var on = mode.value === 'gaps';
            var row = host.closest ? host.closest('.fitem, .form-group, .row') : null;
            (row || host).style.display = on ? '' : 'none';
            if (on) { build(); compose(); }
        }
        mode.addEventListener('change', sync);
        sync();
        w.setInterval(sync, 700);
    }


    // ---- Leerling vult een of meer balken in (E2) ----------------------------------------------------------
    //
    // Gebruikt de bestaande invoer van solfege.js (pianotoetsen, notenwaarden, MIDI-keyboard, selectie, backspace) voor één
    // balk tegelijk; de balk die actief is wisselt, en de hele partituur wordt getekend door deze hook.

    function makeHook(cfg) {
        var P = cfg.poly, I = w.qtypeSolfege._internals(), n = P.voices.length, S = P.strings || {};
        var bar = I.barUnits(cfg.timesignature), lead = leadOf(cfg.timesignature, cfg.pickup), max = totalOf(cfg.timesignature, cfg.pickup, cfg.measurecount, cfg.pickupEnd, cfg.rooster), store = {}, RR = rosterFor(cfg.timesignature, cfg.rooster), active = P.entered[0], overlay = null, label = null;
        var map = {}, cur = null, perLine = Math.max(1, cfg.measuresperline || 4), fitDone = false, usedCw = 0;
        // Tolerant voor regeleinden: de aanduiding "V:n" mag ook op dezelfde regel staan (een verborgen veld kan regels samenvoegen).
        String(P.answer || '').replace(/\r?\n/g, ' ').split(/(?:^|\s)V:\s*(\d+)\s*/).forEach(function(part, i) {
            if (i % 2 === 1) { cur = parseInt(part, 10) - 1; map[cur] = ''; } else if (cur !== null && i > 0) { map[cur] = part.trim(); }
        });
        // Lege plekken (E3): per stem de plekken; in P.voices staat dan de stem met 'x' op die plekken.
        var gapsOf = {}, gapMode = false;
        P.entered.forEach(function(i) {
            var g = P.gaps && P.gaps[i];
            if (g && g.length) { gapsOf[i] = g; gapMode = true; }
        });
        P.entered.forEach(function(i) { store[i] = map[i] || (gapsOf[i] ? P.voices[i] : ''); });

        function total(body) { return I.parse(body).reduce(function(a, e) { return a + e.dur; }, 0); }
        function pad(tot) {
            var out = [], inbar = RR.inbar(tot + lead), seg;
            if (tot >= max) { return ''; }
            if (inbar) { seg = Math.min(RR.left(tot + lead), max - tot); out.push('x' + seg, '|'); tot += seg; }
            while (tot < max) { seg = Math.min(RR.left(tot + lead), max - tot); out.push('x' + seg, '|'); tot += seg; }
            return ' ' + out.join(' ');
        }
        function isEntered(k) { return P.entered.indexOf(k) >= 0; }
        /** De lege plekken (x) als zichtbare rusten tonen. */
        function showBlanks(b) { return String(b || '').replace(/(^|[\s|])x(\d+)/g, '$1z$2'); }
        /** Wat de leerling in deze stem staat: bij lege plekken met x op wat nog niet is ingevuld. */
        function serialiseVoice(self) { return gapMode ? self.serialise(false) : self.serialise(true); }
        /** Zet de invoer van solfege.js op stem k (gegeven noten, lege plekken en wat al is ingevuld). */
        function loadVoice(self, k) {
            var tot = 0;
            self.events = [];
            if (gapsOf[k]) {
                self.gapMode = true;
                self.gaps = gapsOf[k];
                self.cfg.template = P.voices[k];
                self.cfg.initial = store[k];
                self.initGaps();
                return;
            }
            self.gapMode = false;
            self.gaps = [];
            I.parse(store[k]).some(function(e) {
                if (tot + e.dur > self.max) { return true; }
                self.events.push(e);
                tot += e.dur;
                return false;
            });
        }
        function name(k) { return n === 2 ? (k === 0 ? S.top : S.bottom) : (S.staffn || '').replace('%a', k + 1); }
        var hook = {
            attach: function(self) { loadVoice(self, active); },
            staffIndex: function() { return active; },
            canSwitch: function(k) { return isEntered(k) && k !== active; },
            count: function() { return n; },
            clefOf: function() { return normClef(P.clefs && P.clefs[active]); },
            bodyOf: function(self, k) { return k === active ? serialiseVoice(self) : (isEntered(k) ? store[k] : P.voices[k]); },
            answer: function(self) {
                var out = [], any = false;
                P.entered.forEach(function(k) {
                    var b = hook.bodyOf(self, k).replace(/\s*\[[MK]:[^\]]*\]/g, '');   // het antwoord bevat geen maat- of toonsoortaanduidingen
                    if (gapsOf[k] ? b !== P.voices[k] : b) { any = true; }
                    out.push('V:' + (k + 1) + '\n' + b);
                });
                return any ? out.join(' \n') : '';
            },
            abcFor: function(self, pl) {
                var voices = [], k;
                for (k = 0; k < n; k++) {
                    var b = showBlanks(k === active && gapMode ? self.serialise(true) : hook.bodyOf(self, k)), shown = I.beamify(ensureBars(b, cfg.timesignature, lead, cfg.rooster, k), RR.uniform ? cfg.timesignature : RR, '', lead);
                    if (isEntered(k) && !gapsOf[k]) { shown += pad(total(b)); }
                    voices.push(I.breakLines(shown, pl, lead > 0));
                }
                return buildAbc({ts: cfg.timesignature, key: cfg.key, clefs: P.clefs, brace: P.brace, voices: voices, rooster: cfg.rooster});
            },
            // Eén keer vooraf uitproberen hoeveel maten per regel in het vak passen, zodat de indeling daarna niet meer verspringt.
            fit: function(self) {
                var limit = self.out && self.out.clientWidth, tmp, res, svg, guard = 0;
                if (!(limit > 0) || !doc.body) { return; }   // nog geen breedte bekend: later opnieuw proberen
                fitDone = true;
                tmp = doc.createElement('div');
                tmp.style.cssText = 'position:absolute;left:-10000px;top:0;visibility:hidden;width:' + limit + 'px;';
                doc.body.appendChild(tmp);
                try {
                    while (perLine > 1 && guard++ < 8) {
                        tmp.innerHTML = '';
                        res = w.ABCJS.renderAbc(tmp, hook.abcFor(self, perLine), {scale: 1, staffwidth: fitWidth(self.out), add_classes: true});
                        svg = tmp.querySelector('svg');
                        if (!svg || svg.getBoundingClientRect().width <= limit + 4) { break; }
                        perLine--;
                    }
                } catch (e) { /* dan blijft het bij de gekozen indeling */ }
                doc.body.removeChild(tmp);
            },
            abc: function(self) {
                if (!fitDone) { hook.fit(self); }
                usedCw = self.out ? self.out.clientWidth : 0;   // de breedte waarmee nu getekend wordt
                return hook.abcFor(self, perLine);
            },
            playAbc: function(self) {
                var voices = [], k;
                for (k = 0; k < n; k++) { voices.push(ensureBars(showBlanks(hook.bodyOf(self, k)) || 'z' + RR.lenAt(0), cfg.timesignature, lead, cfg.rooster, k)); }   // met [K:..] en [Q:..] voor het geluid
                return buildAbc({ts: cfg.timesignature, key: cfg.key, clefs: P.clefs, brace: P.brace, voices: voices, rooster: cfg.rooster});
            },
            switchTo: function(self, k) {
                if (k === active || !isEntered(k)) { return; }
                store[active] = serialiseVoice(self);
                active = k;
                loadVoice(self, k);
                self.sel = null;
                self.redraw();
            },
            step: function(self, dir) {
                var i = P.entered.indexOf(active) + dir;
                if (i < 0 || i >= P.entered.length) { return false; }
                hook.switchTo(self, P.entered[i]);
                return true;
            },
            // Rechthoeken (in pixels van het scherm) van de notenbalken van stem k, per regel.
            bands: function(self, k) {
                var svg = self.out.querySelector('svg'), res = {};
                if (!svg) { return []; }
                Array.prototype.forEach.call(svg.querySelectorAll('.abcjs-staff.abcjs-v' + k), function(e) {
                    var l = /abcjs-l(\d+)/.exec(e.getAttribute('class') || ''), r = e.getBoundingClientRect();
                    if (!l || (r.width === 0 && r.height === 0)) { return; }
                    var o = res[l[1]] || (res[l[1]] = {l: 1e9, t: 1e9, r: -1e9, b: -1e9});
                    o.l = Math.min(o.l, r.left); o.t = Math.min(o.t, r.top); o.r = Math.max(o.r, r.right); o.b = Math.max(o.b, r.bottom);
                });
                return Object.keys(res).map(function(x) { return res[x]; });
            },
            // De nog lege plekken in de andere in te vullen stemmen grijs kleuren (in de actieve stem doet solfege.js dat zelf).
            greyBlanks: function(self, tune) {
                if (!gapMode || !tune) { return; }
                P.entered.forEach(function(k) {
                    if (k === active || !gapsOf[k]) { return; }
                    var flat = [], n0 = 0, idx = 0;
                    I.parse(store[k]).forEach(function(e) {
                        var c = e.group ? e.inner.length : 1, j;
                        for (j = 0; j < c; j++) {
                            if (e.group ? e.inner[j].blank : e.blank) { flat.push(n0 + j); }
                        }
                        n0 += c;
                    });
                    try {
                        (tune.lines || []).forEach(function(line) {
                            var staff = (line.staff || [])[k], voice = staff && (staff.voices || [])[0];
                            (voice || []).forEach(function(elem) {
                                if (elem.el_type !== 'note') { return; }
                                if (flat.indexOf(idx) >= 0 && elem.abselem && elem.abselem.elemset) {
                                    elem.abselem.elemset.forEach(function(nd) {
                                        if (!nd) { return; }
                                        var all = [nd].concat(nd.querySelectorAll ? Array.prototype.slice.call(nd.querySelectorAll('*')) : []);
                                        all.forEach(function(x) {
                                            if (!x.getAttribute) { return; }
                                            var f = x.getAttribute('fill'), st = x.getAttribute('stroke');
                                            if (f !== 'none') { x.setAttribute('fill', '#aab4be'); }
                                            if (st && st !== 'none') { x.setAttribute('stroke', '#aab4be'); }
                                        });
                                    });
                                }
                                idx++;
                            });
                        });
                    } catch (e) { /* grijs kleuren is alleen extra */ }
                });
            },
            // Review: foute noten en rusten per balk rood kleuren (P.wrong = {balk: [indexen]}).
            paintWrong: function(self, tune) {
                var wrong = P.wrong || {}, any = false;
                if (!tune) { return; }
                Object.keys(wrong).forEach(function(key) {
                    var list = wrong[key] || [], k = parseInt(key, 10), idx = 0;
                    if (!list.length) { return; }
                    any = true;
                    if (k === active) { return; }   // de actieve balk kleurt solfege.js zelf (cfg.wrong)
                    try {
                        (tune.lines || []).forEach(function(line) {
                            var staff = (line.staff || [])[k], voice = staff && (staff.voices || [])[0];
                            (voice || []).forEach(function(elem) {
                                if (elem.el_type !== 'note') { return; }
                                if (list.indexOf(idx) >= 0 && elem.abselem && elem.abselem.elemset) {
                                    elem.abselem.elemset.forEach(function(nd) {
                                        if (!nd) { return; }
                                        var all = [nd].concat(nd.querySelectorAll ? Array.prototype.slice.call(nd.querySelectorAll('*')) : []);
                                        all.forEach(function(x) {
                                            if (!x.getAttribute) { return; }
                                            var f = x.getAttribute('fill'), st = x.getAttribute('stroke');
                                            if (f !== 'none') { x.setAttribute('fill', '#d32f2f'); }
                                            if (st && st !== 'none') { x.setAttribute('stroke', '#d32f2f'); }
                                        });
                                    });
                                }
                                idx++;
                            });
                        });
                    } catch (e) { /* rood kleuren is alleen extra */ }
                });
                if (any && !self.out._polyLegend) {
                    var leg = doc.createElement('div');
                    self.out._polyLegend = leg;
                    leg.style.cssText = 'color:#d32f2f;font-size:90%;margin:4px 0 8px';
                    leg.textContent = (self.cfg.strings && self.cfg.strings.wrong_legend) || '';
                    self.out.parentNode.insertBefore(leg, self.out.nextSibling);
                }
            },
            rendered: function(self, tune) {
                self.cfg.wrong = (P.wrong && P.wrong[active]) || [];
                hook.greyBlanks(self, tune);
                hook.paintWrong(self, tune);
                var out = self.out, host = out.parentNode;
                // Past een regel niet in het vak (veel snelle noten), dan minder maten per regel tonen tot het past.
                var svg0 = out.querySelector('svg');
                if (svg0 && perLine > 1 && out.clientWidth > 0 && svg0.getBoundingClientRect().width > out.clientWidth + 4) {
                    perLine--;
                    w.setTimeout(function() { self.redraw(); }, 0);
                }
                if (!out._polyBound) {
                    // Verandert de breedte van het vak na het eerste tekenen (de pagina is nog aan het indelen), dan opnieuw indelen.
                    if (w.ResizeObserver) {
                        new w.ResizeObserver(function() {
                            var cw = out.clientWidth;
                            if (cw > 0 && Math.abs(cw - usedCw) > 24) {
                                usedCw = cw;
                                fitDone = false;
                                perLine = Math.max(1, cfg.measuresperline || 4);
                                self.redraw();
                            }
                        }).observe(out);
                    }
                    out._polyBound = true;
                    out.style.position = 'relative';
                    out.tabIndex = 0;
                    out.setAttribute('aria-label', S.hint || '');
                    label = doc.createElement('div');
                    label.style.cssText = 'margin:6px 0 2px;font-weight:600';
                    host.insertBefore(label, out);
                    var hint = doc.createElement('div');
                    hint.className = 'small text-muted';
                    hint.style.cssText = 'margin:0 0 4px';
                    hint.textContent = S.hint || '';
                    host.insertBefore(hint, out);
                    out.addEventListener('click', function(ev) {
                        var k, hitk = -1;
                        for (k = 0; k < n; k++) {
                            hook.bands(self, k).forEach(function(b) {
                                if (ev.clientX >= b.l - 4 && ev.clientX <= b.r + 4 && ev.clientY >= b.t - 12 && ev.clientY <= b.b + 12) { hitk = k; }
                            });
                        }
                        if (hitk >= 0 && hitk !== active) {
                            ev.stopImmediatePropagation();
                            ev.preventDefault();
                            if (isEntered(hitk)) { hook.switchTo(self, hitk); }
                        }
                    }, true);
                    out.addEventListener('keydown', function(ev) {
                        var dir = 0;
                        if (ev.key === 'Tab') { dir = ev.shiftKey ? -1 : 1; } else { return; }
                        if (hook.step(self, dir)) { ev.preventDefault(); }
                    });
                }
                if (label) { label.textContent = (S.active || '') + ' ' + name(active); }
                if (overlay && overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
                overlay = doc.createElement('div');
                out.appendChild(overlay);
                var o = out.getBoundingClientRect();
                hook.bands(self, active).forEach(function(b) {
                    var d = doc.createElement('div');
                    d.style.cssText = 'position:absolute;pointer-events:none;background:rgba(0,102,204,0.10);border-left:4px solid #0066cc;' +
                        'left:' + (b.l - o.left + out.scrollLeft - 6) + 'px;top:' + (b.t - o.top + out.scrollTop - 10) + 'px;' +
                        'width:' + (b.r - b.l + 12) + 'px;height:' + (b.b - b.t + 20) + 'px;';
                    overlay.appendChild(d);
                });
            }
        };
        return hook;
    }

    /** Review: de juiste oplossing (alle balken) onder de vraag, als de docent dat toestaat. */
    function showCorrect(cfg) {
        var P = cfg.poly, root = doc.getElementById(cfg.id), I, box, pl, tries = 0, res, svg;
        if (!P || !P.correct || !P.correct.length || !root || !w.ABCJS) { return; }
        I = w.qtypeSolfege._internals();
        root.appendChild(doc.createElement('hr'));
        var title = doc.createElement('strong');
        title.textContent = (cfg.strings && cfg.strings.correctanswer) || '';
        root.appendChild(title);
        box = doc.createElement('div');
        box.style.cssText = 'background:#fff;border:1px solid #ccc;padding:6px 10px;margin:6px 0 10px;max-width:760px;overflow-x:auto';
        root.appendChild(box);
        pl = Math.max(1, cfg.measuresperline || 4);
        var lead = leadOf(cfg.timesignature, cfg.pickup), RR = rosterFor(cfg.timesignature, cfg.rooster);
        do {
            box.innerHTML = '';
            res = w.ABCJS.renderAbc(box, buildAbc({ts: cfg.timesignature, key: cfg.key, clefs: P.clefs, brace: P.brace,
                rooster: cfg.rooster, voices: P.correct.map(function(b, vi) { return I.breakLines(I.beamify(ensureBars(b, cfg.timesignature, lead, cfg.rooster, vi), RR.uniform ? cfg.timesignature : RR, '', lead), pl, lead > 0); })}),
                {scale: 1, staffwidth: fitWidth(box), add_classes: true});
            svg = box.querySelector('svg');
        } while (svg && pl > 1 && box.clientWidth > 0 && svg.getBoundingClientRect().width > box.clientWidth + 4 && tries++ < 8 && pl--);
    }

    function initEntry(cfg) {
        cfg.melodic = true;
        whenAbc(function() {
            function go(tries) {
                if (w.qtypeSolfege && w.qtypeSolfege.create) {
                    cfg.polyHook = makeHook(cfg);
                    cfg.initial = '';
                    w.qtypeSolfege.create(cfg);
                    showCorrect(cfg);
                } else if (tries < 100) {
                    setTimeout(function() { go(tries + 1); }, 100);
                }
            }
            go(0);
        });
    }

    w.qtypePoly = {init: init, initEntry: initEntry, initEditor: initEditor, splitVoices: splitVoices, buildAbc: buildAbc};
}(window));
