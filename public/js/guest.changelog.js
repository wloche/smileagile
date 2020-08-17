/**
 * Changelog
 *
 * @namespace Guests
 */
window.addEventListener('load', function () {
    $('.changelog h1').addClass('subtitle').addClass('is-3');
    $('.changelog h2').addClass('subtitle').addClass('is-4');
    $('.changelog h3').addClass('subtitle').addClass('is-5');

    $('.changelog ul').addClass('list');
    $('.changelog li').addClass('list-item');

    bulmaAccordion.attach();
})