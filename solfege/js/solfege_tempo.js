/**
 * Tempowisselingen in het bewerkformulier: het vinkje "Tempowisselingen toevoegen" onder "Tempo" opent een lijst
 * "vanaf maat N: tempo". Opslag in het verborgen veld musictheory_tempochanges als "3:100;5:60" (tempo in de eenheid van het hoofdtempo).
 * Maatnummers zijn die van de leerling; maat 1 heeft het tempo van het hoofdveld; een wissel begint altijd bij een maatstreep.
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
        var host = document.getElementById('musictheory_tempo_editor');
        var hidden = document.getElementsByName('musictheory_tempochanges')[0];
        var chk = document.getElementById('id_musictheory_showtempochanges');
        if (!host || !hidden || !chk) { return; }
        var S = cfg.strings || {};
        function fld(n) { return document.getElementById('id_musictheory_' + n) || document.getElementsByName('musictheory_' + n)[0] || null; }
        function firstBar() { var f = fld('firstbar'), v = parseInt(f ? f.value : '1', 10); return isNaN(v) ? 1 : v; }
        function count() { var f = fld('measurecount'); return parseInt(f ? f.value : '1', 10) || 1; }
        function mainTempo() { var f = fld('abctempo'), v = parseInt(f ? f.value : '80', 10); return isNaN(v) ? 80 : v; }
        /** Naam van de eenheid van het hoofdtempo (kwartnoot, achtste, ...), zoals in het keuzemenu. */
        function unitLabel() {
            var u = fld('tempounit');
            return (u && u.options && u.selectedIndex >= 0) ? u.options[u.selectedIndex].textContent : (S.tempo_unit_q || '');
        }
        function unitKey() { var u = fld('tempounit'); return u && u.value ? u.value : 'q'; }
        function quarter(v) { return v * ({q: 8, e: 4, dq: 12, h: 16}[unitKey()] || 8) / 8; }

        var rows = [];
        function parse(text) {
            rows = [];
            String(text || '').split(';').forEach(function(p) {
                var m = /^\s*(\d+):(\d+)\s*$/.exec(p);
                if (m) { rows.push({from: parseInt(m[1], 10), tempo: parseInt(m[2], 10)}); }
            });
        }
        function serialise() { return rows.map(function(r) { return r.from + ':' + r.tempo; }).join(';'); }
        function save() {
            hidden.value = chk.checked ? serialise() : '';
            hidden.dispatchEvent(new w.Event('change', {bubbles: true}));
        }
        function bad(r, i) {
            var lo = firstBar() + 1, hi = firstBar() + count() - 1;
            if (isNaN(r.from) || r.from < lo || r.from > hi) { return S.tempo_bad_range || ''; }
            if (i > 0 && !isNaN(rows[i - 1].from) && r.from <= rows[i - 1].from) { return S.tempo_bad_order || ''; }
            return '';
        }
        function badTempo(r) {
            var q = quarter(r.tempo);
            return (isNaN(q) || q < 30 || q > 240) ? (S.tempo_bad_value || '') : '';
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
        function numberInput(value, err, onchange) {
            var inp = el('input');
            inp.type = 'number';
            inp.className = 'form-control';
            inp.style.cssText = 'width:5.5em;display:inline-block' + (err ? ';border-color:#ca3120' : '');
            inp.value = isNaN(value) ? '' : value;
            if (err) { inp.title = err; }
            inp.addEventListener('change', function() { onchange(parseInt(inp.value, 10)); });
            return inp;
        }
        function render() {
            host.innerHTML = '';
            host.style.borderLeft = '3px solid #0f6cbf';
            host.style.paddingLeft = '12px';
            rows.forEach(function(r, i) {
                var line = el('div'), err = bad(r, i), err2 = badTempo(r);
                line.style.cssText = 'display:flex;align-items:center;gap:8px;margin:4px 0;flex-wrap:wrap';
                line.appendChild(document.createTextNode(S.tempo_from || 'from bar'));
                line.appendChild(numberInput(r.from, err, function(v) { r.from = v; save(); render(); }));
                line.appendChild(numberInput(r.tempo, err2, function(v) { r.tempo = v; save(); render(); }));
                line.appendChild(document.createTextNode('(' + unitLabel() + ')'));
                line.appendChild(btn('\u2191', function() { if (i > 0) { rows.splice(i - 1, 0, rows.splice(i, 1)[0]); save(); render(); } }, i === 0, S.tempo_up));
                line.appendChild(btn('\u2193', function() { if (i < rows.length - 1) { rows.splice(i + 1, 0, rows.splice(i, 1)[0]); save(); render(); } }, i === rows.length - 1, S.tempo_down));
                line.appendChild(btn('\u2715', function() { rows.splice(i, 1); save(); render(); }, false, S.tempo_delete));
                if (err || err2) { var m = el('span', err || err2); m.style.cssText = 'color:#ca3120;font-size:90%'; line.appendChild(m); }
                host.appendChild(line);
            });
            host.appendChild(btn(S.tempo_add || '+ Add', function() {
                var last = rows.length ? rows[rows.length - 1] : null;
                rows.push({from: last && !isNaN(last.from) ? last.from + 1 : firstBar() + 1, tempo: last && !isNaN(last.tempo) ? last.tempo : mainTempo()});
                save();
                render();
            }));
            var hint = el('div', S.tempo_hint);
            hint.className = 'text-muted small';
            hint.style.marginTop = '6px';
            host.appendChild(hint);
        }
        function sync() {
            host.style.display = chk.checked ? '' : 'none';
        }

        parse(hidden.value);
        if (hidden.value) { chk.checked = true; }
        var memory = '';
        // Voor de import en de editor: de lijst van buiten vervangen (leeg = vinkje uit).
        w.qtypeSolfegeTempo.setSpec = function(text) {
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
        ['firstbar', 'measurecount', 'tempounit'].forEach(function(n) {
            var e = fld(n);
            if (e) { e.addEventListener('change', render); }
        });
        sync();
        render();
    }

    w.qtypeSolfegeTempo = {init: init};
}(window));
