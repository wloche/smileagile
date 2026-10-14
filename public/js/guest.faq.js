/**
 * FAQ
 *
 * @namespace Guests
 */
window.addEventListener('load', function () {
    bulmaAccordion.attach();
    addQuestionsToStructuredData();

    // A link to a question (f.e. /views/guest/faq#faq-anonymous, from the home): open it
    const question = window.location.hash ? document.getElementById(window.location.hash.substring(1)) : null;
    if (question && question.classList.contains('accordion')) {
        question.classList.add('is-active');
    }
})

/**
 * The structured data of the page (layout-ld.html, a FAQPage): its questions and their answers, as they are on the page
 *
 * @see https://developers.google.com/search/docs/appearance/structured-data/faqpage
 */
function addQuestionsToStructuredData() {
    const script = document.getElementById('structured-data');
    if (!script) {
        return;
    }
    const data = JSON.parse(script.textContent);
    const page = data['@graph'].find(item => item['@type'] === 'FAQPage');
    if (!page) {
        return;
    }
    page.mainEntity = Array.from(document.querySelectorAll('.accordions .accordion')).map(accordion => ({
        '@type': 'Question',
        'name': accordion.querySelector('.accordion-header').textContent.trim(),
        'acceptedAnswer': {
            '@type': 'Answer',
            'text': accordion.querySelector('.accordion-content').textContent.replace(/\s+/g, ' ').trim()
        }
    }));
    script.textContent = JSON.stringify(data);
}
