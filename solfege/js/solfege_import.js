/**
 * Importeren van MusicXML (.musicxml, .xml, .mxl) en MIDI (.mid, .midi) in het invoerveld van de solfegevragen.
 *
 * De docent kiest een bestand in het bewerkformulier. Het eerste notenstelsel (eerste stem, bij akkoorden de hoogste noot)
 * wordt omgezet naar de ABC-notatie van de plugin (eenheidslengte 1/32, zie solfege_helper.php). Maatsoort, toonsoort,
 * tempo, aantal maten en het bereik van het klavier worden in het formulier meegezet.
 *
 * window.qtypeSolfegeImport = {init, parseMusicXml, parseMuseScore, parseMidi, build, mxlToXml}
 */
(function(w) {
    'use strict';

    var ORDER = [32, 24, 16, 12, 8, 6, 4, 3, 2, 1];
    var SEMIS = {C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11};
    var SHARP_ORDER = ['F', 'C', 'G', 'D', 'A', 'E', 'B'];
    var FLAT_ORDER = ['B', 'E', 'A', 'D', 'G', 'C', 'F'];
    var KEY_SIGNATURES = {C: 0, G: 1, D: 2, A: 3, E: 4, B: 5, F: -1, Bb: -2, Eb: -3, Ab: -4, Db: -5,
                          Am: 0, Em: 1, Bm: 2, Dm: -1, Gm: -2, Cm: -3, Fm: -4,
                          'F#': 6, 'C#': 7, Gb: -6, Cb: -7, 'F#m': 3, 'C#m': 4, 'G#m': 5, 'D#m': 6, 'A#m': 7, Bbm: -5, Ebm: -6, Abm: -7};
    var MAJOR_BY_FIFTHS = {0: 'C', 1: 'G', 2: 'D', 3: 'A', 4: 'E', 5: 'B', '-1': 'F', '-2': 'Bb', '-3': 'Eb', '-4': 'Ab', '-5': 'Db', 6: 'F#', 7: 'C#', '-6': 'Gb', '-7': 'Cb'};
    var MINOR_BY_FIFTHS = {0: 'Am', 1: 'Em', 2: 'Bm', '-1': 'Dm', '-2': 'Gm', '-3': 'Cm', '-4': 'Fm', 3: 'F#m', 4: 'C#m', 5: 'G#m', 6: 'D#m', 7: 'A#m', '-5': 'Bbm', '-6': 'Ebm', '-7': 'Abm'};
    var SHARP_NAMES = [['C', 0], ['C', 1], ['D', 0], ['D', 1], ['E', 0], ['F', 0], ['F', 1], ['G', 0], ['G', 1], ['A', 0], ['A', 1], ['B', 0]];
    var FLAT_NAMES = [['C', 0], ['D', -1], ['D', 0], ['E', -1], ['E', 0], ['F', 0], ['G', -1], ['G', 0], ['A', -1], ['A', 0], ['B', -1], ['B', 0]];
    var PITCHES = ['C,', 'D,', 'E,', 'F,', 'G,', 'A,', 'B,', 'C', 'D', 'E', 'F', 'G', 'A', 'B', 'c', 'd', 'e', 'f', 'g', 'a', 'b', "c'"];
    var MAX_MEASURES = 16;

    function Warn() {
        this.list = [];
    }
    Warn.prototype.add = function(key, a, b) {
        var i;
        for (i = 0; i < this.list.length; i++) {
            if (this.list[i].key === key && this.list[i].a === a) { return; }
        }
        this.list.push({key: key, a: a, b: b});
    };

    function keyAlterations(key) {
        var n = KEY_SIGNATURES[key] || 0, alt = {A: 0, B: 0, C: 0, D: 0, E: 0, F: 0, G: 0}, i;
        for (i = 0; i < Math.abs(n); i++) {
            if (n > 0) { alt[SHARP_ORDER[i]] = 1; } else { alt[FLAT_ORDER[i]] = -1; }
        }
        return alt;
    }

    function barUnits(ts) {
        var p = String(ts).split('/');
        return Math.round(parseInt(p[0], 10) * 32 / parseInt(p[1], 10));
    }

    function decompose(n) {
        var out = [];
        ORDER.forEach(function(u) {
            while (n >= u) { out.push(u); n -= u; }
        });
        return out;
    }

    function midiOf(ev) {
        return 12 * (ev.oct + 1) + SEMIS[ev.letter] + ev.alter;
    }

    /** ABC-grondtoon (zonder voorteken): C = 60, c = 72, C, = 48. */
    function abcBase(letter, oct) {
        var out, i;
        if (oct >= 5) {
            out = letter.toLowerCase();
            for (i = 5; i < oct; i++) { out += "'"; }
        } else {
            out = letter;
            for (i = 4; i > oct; i--) { out += ','; }
        }
        return out;
    }

    function pitchMidi(base) {
        var m = /^([A-Ga-g])([,']*)$/.exec(base), oct;
        oct = (m[1] === m[1].toLowerCase() ? 5 : 4) + (m[2].split("'").length - 1) - (m[2].split(',').length - 1);
        return 12 * (oct + 1) + SEMIS[m[1].toUpperCase()];
    }

    // ---- MusicXML ---------------------------------------------------------------------------------------

    function child(el, name) {
        var n = el.firstElementChild;
        while (n) {
            if (n.localName === name) { return n; }
            n = n.nextElementSibling;
        }
        return null;
    }

    /** Aantal voortekens van een MuseScore-toonsoort: MuseScore 3 gebruikt <accidental>, MuseScore 4 <concertKey> (of <key>). */
    function keyAcc(n) {
        var v = childText(n, 'accidental');
        if (v === null) { v = childText(n, 'concertKey'); }
        if (v === null) { v = childText(n, 'key'); }
        return v;
    }
    function childText(el, name) {
        var c = child(el, name);
        return c ? c.textContent.trim() : null;
    }

    /**
     * MusicXML => {ts, key, tempo, measures, warnings}. Zonder sel: de eerste stem van de eerste partij.
     * Met sel = {part, staff, voice} (zie listStreams): precies die stem.
     */
    function parseMusicXml(text, sel) {
        var doc = new w.DOMParser().parseFromString(text, 'application/xml'), warn = new Warn();
        if (doc.getElementsByTagName('parsererror').length) { throw new Error('xml'); }
        var part = doc.getElementsByTagName('part')[sel ? sel.part : 0];
        if (!part) { throw new Error('xml'); }
        if (!sel && doc.getElementsByTagName('part').length > 1) { warn.add('w_parts'); }
        var res = {ts: null, key: null, tempo: null, measures: [], tsList: [], keyList: [], tempoList: [], warnings: warn};
        var curKey = null, curTempo = null;   // toonsoort en tempo (kwartnoten per minuut) per maat, voor toonsoort- en tempowisselingen
        var divisions = 1, voiceSel = sel ? sel.voice : null, staffSel = sel ? sel.staff : null, m = part.firstElementChild;
        var tsSeen = null, curTs = null;

        while (m) {
            if (m.localName !== 'measure') { m = m.nextElementSibling; continue; }
            var events = [], n = m.firstElementChild;
            while (n) {
                var name = n.localName;
                if (name === 'attributes') {
                    var dv = childText(n, 'divisions');
                    if (dv) { divisions = parseFloat(dv) || divisions; }
                    var key = child(n, 'key');
                    if (key) {
                        var fx = parseInt(childText(key, 'fifths') || '0', 10), md2 = (childText(key, 'mode') || 'major').toLowerCase();
                        var nm2 = (md2 === 'minor' ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[fx] || MAJOR_BY_FIFTHS[fx];
                        if (nm2) { curKey = nm2; }
                    }
                    if (key && res.key === null) {
                        var fifths = parseInt(childText(key, 'fifths') || '0', 10);
                        var mode = (childText(key, 'mode') || 'major').toLowerCase();
                        var name2 = (mode === 'minor' ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[fifths];
                        if (!name2 && mode !== 'minor' && mode !== 'major') { name2 = MAJOR_BY_FIFTHS[fifths]; }
                        if (name2) { res.key = name2; } else { warn.add('w_key'); res.key = 'C'; }
                    }
                    var time = child(n, 'time');
                    if (time) {
                        var beats = childText(time, 'beats'), bt = childText(time, 'beat-type');
                        var cur = (beats && bt) ? beats + '/' + bt : null;
                        if (cur && !/^\d+\/\d+$/.test(cur)) { warn.add('w_meter', cur); cur = null; }
                        if (cur) {
                            if (tsSeen === null) { tsSeen = cur; res.ts = cur; }
                            curTs = cur;   // een wisseling geldt vanaf deze maat (wordt in build() een maatwisseling)
                        }
                    }
                } else if (name === 'direction' || name === 'sound') {
                    var snd = name === 'sound' ? n : n.getElementsByTagName('sound')[0], tv0 = null;
                    if (snd && snd.getAttribute('tempo')) { tv0 = Math.round(parseFloat(snd.getAttribute('tempo'))); }
                    else if (name === 'direction') {
                        var met0 = n.getElementsByTagName('metronome')[0];
                        if (met0 && childText(met0, 'beat-unit') === 'quarter' && !child(met0, 'beat-unit-dot')) { tv0 = Math.round(parseFloat(childText(met0, 'per-minute'))); }
                    }
                    if (tv0 > 0) { curTempo = tv0; }
                    if (snd && snd.getAttribute('tempo') && res.tempo === null) {
                        res.tempo = Math.round(parseFloat(snd.getAttribute('tempo')));
                    }
                    if (name === 'direction' && res.tempo === null) {
                        var met = n.getElementsByTagName('metronome')[0];
                        if (met && childText(met, 'beat-unit') === 'quarter' && !child(met, 'beat-unit-dot')) {
                            var pm = parseFloat(childText(met, 'per-minute'));
                            if (pm) { res.tempo = Math.round(pm); }
                        }
                    }
                } else if (name === 'note') {
                    if (child(n, 'grace')) { n = n.nextElementSibling; continue; }
                    var voice = childText(n, 'voice') || '1', staff = childText(n, 'staff') || '1';
                    if (voiceSel === null) { voiceSel = voice; staffSel = staff; }
                    if (voice !== voiceSel || staff !== staffSel) {
                        if (!sel) { warn.add('w_voices'); }
                        n = n.nextElementSibling;
                        continue;
                    }
                    var isRest = !!child(n, 'rest'), ev;
                    if (child(n, 'chord')) {
                        var prev = events[events.length - 1];
                        if (prev && !prev.rest && !isRest) {
                            warn.add('w_chords');
                            var p2 = child(n, 'pitch');
                            if (p2) {
                                var cand = pitchFromXml(p2);
                                if (midiOf(cand) > midiOf(prev)) {
                                    prev.letter = cand.letter; prev.alter = cand.alter; prev.oct = cand.oct;
                                }
                            }
                        }
                        n = n.nextElementSibling;
                        continue;
                    }
                    var dur = parseFloat(childText(n, 'duration') || '0') * 8 / divisions;
                    ev = {rest: isRest, raw: dur, tie: false};
                    if (!isRest) {
                        var pe = child(n, 'pitch');
                        if (!pe) { n = n.nextElementSibling; continue; }
                        var pp = pitchFromXml(pe);
                        ev.letter = pp.letter; ev.alter = pp.alter; ev.oct = pp.oct;
                        var tn = n.firstElementChild;
                        while (tn) {
                            if (tn.localName === 'tie' && tn.getAttribute('type') === 'start') { ev.tie = true; }
                            tn = tn.nextElementSibling;
                        }
                    }
                    var tmod = child(n, 'time-modification');
                    if (tmod) {
                        var ap = parseInt(childText(tmod, 'actual-notes'), 10), nq = parseInt(childText(tmod, 'normal-notes'), 10);
                        if (ap > 0 && nq > 0) {
                            var tstart = false, tstop = false, tl = n.getElementsByTagName('tuplet'), ti;
                            for (ti = 0; ti < tl.length; ti++) {
                                if (tl[ti].getAttribute('type') === 'start') { tstart = true; }
                                if (tl[ti].getAttribute('type') === 'stop') { tstop = true; }
                            }
                            ev.tup = {p: ap, q: nq, start: tstart, stop: tstop};
                        } else { warn.add('w_tuplet'); }
                    }
                    events.push(ev);
                } else if (name === 'forward') {
                    var fv = childText(n, 'voice');
                    if (voiceSel !== null && (fv === null || fv === voiceSel)) {
                        events.push({rest: true, raw: parseFloat(childText(n, 'duration') || '0') * 8 / divisions, tie: false});
                    }
                }
                n = n.nextElementSibling;
            }
            res.measures.push(events);
            res.tsList.push(curTs);
            res.keyList.push(curKey);
            res.tempoList.push(curTempo);
            m = m.nextElementSibling;
        }
        return res;
    }

    /** Sleutelcode van de plugin uit een sleutel van MusicXML/MuseScore: 'treble', 'bass' of C1 tot en met C4; null als onbekend. */
    function clefCode(sign, line) {
        sign = String(sign || '').trim().toUpperCase();
        if (sign.charAt(0) === 'F') { return 'bass'; }
        if (sign.charAt(0) === 'G') { return 'treble'; }
        var m = /^C(\d)?/.exec(sign), ln = parseInt(m && m[1] ? m[1] : line, 10);
        if (m && ln >= 1 && ln <= 4) { return 'C' + ln; }
        return null;
    }

    /**
     * Alle stemmen van een MusicXML-bestand: [{part, staff, voice, count, mean}] (mean = gemiddelde toonhoogte, MIDI),
     * gesorteerd van hoog naar laag per partij en notenbalk; stemmen zonder noten ontbreken.
     */
    function listStreams(text) {
        var doc = new w.DOMParser().parseFromString(text, 'application/xml'), parts, map = {}, out = [], pi;
        if (doc.getElementsByTagName('parsererror').length) { throw new Error('xml'); }
        parts = doc.getElementsByTagName('part');
        for (pi = 0; pi < parts.length; pi++) {
            var notes = parts[pi].getElementsByTagName('note'), i, cmap = {}, cls = parts[pi].getElementsByTagName('clef'), ci;
            for (ci = 0; ci < cls.length; ci++) {
                var cnum = cls[ci].getAttribute('number') || '1';
                if (cmap[cnum] === undefined) { cmap[cnum] = clefCode(childText(cls[ci], 'sign'), childText(cls[ci], 'line')); }
            }
            for (i = 0; i < notes.length; i++) {
                var n = notes[i];
                if (child(n, 'grace') || child(n, 'chord') || child(n, 'rest')) { continue; }
                var pe = child(n, 'pitch');
                if (!pe) { continue; }
                var staff = childText(n, 'staff') || '1', voice = childText(n, 'voice') || '1', k = pi + '|' + staff + '|' + voice;
                if (!map[k]) { map[k] = {part: pi, staff: staff, voice: voice, count: 0, sum: 0, clef: cmap[staff] || null}; out.push(map[k]); }
                map[k].count++;
                map[k].sum += midiOf(pitchFromXml(pe));
            }
        }
        out.forEach(function(o) { o.mean = o.sum / o.count; });
        out.sort(function(a, b) {
            return a.part - b.part || parseInt(a.staff, 10) - parseInt(b.staff, 10) || parseInt(a.voice, 10) - parseInt(b.voice, 10);
        });
        return out;
    }

    function pitchFromXml(p) {
        var alter = Math.round(parseFloat(childText(p, 'alter') || '0'));
        return {letter: (childText(p, 'step') || 'C').toUpperCase(), alter: alter, oct: parseInt(childText(p, 'octave') || '4', 10)};
    }

    /** Pakt een .mxl (zip) uit en geeft de tekst van de MusicXML terug. */
    function mxlToXml(buf) {
        var d = new DataView(buf), u8 = new Uint8Array(buf), i, eocd = -1;
        for (i = u8.length - 22; i >= 0; i--) {
            if (d.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
        }
        if (eocd < 0) { return Promise.reject(new Error('zip')); }
        var count = d.getUint16(eocd + 10, true), pos = d.getUint32(eocd + 16, true), entries = [], k;
        for (k = 0; k < count; k++) {
            if (d.getUint32(pos, true) !== 0x02014b50) { break; }
            var method = d.getUint16(pos + 10, true), csize = d.getUint32(pos + 20, true);
            var nlen = d.getUint16(pos + 28, true), elen = d.getUint16(pos + 30, true), clen = d.getUint16(pos + 32, true);
            var off = d.getUint32(pos + 42, true);
            var nm = new w.TextDecoder().decode(u8.subarray(pos + 46, pos + 46 + nlen));
            entries.push({name: nm, method: method, csize: csize, off: off});
            pos += 46 + nlen + elen + clen;
        }
        function read(entry) {
            var o = entry.off, nl = d.getUint16(o + 26, true), el = d.getUint16(o + 28, true), start = o + 30 + nl + el;
            var data = u8.slice(start, start + entry.csize);
            if (entry.method === 0) { return Promise.resolve(new w.TextDecoder().decode(data)); }
            if (typeof w.DecompressionStream !== 'function') { return Promise.reject(new Error('nodecompress')); }
            var stream = new w.Blob([data]).stream().pipeThrough(new w.DecompressionStream('deflate-raw'));
            return new w.Response(stream).text();
        }
        function find(name) {
            var j;
            for (j = 0; j < entries.length; j++) { if (entries[j].name === name) { return entries[j]; } }
            return null;
        }
        var container = find('META-INF/container.xml');
        var pickRoot = container ? read(container).then(function(txt) {
            var re = /full-path="([^"]+)"/g, m, found = null;
            while ((m = re.exec(txt)) !== null) {
                if (!found && /\.(mscx|musicxml|xml)$/i.test(m[1]) && find(m[1])) { found = find(m[1]); }
            }
            return found;
        }) : Promise.resolve(null);
        return pickRoot.then(function(root) {
            if (!root) {
                var j;
                for (j = 0; j < entries.length; j++) {
                    if (/\.(xml|musicxml|mscx)$/i.test(entries[j].name) && entries[j].name.indexOf('META-INF') !== 0) { root = entries[j]; break; }
                }
            }
            if (!root) { throw new Error('zip'); }
            return read(root);
        });
    }


    // ---- MuseScore (.mscz = zip met .mscx; .mscx = XML) -----------------------------------------------

    var TYPE_UNITS = {long: 128, breve: 64, whole: 32, half: 16, quarter: 8, eighth: 4, '16th': 2, '32nd': 1, '64th': 0.5, '128th': 0.25};
    var FIFTHS_LETTERS = 'FCGDAEB';
    // Antimetrische figuren die uit een MIDI-bestand worden herkend: [aantal noten, in de tijd van, lengte in 1/32].
    var MIDI_TUPLETS = [[3, 2, 8], [3, 2, 4], [3, 2, 16], [2, 3, 12], [4, 3, 12], [5, 4, 8], [6, 4, 8], [7, 4, 8], [5, 4, 16], [6, 4, 16], [7, 4, 16], [3, 2, 32]];

    /** Leest toonsoort, maatsoort en tempo uit stem 1 van een maat (voor de andere stemmen). */
    function readMeta(voice, res, warn) {
        var n = voice.firstElementChild;
        while (n) {
            var name = n.localName;
            if (name === 'KeySig' && res.key === null && !res.metaDone) {
                var acc = keyAcc(n), md = (childText(n, 'mode') || 'major').toLowerCase();
                if (acc !== null) {
                    var nm = (md === 'minor' ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[parseInt(acc, 10)];
                    res.key = nm || 'C';
                }
            } else if (name === 'TimeSig' && res.ts === null && !res.metaDone) {
                var sn = childText(n, 'sigN'), sd = childText(n, 'sigD');
                if (sn && sd) { res.ts = sn + '/' + sd; }
            } else if (name === 'Tempo' && res.tempo === null && !res.metaDone) {
                var tv = parseFloat(childText(n, 'tempo'));
                if (tv) { res.tempo = Math.round(tv * 60); }
            }
            n = n.nextElementSibling;
        }
    }

    /** Alle stemmen van een MuseScore-bestand: [{staff, voice, count, mean}] (mean = gemiddelde MIDI-toonhoogte). */
    function listMuseStreams(text) {
        var doc = new w.DOMParser().parseFromString(text, 'application/xml'), out = [], map = {};
        if (doc.getElementsByTagName('parsererror').length) { throw new Error('xml'); }
        var score = doc.getElementsByTagName('Score')[0];
        if (!score) { throw new Error('xml'); }
        var si = 0, c = score.firstElementChild, clefs = {}, defClef = {}, pdefs = score.getElementsByTagName('Part'), pi, pst;
        for (pi = 0; pi < pdefs.length; pi++) {
            pst = pdefs[pi].getElementsByTagName('Staff');
            Array.prototype.forEach.call(pst, function(se) {
                var d = se.getElementsByTagName('defaultClef')[0];
                if (d) { defClef[se.getAttribute('id')] = (d.textContent || '').trim(); }
            });
        }
        while (c) {
            if (c.localName === 'Staff') {
                var sid = c.getAttribute('id'), dc = defClef[sid] || null, m0 = c.getElementsByTagName('Measure')[0];
                var cl = m0 ? m0.getElementsByTagName('Clef')[0] : null;
                if (cl) { dc = childText(cl, 'concertClefType') || childText(cl, 'transposingClefType') || dc; }
                if (dc) { clefs[si] = clefCode(dc, null) || (/^F/i.test(dc) ? 'bass' : 'treble'); }
                var m = c.firstElementChild;
                while (m) {
                    if (m.localName === 'Measure') {
                        var vi = 0, v = m.firstElementChild;
                        while (v) {
                            if (v.localName === 'voice') {
                                var chords = v.getElementsByTagName('Chord'), k;
                                for (k = 0; k < chords.length; k++) {
                                    var ch = chords[k], grace = false, e = ch.firstElementChild, best = null;
                                    while (e) {
                                        if (/^(acciaccatura|appoggiatura|grace)/.test(e.localName)) { grace = true; }
                                        if (e.localName === 'Note') {
                                            var pt = parseInt(childText(e, 'pitch'), 10);
                                            if (!isNaN(pt) && (best === null || pt > best)) { best = pt; }
                                        }
                                        e = e.nextElementSibling;
                                    }
                                    if (grace || best === null) { continue; }
                                    var key = si + '|' + vi;
                                    if (!map[key]) { map[key] = {staff: si, voice: vi, count: 0, sum: 0, clef: clefs[si] || null}; out.push(map[key]); }
                                    map[key].count++;
                                    map[key].sum += best;
                                }
                                vi++;
                            }
                            v = v.nextElementSibling;
                        }
                    }
                    m = m.nextElementSibling;
                }
                si++;
            }
            c = c.nextElementSibling;
        }
        out.forEach(function(o) { o.mean = o.sum / o.count; });
        out.sort(function(a, b) { return a.staff - b.staff || a.voice - b.voice; });
        return out;
    }

    function parseMuseScore(text, sel) {
        var doc = new w.DOMParser().parseFromString(text, 'application/xml'), warn = new Warn();
        if (doc.getElementsByTagName('parsererror').length) { throw new Error('xml'); }
        var score = doc.getElementsByTagName('Score')[0];
        if (!score) { throw new Error('xml'); }
        var staves = [], c = score.firstElementChild;
        while (c) { if (c.localName === 'Staff') { staves.push(c); } c = c.nextElementSibling; }
        if (!staves.length) { throw new Error('xml'); }
        if (staves.length > 1 && !sel) { warn.add('w_parts'); }
        var vsel = sel ? (sel.voice || 0) : 0;
        if (sel && !staves[sel.staff]) { throw new Error('nonotes'); }
        var res = {ts: null, key: null, tempo: null, measures: [], tsList: [], keyList: [], tempoList: [], warnings: warn};
        var curKey = null, curTempo = null;
        var ratio = 1, m = (sel ? staves[sel.staff] : staves[0]).firstElementChild, tupId = 0, tupInfo = null, curTs = null;
        while (m) {
            if (m.localName !== 'Measure') { m = m.nextElementSibling; continue; }
            var events = [], voices = [], v = m.firstElementChild;
            while (v) { if (v.localName === 'voice') { voices.push(v); } v = v.nextElementSibling; }
            if (voices.length > 1 && !sel) {
                var more = voices.slice(1).some(function(x) { return x.getElementsByTagName('Chord').length || x.getElementsByTagName('Rest').length; });
                if (more) { warn.add('w_voices'); }
            }
            // De maatsoort van deze maat: een TimeSig in stem 1 geldt vanaf deze maat.
            if (voices[0]) {
                var tsn = voices[0].firstElementChild;
                while (tsn) {
                    if (tsn.localName === 'TimeSig') {
                        var tsn1 = childText(tsn, 'sigN'), tsd1 = childText(tsn, 'sigD');
                        if (tsn1 && tsd1) { curTs = tsn1 + '/' + tsd1; }
                    }
                    tsn = tsn.nextElementSibling;
                }
            }
            // Maat-gegevens (toonsoort, maatsoort, tempo) staan in stem 1; bij een andere stem lezen we die daar.
            var n = voices.length ? voices[Math.min(vsel, voices.length - 1)].firstElementChild : null;
            if (sel && vsel > 0 && !voices[vsel]) { n = null; }
            if (sel && vsel > 0 && voices[0]) { readMeta(voices[0], res, warn); }
            while (n) {
                var name = n.localName;
                if (name === 'KeySig') {
                    var ac0 = keyAcc(n), nm0 = ac0 === null ? null : ((childText(n, 'mode') || 'major').toLowerCase() === 'minor' ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[parseInt(ac0, 10)];
                    if (nm0) { curKey = nm0; }
                } else if (name === 'Tempo') {
                    var tv1 = parseFloat(childText(n, 'tempo'));
                    if (tv1) { curTempo = Math.round(tv1 * 60); }
                }
                if (sel && vsel > 0 && (name === 'KeySig' || name === 'TimeSig' || name === 'Tempo')) { n = n.nextElementSibling; continue; }
                if (name === 'KeySig' && res.key === null && !res.metaDone) {
                    var acc = keyAcc(n), md = (childText(n, 'mode') || 'major').toLowerCase();
                    if (acc !== null) {
                        var f = parseInt(acc, 10), nm = (md === 'minor' ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[f];
                        if (nm) { res.key = nm; } else { warn.add('w_key'); res.key = 'C'; }
                    }
                } else if (name === 'TimeSig' && res.ts === null && !res.metaDone) {
                    var sn = childText(n, 'sigN'), sd = childText(n, 'sigD');
                    if (sn && sd) { res.ts = sn + '/' + sd; }
                } else if (name === 'Tempo' && res.tempo === null && !res.metaDone) {
                    var tv = parseFloat(childText(n, 'tempo'));
                    if (tv) { res.tempo = Math.round(tv * 60); }
                } else if (name === 'Tuplet') {
                    var nn = parseFloat(childText(n, 'normalNotes')), an = parseFloat(childText(n, 'actualNotes'));
                    if (nn && an) { ratio = nn / an; tupId++; tupInfo = {p: an, q: nn, id: tupId}; }
                } else if (name === 'endTuplet') {
                    ratio = 1;
                    tupInfo = null;
                } else if (name === 'Rest' || name === 'Chord') {
                    var skip = false, ch = n.firstElementChild, units = null, dots = 0, type = null, dur = null;
                    var notes = [];
                    while (ch) {
                        var cn = ch.localName;
                        if (/^(acciaccatura|appoggiatura|grace)/.test(cn)) { skip = true; }
                        else if (cn === 'durationType') { type = (ch.textContent || '').trim(); }
                        else if (cn === 'dots') { dots = parseInt(ch.textContent, 10) || 0; }
                        else if (cn === 'duration') { dur = (ch.textContent || '').trim(); }
                        else if (cn === 'Note') { notes.push(ch); }
                        ch = ch.nextElementSibling;
                    }
                    if (skip) { n = n.nextElementSibling; continue; }
                    if (type === 'measure') {
                        var fr = /^(\d+)\/(\d+)$/.exec(dur || '');
                        units = fr ? parseInt(fr[1], 10) * 32 / parseInt(fr[2], 10) : barUnits(res.ts || '4/4');
                    } else if (TYPE_UNITS[type] !== undefined) {
                        units = TYPE_UNITS[type] * (2 - Math.pow(0.5, dots));
                    } else {
                        n = n.nextElementSibling;
                        continue;
                    }
                    var nomUnits = units;
                    units *= ratio;
                    if (name === 'Rest') {
                        events.push({rest: true, raw: units, tie: false, tup: tupInfo ? {p: tupInfo.p, q: tupInfo.q, id: tupInfo.id, nom: nomUnits} : null});
                    } else if (notes.length) {
                        var best = null, tie = false;
                        notes.forEach(function(nt) {
                            var pitch = parseInt(childText(nt, 'pitch'), 10), tpc = parseInt(childText(nt, 'tpc'), 10);
                            if (isNaN(pitch)) { return; }
                            var ev = spellMuse(pitch, tpc);
                            if (!best || pitch > best.pitch) { best = ev; best.pitch = pitch; }
                        });
                        if (notes.length > 1) { warn.add('w_chords'); }
                        if (best) {
                            // Tie: een Spanner van het type Tie met een <next> (of een los <Tie>-element) op een noot.
                            notes.forEach(function(nt) {
                                var t = nt.firstElementChild;
                                while (t) {
                                    if (t.localName === 'Tie') { tie = true; }
                                    if (t.localName === 'Spanner' && t.getAttribute('type') === 'Tie' && child(t, 'next')) { tie = true; }
                                    t = t.nextElementSibling;
                                }
                            });
                            best.rest = false; best.raw = units; best.tie = tie;
                            best.tup = tupInfo ? {p: tupInfo.p, q: tupInfo.q, id: tupInfo.id, nom: nomUnits} : null;
                            events.push(best);
                        }
                    }
                }
                n = n.nextElementSibling;
            }
            res.measures.push(events);
            res.tsList.push(curTs);
            res.keyList.push(curKey);
            res.tempoList.push(curTempo);
            // Staat er in de eerste maat geen toonsoort (of maatsoort), dan geldt C (of de standaard); latere wijzigingen tellen niet.
            if (res.measures.length === 1) {
                if (res.key === null) { res.key = 'C'; }
                res.metaDone = true;
            }
            m = m.nextElementSibling;
        }
        return res;
    }

    /** Noteert een MIDI-nummer met de tpc ("tonal pitch class") van MuseScore: 14 = C, 15 = G, 13 = F, enz. */
    function spellMuse(pitch, tpc) {
        var letter, alter;
        if (isNaN(tpc)) {
            var nm = SHARP_NAMES[((pitch % 12) + 12) % 12];
            letter = nm[0]; alter = nm[1];
        } else {
            letter = FIFTHS_LETTERS.charAt((((tpc + 1) % 7) + 7) % 7);
            alter = Math.floor((tpc + 1) / 7) - 2;
        }
        return {letter: letter, alter: alter, oct: Math.floor((pitch - alter) / 12) - 1};
    }

    // ---- MIDI -------------------------------------------------------------------------------------------

    function parseMidi(buf, trackSel) {
        var u8 = new Uint8Array(buf), d = new DataView(buf), p = 0, warn = new Warn();
        function str(n) {
            var s = '', i;
            for (i = 0; i < n; i++) { s += String.fromCharCode(u8[p + i]); }
            return s;
        }
        if (str(4) !== 'MThd') { throw new Error('midi'); }
        var hlen = d.getUint32(4, false), ntrks = d.getUint16(10, false), division = d.getUint16(12, false);
        if (division & 0x8000) { throw new Error('smpte'); }
        p = 8 + hlen;
        var res = {ts: null, key: null, tempo: null, measures: [], warnings: warn, ppq: division, tsEvents: [], tempoEvents: [], keyEvents: []};
        var tracks = [], t, notesAll = [];
        for (t = 0; t < ntrks && p + 8 <= u8.length; t++) {
            if (str4(p) !== 'MTrk') { break; }
            var len = d.getUint32(p + 4, false), q = p + 8, end = q + len, tick = 0, running = 0, open = {}, notes = [];
            while (q < end) {
                var delta = 0, b;
                do { b = u8[q++]; delta = (delta << 7) | (b & 0x7f); } while (b & 0x80);
                tick += delta;
                var st = u8[q];
                if (st === 0xff) {
                    var type = u8[q + 1], l = 0, r = q + 2;
                    do { b = u8[r++]; l = (l << 7) | (b & 0x7f); } while (b & 0x80);
                    if (type === 0x51 && l === 3) {
                        var bpm0 = Math.round(60000000 / ((u8[r] << 16) | (u8[r + 1] << 8) | u8[r + 2]));
                        if (res.tempo === null) { res.tempo = bpm0; }
                        res.tempoEvents.push({tick: tick, bpm: bpm0});
                    } else if (type === 0x58 && l >= 2) {
                        var tsm = u8[r] + '/' + Math.pow(2, u8[r + 1]);
                        if (res.ts === null) { res.ts = tsm; }
                        if (!res.tsEvents.some(function(x) { return x.tick === tick; })) { res.tsEvents.push({tick: tick, ts: tsm}); }
                    } else if (type === 0x59 && l >= 2) {
                        var sf = u8[r] > 127 ? u8[r] - 256 : u8[r], minor = u8[r + 1] === 1;
                        var nm = (minor ? MINOR_BY_FIFTHS : MAJOR_BY_FIFTHS)[sf];
                        if (res.key === null) {
                            if (nm) { res.key = nm; } else { warn.add('w_key'); res.key = 'C'; }
                        }
                        if (nm) { res.keyEvents.push({tick: tick, key: nm}); }   // toonsoortwisselingen
                    }
                    q = r + l;
                    if (type === 0x2f) { break; }
                    continue;
                }
                if (st === 0xf0 || st === 0xf7) {
                    var sl = 0, r2 = q + 1;
                    do { b = u8[r2++]; sl = (sl << 7) | (b & 0x7f); } while (b & 0x80);
                    q = r2 + sl;
                    continue;
                }
                if (st & 0x80) { running = st; q++; } else { st = running; }
                var hi = running & 0xf0, ch = running & 0x0f;
                if (hi === 0xc0 || hi === 0xd0) { q += 1; continue; }
                var d1 = u8[q], d2 = u8[q + 1];
                q += 2;
                if (hi === 0x90 && d2 > 0) {
                    open[ch * 128 + d1] = tick;
                } else if (hi === 0x80 || (hi === 0x90 && d2 === 0)) {
                    var k = ch * 128 + d1;
                    if (open[k] !== undefined) {
                        if (ch !== 9) { notes.push({start: open[k], end: tick, midi: d1}); }
                        delete open[k];
                    }
                }
            }
            p = end;
            tracks.push(notes);
            notesAll.push(notes.length);
        }
        function str4(at) { return String.fromCharCode(u8[at], u8[at + 1], u8[at + 2], u8[at + 3]); }
        var best = -1, i, bestCount = 0;
        for (i = 0; i < tracks.length; i++) {
            if (tracks[i].length > bestCount) { best = i; bestCount = tracks[i].length; }
        }
        if (best < 0) { throw new Error('nonotes'); }
        var nonEmpty = tracks.filter(function(x) { return x.length > 0; }).length;
        if (typeof trackSel === 'number' && tracks[trackSel] && tracks[trackSel].length) { best = trackSel; }
        else if (nonEmpty > 1) { warn.add('w_tracks'); }
        res.trackList = [];
        tracks.forEach(function(t, ti) {
            if (!t.length) { return; }
            res.trackList.push({track: ti, count: t.length, mean: t.reduce(function(a, x) { return a + x.midi; }, 0) / t.length});
        });
        res.notes = tracks[best].sort(function(a, b) { return a.start - b.start || b.midi - a.midi; });
        return res;
    }

    /** Zet MIDI-noten om naar events per maat (monofoon, genormaliseerd naar 1/32). */
    function midiToMeasures(res, key, ts, fixTs) {
        var unit = res.ppq / 8, warn = res.warnings, list = [], i, rounded = false;
        res.notes.forEach(function(n) {
            var s = n.start / unit, e = n.end / unit;
            list.push({s: Math.round(s), e: Math.max(Math.round(e), Math.round(s) + 1), midi: n.midi, sf: s, ef: e});
        });
        // Gelijktijdige noten: de hoogste blijft; overlappende noten worden afgekapt.
        var mono = [];
        list.forEach(function(n) {
            var last = mono[mono.length - 1];
            if (last && last.s === n.s) {
                if (n.midi > last.midi) { last.midi = n.midi; last.e = n.e; }
                warn.add('w_chords');
                return;
            }
            if (last && last.e > n.s) { last.e = n.s; warn.add('w_overlap'); }
            mono.push({s: n.s, e: n.e, midi: n.midi, sf: n.sf, ef: n.ef});
        });
        mono = mono.filter(function(n) { return n.e > n.s; });
        var names = (KEY_SIGNATURES[key] || 0) < 0 ? FLAT_NAMES : SHARP_NAMES, events = [], pos = 0;
        var idx = 0, groupsFound = false;
        // Maten (begin en lengte in 1/32) volgens de maatsoorten in het bestand; een wisseling geldt vanaf de eerstvolgende maat.
        var tsEv = (res.tsEvents || []).slice().sort(function(a, b) { return a.tick - b.tick; });
        var bi = {starts: [0], lens: [], tss: []};
        function ensure(i) {
            while (bi.lens.length <= i) {
                var k = bi.lens.length, st = bi.starts[k], cur = ts;
                tsEv.forEach(function(e) { if (e.tick <= st * unit + unit / 2) { cur = e.ts; } });
                cur = fixTs ? fixTs(cur) : cur;
                bi.tss.push(cur);
                bi.lens.push(barUnits(cur));
                bi.starts.push(st + barUnits(cur));
            }
        }
        function barOfPos(p) {
            var i = 0;
            ensure(0);
            while (bi.starts[i + 1] <= p) { i++; ensure(i); }
            return i;
        }
        // Toonsoort bij een plaats (1/32): kruisen of mollen volgens de toonsoort die daar geldt.
        var kev = (res.keyEvents || []).slice().sort(function(a, b) { return a.tick - b.tick; });
        function namesAt(p) {
            var k = key;
            kev.forEach(function(e) { if (e.tick <= p * unit + unit / 2) { k = e.key; } });
            return (KEY_SIGNATURES[k] || 0) < 0 ? FLAT_NAMES : SHARP_NAMES;
        }
        function spell(n, dur) {
            var nm = (kev.length ? namesAt(n.s) : names)[((n.midi % 12) + 12) % 12];
            return {rest: false, letter: nm[0], alter: nm[1], oct: Math.floor(n.midi / 12) - 1, dur: dur, tie: false};
        }
        /** Probeert vanaf noot i een antimetrische figuur te herkennen; geeft {group, next, end} of null. */
        function tryGroup(i) {
            var n = mono[i], TOL = 0.12, c, t;
            // Alleen proberen als deze noot niet op het gewone 1/32-raster valt.
            var off = function(x) { return Math.abs(x - Math.round(x)) > 0.1; };
            if (!off(n.sf) && !off(n.ef)) { return null; }
            for (c = 0; c < MIDI_TUPLETS.length; c++) {
                t = MIDI_TUPLETS[c];
                var p = t[0], q = t[1], span = t[2], g = span / p, u = span / q;
                var S = Math.floor((n.sf + 0.1) / span) * span;
                var bx = barOfPos(S);
                if ((S - bi.starts[bx]) + span > bi.lens[bx]) { continue; }
                if (i > 0 && mono[i - 1].ef > S + 0.1) { continue; }
                if (S < pos) { continue; }
                var slots = [], j = i, fail = false;
                while (j < mono.length && mono[j].sf < S + span - 0.1) {
                    var m = mono[j], k = (m.sf - S) / g, len = (m.ef - m.sf) / g, kr = Math.round(k), lr = Math.round(len);
                    if (Math.abs(k - kr) > TOL || Math.abs(len - lr) > TOL || lr < 1 || kr < 0 || kr + lr > p || slots[kr]) { fail = true; break; }
                    slots[kr] = {m: m, len: lr};
                    j++;
                }
                if (fail || j === i) { continue; }
                var inner = [], k2 = 0, ok = true, hasNote = false;
                while (k2 < p) {
                    if (slots[k2]) {
                        var sl = slots[k2];
                        if (!singleValue(sl.len * u)) { ok = false; break; }
                        inner.push(spell(sl.m, Math.round(sl.len * u)));
                        hasNote = true;
                        k2 += sl.len;
                    } else {
                        if (!singleValue(u)) { ok = false; break; }
                        inner.push({rest: true, dur: Math.round(u), tie: false});
                        k2++;
                    }
                }
                if (!ok || !hasNote) { continue; }
                return {group: {group: true, p: p, q: q, inner: inner, dur: span, rest: false, tie: false}, next: j, start: S, end: S + span};
            }
            return null;
        }
        while (idx < mono.length) {
            var n = mono[idx], gr = tryGroup(idx);
            if (gr) {
                if (gr.start > pos) { events.push({rest: true, dur: gr.start - pos}); }
                events.push(gr.group);
                pos = gr.end;
                idx = gr.next;
                groupsFound = true;
                continue;
            }
            if (n.s > pos) { events.push({rest: true, dur: n.s - pos}); }
            events.push(spell(n, n.e - n.s));
            if (Math.abs(n.sf - n.s) > 0.26 || Math.abs(n.ef - n.e) > 0.26) { rounded = true; }
            pos = n.e;
            idx++;
        }
        if (rounded) { warn.add('w_rounded'); }
        // Verdelen over maten (noten over de maatstreep worden gesplitst en gebonden).
        var measures = [], cur = [], filled = 0, bar;
        events.forEach(function(ev) {
            var left = ev.dur;
            while (left > 0) {
                ensure(measures.length);
                bar = bi.lens[measures.length];
                var part = Math.min(left, bar - filled), piece = {};
                for (var k in ev) { if (Object.prototype.hasOwnProperty.call(ev, k)) { piece[k] = ev[k]; } }
                piece.dur = part;
                piece.tie = (part < left) ? !ev.rest : ev.tie;
                cur.push(piece);
                filled += part; left -= part;
                if (filled >= bar) { measures.push(cur); cur = []; filled = 0; }
            }
        });
        if (cur.length) { ensure(measures.length); cur.push({rest: true, dur: bi.lens[measures.length] - filled}); measures.push(cur); }
        ensure(Math.max(0, measures.length - 1));
        res.tsList = bi.tss.slice(0, measures.length);
        // Tempo per maat: het laatste tempo-event op of voor het begin van de maat.
        var tev = (res.tempoEvents || []).slice().sort(function(a, b) { return a.tick - b.tick; });
        res.keyList = measures.map(function(x, k) {
            var kk = key, st = bi.starts[k] * unit;
            kev.forEach(function(e) { if (e.tick <= st + unit / 2) { kk = e.key; } });
            return kk;
        });
        res.tempoList = measures.map(function(x, k) {
            var t = res.tempo, st = bi.starts[k] * unit;
            tev.forEach(function(e) { if (e.tick <= st + unit / 2) { t = e.bpm; } });
            return t;
        });
        return measures;
    }

    // ---- Naar de body van de plugin ---------------------------------------------------------------------

    /** Maakt van integer-duur events per maat de uiteindelijke body (een antimetrische figuur wordt "(p:q:r" met de noten erachter). */
    function writeBody(measures, key, melodic) {
        // key: één toonsoort, of (bij modulatie) een lijst met de toonsoort per maat
        var alt = keyAlterations(typeof key === 'string' ? key : key[0]), out = [];
        measures.forEach(function(ms, mi) {
            var carry = {};
            if (typeof key !== 'string') { alt = keyAlterations(key[Math.min(mi, key.length - 1)]); }
            function emit(ev) {
                var pieces = decompose(ev.dur), tok = 'z', first = 'z', i;
                if (!ev.rest) {
                    if (melodic) {
                        var base = abcBase(ev.letter, ev.oct), cur = carry.hasOwnProperty(base) ? carry[base] : alt[ev.letter];
                        var prefix = '';
                        if (ev.alter !== cur) {
                            var sign = ev.alter > 0 ? '^' : (ev.alter < 0 ? '_' : '=');
                            prefix = new Array(Math.max(1, Math.abs(ev.alter)) + 1).join(sign);
                            carry[base] = ev.alter;
                        }
                        first = prefix + base;
                        tok = base;
                    } else {
                        tok = 'B';
                        first = 'B';
                    }
                }
                for (i = 0; i < pieces.length; i++) {
                    var t = ev.rest ? 'z' : (i === 0 ? first : tok);
                    out.push(t + pieces[i] + ((!ev.rest && (i < pieces.length - 1 || ev.tie)) ? '-' : ''));
                }
            }
            ms.forEach(function(ev) {
                if (ev.group && ev.inner.length === 1) {
                    // Een figuur van één noot is geen figuur: gewoon één noot met de totale lengte (anders rekt abcjs meer noten op).
                    var one = ev.inner[0];
                    emit({rest: one.rest, dur: ev.dur, tie: one.tie, letter: one.letter, alter: one.alter, oct: one.oct});
                } else if (ev.group) {
                    out.push('(' + ev.p + ':' + ev.q + ':' + ev.inner.length);
                    ev.inner.forEach(emit);
                } else {
                    emit(ev);
                }
            });
            out.push('|');
        });
        return out.join(' ');
    }

    // ---- Antimetrische figuren -----------------------------------------------------------------------

    /** Is n precies één te schrijven notenwaarde (32, 24, 16, 12, 8, 6, 4, 3, 2 of 1)? */
    function singleValue(n) {
        return Math.abs(n - Math.round(n)) < 0.02 && decompose(Math.round(n)).length === 1;
    }

    /**
     * Zet reeksen events met een antimetrische figuur (tup: {p, q, id of start/stop}) om in één groep-event
     * {group: true, p, q, inner: [...], dur}. Lukt dat niet (rare waarden), dan blijven het gewone events
     * (die later worden afgerond) en komt er een waarschuwing.
     */
    function groupTuplets(ms, warn) {
        var out = [], i = 0, id = 0, open = false, cnt = 0, lp = 0, lq = 0;
        var anyStart = ms.some(function(e) { return e.tup && e.tup.start; });
        // Nummer de figuren: met start/stop-tekens (MusicXML), met een id (MuseScore) of anders per p noten.
        ms.forEach(function(e) {
            if (!e.tup) { open = false; return; }
            if (e.tup.id !== undefined) { e.tup.gid = 'm' + e.tup.id; return; }
            if (anyStart) {
                if (e.tup.start || !open) { id++; }
                e.tup.gid = 'x' + id;
                open = !e.tup.stop;
                return;
            }
            if (!open || cnt >= e.tup.p || e.tup.p !== lp || e.tup.q !== lq) { id++; cnt = 0; }
            cnt++;
            open = true;
            lp = e.tup.p;
            lq = e.tup.q;
            e.tup.gid = 'c' + id;
        });
        while (i < ms.length) {
            var e = ms[i];
            if (!e.tup) { out.push(e); i++; continue; }
            var j = i, run = [], total = 0, ok = true;
            while (j < ms.length && ms[j].tup && ms[j].tup.gid === e.tup.gid) { run.push(ms[j]); total += ms[j].raw; j++; }
            var inner = run.map(function(r) {
                var nom = (r.tup.nom !== undefined && r.tup.nom !== null) ? r.tup.nom : r.raw * r.tup.p / r.tup.q;
                if (!singleValue(nom)) { ok = false; }
                var o = {rest: r.rest, dur: Math.round(nom), tie: !!r.tie};
                if (!r.rest) { o.letter = r.letter; o.alter = r.alter; o.oct = r.oct; }
                return o;
            });
            if (ok && run.length >= 2 && Math.abs(total - Math.round(total)) < 0.02 && !inner.every(function(x) { return x.rest; })) {
                out.push({group: true, p: e.tup.p, q: e.tup.q, inner: inner, dur: Math.round(total), rest: false, tie: false});
            } else {
                warn.add('w_tuplet');
                run.forEach(function(r) { out.push(r); });
            }
            i = j;
        }
        return out;
    }

    /**
     * Zet een geparste score (MusicXML of MIDI) om. opts: ts (maatsoort van het formulier), melodic, first (1-based),
     * count (0 = automatisch, maximaal 16). Geeft {body, ts, key, tempo, measures, low, high, warnings} terug.
     */
    function build(score, opts) {
        var warn = score.warnings, ts = score.ts || opts.ts || '4/4', key = score.key || 'C', melodic = !!opts.melodic;
        var measures, tsl, warnedTs = false;
        // Maatsoorten die het formulier niet kent: die maten krijgen de eerste maatsoort (met een waarschuwing).
        function fixTs(t) {
            if (!t) { return ts; }
            if (t !== ts && opts.allowedTs && opts.allowedTs.indexOf(t) < 0) {
                if (!warnedTs) { warn.add('w_meter', t); warnedTs = true; }
                return ts;
            }
            return t;
        }
        if (score.notes) {
            measures = midiToMeasures(score, key, ts, fixTs);
            tsl = score.tsList.slice();
        } else {
            tsl = (score.tsList || []).map(fixTs);
            measures = score.measures.map(function(ms) {
                var rounded = false;
                var evs = groupTuplets(ms, warn).map(function(e) {
                    if (e.group) { return e; }
                    var dur = Math.round(e.raw);
                    if (Math.abs(e.raw - dur) > 0.01) { rounded = true; }
                    var o = {rest: e.rest, dur: dur, tie: !!e.tie};
                    if (!e.rest) { o.letter = e.letter; o.alter = e.alter; o.oct = e.oct; }
                    return o;
                }).filter(function(e) { return e.dur > 0; });
                if (rounded) { warn.add('w_rounded'); }
                return evs;
            });
        }
        if (opts.forceTsl) { tsl = opts.forceTsl.slice(); }
        while (tsl.length < measures.length) { tsl.push(tsl.length ? tsl[tsl.length - 1] : ts); }
        var bar = barUnits(tsl[0] || ts);
        // Opmaat herkennen: een korte eerste maat (bij een import vanaf maat 1). Is de laatste maat precies de rest van een
        // maat (opmaat + laatste maat = één maat), dan is het ook het einde van het stuk.
        var lens = measures.map(function(ms) { return ms.reduce(function(a, e) { return a + e.dur; }, 0); });
        var pk = 0, endShort = false;
        if (opts.forcePk !== undefined) {
            // Meerstemmig: alle stemmen delen de opmaat van de eerste stem.
            pk = opts.forcePk > 0 && opts.forcePk < bar && measures.length > 1 ? opts.forcePk : 0;
            endShort = !!(pk && opts.forceEnd) && measures.length > 2;
        } else if (!opts.nopickup && (parseInt(opts.first, 10) || 1) <= 1 && measures.length > 1 && lens[0] > 0 && lens[0] < bar) {
            pk = lens[0];
            endShort = lens[lens.length - 1] === barUnits(tsl[1]) - pk && tsl[tsl.length - 1] === tsl[1] && measures.length > 2;
        }
        // Maatlengte controleren en herstellen.
        var badBars = [];
        measures = measures.map(function(ms, idx) {
            var sum = ms.reduce(function(a, e) { return a + e.dur; }, 0);
            var tgt = (pk && idx === 0) ? pk : ((endShort && idx === measures.length - 1) ? barUnits(tsl[1]) - pk : barUnits(tsl[idx]));
            if (sum === tgt) { return ms; }
            badBars.push(idx);
            if (sum > tgt) {
                var over = sum - tgt;
                while (over > 0 && ms.length) {
                    var last = ms[ms.length - 1];
                    if (last.group) {
                        // Een figuur wordt niet afgekapt: weg ermee, met een rust voor wat er van overblijft.
                        ms.pop();
                        over -= last.dur;
                        if (over < 0) { ms.push({rest: true, dur: -over}); over = 0; }
                    } else if (last.dur > over) { last.dur -= over; over = 0; } else { over -= last.dur; ms.pop(); }
                }
            } else {
                ms.push({rest: true, dur: tgt - sum});
            }
            return ms;
        });
        var first = Math.max(1, parseInt(opts.first, 10) || 1) - 1;
        var avail = measures.length - first - (pk ? 1 : 0);   // met een opmaat telt alleen het aantal volle maten
        if (avail < 1) { throw new Error('nomeasures'); }
        var count = parseInt(opts.count, 10) || 0;
        if (count < 1) { count = Math.min(MAX_MEASURES, avail); }
        if (count > MAX_MEASURES) { count = MAX_MEASURES; warn.add('w_toomany', MAX_MEASURES); }
        if (count > avail) { count = avail; }
        if (avail > count && !(parseInt(opts.count, 10) > 0)) { warn.add('w_cut', count, measures.length); }
        var sel = measures.slice(first, first + count + (pk ? 1 : 0));
        // Toonsoortwisselingen (alleen melodie) en tempowisselingen in het gekozen stuk.
        var kl = (opts.forceKl || score.keyList || []).map(function(k) { return k || null; }), selKeys = key, keyRows = [], klAll = null;
        var lastK = null, i2, p0 = first + (pk ? 1 : 0);
        if (melodic && kl.length) {
            for (i2 = 0; i2 < measures.length; i2++) { if (kl[i2]) { lastK = kl[i2]; } else if (lastK) { kl[i2] = lastK; } }
            kl = kl.map(function(k) { return k || 'C'; });
            while (kl.length < measures.length) { kl.push(kl[kl.length - 1]); }
            klAll = kl;
            key = kl[p0] || key;
            selKeys = sel.map(function(x, j) { return (j === 0 && pk) ? kl[first + 1] || kl[first] : kl[first + j]; });
            var fbk = parseInt(opts.firstbar, 10) || 1, fk = kl.slice(p0, p0 + count);
            for (i2 = 1; i2 < fk.length; i2++) { if (fk[i2] !== fk[i2 - 1]) { keyRows.push((fbk + i2) + ':' + fk[i2]); } }
            if (!keyRows.length) { selKeys = key; }
        }
        var tl = (score.tempoList || []).slice(), tempoRows = [], tempoFirst = null, lastT = null, clampedT = false;
        if (tl.length) {
            for (i2 = 0; i2 < measures.length; i2++) { if (tl[i2]) { lastT = tl[i2]; } else if (lastT) { tl[i2] = lastT; } }
            var firstKnown = tl.filter(function(t) { return t; })[0] || null;
            tl = tl.map(function(t) { return t || firstKnown; });
            while (tl.length < measures.length) { tl.push(tl[tl.length - 1]); }
            tempoFirst = tl[p0] || null;
            var ft = tl.slice(p0, p0 + count), fbt = parseInt(opts.firstbar, 10) || 1;
            for (i2 = 1; i2 < ft.length; i2++) {
                if (ft[i2] && ft[i2] !== ft[i2 - 1]) {
                    var tvv = Math.max(30, Math.min(240, ft[i2]));
                    if (tvv !== ft[i2]) { clampedT = true; }
                    tempoRows.push((fbt + i2) + ':' + tvv);
                }
            }
            // Bij een tempowisseling is het tempo na de wissel ook gelijk aan het begintempo? Dan is het geen wissel.
            if (clampedT) { warn.add('w_tempo', 'wissel'); }
        }
        var pickupEnd = !!(pk && endShort && sel.length === measures.length);
        // Maatwisselingen in het gekozen stuk: "maatnummer:maatsoort" voor elke maat die anders is dan de vorige.
        var fullTs = tsl.slice(first + (pk ? 1 : 0), first + count + (pk ? 1 : 0)), fb = parseInt(opts.firstbar, 10) || 1, rows = [], ri;
        for (ri = 1; ri < fullTs.length; ri++) { if (fullTs[ri] !== fullTs[ri - 1]) { rows.push((fb + ri) + ':' + fullTs[ri]); } }
        if (endShort && !pickupEnd) { endShort = false; }
        // Alleen maten melden die in het gekozen stuk vallen.
        badBars.forEach(function(ix) { if (ix >= first && ix < first + count) { warn.add('w_measurelen', ix + 1); } });
        var lastEv = sel[sel.length - 1][sel[sel.length - 1].length - 1];
        if (lastEv && lastEv.group) { lastEv = lastEv.inner[lastEv.inner.length - 1]; }
        if (lastEv) { lastEv.tie = false; }
        var low = null, high = null;
        var flatSel = [];
        sel.forEach(function(ms) {
            ms.forEach(function(e) { if (e.group) { e.inner.forEach(function(x) { flatSel.push(x); }); } else { flatSel.push(e); } });
        });
        [flatSel].forEach(function(ms) {
            ms.forEach(function(e) {
                if (e.rest) { return; }
                var mm = midiOf(e);
                if (e.alter > 1 || e.alter < -1) { warn.add('w_doubleacc'); }
                if (low === null || mm < low) { low = mm; }
                if (high === null || mm > high) { high = mm; }
            });
        });
        var lowName = null, highName = null;
        if (melodic && low !== null) {
            var i;
            for (i = 0; i < PITCHES.length; i++) {
                if (pitchMidi(PITCHES[i]) <= low) { lowName = PITCHES[i]; }
            }
            for (i = PITCHES.length - 1; i >= 0; i--) {
                if (pitchMidi(PITCHES[i]) >= high) { highName = PITCHES[i]; }
            }
            if (!lowName || !highName) {
                warn.add('w_range');
                lowName = lowName || PITCHES[0];
                highName = highName || PITCHES[PITCHES.length - 1];
            }
        }
        if (low === null && melodic) { warn.add('w_nonotes'); }
        var tempo = tempoFirst !== null ? tempoFirst : score.tempo;
        if (tempo !== null && tempo !== undefined && (tempo < 30 || tempo > 240)) { warn.add('w_tempo', tempo); tempo = Math.max(30, Math.min(240, tempo)); }
        return {body: writeBody(sel, selKeys, melodic), keySpec: keyRows.join(';'), tempoSpec: tempoRows.join(';'), klAll: klAll, ts: fullTs[0] || ts, key: key, tempo: tempo, measures: sel.length - (pk ? 1 : 0),
                pickup: pk, pickupEnd: pickupEnd, low: lowName, high: highName, warnings: warn.list,
                rooster: rows.join(';'), tslAll: tsl};
    }

    // ---- Meerstemmig importeren (vraagsoort solfege-poly) -------------------------------------------------

    /** Alle stemmen (maximaal 4) van een bestand => {voices: [body], clefs, brace, ts, key, tempo, measures, warnings}. */
    function importPoly(ext, buf, opts) {
        var scores = [], means = [], clefOver = [], sameParts = true, more = false, i;
        function done(list) {
            var first = build(list[0], {ts: opts.ts, melodic: true, first: opts.first, count: opts.count, allowedTs: opts.allowedTs, firstbar: opts.firstbar}), outs = [first], warns = first.warnings.slice();
            for (i = 1; i < list.length; i++) {
                var o = build(list[i], {ts: list[0].ts || opts.ts, melodic: true, first: opts.first, count: first.measures, forcePk: first.pickup, forceEnd: first.pickupEnd,
                                        allowedTs: opts.allowedTs, firstbar: opts.firstbar, forceTsl: first.tslAll, forceKl: first.klAll});
                outs.push(o);
                o.warnings.forEach(function(wn) {
                    if (!warns.some(function(x) { return x.key === wn.key && x.a === wn.a; })) { warns.push(wn); }
                });
            }
            // Het klavierbereik speelt bij meerstemmig (nog) geen rol.
            warns = warns.filter(function(x) { return x.key !== 'w_range'; });
            if (more) { warns.push({key: 'poly_more'}); }
            var measures = Math.min.apply(null, outs.map(function(x) { return x.measures; }));
            return {pickup: first.pickup, pickupEnd: first.pickupEnd, voices: outs.map(function(x) { return x.body; }),
                    clefs: means.map(function(m, ix) { return clefOver[ix] || (m < 57 ? 'bass' : 'treble'); }), rooster: first.rooster,
                    brace: list.length === 2 && sameParts, ts: first.ts, key: first.key, tempo: first.tempo, keySpec: first.keySpec, tempoSpec: first.tempoSpec, measures: measures, warnings: warns};
        }
        if (ext === 'mid' || ext === 'midi') {
            var probe = parseMidi(buf), tl = probe.trackList;
            more = tl.length > 4;
            tl.slice(0, 4).forEach(function(t) { scores.push(parseMidi(buf, t.track)); means.push(t.mean); });
            // Sporen krijgen hier geen waarschuwing meer: alle (tot 4) worden gebruikt.
            scores.forEach(function(sc) { sc.warnings.list = sc.warnings.list.filter(function(x) { return x.key !== 'w_tracks'; }); });
            return Promise.resolve(done(scores));
        }
        var textP;
        if (ext === 'mxl') { textP = mxlToXml(buf); }
        else if (ext === 'mscz') { textP = mxlToXml(buf); }
        else if (ext === 'mscx') { textP = Promise.resolve(new w.TextDecoder('utf-8').decode(buf)); }
        else { textP = Promise.resolve(new w.TextDecoder('utf-8').decode(buf)); }
        var muse = (ext === 'mscz' || ext === 'mscx');
        return textP.then(function(text) {
            var streams = muse ? listMuseStreams(text) : listStreams(text);
            if (!streams.length) { throw new Error('nonotes'); }
            more = streams.length > 4;
            streams = streams.slice(0, 4);
            streams.forEach(function(st) {
                scores.push(muse ? parseMuseScore(text, st) : parseMusicXml(text, st));
                means.push(st.mean);
                clefOver.push(st.clef || null);
                if (!muse && st.part !== streams[0].part) { sameParts = false; }
                if (muse && st.staff === streams[0].staff && st !== streams[0]) { sameParts = false; }
            });
            return done(scores);
        });
    }

    // ---- Gebruikersinterface ----------------------------------------------------------------------------

    function fmt(s, a, b) {
        return String(s || '').replace('%a', a === undefined ? '' : a).replace('%b', b === undefined ? '' : b);
    }

    /** Verschuift alle noten van een body met hele octaven; null als een noot buiten C3-C6 zou vallen. */
    function transposeBody(text, shift) {
        var ok = true, lo = pitchMidi('C,'), hi = pitchMidi("c'");
        var out = String(text).replace(/([\^_=]*)([A-Ga-g])([,']*)/g, function(all, acc, letter, marks) {
            var base = letter + marks, mm = /^([A-Ga-g])([,']*)$/.exec(base);
            var oct = (letter === letter.toLowerCase() ? 5 : 4) + (marks.split("'").length - 1) - (marks.split(',').length - 1) + shift;
            var nb = abcBase(letter.toUpperCase(), oct);
            var midi = pitchMidi(nb);
            if (midi < lo || midi > hi) { ok = false; }
            return acc + nb;
        });
        return ok ? out : null;
    }

    function initOctave(cfg, ta, S) {
        var doc = w.document;
        if (!cfg.melodic || !S.oct_label) { return; }
        var row = doc.createElement('div');
        row.style.cssText = 'display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px;';
        row.innerHTML = '<span></span><button type="button" class="btn btn-secondary btn-sm" data-s="1"></button>' +
            '<button type="button" class="btn btn-secondary btn-sm" data-s="-1"></button><span class="small"></span>';
        var sp = row.querySelectorAll('span'), bt = row.querySelectorAll('button');
        sp[0].textContent = S.oct_label;
        bt[0].textContent = '\u2191 ' + S.oct_up;
        bt[1].textContent = '\u2193 ' + S.oct_down;
        var octBox = doc.getElementById('musictheory_octave_box');
        (octBox || ta.parentNode).appendChild(row);
        function shiftField(name, shift) {
            var el = doc.getElementById('id_musictheory_' + name), i, idx = -1;
            if (!el || el.tagName !== 'SELECT') { return; }
            for (i = 0; i < el.options.length; i++) { if (el.options[i].value === el.value) { idx = i; } }
            if (idx < 0) { return; }
            var n = Math.max(0, Math.min(el.options.length - 1, idx + 7 * shift));
            el.selectedIndex = n;
            el.dispatchEvent(new w.Event('change', {bubbles: true}));
        }
        function go(shift) {
            var res = transposeBody(ta.value, shift);
            if (res === null) { sp[1].textContent = S.oct_range; return; }
            sp[1].textContent = '';
            ta.value = res;
            // De selectie van het klavierbereik schuift mee (de lijst loopt van laag naar hoog of andersom).
            var lowEl = doc.getElementById('id_musictheory_pitchlow'), s2 = shift;
            if (lowEl && lowEl.options.length > 1 && pitchMidi(lowEl.options[0].value) > pitchMidi(lowEl.options[lowEl.options.length - 1].value)) { s2 = -shift; }
            shiftField('pitchlow', s2);
            shiftField('pitchhigh', s2);
            ta.dispatchEvent(new w.Event('change', {bubbles: true}));
        }
        bt[0].addEventListener('click', function() { go(1); });
        bt[1].addEventListener('click', function() { go(-1); });
    }

    function init(cfg, ta) {
        var S = cfg.importstrings || {}, doc = w.document;
        if (ta) { initOctave(cfg, ta, S); }
        if (!ta || !S.title) { return; }
        var box = doc.createElement('div');
        box.className = 'mb-2 p-2 border rounded';
        box.style.cssText = 'background:#f8f9fa;margin-top:8px;';
        box.innerHTML = '<strong></strong><div class="text-muted small" style="margin:2px 0 6px"></div>' +
            '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">' +
            '<input type="file" accept=".musicxml,.xml,.mxl,.mscz,.mscx,.mid,.midi" class="form-control-file">' +
            '<label style="margin:0">' + '<span></span> <input type="number" min="1" max="999" value="1" style="width:4.5em" class="form-control d-inline-block"></label>' +
            '<label style="margin:0"><span></span> <input type="number" min="0" max="16" value="" placeholder="auto" style="width:5.5em" class="form-control d-inline-block"></label>' +
            '</div><div class="mt-2" role="status" aria-live="polite"></div>';
        box.querySelector('strong').textContent = (cfg.poly && S.poly_title) ? S.poly_title : S.title;
        box.querySelector('.small').textContent = (cfg.poly && S.poly_hint) ? S.poly_hint : S.hint;
        var spans = box.querySelectorAll('label span');
        spans[0].textContent = S.first;
        spans[1].textContent = S.count;
        var file = box.querySelector('input[type=file]'), nums = box.querySelectorAll('input[type=number]'),
            msg = box.querySelector('[role=status]');
        var impBox = doc.getElementById('musictheory_import_box');
        (impBox || ta.parentNode).appendChild(box);
        // Het uploadveld staat verborgen tot het vinkje "Upload muziekbestand weergeven" aan staat.
        var showChk = doc.getElementById('id_musictheory_showupload');
        if (impBox && showChk) {
            var impRow = impBox.closest('.fitem') || impBox.closest('.form-group') || impBox.parentNode;
            var syncUp = function() { impRow.style.display = showChk.checked ? '' : 'none'; };
            showChk.addEventListener('change', syncUp);
            syncUp();
        }

        function field(name) { return doc.getElementById('id_musictheory_' + name) || doc.getElementsByName('musictheory_' + name)[0] || null; }   // verborgen velden hebben geen id
        function setField(name, value) {
            var el = field(name);
            if (!el || value === null || value === undefined) { return; }
            if (el.tagName === 'SELECT') {
                var ok = false, i;
                for (i = 0; i < el.options.length; i++) { if (el.options[i].value === String(value)) { ok = true; } }
                if (!ok) { return false; }
            }
            el.value = String(value);
            el.dispatchEvent(new w.Event('change', {bubbles: true}));
            return true;
        }
        function allowedTs() {
            var sel = field('timesignature'), out = [], i;
            if (!sel || !sel.options) { return null; }
            for (i = 0; i < sel.options.length; i++) { out.push(sel.options[i].value); }
            return out;
        }
        function firstBarNr() { var f = field('firstbar'); return f ? (parseInt(f.value, 10) || 1) : 1; }
        /** Maatwisselingen overnemen (of wissen): de lijst "Maatwisselingen toevoegen" in het formulier. */
        function applyMeter(out, notes) {
            var spec = out.rooster || '', api = w.qtypeSolfegeMeter, hid = doc.getElementsByName('musictheory_meterchanges')[0], chk = field('showmeter');
            if (!hid) { return; }
            if (api && api.setSpec) { api.setSpec(spec); }
            else {
                hid.value = spec;
                if (chk) { chk.checked = !!spec; chk.dispatchEvent(new w.Event('change', {bubbles: true})); }
            }
            if (spec) { notes.push({key: 'w_meterchange', a: spec}); }
        }
        /** Toonsoortwisselingen overnemen (of wissen): de lijst "Modulatie toevoegen". */
        function applyKeys(out, notes) {
            var spec = out.keySpec || '', api = w.qtypeSolfegeKeys;
            if (!api || !api.setSpec || !doc.getElementsByName('musictheory_keychanges')[0]) { return; }
            api.setSpec(spec);
            if (spec) { notes.push({key: 'w_keychange', a: spec}); }
        }
        /** Tempowisselingen overnemen (of wissen): de lijst "Tempowisselingen toevoegen"; de tempi staan in kwartnoten per minuut. */
        function applyTempo(out, notes) {
            var spec = out.tempoSpec || '', api = w.qtypeSolfegeTempo;
            if (!api || !api.setSpec || !doc.getElementsByName('musictheory_tempochanges')[0]) { return; }
            api.setSpec(spec);
            if (spec) { notes.push({key: 'w_tempochange', a: spec}); }
        }
        /** Opmaat overnemen (of wissen als het stuk er geen heeft): lengte, vinkje en einde van het stuk. */
        function applyPickup(out, notes) {
            var pkField = doc.getElementsByName('musictheory_pickup')[0], pkChk = field('showpickup'), pkEnd = field('pickupend');
            if (!pkField) { return; }
            pkField.value = String(out.pickup || 0);
            if (pkEnd) { pkEnd.checked = !!out.pickupEnd; }
            if (pkChk) { pkChk.checked = out.pickup > 0; pkChk.dispatchEvent(new w.Event('change', {bubbles: true})); }
            pkField.dispatchEvent(new w.Event('change', {bubbles: true}));
            if (out.pickup > 0) { notes.push({key: 'w_pickup', a: out.pickup}); }
            if (out.pickupEnd) { notes.push({key: 'w_pickupend'}); }
        }
        function show(kind, text, list) {
            msg.innerHTML = '';
            var p = doc.createElement('div');
            p.className = 'alert alert-' + kind + ' mb-1 py-1 px-2';
            p.textContent = text;
            msg.appendChild(p);
            if (list && list.length) {
                var ul = doc.createElement('ul');
                ul.className = 'small mb-0';
                list.forEach(function(wn) {
                    var li = doc.createElement('li');
                    li.textContent = fmt(S[wn.key], wn.a, wn.b);
                    ul.appendChild(li);
                });
                msg.appendChild(ul);
            }
        }

        function handle(f) {
            var ext = (f.name.split('.').pop() || '').toLowerCase(), rd = new w.FileReader();
            rd.onerror = function() { show('danger', S.e_read); };
            rd.onload = function() {
                var buf = rd.result, prom;
                if (cfg.poly) {
                    var tsv = (field('timesignature') || {}).value || '4/4';
                    importPoly(ext, buf, {ts: tsv, first: nums[0].value, count: nums[1].value, allowedTs: allowedTs(), firstbar: firstBarNr()}).then(function(out) {
                        var notes = [];
                        if (setField('timesignature', out.ts) === false) { notes.push({key: 'w_meter', a: out.ts}); }
                        setField('key', out.key);
                        setField('measurecount', out.measures);
                        if (out.tempo) { setField('tempounit', 'q'); setField('abctempo', out.tempo); }   // het tempo uit het bestand is in kwartnoten
                        setField('polyclefs', out.clefs.join(','));
                        applyPickup(out, notes);
                        applyMeter(out, notes);
                        applyKeys(out, notes);
                        applyTempo(out, notes);
                        ta.value = out.voices.map(function(b, k) { return 'V:' + (k + 1) + '\n' + b; }).join('\n');
                        var br = field('polybrace');
                        if (br) { br.checked = out.brace; br.dispatchEvent(new w.Event('change', {bubbles: true})); }
                        ta.dispatchEvent(new w.Event('change', {bubbles: true}));
                        var all = out.warnings.concat(notes);
                        show(all.length ? 'warning' : 'success', fmt(S.poly_done, out.voices.length, out.measures), all);
                    }).catch(function(e) {
                        var m = e && e.message, key = 'e_generic';
                        if (m === 'xml') { key = 'e_xml'; } else if (m === 'midi' || m === 'smpte') { key = 'e_midi'; }
                        else if (m === 'nonotes') { key = 'e_nonotes'; } else if (m === 'zip' || m === 'nodecompress') { key = 'e_zip'; }
                        else if (m === 'nomeasures') { key = 'e_nomeasures'; }
                        show('danger', S[key] || S.e_generic);
                        if (w.console) { w.console.error('poly import', e); }
                    });
                    return;
                }
                try {
                    if (ext === 'mid' || ext === 'midi') {
                        prom = Promise.resolve(parseMidi(buf));
                    } else if (ext === 'mxl') {
                        prom = mxlToXml(buf).then(parseMusicXml);
                    } else if (ext === 'mscz') {
                        prom = mxlToXml(buf).then(parseMuseScore);
                    } else if (ext === 'mscx') {
                        prom = Promise.resolve(parseMuseScore(new w.TextDecoder('utf-8').decode(buf)));
                    } else {
                        prom = Promise.resolve(parseMusicXml(new w.TextDecoder('utf-8').decode(buf)));
                    }
                } catch (e) {
                    prom = Promise.reject(e);
                }
                prom.then(function(score) {
                    var ts = (field('timesignature') || {}).value || '4/4';
                    var out = build(score, {ts: ts, melodic: !!cfg.melodic, first: nums[0].value, count: nums[1].value, allowedTs: allowedTs(), firstbar: firstBarNr()});
                    var notes = [];
                    if (setField('timesignature', out.ts) === false) { notes.push({key: 'w_meter', a: out.ts}); }
                    setField('key', out.key);
                    setField('measurecount', out.measures);
                    if (out.tempo) { setField('tempounit', 'q'); setField('abctempo', out.tempo); }   // het tempo uit het bestand is in kwartnoten
                    if (cfg.melodic) { setField('pitchlow', out.low); setField('pitchhigh', out.high); }
                    applyPickup(out, notes);   // eerst opmaat en aantal maten, dan pas de tekst, zodat de lengte bij het bijwerken klopt
                    applyMeter(out, notes);
                    applyKeys(out, notes);
                    applyTempo(out, notes);
                    // Komen er toevallige tekens (buiten de toonsoort) in het stuk voor, dan moet de leerling ze kunnen invoeren.
                    var accChk = field('allowaccidentals');
                    if (cfg.melodic && accChk && /[\^_=]/.test(out.body) && !accChk.checked) {
                        accChk.checked = true;
                        accChk.dispatchEvent(new w.Event('change', {bubbles: true}));
                        notes.push({key: 'w_accidentals'});
                    }
                    ta.value = out.body;
                    ta.dispatchEvent(new w.Event('change', {bubbles: true}));
                    show(out.warnings.length || notes.length ? 'warning' : 'success',
                         fmt(S.done, out.measures, out.ts + (cfg.melodic ? ', ' + out.key : '')), out.warnings.concat(notes));
                }).catch(function(e) {
                    var m = e && e.message, key = 'e_generic';
                    if (m === 'xml') { key = 'e_xml'; } else if (m === 'midi' || m === 'smpte') { key = 'e_midi'; }
                    else if (m === 'nonotes') { key = 'e_nonotes'; } else if (m === 'zip' || m === 'nodecompress') { key = 'e_zip'; }
                    else if (m === 'nomeasures') { key = 'e_nomeasures'; }
                    show('danger', S[key] || S.e_generic);
                    if (w.console) { w.console.error('solfege import', e); }
                });
            };
            rd.readAsArrayBuffer(f);
        }
        file.addEventListener('change', function() {
            if (file.files && file.files[0]) { handle(file.files[0]); }
        });
    }

    w.qtypeSolfegeImport = {init: init, parseMusicXml: parseMusicXml, parseMidi: parseMidi, listStreams: listStreams, importPoly: importPoly, parseMuseScore: parseMuseScore, listMuseStreams: listMuseStreams, build: build, mxlToXml: mxlToXml,
                            _test: {transposeBody: transposeBody, writeBody: writeBody, midiToMeasures: midiToMeasures}};
}(window));
