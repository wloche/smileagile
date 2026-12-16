/**
 * Users Signup logic
 *
 * @namespace Users
 */
class UsersSignup {
    init() {
        //--- On input, not on a key released: a paste, an autofill checked too
        $('.input[data-validate="require"]').on("input", function (event) {
            const notEmpty = new UsersSignup().toggleMandatoryElement($(this));
            const handler = $(this).attr("data-handler");
            if (handler) {
                new UsersSignup().toggleValidateElement($(this), handler);
            }
        });

        //--- Another email typed: the account's message gone, Sign Up (its intro, its terms) back
        $("#email").on("input", function () {
            if ($("#submitted-error-409").css("display") !== "none") {
                $("#submitted-error-409").hide();
                $("#button-submit, #signup-intro, #terms-acceptance").show();
            }
        });

        $("#button-submit").on("click",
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
        this.resetNotifications();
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
            if (Main.refusedPasswordRule(jqXHR)) {
                //--- A rule the server checks (a common password, the email): back to the Account step, said on its field
                new UsersSignup().enableButtons();
                UsersSignupSteps.backToAccount();
                Main.showPasswordRule($("#password"), Main.refusedPasswordRule(jqXHR));
                $("#password").parents(".field").find(".label").addClass("has-text-danger");
                $("#password").trigger("focus").trigger("select");
                return;
            } else if (jqXHR.status == 409) {
                //--- Its own buttons the way out (a new password, the sign in): no Sign Up (its intro, its terms) with this email
                $("#submitted-error-409").show();
                $("#button-submit, #signup-intro, #terms-acceptance").hide();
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

    /** The submit's messages hidden, Bulma's is-hidden (!important) swapped for an inline style: .show() works */
    resetNotifications() {
        $("#submitted-error, #submitted-error-409, #submitted-complete").hide().removeClass("is-hidden");
    }

    /** The helps hidden, the fields neutral: an empty field marked once typed in, or at Next (checkStep()) */
    resetForm() {
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");
    }

    /**
     * A step's fields checked, as at their typing (a field never typed in, f.e. empty or filled by the browser):
     * mandatory first, then the handler's check
     */
    checkStep(stepElt) {
        stepElt.find('.input[data-validate="require"]').each(function () {
            const signup = new UsersSignup();
            const handler = $(this).attr("data-handler");
            if (signup.toggleMandatoryElement($(this)) && handler) {
                signup.toggleValidateElement($(this), handler);
            }
        });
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

/**
 * Users Signup Steps
 *
 * @namespace Users
 */
class UsersSignupSteps {
    /** The steps (bulma-steps), once attached */
    static steps = null;

    /** Back to the first step, the Account (its password refused), as Previous: each step left uncompleted */
    static backToAccount() {
        const steps = UsersSignupSteps.steps?.[0];
        while (steps && steps.get_current_step_id() > 0) {
            steps.previous_step();
        }
    }

    beforeNextStep(step_id) {
        // console.log("beforeNextStep(): " + step_id);
        //--- Removing any previously error marked; the step's fields checked
        $('div.step-content[content-step-id="' + step_id + '"] .label.has-text-danger').removeClass("has-text-danger")
        new UsersSignup().checkStep($('div.step-content[content-step-id="' + step_id + '"]'));

        const count = $('div.step-content[content-step-id="' + step_id + '"] .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('div.step-content[content-step-id="' + step_id + '"] .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    this.focus();
                }
            );
        }

        if (count > 0) {
            //--- Errors still reported
            return [ count ];
        } else if (step_id == 2) {
            //$.delay(2000);
        }
        return [];
    }
    /** A step shown: its first thing to do focused, the Profile's first name, the Activation's Sign Up */
    onShowStep(step_id) {
        const focused = {1: "#firstname", 2: "#button-submit"}[step_id];
        if (focused) {
            $(focused).trigger("focus");
        }
    }
    onFinishSteps(step_id) {
        //--- Can no longer go back!
        // console.log("onFinishSteps: " + step_id);
        //$('a[data-nav="previous"]').attr("disabled", "disabled");
    }
    // onErrorSteps(errors) {
    //     console.log("errorsSteps():");
    //     console.log(errors);
    // }
}

window.addEventListener('load', function () {
    new UsersSignup().init();

    UsersSignupSteps.steps = bulmaSteps.attach(
        ".steps",
        {
            beforeNext: function (current_id) { return new UsersSignupSteps().beforeNextStep(current_id)},
            onShow:     function (current_id) { return new UsersSignupSteps().onShowStep(current_id)},
            onFinish:   function (current_id) { return new UsersSignupSteps().onFinishSteps(current_id)},
            // onError:    function (errors) { return new UsersSignupSteps().onErrorSteps(errors)},
        }
    );
})