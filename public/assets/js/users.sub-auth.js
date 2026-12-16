/**
 * Users Signup logic
 *
 * @namespace Users
 */
class UsersSubAuth {
    init(url, callbackDone) {
        //--- On input, not on a key released: a paste, an autofill checked too
        $('.input[data-validate="require"]').on("input", function () {
            new UsersSubAuth().checkField($(this));
        });

        $("#button-submit").on("click",
            function () {
                new UsersSubAuth().submit(url, callbackDone);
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

    /** A field: mandatory first, then its handler's check */
    checkField(elt) {
        const handler = elt.attr("data-handler");
        if (this.toggleMandatoryElement(elt) && handler) {
            this.toggleValidateElement(elt, handler);
        }
    }

    /** The fields' values checked (a field filled without typing too), then the invalid ones marked, focused */
    isFormValid() {
        //--- Removing any previously error marked; the values checked
        $('#user .label.has-text-danger').removeClass("has-text-danger")
        $('#user .input[data-validate="require"]').each(function () {
            new UsersSubAuth().checkField($(this));
        });

        const count = $('#user .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('#user .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    this.focus();
                }
            );
        }

        return count === 0;
    }

    submit(url, callbackDone) {
        if (!this.isFormValid()) {
            return;
        }

        this.resetNotifications();
        this.disableButtons();
        const data = this.serializedArrayToObject($("#user").serializeArray());

        let jqxhr = $.ajax({
            url: url,
            // url: "/api/users",
            type: "POST",
            data: JSON.stringify(data),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            if (callbackDone) {
                callbackDone();
            }
        }).fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#submitted-error-409").show();
            } else if (jqXHR.status == 404) {
                $("#submitted-error-404").show();
            } else if (Main.refusedPasswordRule(jqXHR)) {
                //--- A rule the server checks (a common password, the email): on its field
                const password = $("#password");
                Main.showPasswordRule(password, Main.refusedPasswordRule(jqXHR));
                password.parents(".field").find(".label").addClass("has-text-danger");
                password.trigger("focus");
            } else if (jqXHR.status == 429) {
                Main.showWait($("#submitted-error-429"), parseInt(jqXHR.getResponseHeader("Retry-After"), 10));
            } else {
                $("#submitted-error").show();
            }
            new UsersSubAuth().enableButtons();
        });
    }

    disableButtons() {
        // $('a[data-nav="previous"]').attr("disabled", "disabled");
        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);
    }

    enableButtons() {
        // $('a[data-nav="previous"]').removeAttr("disabled");
        $("#button-submit").removeClass("is-loading");
        $("#button-submit").prop('disabled', false);
    }

    resetNotifications() {
        $(".notification").hide().removeClass("is-hidden");
    }

    resetForm() {
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");

        $(".notification.is-hidden").hide().removeClass("is-hidden");
    }

    toggleValidateElement(elt, handler) {
        let bl = true;
        switch (handler) {
            case 'email':
                bl = Main.isValidEmail(elt.val());
                break;
            case 'passwordConfirm':
                bl = elt.val() === $("#password").val();
                break;
            case 'password':
                //--- A new password: its rule's help, not the generic one
                Main.showPasswordRule(elt, Main.passwordRule(elt));
                return;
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
            //--- Empty: mandatory only, no rule's help left (f.e. a password too short, then erased)
            elt.parents(".field").find(".help.invalid").hide();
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