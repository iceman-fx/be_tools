'use strict';
document.addEventListener('DOMContentLoaded', () => {
    const cfg = window.rex?.be_tools;
    if (!cfg) return;
    const body = document.body;
    const store = {
        get: (key) => { try { return localStorage.getItem('be_tools.' + key); } catch { return null; } },
        set: (key, value) => { try { localStorage.setItem('be_tools.' + key, value); } catch { /* z. B. privater Modus */ } },
    };
    const button = (cls, label, content) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.className = cls;
        el.title = label;
        el.setAttribute('aria-label', label);
        el.innerHTML = content;
        return el;
    };

    body.classList.toggle('bet-minsidebar', cfg.minSidebar);

    const nav = document.querySelector('.rex-sidebar');
    if (cfg.minNav && nav) {
        body.classList.add('bet-minnav');
        const pin = button('bet-pin', 'Navigation offen halten', '<i class="rex-icon fa-thumbtack" aria-hidden="true"></i>');
        const apply = (pinned) => { body.classList.toggle('bet-pinned', pinned); pin.setAttribute('aria-pressed', String(pinned)); };
        apply(store.get('pinned') === '1');
        pin.addEventListener('click', () => {
            const pinned = !body.classList.contains('bet-pinned');
            apply(pinned);
            store.set('pinned', pinned ? '1' : '0');
        });
        nav.querySelector('.rex-sidebar-inner')?.prepend(pin);
        // Beschriftungen einpacken, damit sie sich wie unter REDAXO 5 ausblenden lassen
        nav.querySelectorAll('.rex-sidebar-list a').forEach((link) => {
            link.title ||= link.textContent.trim();
            [...link.childNodes].filter((n) => n.nodeType === Node.TEXT_NODE && n.textContent.trim()).forEach((n) => {
                const label = document.createElement('span');
                label.className = 'bet-label';
                n.replaceWith(label);
                label.append(n);
            });
        });
    }

    document.querySelectorAll('.rex-sidebar-title').forEach((title) => {
        const list = title.nextElementSibling;
        const name = title.textContent.trim();
        if (!cfg.collapse.includes(name) || !list) return;
        const key = 'nav.' + name;
        // der Block mit der aktuellen Seite bleibt offen
        let open = store.get(key) === '1' || !!list.querySelector('[aria-current="page"]');
        const toggle = button('bet-collapse', name, '');
        toggle.textContent = name;
        title.replaceChildren(toggle);
        const apply = () => { list.classList.toggle('bet-closed', !open); toggle.setAttribute('aria-expanded', String(open)); };
        toggle.addEventListener('click', () => { open = !open; store.set(key, open ? '1' : '0'); apply(); });
        apply();
    });

    if (cfg.gotoTop) {
        const up = button('bet-top', 'Nach oben', '<i class="rex-icon fa-angle-up" aria-hidden="true"></i>');
        up.addEventListener('click', () => scrollTo({ top: 0, behavior: 'smooth' }));
        body.append(up);
        const show = () => up.classList.toggle('bet-show', scrollY > 275);
        addEventListener('scroll', show, { passive: true });
        show();
    }

    // Übergänge erst nach dem Aufbau, sonst fährt die Navigation bei jedem Seitenaufruf sichtbar ein
    requestAnimationFrame(() => requestAnimationFrame(() => body.classList.add('bet-ready')));

    // Zeitsteuerung: Uhr in die Kopfleiste des Blocks. Erst nach dem Laden, weil andere Addons die Leiste umbauen
    // und dabei fremde Knöpfe verlieren
    const placeTimers = () => document.querySelectorAll('form.bet-timer').forEach((form) => {
        const header = form.closest('.rex-section')?.querySelector('.rex-section-header');
        if (!header || header.querySelector('.bet-timer-toggle')) return;
        const toggle = button('rex-button bet-timer-toggle', 'Zeitsteuerung', '<i class="rex-icon rex-icon-cronjob" aria-hidden="true"></i>');
        toggle.dataset.betTimer = form.id;
        toggle.classList.toggle('bet-active', form.dataset.active === '1');
        toggle.setAttribute('aria-controls', form.id);
        const group = document.createElement('div');
        group.className = 'rex-button-group bet-timer-group';
        group.dataset.size = 'xs';
        group.append(toggle);
        (header.querySelector('.rex-section-options, .fluid-be-acts') ?? header).prepend(group);
    });
    if (document.readyState === 'complete') placeTimers();
    else addEventListener('load', placeTimers);

    // kein location.reload(): nach dem Anlegen oder Speichern eines Blocks ist die Seite das Ergebnis eines POST,
    // ein Neuladen schickte das Formular erneut ab und legte den Block doppelt an
    const reloadByGet = () => {
        const url = new URL(location.href);
        ['function', 'slice_id', 'module', 'save'].forEach((name) => url.searchParams.delete(name));
        url.hash = '';
        try { sessionStorage.setItem('be_tools.scroll', String(scrollY)); } catch { /* egal */ }
        location.replace(url.href);
    };
    try {
        const y = sessionStorage.getItem('be_tools.scroll');
        if (y !== null) {
            sessionStorage.removeItem('be_tools.scroll');
            addEventListener('load', () => scrollTo(0, Number(y)));
        }
    } catch { /* egal */ }

    // Formular ein-/ausblenden und ohne Neuladen der Seite speichern
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('.bet-timer-toggle');
        if (!toggle) return;
        event.preventDefault();
        const form = document.getElementById(toggle.dataset.betTimer);
        if (form) form.hidden = !form.hidden;
    });
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form.bet-timer');
        if (!form) return;
        event.preventDefault();
        event.stopPropagation();
        const result = form.querySelector('.bet-timer-result');
        result.textContent = 'Speichert …';
        try {
            const response = await fetch('index.php', { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
            const data = await response.json();
            if (!data.saved) throw new Error();
            result.textContent = 'Gespeichert';
            reloadByGet();
        } catch {
            result.textContent = 'Nicht gespeichert. Bitte Seite neu laden und erneut versuchen.';
        }
    }, true);
});
