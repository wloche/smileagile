/**
 * Changelog
 *
 * @namespace Guests
 */
class Changelog {

    /** @type {?Element} The release open before a search, opened back when it's cleared */
    static opened = null;

    /**
     * The release just opened: its header scrolled to the top (under the sticky navbar, html's scroll-padding-top) when
     * it left the screen, the open release above it closed; one opened in place, or closed, doesn't move the page
     *
     * @param {Element} accordion
     */
    static showOpened(accordion) {
        if (!accordion.classList.contains('is-active')) {
            return;
        }
        const header = accordion.querySelector('.accordion-header');
        const top = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        const rect = header.getBoundingClientRect();
        if (rect.top < top || rect.bottom > window.innerHeight) {
            Changelog.scrollTo(header, 'start');
        }
    }

    /**
     * @param {Element} element
     * @param {string} block
     */
    static scrollTo(element, block) {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        element.scrollIntoView({block: block, behavior: reduced ? 'auto' : 'smooth'});
    }

    /**
     * The browser's search (Ctrl+F) finds the text of a closed release: its body `hidden="until-found"`, opened on a
     * match (beforematch); where it's not supported, nothing changes (the body closed by its height)
     */
    static syncFound() {
        if (!('onbeforematch' in document.body)) {
            return;
        }
        document.querySelectorAll('.accordions .accordion').forEach(function (accordion) {
            const body = accordion.querySelector('.accordion-body');
            if (accordion.classList.contains('is-active')) {
                body.removeAttribute('hidden');
            } else {
                body.setAttribute('hidden', 'until-found');
            }
        });
    }

    /**
     * A match of the browser's search in a closed release: it opens, the other one closes (as a click), but during a
     * search (its releases open)
     *
     * @param {Element} accordion
     */
    static openFound(accordion) {
        if (document.getElementById('changelog-search').value.trim() === '') {
            document.querySelectorAll('.accordions .accordion.is-active').forEach(a => a.classList.remove('is-active'));
        }
        accordion.classList.add('is-active');
        Changelog.syncFound();
    }

    /**
     * The search: a ticket (`1081`, `#1081`: the entries linking it, highlighted) or words (the entries holding them
     * all, marked); only the matching entries and their releases shown, opened; the query read as text, never HTML
     *
     * @param {string} query
     * @param {boolean} scroll To the first entry (a ticket)
     */
    static search(query, scroll) {
        const accordions = [...document.querySelectorAll('.accordions .accordion')];
        const searching = Changelog.clear();
        const q = query.trim();
        const count = document.getElementById('changelog-search-count');

        //--- Cleared: the page as it was
        if (q === '') {
            if (searching) {
                accordions.forEach(a => a.classList.toggle('is-active', a === Changelog.opened));
            }
            Changelog.opened = null;
            count.textContent = '';
            Changelog.syncFound();
            return;
        }
        if (!searching) {
            Changelog.opened = document.querySelector('.accordions .accordion.is-active');
        }

        const ticket = /^#?([0-9]+)$/.exec(q);
        const words = ticket ? [] : q.toLowerCase().split(/\s+/).filter(w => w !== '');
        let entries = 0;
        let releases = 0;
        let first = null;
        accordions.forEach(function (accordion) {
            const content = accordion.querySelector('.accordion-content');
            const items = [...content.querySelectorAll('li')];
            const matches = items.filter(li => ticket
                ? li.querySelector('a[href$="/issues/' + ticket[1] + '"]') !== null
                : words.every(w => li.textContent.toLowerCase().includes(w)));
            //- An entry and its sub-entries: one
            const tops = matches.filter(li => !matches.some(m => m !== li && m.contains(li)));

            accordion.hidden = tops.length === 0;
            accordion.classList.toggle('is-active', tops.length > 0);
            if (tops.length === 0) {
                return;
            }
            items.forEach(li => li.hidden = !tops.some(m => m.contains(li) || li.contains(m)));
            [...content.children].forEach(part => part.hidden = !tops.some(m => part.contains(m)));
            tops.forEach(li => ticket ? li.classList.add('is-match') : Changelog.mark(li, words));

            entries += tops.length;
            releases++;
            first = first || tops[0];
        });

        count.textContent = entries === 0 ? Changelog.i18n.nothing : Changelog.i18n.found
            .replace('%1$s', (entries === 1 ? Changelog.i18n.entry : Changelog.i18n.entries).replace('%d', entries))
            .replace('%2$s', (releases === 1 ? Changelog.i18n.release : Changelog.i18n.releases).replace('%d', releases));
        Changelog.syncFound();
        if (scroll && ticket && first !== null) {
            Changelog.scrollTo(first, 'center');
        }
    }

