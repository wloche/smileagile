/**
 * FAQ: its accordions; a link to a question opens it, from another page (f.e. /views/guest/faq#faq-anonymous, from the
 * home) or from the table of contents. The structured data (its questions and answers) is the server's (layout-ld.html)
 *
 * @namespace Guests
 */
window.addEventListener('load', function () {
    bulmaAccordion.attach();

    const open = function () {
        const question = window.location.hash ? document.getElementById(window.location.hash.substring(1)) : null;
        if (question && question.classList.contains('accordion')) {
            question.classList.add('is-active');
        }
    };
    open();
    window.addEventListener('hashchange', open);
})
