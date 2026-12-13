/**
 * Users account workflow logic: the email confirmed from the email's link (the form), else Resend
 *
 * @namespace Users
 */
window.addEventListener('load', function () {
    //--- From the email's link: the form, its token
    if ($("#user").length) {
        new Main().getCachedScript("users.sub-auth.min.js").done(function () {
            new UsersSubAuth().init(
                "/api/users/email-validation",
                function () {
                    // The token used: not kept in the address
                    window.location.href = window.location.pathname + "?auth-passed=1";
                }
            );
        });
    }

    //--- Too soon: the minutes left, rounded up (the pattern kept, its text replaced)
    const many = $("#resend-wait-many");
    const pattern = many.text();
    function showWait(seconds) {
        const minutes = Math.max(1, Math.ceil((seconds || 0) / 60));
        $("#resend-wait-one").toggleClass("is-hidden", minutes !== 1);
        many.text(pattern.replace("%d", String(minutes))).toggleClass("is-hidden", minutes === 1);
        $("#resend-wait").removeClass("is-hidden");
    }

    //--- The email again: a new link, one every few minutes
    $("#button-resend").on("click", function () {
        const button = $(this);
        $("#resend-done, #resend-wait, #resend-error").addClass("is-hidden");
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: "/api/users/email-validation/resend",
            type: "POST",
            data: JSON.stringify({uuid: button.data("uuid")}),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            $("#resend-done").removeClass("is-hidden");
        }).fail(function (jqXHR) {
            if (jqXHR.status === 409) {
                // Confirmed meanwhile (another tab): the page says it
                window.location.href = window.location.pathname;
                return;
            }
            if (jqXHR.status === 429) {
                showWait(parseInt(jqXHR.getResponseHeader("Retry-After"), 10));
                return;
            }
            $("#resend-error").removeClass("is-hidden");
        }).always(function () {
            button.removeClass("is-loading").prop("disabled", false);
        });
    });
});
