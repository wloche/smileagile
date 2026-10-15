/**
 * The documentation's pages (the documentation, the Scrum Master's guide): their table of contents highlights the
 * section in view, and its subsection (a desktop)
 *
 * @namespace Guest
 */
class Documentation {
    init() {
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
}

window.addEventListener('load', function () {
    new Documentation().init();
});
