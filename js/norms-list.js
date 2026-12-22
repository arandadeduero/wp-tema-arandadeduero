/**
 * Lists of ordinances and regulations.
 *
 * The page content stays a plain list: `<li><a href="file.pdf">Title</a> — publicación en el BOP: <a>date (núm.)</a>, …</li>`
 * under each `<h2>`. This script adds a search box, links to the sections, a button for each PDF and folds the
 * older publications. Without JavaScript the list works as it is.
 */
(() => {
    'use strict';

    const content = document.querySelector('.entry-content');
    if (!content) return;

    const PAGES = [
        ['Ordenanzas', '/listado-completo-ordenanzas-fiscales-vigentes/'],
        ['Reglamentos', '/reglamentos/'],
    ];
    const DATE = /(\d{1,2})-(\d{1,2})-(\d{4})(?: \(núm\. \d+\))?/;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    };
    const plain = (text) =>
        text
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase();

    // Publications of a norm, newest first, or null if there is anything in the text that is not understood.
    const readPublications = (nodes) => {
        const items = [];
        let rest = '';
        nodes.forEach((node) => {
            if (node.nodeName === 'A') {
                items.push(node);
                return;
            }
            let text = node.textContent;
            let match;
            while ((match = text.match(DATE))) {
                items.push(document.createTextNode(match[0]));
                text = text.replace(match[0], ' ');
            }
            rest += text;
        });
        const known =
            /BOP/.test(rest) && !rest.replace(/publicaci(ón|ones) en el BOP|[—,.;:\s]/g, '');
        if (!known || !items.length || !items.every((item) => DATE.test(item.textContent)))
            return null;
        const key = (item) => {
            const [, day, month, year] = item.textContent.match(DATE);
            return Number(year) * 10000 + Number(month) * 100 + Number(day);
        };
        return items.sort((a, b) => key(b) - key(a));
    };

    const enhanceItem = (item) => {
        const link = item.querySelector(':scope > a');
        if (!link) return;
        const nested = [...item.children].filter((child) => /^[OU]L$/.test(child.nodeName));
        const nodes = [...item.childNodes].filter(
            (node) => node !== link && !nested.includes(node)
        );
        const publications = readPublications(nodes);
        const body = el('div', 'norm-body');
        link.classList.add('norm-title');
        body.append(link);

        if (publications) {
            nodes.forEach((node) => node.remove());
            const last = el('p', 'norm-meta', 'Última publicación en el BOP: ');
            last.append(publications[0]);
            body.append(last);
            if (publications.length > 1) {
                const details = el('details', 'norm-meta');
                details.append(
                    el('summary', '', `Publicaciones anteriores (${publications.length - 1})`)
                );
                const list = el('ul');
                publications.slice(1).forEach((publication) => {
                    const entry = el('li');
                    entry.append(publication);
                    list.append(entry);
                });
                details.append(list);
                body.append(details);
            }
        } else if (nodes.some((node) => node.textContent.trim())) {
            const note = el('p', 'norm-meta');
            note.append(...nodes);
            const first = note.firstChild;
            if (first.nodeType === Node.TEXT_NODE)
                first.textContent = first.textContent.replace(/^[\s—]+/, '');
            body.append(note);
        }

        // Same destination as the title: hidden from the keyboard and from screen readers, which already have it.
        const button = el('a', 'norm-pdf', 'Abrir PDF');
        button.href = link.href;
        button.tabIndex = -1;
        button.setAttribute('aria-hidden', 'true');

        item.classList.add('norm-item');
        item.prepend(body, button);
    };

    const sections = [...content.querySelectorAll(':scope > h2')]
        .map((heading) => ({ heading, list: heading.nextElementSibling }))
        .filter(({ list }) => list && /^[OU]L$/.test(list.nodeName));
    if (!sections.length) return;

    const jump = el('nav', 'norm-jump');
    jump.setAttribute('aria-label', 'Secciones');
    sections.forEach((section, index) => {
        const { heading, list } = section;
        // Before enhancing: the folded publications also are <li>.
        section.items = [...list.children].map((item) => ({
            item,
            text: plain(
                `${heading.textContent} ${[item, ...item.querySelectorAll('li')].map((li) => li.querySelector('a')?.textContent || '').join(' ')}`
            ),
            size: 1 + item.querySelectorAll('li').length,
        }));
        const all = [...list.querySelectorAll('li')];
        list.classList.add('norm-list');
        list.querySelectorAll('ol, ul').forEach((nested) => nested.classList.add('norm-list'));
        all.forEach(enhanceItem);

        heading.id = heading.id || `normas-${index + 1}`;
        section.jump = el('a');
        section.jump.href = `#${heading.id}`;
        jump.append(section.jump);
    });

    const tabs = el('nav', 'norm-tabs');
    tabs.setAttribute('aria-label', 'Normativa municipal');
    PAGES.forEach(([name, path]) => {
        const tab = el('a', '', name);
        tab.href = path;
        if (window.location.pathname === path) tab.setAttribute('aria-current', 'page');
        tabs.append(tab);
    });

    const search = el('search', 'norm-search');
    const label = el('label', '', 'Buscar una norma');
    label.htmlFor = 'norm-search-field';
    const field = el('input');
    field.type = 'search';
    field.id = 'norm-search-field';
    field.autocomplete = 'off';
    field.placeholder = 'Por ejemplo: agua, escuela, licencia';
    const status = el('p', 'norm-status');
    status.setAttribute('role', 'status');
    search.append(label, field);

    const filter = () => {
        const words = plain(field.value).split(/\s+/).filter(Boolean);
        let total = 0;
        sections.forEach(({ heading, list, items, jump: link }) => {
            let shown = 0;
            items.forEach(({ item, text, size }) => {
                item.hidden = !words.every((word) => text.includes(word));
                if (!item.hidden) shown += size;
            });
            heading.hidden = list.hidden = link.hidden = !shown;
            link.textContent = `${heading.textContent} (${shown})`;
            total += shown;
        });
        if (!words.length) status.textContent = `${total} documentos`;
        else if (total) status.textContent = `${total} ${total === 1 ? 'resultado' : 'resultados'}`;
        else status.textContent = 'No hay normas con esas palabras. Prueba con otra más corta.';
    };
    field.addEventListener('input', filter);

    content.querySelector(':scope > p')?.after(tabs);
    sections[0].heading.before(search, jump, status);
    filter();
})();
