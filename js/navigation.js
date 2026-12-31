/**
 * Main menu: the panel of phones and the submenus of every screen.
 *
 * An open submenu has the class `is-open` on its item, whatever opened it: the mouse (hover), a tap or the keyboard (its button).
 * Escape, a click outside and moving the focus away close it. Without JavaScript the CSS opens them with :hover and :focus-within.
 */

(() => {
    'use strict';

    const nav = document.getElementById('site-navigation');
    if (!nav) return {};

    const toggle = nav.querySelector('button');
    if (!toggle) return {};

    const menu = nav.querySelector('ul');
    if (!menu) {
        toggle.hidden = true;
        return {};
    }

    // Ensure menu has correct class
    menu.classList.add('nav-menu');

    // Phone layout (the same breakpoint as the CSS): the menu is a stacked panel with accordion submenus.
    const phone = window.matchMedia('(max-width: 767px)');

    const setOpen = (item, open) => {
        item.classList.toggle('is-open', open);
        item.querySelector(':scope > .submenu-toggle')?.setAttribute('aria-expanded', String(open));
    };
    // Only one submenu open at a time.
    const openOnly = (item) => {
        Array.from(item.parentNode.children).forEach((sibling) =>
            setOpen(sibling, sibling === item)
        );
    };
    const closeSubmenus = () =>
        menu.querySelectorAll('.is-open').forEach((item) => setOpen(item, false));
    const closeMenu = () => {
        nav.classList.remove('toggled');
        toggle.setAttribute('aria-expanded', 'false');
        closeSubmenus();
    };

    const labelTemplate = nav.dataset.submenuLabel || '%s';
    menu.querySelectorAll('.menu-item-has-children').forEach((item) => {
        const link = item.querySelector(':scope > a');
        if (!link) return;

        // One button per item with children, so the link itself still goes to its page.
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'submenu-toggle';
        button.setAttribute('aria-expanded', 'false');
        button.setAttribute('aria-label', labelTemplate.replace('%s', link.textContent.trim()));
        const toggleSubmenu = () =>
            item.classList.contains('is-open') ? setOpen(item, false) : openOnly(item);
        button.addEventListener('click', toggleSubmenu);
        link.after(button);

        // The mouse opens and closes by hovering; a tap also sends these events, but it is handled as a click.
        let hovering = false;
        item.addEventListener('pointerenter', (e) => {
            hovering = e.pointerType === 'mouse' && !phone.matches;
            if (hovering) openOnly(item);
        });
        item.addEventListener('pointerleave', () => {
            // Someone using the keyboard inside the submenu keeps it open.
            if (hovering && !item.querySelector(':focus-visible')) setOpen(item, false);
            hovering = false;
        });

        // A parent whose link is only "#" has no page: its label is not a link (the button is the only tab stop) and a tap on it
        // opens the submenu too.
        const href = link.getAttribute('href');
        if (!href || href === '#') {
            link.removeAttribute('href');
            link.addEventListener('click', () => {
                if (!hovering) toggleSubmenu();
            });
        }

        // On wide screens the submenu covers the page: close it when the focus goes to another place.
        item.addEventListener('focusout', (e) => {
            if (!phone.matches && e.relatedTarget && !item.contains(e.relatedTarget))
                setOpen(item, false);
        });
    });
    menu.classList.add('has-submenu-toggles');

    // Escape closes what is open; the focus goes back to its button if it was inside.
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (nav.classList.contains('toggled')) {
            closeMenu();
            toggle.focus();
            return;
        }
        const open = menu.querySelector('.is-open');
        if (!open) return;
        if (open.contains(document.activeElement))
            open.querySelector(':scope > .submenu-toggle').focus();
        closeSubmenus();
    });

    // Forget the state when the layout changes.
    phone.addEventListener('change', closeMenu);

    toggle.addEventListener('click', () => {
        toggle.setAttribute('aria-expanded', String(nav.classList.toggle('toggled')));
    });

    document.addEventListener('click', (e) => {
        if (!nav.contains(e.target)) closeMenu();
    });
})();
