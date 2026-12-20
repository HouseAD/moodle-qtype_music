/* Expert-instellingen in het docentformulier (Ritme, Melodie, meerstemmig, Playback en check).
 * Het vinkje "Expert-instellingen" staat onder het tempo. Uit: de expert-opties zijn verborgen en de standaardwaarden gelden.
 * Aan: de opties staan op hun eigen plek. Een vraag die al een expert-instelling gebruikt zet het vinkje zelf aan, en het
 * vinkje kan dan niet uit (anders zou er iets verdwijnen dat de vraag gebruikt). De laatste keuze wordt per account onthouden. */
(function() {
    'use strict';
    var w = window, d = document;

    function el(n) { return d.getElementById('id_musictheory_' + n); }
    function row(e) { return e ? (e.closest('.fitem') || e.closest('.form-group') || e.parentNode) : null; }

    function init(cfg) {
        setTimeout(function() { start(cfg); }, 60);   // na de andere editors (die o.a. de tempo-eenheid opnieuw tekenen)
    }

    function start(cfg) {
        var box = el('expert'), note, hidden = [], viewOnly = [], checks = [], names = cfg.names || {};
        if (!box) { return; }

        // Een plek voor de melding onder het vinkje.
        note = d.createElement('div');
        note.className = 'text-warning small';
        note.style.cssText = 'display:none;margin-top:2px';
        note.setAttribute('role', 'alert');
        box.parentNode.appendChild(note);

        function unitHost() {
            var u = el('tempounit');
            return u && u.nextSibling && u.nextSibling.nodeType === 1 && u.nextSibling.tagName === 'DIV' ? u.nextSibling : null;
        }
        function add(list, e) { if (e) { list.push(e); } }

        // Opties die verdwijnen (de rij van het formulier) en de voorwaarde waarop ze "in gebruik" zijn (niet de standaardwaarde).
        function setup() {
            var n;
            [['firstbar', function(e) { return String(e.value).trim() !== '1' && String(e.value).trim() !== ''; }],
             ['showpickup', function(e) { return e.checked; }],
             ['showmeter', function(e) { return e.checked; }],
             ['showkeychanges', function(e) { return e.checked; }],
             ['showtempochanges', function(e) { return e.checked; }],
             ['swing', function(e) { return String(e.value) !== '0'; }],
             ['tuplets', function(e) { return e.checked; }]].forEach(function(x) {
                var e = el(x[0]);
                if (!e) { return; }
                add(hidden, row(e));
                checks.push({name: x[0], el: e, used: x[1]});
            });
            // De overige tempo-eenheid: de standaard is de eerste keuze (die van de maatsoort).
            var u = el('tempounit');
            if (u) {
                checks.push({name: 'tempounit', el: u, used: function(e) { return e.options.length > 0 && e.value !== e.options[0].value; }});
            }
            add(hidden, row(el('pickupend')));
            // Alleen weergave-keuzes: bij uitzetten worden ze ook uitgezet.
            ['showupload', 'showabc'].forEach(function(nm) {
                var e = el(nm);
                if (e) { add(hidden, row(e)); viewOnly.push(e); }
            });
            n = 0;
        }

        function usedList() {
            return checks.filter(function(c) { return c.used(c.el); }).map(function(c) { return names[c.name] || c.name; });
        }
        function setVisible(on) {
            var host = unitHost();
            hidden.forEach(function(r) { r.style.display = on ? '' : 'none'; });
            if (host) { host.style.display = on ? 'inline-flex' : 'none'; }
        }
        function apply(on) {
            if (!on) {
                viewOnly.forEach(function(e) {
                    if (e.checked) { e.checked = false; e.dispatchEvent(new w.Event('change', {bubbles: true})); }
                });
            }
            setVisible(on);
        }
        function save(on) {
            if (!cfg.url) { return; }
            try {
                var body = new URLSearchParams();
                body.append('sesskey', cfg.sesskey);
                body.append('value', on ? '1' : '0');
                fetch(cfg.url, {method: 'POST', body: body, credentials: 'same-origin'});
            } catch (e) { /* onthouden is een gemak, geen vereiste */ }
        }

        setup();
        // Opent een vraag die al een expert-instelling gebruikt: het vinkje gaat aan (de voorkeur blijft ongewijzigd).
        // De waarden van de editors worden pas na het laden ingevuld: dus ook nog even later kijken.
        function force() {
            if (!box.checked && usedList().length) { box.checked = true; apply(true); }
        }
        apply(box.checked);
        force();
        setTimeout(force, 300);
        setTimeout(force, 1200);

        box.addEventListener('change', function() {
            var used;
            if (!box.checked) {
                used = usedList();
                if (used.length) {
                    box.checked = true;
                    note.textContent = String(cfg.inuse || '{$a}').replace('{$a}', used.join(', '));
                    note.style.display = 'block';
                    return;
                }
            }
            note.style.display = 'none';
            apply(box.checked);
            save(box.checked);
        });
    }

    w.qtypeSolfegeExpert = {init: init};
})();
