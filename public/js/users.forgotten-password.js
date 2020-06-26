/**
 * Forgotten password logic
 *
 * @namespace Users
 */
class ForgottenPassword {
    init() {
        $("#button-cancel").click(
            function () {
                window.location.href = "/views/users/auth";
            }
        );

        $('.input[data-validate="require"]').keyup(function (event) {
            const notEmpty = new ForgottenPassword().toggleMandatoryElement($(this));
            const handler = $(this).attr("data-handler");
            if (handler) {
                new ForgottenPassword().toggleValidateElement($(this), handler);
            }
        });

        $("#button-submit").click(
            function () {
                new ForgottenPassword().submit();
            }
        );

        this.resetForm();
    }

    isFormValid() {
        //--- Removing any previously error marked
        $('#organization .label.has-text-danger').removeClass("has-text-danger")

        const count = $('#forgotten-password .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('#organization .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    $(this).focus();
                }
            );
        }

        return count === 0;
    }

    submit() {
        if (!this.isFormValid()) {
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

    resetForm() {
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");

        $('.input[data-validate="require"]').each(function (index) {
            new ForgottenPassword().toggleMandatoryElement($(this), false);
        });
        $(".notification.is-hidden").hide().removeClass("is-hidden");
    }

    // https://www.w3resource.com/javascript/form/email-validation.php
    isValidEmail(email) {
        return (/^\w+([\.-]?\w+)*@\w+([\.-]?\w+)*(\.\w{2,3})+$/.test(email));
    }

    toggleValidateElement(elt, handler) {
        let bl = true;
        switch (handler) {
            case 'email':
                bl = this.isValidEmail(elt.val());
                break;
            case 'passwordConfirm':
                bl = elt.val() === $("#password").val();
                break;
            default:
                console.debug(elt.attr("id") + ": " + handler + " is not implemented");
                return;
        }
        this.toggleValidElement(elt, bl);
    }

    toggleMandatoryElement(elt, showHelper = true) {
        const val = elt.val();
        const eltHelp = elt.parents(".field").find(".help.mandatory");
        if (val !== "") {
            eltHelp.hide();
            elt.removeClass("is-danger");
        } else {
            if (showHelper) {
                eltHelp.show();
            }
            elt.addClass("is-danger");
        }
        return val !== "";
    }

    toggleValidElement(elt, isValid) {
        const eltHelp = elt.parents(".field").find(".help.invalid");
        if (!elt.val()) {
            //--- Empty value
            eltHelp.hide();
        } else if (isValid) {
            eltHelp.hide();
            elt.removeClass("is-danger");
        } else {
            eltHelp.show();
            elt.addClass("is-danger");
        }
    }

    getId() {
        const pathname = window.location.pathname;

        const path = pathname.split("/");
        if (path[2] !== "organizations") {
            return null;
        }
        return path[3];
    }
}

$(document).ready(function() {
    new ForgottenPassword().init();
});
