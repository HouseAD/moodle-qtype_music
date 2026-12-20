/**
 * Modulatie (toonsoortwissel per maat) in het bewerkformulier: het vinkje "Modulatie toevoegen" onder "Toonsoort" opent een lijst
 * "vanaf maat N: toonsoort". Opslag in het verborgen veld musictheory_keychanges als "3:G;5:none" (none = geen toonsoort).
 * Maatnummers zijn die van de leerling; maat 1 heeft de toonsoort van het hoofdveld; een wissel begint altijd bij een maatstreep.
 */
(function(w) {
    'use strict';

    function el(tag, text, parent) {
        var e = document.createElement(tag);
        if (text) { e.textContent = text; }
        if (parent) { parent.appendChild(e); }
        return e;
    }

    function init(cfg) {
        var host = document.getElementById('musictheory_key_editor');
        var hidden = document.getElementsByName('musictheory_keychanges')[0];
        var chk = document.getElementById('id_musictheory_showkeychanges');
        var mainKey = document.getElementById('id_musictheory_key');
        if (!host || !hidden || !chk || !mainKey) { return; }
        var S = cfg.strings || {};
        var rowOf = function(n) { return n.closest('.fitem') || n.closest('.form-group') || n.parentNode; };
        function fld(n) { return document.getElementById('id_musictheory_' + n) || document.getElementsByName('musictheory_' + n)[0] || null; }
        function firstBar() { var f = fld('firstbar'), v = parseInt(f ? f.value : '1', 10); return isNaN(v) ? 1 : v; }
        function count() { var f = fld('measurecount'); return parseInt(f ? f.value : '1', 10) || 1; }

        var rows = [];
        function parse(text) {
            rows = [];
            String(text || '').split(';').forEach(function(p) {
                var m = /^\s*(\d+):(\S+)\s*$/.exec(p);
                if (m) { rows.push({from: parseInt(m[1], 10), key: m[2]}); }
            });
        }
        function serialise() { return rows.map(function(r) { return r.from + ':' + r.key; }).join(';'); }
        function save() {
            hidden.value = chk.checked ? serialise() : '';
            hidden.dispatchEvent(new w.Event('change', {bubbles: true}));
        }
        function bad(r, i) {
            var lo = firstBar() + 1, hi = firstBar() + count() - 1;
            if (isNaN(r.from) || r.from < lo || r.from > hi) { return S.key_bad_range || ''; }
            if (i > 0 && !isNaN(rows[i - 1].from) && r.from <= rows[i - 1].from) { return S.key_bad_order || ''; }
            return '';
        }
        function btn(label, fn, disabled, title) {
            var b = el('button', label);
            b.type = 'button';
            b.className = 'btn btn-outline-secondary btn-sm';
            b.style.marginLeft = '4px';
            if (title) { b.title = title; b.setAttribute('aria-label', title); }
            b.disabled = !!disabled;
            b.addEventListener('click', function(e) { e.preventDefault(); fn(); });
            return b;
        }
        // Eerst majeur, mineur of geen toonsoort kiezen; daarna pas de toonsoorten van die soort tonen.
        var MAJOR = ['Cb', 'Gb', 'Db', 'Ab', 'Eb', 'Bb', 'F', 'C', 'G', 'D', 'A', 'E', 'B', 'F#', 'C#'];
        var MINOR = ['Abm', 'Ebm', 'Bbm', 'Fm', 'Cm', 'Gm', 'Dm', 'Am', 'Em', 'Bm', 'F#m', 'C#m', 'G#m', 'D#m', 'A#m'];
        function typeOf(k) { return k === 'none' ? 'none' : (/m$/.test(k) ? 'minor' : 'major'); }
        function select(opts, value, onchange) {
            var s = el('select'), i, o;
            s.className = 'custom-select';
            s.style.width = 'auto';
            for (i = 0; i < opts.length; i++) {
                o = el('option', opts[i][1], s);
                o.value = opts[i][0];
            }
            s.value = value;
            s.addEventListener('change', function() { onchange(s.value); });
            return s;
        }
        /** Houdt de voortekens gelijk bij het wisselen van soort: G <=> Em (de parallelle toonsoort met dezelfde voortekens). */
        function relative(k, to) {
            var i = (to === 'minor' ? MAJOR : MINOR).indexOf(k);
            return i < 0 ? (to === 'minor' ? 'Am' : 'C') : (to === 'minor' ? MINOR : MAJOR)[i];
        }
        function keySelect(value, onchange) {
            var wrap = el('span'), type = typeOf(value);
            wrap.style.cssText = 'display:inline-flex;gap:8px;align-items:center';
            wrap.appendChild(select([['major', S.key_major || 'Major'], ['minor', S.key_minor || 'Minor'], ['none', S.key_none || 'No key']], type, function(t) {
                onchange(t === 'none' ? 'none' : (type === 'none' ? (t === 'minor' ? 'Am' : 'C') : relative(value, t)));
            }));
            if (type !== 'none') {
                wrap.appendChild(select((type === 'minor' ? MINOR : MAJOR).map(function(k) { return [k, k]; }), value, onchange));
            }
            return wrap;
        }
        function render() {
            host.innerHTML = '';
            host.style.borderLeft = '3px solid #0f6cbf';
            host.style.paddingLeft = '12px';
            var hasNone = false;
            rows.forEach(function(r, i) {
                var line = el('div'), inp = el('input'), err = bad(r, i);
                line.style.cssText = 'display:flex;align-items:center;gap:8px;margin:4px 0;flex-wrap:wrap';
                line.appendChild(document.createTextNode(S.key_from || 'from bar'));
                inp.type = 'number';
                inp.className = 'form-control';
                inp.style.cssText = 'width:5.5em;display:inline-block' + (err ? ';border-color:#ca3120' : '');
                inp.value = isNaN(r.from) ? '' : r.from;
                if (err) { inp.title = err; }
                inp.addEventListener('change', function() { r.from = parseInt(inp.value, 10); save(); render(); });
                line.appendChild(inp);
                line.appendChild(keySelect(r.key, function(v) { r.key = v; save(); render(); }));
                line.appendChild(btn('\u2191', function() { if (i > 0) { rows.splice(i - 1, 0, rows.splice(i, 1)[0]); save(); render(); } }, i === 0, S.key_up));
                line.appendChild(btn('\u2193', function() { if (i < rows.length - 1) { rows.splice(i + 1, 0, rows.splice(i, 1)[0]); save(); render(); } }, i === rows.length - 1, S.key_down));
                line.appendChild(btn('\u2715', function() { rows.splice(i, 1); save(); render(); }, false, S.key_delete));
                if (err) { var m = el('span', err); m.style.cssText = 'color:#ca3120;font-size:90%'; line.appendChild(m); }
                host.appendChild(line);
                if (r.key === 'none') { hasNone = true; }
            });
            host.appendChild(btn(S.key_add || '+ Add', function() {
                var last = rows.length ? rows[rows.length - 1] : null;
                rows.push({from: last && !isNaN(last.from) ? last.from + 1 : firstBar() + 1, key: last ? last.key : mainKey.value});
                save();
                render();
            }));
            var hint = el('div', S.key_hint);
            hint.className = 'text-muted small';
            hint.style.marginTop = '6px';
            host.appendChild(hint);
            if (hasNone && S.key_warn_none) {
                var warn = el('div', S.key_warn_none);
                warn.className = 'alert alert-warning py-1 px-2 mt-2 mb-0 small';
                host.appendChild(warn);
            }
        }
        function sync() { host.style.display = chk.checked ? '' : 'none'; }

        parse(hidden.value);
        if (hidden.value) { chk.checked = true; }
        var memory = '';
        // Voor de import en de editor: de lijst van buiten vervangen (leeg = vinkje uit).
        w.qtypeSolfegeKeys.setSpec = function(text) {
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
        ['firstbar', 'measurecount', 'key'].forEach(function(n) {
            var e = fld(n);
            if (e) { e.addEventListener('change', render); }
        });
        void rowOf;
        sync();
        render();
    }

    w.qtypeSolfegeKeys = {init: init};
}(window));
