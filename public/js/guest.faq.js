/**
 * FAQ
 *
 * @namespace Guests
 */
window.addEventListener('load', function () {
    bulmaAccordion.attach();

    // A link to a question (f.e. /views/guest/faq#faq-anonymous, from the home): open it
    const question = window.location.hash ? document.getElementById(window.location.hash.substring(1)) : null;
    if (question && question.classList.contains('accordion')) {
        question.classList.add('is-active');
    }
})
