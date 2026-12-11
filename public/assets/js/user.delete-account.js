/**
 * Delete my account (My Profile): enabled once the account's email is typed, then signed out
 *
 * @namespace Users
 */
class DeleteAccount {

    init() {
        $("#delete-account-email").on("input", function () {
            new DeleteAccount().toggle();
        });
        $("#delete-account-button").on("click", function () {
            new DeleteAccount().delete($(this));
        });
    }

    typedEmail() {
        return ($("#delete-account-email").val() || "").trim().toLowerCase();
    }

    toggle() {
        $("#delete-account-button").prop("disabled", this.typedEmail() !== $("#delete-account-email").attr("data-email"));
    }

    delete(button) {
        const that = this;
        Confirm.askFor(button).then(function (confirmed) {
            if (confirmed) {
                that.send(button);
            }
        });
    }

    /**
     * The account deleted, confirmed: signed out
     *
     * @param button jQuery
     */
    send(button) {
        $("#delete-account-error").addClass("is-hidden");
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: "/api/users/current",
            type: "DELETE",
            data: JSON.stringify({email: this.typedEmail()}),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            window.location.assign("/views/users/auth?account_deleted=1");
        }).fail(function () {
            $("#delete-account-error").removeClass("is-hidden");
            button.removeClass("is-loading").prop("disabled", false);
        });
    }
}

window.addEventListener('load', function () {
    new DeleteAccount().init();
});
