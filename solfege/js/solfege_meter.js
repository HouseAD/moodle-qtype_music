/* Maatwisselingen in het docentformulier (vaste ritme- en melodievragen).
 * Bewaart een tekst als  5:3/4;9:*7/8,8/8@3-3-2  in het verborgen veld musictheory_meterchanges.
 * N = maatnummer zoals de leerling het ziet; "*" = herhalend patroon vanaf maat N. */
(function(w) {
    'use strict';
    function el(tag, cls, txt) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        if (txt !== undefined) { e.textContent = txt; }
        return e;
    }
    function init(cfg) {
        var host = document.getElementById('musictheory_meter_editor');
        var hidden = document.getElementsByName('musictheory_meterchanges')[0];
        var chk = document.getElementById('id_musictheory_showmeter');
        if (!host || !hidden || !chk) { return; }
        var S = cfg.strings;
        var rowOf = function(n) { return n.closest('.fitem') || n.closest('.form-group') || n.parentNode; };
        function fld(n) { return document.getElementById('id_musictheory_' + n); }
        function mainTs() { return fld('timesignature') ? fld('timesignature').value : '4/4'; }
        function firstBar() { var v = parseInt(fld('firstbar') ? fld('firstbar').value : '1', 10); return isNaN(v) ? 1 : v; }
        function count() { return parseInt(fld('measurecount') ? fld('measurecount').value : '1', 10) || 1; }

        // Model: mode 'free' (rows) of 'repeat' (from + items).
        var model = {mode: 'free', rows: [], from: 2, items: []};
        function parse(text) {
            var rows = [], rep = null;
            String(text || '').split(';').forEach(function(p) {
                p = p.trim();
                var m = /^(\d+):(\*?)(.+)$/.exec(p);
                if (!m) { return; }
                var items = m[3].split(',').map(function(it) {
                    var a = it.split('@');
                    return {ts: a[0].trim(), g: a[1] || ''};
                });
                if (m[2] === '*') { rep = {from: parseInt(m[1], 10), items: items}; }
                else { rows.push({from: parseInt(m[1], 10), ts: items[0].ts, g: items[0].g}); }
            });
            if (rep) { model.mode = 'repeat'; model.from = rep.from; model.items = rep.items; }
            else { model.mode = 'free'; model.rows = rows; }
        }
        function item(it) { return it.ts + (it.g ? '@' + it.g : ''); }
        function serialise() {
            if (model.mode === 'repeat') {
                if (!model.items.length) { return ''; }
                return model.from + ':*' + model.items.map(item).join(',');
            }
            return model.rows.map(function(r) { return r.from + ':' + item(r); }).join(';');
        }
        function validFrom(from, i, prev) {
            var lo = firstBar() + 1, hi = firstBar() + count() - 1;
            if (isNaN(from) || from < lo || from > hi) { return S.meter_bad_range; }
            if (prev !== null && from <= prev) { return S.meter_bad_order; }
            return '';
        }
        function save() {
            hidden.value = chk.checked ? serialise() : '';
            hidden.dispatchEvent(new w.Event('change', {bubbles: true}));
        }
        function tsSelect(value, onchange) {
            var s = el('select');
            cfg.timesignatures.forEach(function(t) {
                var o = el('option', '', t);
                o.value = t;
                s.appendChild(o);
            });
            s.value = value;
            s.addEventListener('change', function() { onchange(s.value); });
            return s;
        }
        function groupSelect(it, onchange) {
            var opts = cfg.groupings[it.ts] || [];
            if (!opts.length) { return null; }
            var s = el('select');
            opts.forEach(function(g) {
                var o = el('option', '', g.replace(/-/g, ' + '));
                o.value = g;
                s.appendChild(o);
            });
            s.value = it.g || cfg.defaultgroupings[it.ts] || opts[0];
            s.addEventListener('change', function() {
                it.g = (s.value === cfg.defaultgroupings[it.ts]) ? '' : s.value;
                onchange();
            });
            return s;
        }
        function btn(label, fn, disabled) {
            var b = el('button', 'btn btn-secondary btn-sm', label);
            b.type = 'button';
            b.style.marginLeft = '4px';
            b.disabled = !!disabled;
            b.addEventListener('click', function(e) { e.preventDefault(); fn(); });
            return b;
        }
        function render() {
            host.innerHTML = '';
            var modeRow = el('div');
            modeRow.style.marginBottom = '6px';
            modeRow.appendChild(el('span', '', S.meter_mode + ' '));
            var ms = el('select');
            [['free', S.meter_mode_free], ['repeat', S.meter_mode_repeat]].forEach(function(p) {
                var o = el('option', '', p[1]);
                o.value = p[0];
                ms.appendChild(o);
            });
            ms.value = model.mode;
            ms.addEventListener('change', function() {
                model.mode = ms.value;
                if (model.mode === 'repeat' && !model.items.length) {
                    model.from = firstBar() + 1;
                    model.items = [{ts: mainTs(), g: ''}];
                }
                save();
                render();
            });
            modeRow.appendChild(ms);
            host.appendChild(modeRow);
            if (model.mode === 'free') { renderFree(); } else { renderRepeat(); }
        }
        function fromInput(value, err, onchange) {
            var i = el('input');
            i.type = 'number';
            i.size = 4;
            i.style.width = '5em';
            i.value = isNaN(value) ? '' : value;
            if (err) { i.style.border = '2px solid #c00'; i.title = err; }
            i.addEventListener('change', function() { onchange(parseInt(i.value, 10)); });
            return i;
        }
        function renderFree() {
            var prev = null;
            model.rows.forEach(function(r, idx) {
                var line = el('div');
                line.style.marginBottom = '4px';
                line.appendChild(el('span', '', S.meter_from + ' '));
                var err = validFrom(r.from, idx, prev);
                prev = isNaN(r.from) ? prev : r.from;
                line.appendChild(fromInput(r.from, err, function(v) { r.from = v; save(); render(); }));
                line.appendChild(document.createTextNode(' '));
                line.appendChild(tsSelect(r.ts, function(v) { r.ts = v; r.g = ''; save(); render(); }));
                var g = groupSelect(r, function() { save(); });
                if (g) { line.appendChild(document.createTextNode(' ')); line.appendChild(g); }
                line.appendChild(btn('↑', function() { if (idx > 0) { var t = model.rows[idx - 1]; model.rows[idx - 1] = r; model.rows[idx] = t; save(); render(); } }, idx === 0));
                line.appendChild(btn('↓', function() { if (idx < model.rows.length - 1) { var t = model.rows[idx + 1]; model.rows[idx + 1] = r; model.rows[idx] = t; save(); render(); } }, idx === model.rows.length - 1));
                var del = btn('✕', function() { model.rows.splice(idx, 1); save(); render(); });
                del.title = S.meter_delete;
                line.appendChild(del);
                host.appendChild(line);
            });
            host.appendChild(btn(S.meter_add, function() {
                var last = model.rows.length ? model.rows[model.rows.length - 1] : null;
                var from = last && !isNaN(last.from) ? last.from + 1 : firstBar() + 1;
                model.rows.push({from: from, ts: last ? last.ts : mainTs(), g: ''});
                save();
                render();
            }));
        }
        function renderRepeat() {
            var line = el('div');
            line.style.marginBottom = '4px';
            line.appendChild(el('span', '', S.meter_from + ' '));
            line.appendChild(fromInput(model.from, validFrom(model.from, 0, null), function(v) { model.from = v; save(); render(); }));
            host.appendChild(line);
            model.items.forEach(function(it, idx) {
                var l = el('div');
                l.style.marginBottom = '4px';
                l.style.marginLeft = '2em';
                l.appendChild(tsSelect(it.ts, function(v) { it.ts = v; it.g = ''; save(); render(); }));
                var g = groupSelect(it, function() { save(); });
                if (g) { l.appendChild(document.createTextNode(' ')); l.appendChild(g); }
                var del = btn('✕', function() { if (model.items.length > 1) { model.items.splice(idx, 1); save(); render(); } }, model.items.length < 2);
                del.title = S.meter_pattern_remove;
                l.appendChild(del);
                host.appendChild(l);
            });
            host.appendChild(btn(S.meter_pattern_add, function() {
                model.items.push({ts: model.items.length ? model.items[model.items.length - 1].ts : mainTs(), g: ''});
                save();
                render();
            }));
            var h = el('div', 'text-muted', S.meter_pattern_hint);
            h.style.marginTop = '4px';
            host.appendChild(h);
        }
        function sync() {
            host.style.display = chk.checked ? '' : 'none';
        }
        parse(hidden.value);
        if (hidden.value) { chk.checked = true; }
        var memory = '';
        // Voor de import: de lijst vervangen (leeg = vinkje uit).
        w.qtypeSolfegeMeter.setSpec = function(text) {
            model = {mode: 'free', rows: [], from: 2, items: []};
            parse(text);
            memory = '';
            chk.checked = !!text;
            sync();
            render();
            save();
        };
        chk.addEventListener('change', function() {
            if (!chk.checked) { memory = serialise(); } else if (memory) { parse(memory); }
            sync();
            render();
            save();
        });
        ['firstbar', 'measurecount'].forEach(function(n) {
            var e = fld(n);
            if (e) { e.addEventListener('change', render); }
        });
        sync();
        render();
        void rowOf;
        initTempo(cfg);
        initLock();
    }

    // Bevat de opmaat ook het einde van het stuk (volledig stuk), dan begint de nummering bij 1.
    function initLock() {
        var pe = document.getElementById('id_musictheory_pickupend'), fb = document.getElementById('id_musictheory_firstbar');
        if (!pe || !fb) { return; }
        function apply() {
            if (pe.checked) {
                if (fb.value !== '1') { fb.value = '1'; fb.dispatchEvent(new w.Event('change', {bubbles: true})); }
                fb.readOnly = true;
            } else { fb.readOnly = false; }
        }
        pe.addEventListener('change', apply);
        apply();
    }

    // Tempo-eenheid naast het tempo: de eerste keuze is de standaard van de maatsoort; bij een andere eenheid blijft de snelheid gelijk.
    function initTempo(cfg) {
        var tempo = document.getElementById('id_musictheory_abctempo');
        var unit = document.getElementById('id_musictheory_tempounit');
        var ts = document.getElementById('id_musictheory_timesignature');
        if (!tempo || !unit) { return; }
        var len = function(u) { return (cfg.tempounits[u] || cfg.tempounits.q).len; };
        var quarter = (parseFloat(tempo.value) || 80) * len(unit.value) / 8;   // exacte snelheid in kwartnoten per minuut
        var cur = unit.value;
        function order() {
            var def = ts ? cfg.defaulttempounits[ts.value] : 'q', opts = [].slice.call(unit.options), i;
            opts.sort(function(a, b) { return (b.value === def ? 1 : 0) - (a.value === def ? 1 : 0); });
            for (i = 0; i < opts.length; i++) { unit.appendChild(opts[i]); }
        }
        function show() { tempo.value = String(Math.round(quarter * 8 / len(unit.value))); }
        tempo.addEventListener('change', function() { quarter = (parseFloat(tempo.value) || 80) * len(unit.value) / 8; });
        unit.addEventListener('change', function() { cur = unit.value; show(); });
        if (ts) {
            ts.addEventListener('change', function() {
                order();
                unit.value = cfg.defaulttempounits[ts.value] || 'q';
                cur = unit.value;
                show();
                tempo.dispatchEvent(new w.Event('change', {bubbles: true}));
            });
        }
        order();
        unit.value = cur;
        buildUnitButtons(unit, tempo, order, function(v) { cur = v; show(); });
    }

    // De eenheid als rij knoppen met dezelfde noot-plaatjes als de nootinvoer (afmetingen en stijl overgenomen); de namen eronder alleen
    // als "Namen van de notenwaarden onder de invoerknoppen tonen" aanstaat.
    var UNIT_DUR = {q: 8, e: 4, dq: 12, h: 16};
    function buildUnitButtons(unit, tempo, order, chosen) {
        var host = document.createElement('div'), S = w.qtypeSolfege;
        host.style.cssText = 'display:inline-flex;gap:4px;vertical-align:middle;margin-left:8px;align-items:flex-start';
        unit.style.display = 'none';
        unit.parentNode.insertBefore(host, unit.nextSibling);
        var lab = document.getElementById('id_musictheory_showlabels');
        function paint() {
            var i, k, b, on = !!(lab && lab.checked), cfg = {melodic: true, showLabels: on, imgbase: ''};
            host.innerHTML = '';
            // Vaste volgorde van klein naar groot: achtste, kwart, kwart met punt, halve (de keuzelijst zelf houdt de standaard van de maatsoort vooraan).
            var byKey = {}, seq = [];
            for (i = 0; i < unit.options.length; i++) { byKey[unit.options[i].value] = unit.options[i]; }
            ['e', 'q', 'dq', 'h'].forEach(function(x) { if (byKey[x]) { seq.push(byKey[x]); delete byKey[x]; } });
            Object.keys(byKey).forEach(function(x) { seq.push(byKey[x]); });
            for (i = 0; i < seq.length; i++) {
                k = seq[i].value;
                (function(key, name) {
                    b = S.iconButton(host, 'B' + (UNIT_DUR[key] || 8), name, function(ev) {
                        if (ev && ev.preventDefault) { ev.preventDefault(); }
                        unit.value = key;
                        chosen(key);
                        unit.dispatchEvent(new w.Event('change', {bubbles: true}));
                    }, {caption: name}, cfg);
                    b.title = name;
                    b.setAttribute('aria-label', name);
                    b.setAttribute('aria-pressed', unit.value === key ? 'true' : 'false');
                    if (unit.value === key) {
                        b.style.outline = '3px solid #0f6cbf';
                        b.style.outlineOffset = '1px';
                        b.style.position = 'relative';
                        b.style.zIndex = '2';
                        b.style.background = '#dcecfa';
                    }
                })(k, seq[i].textContent);
            }
        }
        unit.addEventListener('change', paint);
        // De volgorde (standaard eerst) verandert met de maatsoort: opnieuw tekenen.
        var ts = document.getElementById('id_musictheory_timesignature');
        if (ts) { ts.addEventListener('change', function() { setTimeout(paint, 0); }); }
        if (lab) { lab.addEventListener('change', paint); }
        paint();
    }
    w.qtypeSolfegeMeter = {init: init};
})(window);
