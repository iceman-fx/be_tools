'use strict';
document.addEventListener('DOMContentLoaded', async () => {
    const cfg = window.rex?.be_tools?.tree;
    const shell = document.querySelector('.rex-shell');
    const main = document.querySelector('.rex-main');
    if (!cfg || !shell || !main || !window.mar10) return;

    const params = new URLSearchParams(location.search);
    const store = {
        get: (key) => { try { return localStorage.getItem('be_tools.tree.' + key); } catch { return null; } },
        set: (key, value) => { try { localStorage.setItem('be_tools.tree.' + key, value); } catch { /* egal */ } },
    };
    const element = (tag, cls, text) => {
        const el = document.createElement(tag);
        el.className = cls;
        if (text) el.textContent = text;
        return el;
    };

    // Kasten links, rechts oder über der Seite
    const panel = element('aside', 'bet-tree bet-tree-' + cfg.position + (cfg.fixed ? ' bet-tree-fixed' : ''));
    panel.setAttribute('aria-label', 'Strukturbaum');
    const card = element('div', 'rex-section bet-tree-card');
    const head = element('div', 'rex-section-header bet-tree-head');
    const title = element('a', 'bet-tree-title', 'Struktur');
    title.href = 'index.php?page=structure' + (params.has('language') ? '&language=' + encodeURIComponent(params.get('language')) : '');
    const toggle = element('button', 'bet-tree-toggle');
    toggle.type = 'button';
    head.append(title, toggle);
    const content = element('div', 'rex-section-body bet-tree-content');
    const search = element('input', 'rex-input bet-tree-search');
    search.type = 'search';
    search.placeholder = 'Name oder ID';
    search.setAttribute('aria-label', 'Im Strukturbaum suchen');
    const box = element('div', 'bet-tree-box' + (cfg.short ? ' bet-short' : ''));
    const status = element('p', 'bet-tree-status', 'Lädt …');
    status.setAttribute('role', 'status');
    if (cfg.search) content.append(search);
    content.append(status, box);
    card.append(head, content);
    panel.append(card);
    if (cfg.position === 'left') shell.insertBefore(panel, main);
    else if (cfg.position === 'right') shell.append(panel);
    else main.prepend(panel);

    const setClosed = (closed) => {
        panel.classList.toggle('bet-closed', closed);
        toggle.title = closed ? 'Strukturbaum öffnen' : 'Strukturbaum schließen';
        toggle.setAttribute('aria-label', toggle.title);
        toggle.setAttribute('aria-expanded', String(!closed));
        const icon = cfg.position === 'top' ? (closed ? 'down' : 'up') : ((cfg.position === 'left') === closed ? 'right' : 'left');
        toggle.innerHTML = '<i class="rex-icon fa-angles-' + icon + '" aria-hidden="true"></i>';
    };
    setClosed(store.get('closed') === '1');
    toggle.addEventListener('click', () => {
        const closed = !panel.classList.contains('bet-closed');
        setClosed(closed);
        store.set('closed', closed ? '1' : '0');
    });

    let data;
    try {
        const query = new URLSearchParams({ page: 'structure', 'rex-api-call': cfg.api });
        // ohne Angabe gilt die Startsprache; "0" lehnt der Core schon beim Start ab
        if (Number(params.get('language')) > 0) query.set('language', params.get('language'));
        const response = await fetch('index.php?' + query, { credentials: 'same-origin' });
        data = await response.json();
    } catch {
        status.textContent = 'Der Strukturbaum konnte nicht geladen werden.';
        return;
    }
    status.textContent = data.nodes.length ? '' : 'Keine Einträge.';

    const language = data.language;
    const url = (query) => 'index.php?' + new URLSearchParams(query);
    const openUrl = (d) => d.root
        ? url({ page: 'structure', category_id: 0, language })
        : d.cat
        ? url({ page: 'structure', category_id: d.id, language })
        : url({ page: 'content/edit', article_id: d.id, language, mode: 'edit' });

    const stored = () => { try { return new Set(JSON.parse(store.get('open') || '[]')); } catch { return new Set(); } };
    const open = cfg.persist ? stored() : new Set();
    const prepare = (list) => list.forEach((node) => {
        if (node.children) { node.expanded = open.has(node.key); prepare(node.children); }
    });
    prepare(data.nodes);

    // Symbole und eine Wurzel, damit die Gliederung auch bei wenigen Einträgen als Baum erkennbar ist
    const icons = (list) => list.forEach((node) => {
        // wie unter REDAXO 5: gefüllt = Kategorie mit Unterkategorien bzw. Startartikel, Umriss = ohne bzw. normaler Artikel
        const type = node.cat
            ? (node.sub ? 'fa-solid fa-folder' : 'fa-regular fa-folder')
            : (node.site ? 'fa-solid fa-house' : (node.start ? 'fa-solid fa-file-lines' : 'fa-regular fa-file-lines'));
        node.icon = 'rex-icon ' + type;
        if (node.children) icons(node.children);
    });
    icons(data.nodes);
    const source = data.nodes.length
        ? [{ key: 'root', title: 'Hauptebene', root: true, id: 0, online: true, rights: [], icon: 'rex-icon fa-globe', expanded: true, children: data.nodes }]
        : [];

    let searching = false;

    // Äste wie in einem klassischen Baum; die Bibliothek liefert je Ebene nur eine leere Zelle vor dem Symbol
    const connect = (node, elem) => {
        const chain = [];
        for (let n = node; n?.parent; n = n.parent) chain.unshift(n);
        // ein weiterer Eintrag darunter; bei der Suche zählen nur die sichtbaren
        const hasNext = (n) => n.parent.children.slice(n.parent.children.indexOf(n) + 1)
            .some((s) => !searching || s.match || s.subMatchCount);
        elem.querySelectorAll(':scope > i:not(.wb-icon)').forEach((cell, i) => {
            const child = chain[i + 1];
            const branch = i === chain.length - 2;
            const next = child ? hasNext(child) : false;
            cell.classList.toggle('bet-line', !branch && next);
            cell.classList.toggle('bet-tee', branch && next);
            cell.classList.toggle('bet-elbow', branch && !next);
            cell.classList.toggle('bet-stub', i === chain.length - 1 && i > 0 && cell.classList.contains('wb-indent'));
        });
    };
    const tree = new mar10.Wunderbaum({
        element: box,
        source,
        debugLevel: 1,
        rowHeightPx: 28,
        iconMap: { expanderExpanded: 'fa-solid fa-chevron-down', expanderCollapsed: 'fa-solid fa-chevron-right', expanderLazy: 'fa-solid fa-chevron-right' },
        filter: { mode: 'hide', autoExpand: true, highlight: true },
        expand: () => {
            if (searching || !cfg.persist) return;
            const keys = [];
            tree.visit((n) => { if (n.expanded && n.children) keys.push(n.key); });
            store.set('open', JSON.stringify(keys));
        },
        render: (e) => {
            const d = e.node.data;
            const row = e.nodeElem.closest('.wb-row');
            connect(e.node, e.nodeElem);
            row.classList.toggle('bet-offline', !d.online);
            row.classList.toggle('bet-start', !!d.start);
            row.title = d.root ? e.node.title : e.node.title + ' (ID ' + d.id + (d.online ? '' : ', offline') + ')';
            // offline nicht nur über Farbe: eigenes Zeichen, für Screenreader mit Text
            let off = e.nodeElem.querySelector('.bet-off');
            if (!d.online && !off) {
                off = element('span', 'bet-off');
                off.innerHTML = '<i class="rex-icon fa-solid fa-eye-slash" aria-hidden="true"></i><span class="rex-u-visually-hidden"> (offline)</span>';
                e.nodeElem.querySelector('.wb-title')?.before(off); // vor dem Namen: bleibt auch bei langen Namen sichtbar
            } else if (d.online && off) {
                off.remove();
            }
            if (cfg.showId && !d.root) {
                let id = e.nodeElem.querySelector('.bet-id');
                if (!id) { id = element('span', 'bet-id'); e.nodeElem.append(id); }
                id.textContent = '[' + d.id + ']';
            }
        },
        click: (e) => {
            if (e.info.region !== 'title') return;
            location.href = openUrl(e.node.data);
        },
        keydown: (e) => {
            const key = e.event.key;
            if (key === 'Enter') {
                // nach dem Laden der Seite gehört der Fokus wieder in den Baum
                store.set('refocus', String(Date.now()));
                location.href = openUrl(e.node.data);
                return false;
            }
            // Leertaste klappt auf und zu (Pfeil rechts/links ebenso), ohne die Seite zu laden
            if (key === ' ' && e.node.children) { e.node.setExpanded(!e.node.isExpanded()); return false; }
            if (cfg.menu && (key === 'ContextMenu' || (key === 'F10' && e.event.shiftKey))) {
                e.event.preventDefault();
                const rect = box.querySelector('.wb-row.wb-focus, .wb-row.wb-active')?.getBoundingClientRect() ?? box.getBoundingClientRect();
                showMenu(e.node, rect.left + 30, rect.bottom);
                return false;
            }
        },
    });

    // aktuelle Seite aufklappen und markieren
    if (cfg.active) {
        const article = params.get('article_id');
        const category = params.get('category_id');
        const key = Number(article) > 0 ? 'a' + article : (Number(category) > 0 ? 'c' + category : null);
        await tree.ready;
        const node = key && tree.findFirst((n) => n.key === key);
        if (node) {
            await node.makeVisible({ noAnimation: true });
            if (node.children) await node.setExpanded(true, { noAnimation: true });
            await node.setActive(true, { noEvents: true });
        }
    }

    if (Date.now() - Number(store.get('refocus') || 0) < 15000) {
        store.set('refocus', '0');
        box.focus({ preventScroll: true });
        tree.getActiveNode()?.setFocus();
    }

    let timer;
    const filter = () => {
        const term = search.value.trim();
        searching = term !== '';
        if (!searching) { tree.clearFilter(); status.textContent = ''; return; }
        const hits = /^\d+$/.test(term) ? tree.filterNodes((n) => n.data.id === Number(term), {}) : tree.filterNodes(term, {});
        status.textContent = hits ? hits + ' Treffer' : 'Keine Treffer.';
    };
    search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(filter, 200); });
    search.addEventListener('keydown', (e) => { if (e.key === 'Escape') { search.value = ''; clearTimeout(timer); filter(); } });

    if (!cfg.menu) return;
    const menu = element('div', 'bet-menu');
    menu.setAttribute('role', 'menu');
    menu.hidden = true;
    document.body.append(menu);
    const hide = () => { menu.hidden = true; };

    // Aktionen nach Rechten; der Server prüft sie beim Ausführen ohnehin selbst
    function entries(d) {
        const can = (right) => d.rights.includes(right);
        const go = (href) => () => { location.href = href; };
        const tab = (href) => () => window.open(href, '_blank', 'noopener');
        const confirmGo = (text, href) => () => { if (confirm(text)) location.href = href; };
        const base = { page: 'structure', category_id: d.parent, language };
        const list = [];
        if (d.root) {
            list.push(['Strukturverwaltung öffnen', go(openUrl(d)), 'fa-sitemap']);
        } else if (d.cat) {
            list.push(['In neuem Tab öffnen', tab(openUrl(d)), 'fa-arrow-up-right-from-square']);
            if (can('add')) list.push(['Kategorie anlegen', go(url({ page: 'structure', category_id: d.id, language, function: 'add_cat' })), 'fa-folder-plus']);
            if (can('addArt')) list.push(['Artikel anlegen', go(url({ page: 'structure', category_id: d.id, language, function: 'add_art' })), 'fa-file-circle-plus']);
            if (can('status')) list.push([d.online ? 'Offline schalten' : 'Online schalten', go(url({ ...base, 'category-id': d.id, ...data.actions.catStatus })), d.online ? 'fa-toggle-off' : 'fa-toggle-on']);
            if (can('edit')) list.push(['Eigenschaften', go(url({ ...base, edit_id: d.id, function: 'edit_cat' })), 'fa-gear']);
            if (can('delete')) list.push(['Löschen', confirmGo('Kategorie „' + d.title + '“ in allen Sprachen löschen?', url({ ...base, 'category-id': d.id, ...data.actions.catDelete })), 'fa-trash-can bet-danger']);
        } else {
            list.push(['Bearbeiten', go(openUrl(d)), 'fa-pen-to-square'], ['In neuem Tab öffnen', tab(openUrl(d)), 'fa-arrow-up-right-from-square']);
            if (d.preview) list.push(['Vorschau (Arbeitsversion)', tab(d.preview), 'fa-eye']);
            list.push(['Auf der Website ansehen', tab(d.url), 'fa-globe']);
            if (can('status') && !d.start) list.push([d.online ? 'Offline schalten' : 'Online schalten', go(url({ ...base, article_id: d.id, ...data.actions.artStatus })), d.online ? 'fa-toggle-off' : 'fa-toggle-on']);
            if (can('edit')) list.push(['Eigenschaften', go(url({ ...base, article_id: d.id, function: 'edit_art' })), 'fa-gear']);
            if (can('func')) list.push(['Funktionen', go(url({ page: 'content/functions', article_id: d.id, language })), 'fa-wrench']);
            if (can('delete') && !d.start) list.push(['Löschen', confirmGo('Artikel „' + d.title + '“ in allen Sprachen löschen?', url({ ...base, article_id: d.id, ...data.actions.artDelete })), 'fa-trash-can bet-danger']);
        }
        return list;
    }

    function showMenu(node, x, y) {
        const d = { ...node.data, title: node.title };
        menu.replaceChildren(...entries(d).map(([label, run, icon]) => {
            const item = element('button', '');
            const symbol = element('i', 'rex-icon ' + icon);
            symbol.setAttribute('aria-hidden', 'true');
            item.append(symbol, label);
            item.type = 'button';
            item.setAttribute('role', 'menuitem');
            item.addEventListener('click', () => { hide(); run(); });
            return item;
        }));
        menu.hidden = false;
        menu.style.left = Math.max(4, Math.min(x, innerWidth - menu.offsetWidth - 4)) + 'px';
        menu.style.top = Math.max(4, Math.min(y, innerHeight - menu.offsetHeight - 4)) + 'px';
        menu.querySelector('button')?.focus();
    }

    box.addEventListener('contextmenu', (event) => {
        const node = mar10.Wunderbaum.getNode(event);
        if (!node) return;
        event.preventDefault();
        showMenu(node, event.clientX, event.clientY);
    });
    menu.addEventListener('keydown', (e) => {
        const items = [...menu.children];
        const step = { ArrowDown: 1, ArrowUp: -1 }[e.key];
        if (step) { e.preventDefault(); items[(items.indexOf(document.activeElement) + step + items.length) % items.length].focus(); }
    });
    document.addEventListener('pointerdown', (e) => { if (!menu.contains(e.target)) hide(); });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        // mit der Tastatur geöffnet: der Fokus kehrt in den Baum zurück, statt auf der Seite verloren zu gehen
        const inMenu = !menu.hidden && menu.contains(document.activeElement);
        hide();
        if (inMenu) box.focus();
    });
    addEventListener('scroll', hide, { passive: true });
});
