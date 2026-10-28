/**
 * Changelog
 *
 * @namespace Guests
 */
class Changelog {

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
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            header.scrollIntoView({block: 'start', behavior: reduced ? 'auto' : 'smooth'});
        }
    }
}

window.addEventListener('load', function () {
    $('.changelog h1').addClass('subtitle').addClass('is-3');
    $('.changelog h2').addClass('subtitle').addClass('is-4');
    $('.changelog h3').addClass('subtitle').addClass('is-5');
    bulmaAccordion.attach();

    //--- After the accordion's own click (on the toggle, this one bubbles to the document): the release toggled
    $(document).on('click', '.accordions .accordion .toggle', function () {
        Changelog.showOpened($(this).closest('.accordion').get(0));
    });
})