    /**
     * The previous search undone: its marks, its highlights, what it hid
     *
     * @returns {boolean} Whether a search was shown
     */
    static clear() {
        const searching = Changelog.opened !== null;
        document.querySelectorAll('.accordions mark').forEach(function (mark) {
            const parent = mark.parentNode;
            mark.replaceWith(mark.textContent);
            parent.normalize();
        });
        document.querySelectorAll('.accordions .is-match').forEach(li => li.classList.remove('is-match'));
        document.querySelectorAll('.accordions .accordion[hidden], .accordions .accordion-content [hidden]').forEach(e => e.hidden = false);
        return searching;
    }

    /**
     * The words in an entry, marked: its text split around them (no HTML built from the query)
     *
     * @param {Element} element
     * @param {string[]} words
     */
    static mark(element, words) {
        const pattern = new RegExp(words.map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|'), 'gi');
        const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, {
            acceptNode: node => node.parentNode.nodeName === 'MARK' ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT
        });
        const nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function (node) {
            const text = node.nodeValue;
            const found = [...text.matchAll(pattern)];
            if (found.length === 0) {
                return;
            }
            const fragment = document.createDocumentFragment();
            let last = 0;
            found.forEach(function (m) {
                fragment.append(text.slice(last, m.index));
                const mark = document.createElement('mark');
                mark.textContent = m[0];
                fragment.append(mark);
                last = m.index + m[0].length;
            });
            fragment.append(text.slice(last));
            node.replaceWith(fragment);
        });
    }

    /**
     * A release of the table of contents (or the address, #1.1.x): opened, the other one closed, its header at the top;
     * a search shown is cleared first (it may hide the release)
     *
     * @param {string} id Its version (`1.1.x`)
     * @returns {boolean} Whether it's a release
     */
    static openRelease(id) {
        const accordion = document.getElementById(id);
        if (accordion === null || !accordion.classList.contains('accordion')) {
            return false;
        }
        const input = document.getElementById('changelog-search');
        if (input.value.trim() !== '') {
            input.value = '';
            Changelog.search('', false);
            Changelog.remember('');
        }
        document.querySelectorAll('.accordions .accordion.is-active').forEach(a => a.classList.remove('is-active'));
        accordion.classList.add('is-active');
        Changelog.syncFound();
        Changelog.scrollTo(accordion.querySelector('.accordion-header'), 'start');
        return true;
    }

    /**
     * The query in the address (?q=), to share the search
     *
     * @param {string} query
     */
    static remember(query) {
        const url = new URL(window.location.href);
        if (query.trim() === '') {
            url.searchParams.delete('q');
        } else {
            url.searchParams.set('q', query.trim());
        }
        window.history.replaceState(null, '', url);
    }
}

window.addEventListener('load', function () {
    $('.changelog h1').addClass('subtitle').addClass('is-3');
    $('.changelog h2').addClass('subtitle').addClass('is-4');
    $('.changelog h3').addClass('subtitle').addClass('is-5');
    bulmaAccordion.attach();
    Changelog.i18n = JSON.parse(document.getElementById('changelog-i18n').textContent);
    Changelog.syncFound();

    //--- After the accordion's own click (on the toggle, this one bubbles to the document): the release toggled
    $(document).on('click', '.accordions .accordion .toggle', function () {
        Changelog.syncFound();
        Changelog.showOpened($(this).closest('.accordion').get(0));
    });
    document.querySelectorAll('.accordions .accordion-body').forEach(function (body) {
        body.addEventListener('beforematch', () => Changelog.openFound(body.closest('.accordion')));
    });

    //--- The search, as typed (a pause), and from the address (?q=)
    const input = document.getElementById('changelog-search');
    let timer = null;
    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            Changelog.search(input.value, true);
            Changelog.remember(input.value);
        }, 300);
    });

    //--- The table of contents: its release opened, the address keeping it (#1.1.x) to share it
    $(document).on('click', '.changelog-toc a[href^="#"]', function (e) {
        const id = decodeURIComponent(this.getAttribute('href').slice(1));
        if (Changelog.openRelease(id)) {
            e.preventDefault();
            const url = new URL(window.location.href);
            url.hash = id;
            window.history.replaceState(null, '', url);
        }
    });

    //--- From the address: a search (?q=), else a release (#1.1.x)
    const q = new URLSearchParams(window.location.search).get('q');
    if (q) {
        input.value = q;
        Changelog.search(q, true);
    } else if (window.location.hash.length > 1) {
        Changelog.openRelease(decodeURIComponent(window.location.hash.slice(1)));
    }
})
