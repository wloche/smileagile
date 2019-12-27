/**
 * Users Signup logic
 *
 * @namespace Users
 */
class UsersSignup {
    init() {
        $('.input[data-validate="require"]').keyup(function (event) {
            const notEmpty = new UsersSignup().toggleMandatoryElement($(this));
            const handler = $(this).attr("data-handler");
            if (handler) {
                new UsersSignup().toggleValidateElement($(this), handler);
            }
        });

        $("#button-submit").click(
            function () {
                new UsersSignup().submit();
            }
        );

        this.resetForm();
    }

    serializedArrayToObject(a) {
        let o = {};
        $(a).each(function(index, elt){
            o[elt.name] = elt.value;
        });
        return o;
    }

    submit() {
        this.disableButtons();
        const data = this.serializedArrayToObject($("#user").serializeArray());

        let jqxhr = $.ajax({
            url: "/api/users",
            type: "POST",
            data: JSON.stringify(data),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            new UsersSignup().submitted(jqXHR);
        }).fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#submitted-error-409").show();
            } else {
                $("#submitted-error").show();
            }
            new UsersSignup().enableButtons();
        });
    }

    submitted(jqXHR) {
        $("#submitted-complete").show();
        $("#button-submit").hide();

        //--- Back to the requested URI
        //window.location.href = this.getUrlParam('back_uri', '/');
    }

    disableButtons() {
        $('a[data-nav="previous"]').attr("disabled", "disabled");
        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);
    }

    enableButtons() {
        $('a[data-nav="previous"]').removeAttr("disabled");
        $("#button-submit").removeClass("is-loading");
        $("#button-submit").prop('disabled', false);
    }

    resetNotifications() {
        $(".notification").hide().removeClass("is-hidden");
    }

    resetForm() {
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");

        $('.input[data-validate="require"]').each(function (index) {
            new UsersSignup().toggleMandatoryElement($(this), false);
        });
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
}

$(document).ready(function() {
    new Main().getCachedScript("/js/users.sub-auth.js").done(function( script, textStatus ) {
        new UsersSubAuth().init("/api/users/email-validation");
    });
});
