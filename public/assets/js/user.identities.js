/**
 * Connected accounts of the logged in user (social login): disconnect one
 *
 * Connecting one is a link to the provider: no script.
 *
 * @namespace Users
 */
const IDENTITIES_URL = "/api/users/current/identities";

class Identities {

    init() {
        $(".identity-unlink").on("click", function () {
            new Identities().unlink($(this));
        });
    }

    unlink(button) {
        Confirm.askFor(button).then(function (confirmed) {
            if (confirmed) {
                new Identities().send(button);
            }
        });
    }

    /**
     * The account disconnected, confirmed
     *
     * @param button jQuery
     */
    send(button) {
        $("#identity-error, #identity-error-last").addClass("is-hidden");
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: IDENTITIES_URL + "/" + encodeURIComponent(button.attr("data-provider")),
            type: "DELETE"
        }).done(function () {
            //--- A new query string: the page is loaded again, showing it disconnected
            window.location.assign("/views/users/current?unlinked=" + encodeURIComponent(button.attr("data-provider")) + "#connected-accounts");
        }).fail(function (jqXHR) {
            $(jqXHR.status === 409 ? "#identity-error-last" : "#identity-error").removeClass("is-hidden");
            button.removeClass("is-loading").prop("disabled", false);
        });
    }
}

window.addEventListener('load', function () {
    new Identities().init();
});
