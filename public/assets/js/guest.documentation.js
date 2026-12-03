/**
 * The documentation's pages (the documentation, the guides, the FAQ) and the legal ones (the privacy policy, the
 * terms): their table of contents highlights the section in view, and its subsection (a desktop); their tabs show one
 * pane (the first, or the one in the address); their code blocks get a copy button
 *
 * @namespace Guest
 */
class Documentation {
    init() {
        this.initTabs();
        this.initCopy();
        this.initToc();
        this.initNav();
    }

    /**
     * The bar recalling the documentation (documentation-nav.html): on a narrow screen, its entries scroll sideways, the
     * page's own entry brought into view (the bar scrolled, not the page)
     */
    initNav() {
        const nav = document.querySelector('.docs-nav');
        const current = nav?.querySelector('[aria-current="page"]');
        if (!current || nav.scrollWidth <= nav.clientWidth) {
            return;
        }
        nav.scrollLeft = current.offsetLeft - (nav.clientWidth - current.offsetWidth) / 2;
    }

    /**
     * The table of contents: the section in view highlighted on scroll
     */
    initToc() {
        //--- The headings, in the page's order, and their links
        this.links = [...document.querySelectorAll('.docs-toc a[href^="#"]')]
            .map(link => ({ link, target: document.getElementById(link.getAttribute('href').slice(1)) }))
            .filter(entry => entry.target)
            .sort((a, b) => a.target.compareDocumentPosition(b.target) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1);
        if (!this.links.length) {
            return;
        }

        let pending = false;
        window.addEventListener('scroll', () => {
            if (!pending) {
                pending = true;
                requestAnimationFrame(() => {
                    pending = false;
                    this.highlight();
                });
            }
        }, { passive: true });
        this.highlight();
    }

    /**
     * The section in view: the last heading above the upper third of the screen; its section's link too
     */
    highlight() {
        const line = window.innerHeight / 3;
        const current = this.links.filter(entry => entry.target.getBoundingClientRect().top <= line).pop();
        this.links.forEach(entry => entry.link.classList.remove('is-active'));
        if (current) {
            current.link.classList.add('is-active');
            const section = current.link.closest('ul ul')?.closest('li')?.querySelector(':scope > a');
            section?.classList.add('is-active');
        }
    }

    /**
     * The tabs: their links point to their panes (without JavaScript, every pane shows). The address opens the pane
     * holding its anchor, a pane's or a heading's in it (f.e. a client under its assistant's tab), brought into view
     */
    initTabs() {
        const target = location.hash ? document.getElementById(decodeURIComponent(location.hash.slice(1))) : null;
        document.querySelectorAll('.docs-tabs').forEach(tabs => {
            const links = [...tabs.querySelectorAll('a[role="tab"]')];
            const pane = link => document.getElementById(link.getAttribute('aria-controls'));
            const show = selected => links.forEach(link => {
                const active = link === selected;
                link.parentElement.classList.toggle('is-active', active);
                link.setAttribute('aria-selected', active ? 'true' : 'false');
                pane(link)?.classList.toggle('is-hidden', !active);
            });
            links.forEach(link => link.addEventListener('click', event => {
                event.preventDefault();
                show(link);
                history.replaceState(null, '', link.getAttribute('href'));
            }));
            show(links.find(link => target && pane(link)?.contains(target)) ?? links[0]);
        });
        //--- The panes hidden after the browser's scroll to the anchor: brought back into view
        if (target?.closest('.docs-tab-pane')) {
            target.scrollIntoView();
        }
    }

    /**
     * The code blocks: a copy button each, next to the block (not in it: not copied), its labels from the block
     * (data-copy, data-copied)
     */
    initCopy() {
        if (!navigator.clipboard) {
            return;
        }
        document.querySelectorAll('pre.docs-code').forEach(code => {
            const wrapper = document.createElement('div');
            wrapper.className = 'docs-code-wrapper';
            code.replaceWith(wrapper);
            wrapper.append(code);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button is-small docs-copy';
            button.textContent = code.dataset.copy;
            button.addEventListener('click', () => navigator.clipboard.writeText(code.textContent).then(() => {
                button.textContent = code.dataset.copied;
                setTimeout(() => button.textContent = code.dataset.copy, 2000);
            }));
            wrapper.append(button);
        });
    }
}

window.addEventListener('load', function () {
    new Documentation().init();
});
