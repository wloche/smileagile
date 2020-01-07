/**
 * Create a pricing logic
 *
 * @namespace Teams
 */
class Pricing {

    init() {
        $(".pricing-table button.choose").each(function (index) {
            $(this).click(function () {
                new Pricing().showComment($(this));
            });
        });
    }

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param <button> button
     */
    showComment(button) {
        const id = button.attr('id');
        const s = id.split('-');
        const plan = s[1];
        console.log(plan);

        const contactId = '#contact-' + plan;
        $('#contact-' + plan).toggle(true);
        $(button).toggle(false);
    }

}

$(document).ready(function() {
    new Pricing().init();
});
