/**
 * Forgotten password logic
 *
 * @namespace Users
 */
class ForgottenPassword {
    init() {
        $("#button-cancel").on("click",
            function () {
                window.location.href = "/views/users/auth";
            }
        );

        $("#button-submit").on("click",
            function () {
                new ForgottenPassword().submit();
            }
        );

        //--- Enter in the field: checked and sent as the button does, not the form's own submission (the email in the
        //--- address)
        $("#forgotten-password").on("submit", function (event) {
            event.preventDefault();
            new ForgottenPassword().submit();
        });

        this.resetNotifications();
    }

    submit() {
        //--- The email checked (FormValidation): marked, its help shown, focused; nothing sent until valid
        if (!new FormValidation().validate()) {
            return;
        }

        this.resetNotifications();
        this.disableButtons();

        let jqxhr = $.ajax({
            url: "/api/users/forgotten-password",
            type: "POST",
            data: JSON.stringify({email: $('#email').val()}),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            $('#submitted-complete').show();
            $('#forgotten-password').hide();
        }).fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#submitted-error-409").show();
            } else if (jqXHR.status == 404) {
                $("#submitted-error-404").show();
            } else {
                $("#submitted-error").show();
            }
            new ForgottenPassword().enableButtons();
        });
    }

    disableButtons() {
        // $('a[data-nav="previous"]').attr("disabled", "disabled");
        $("#forgotten-password button").addClass("is-loading");
        $("#forgotten-password button").prop('disabled', true);
    }

    enableButtons() {
        // $('a[data-nav="previous"]').removeAttr("disabled");
        $("#forgotten-password button").removeClass("is-loading");
        $("#forgotten-password button").prop('disabled', false);
    }

    resetNotifications() {
        $(".notification").hide().removeClass("is-hidden");
    }
}

window.addEventListener('load', function () {
    new ForgottenPassword().init();
})