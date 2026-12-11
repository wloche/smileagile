/**
 * Generic Form validation logic
 *
 * A form with the `validation-form` class: its inputs checked as they're typed, mandatory (`data-validate="require"`)
 * and by their handler (`data-handler`, f.e. `email`), each with its help (`.help.mandatory`, `.help.invalid`).
 * Checked at load too, unless the form waits for its submission (`data-validate="submit"`, f.e. the sign-in's)
 *
 * @namespace Core
 */
class FormValidation
{

    init() {
        //--- On input, not on a key released: a field entered by Tab isn't flagged; a paste, an autofill checked
        $('.input[data-validate="require"], .input[data-handler]').on("input", function () {
            new FormValidation().check($(this));
        });

        $(".notification .delete").each(function (index) {
            $(this).on("click", function () {
                $(this).parent().fadeOut();
            });
        });

        new FormValidation().reset();
        $('.validation-form:not([data-validate="submit"]) input').trigger('input');
    }

    /**
     * The messages hidden, not the page's information
     */
    reset() {
        $(".notification").not(".is-information").hide().removeClass("is-hidden");
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");
    }

    /**
     * Every field checked, its help shown: then the form valid or not, the first invalid one focused
     *
     * @return {boolean}
     */
    validate() {
        $('.validation-form .input[data-validate="require"], .validation-form .input[data-handler]').each(function () {
            new FormValidation().check($(this));
        });

        return this.isFormValid();
    }

    /**
     * A field: mandatory first, then its handler (an empty optional field is valid); its label no longer red once valid
     */
    check(elt) {
        this.checkValue(elt);
        if (!elt.hasClass("is-danger")) {
            elt.parents(".field").find(".label").removeClass("has-text-danger");
        }
    }

    checkValue(elt) {
        if (elt.attr("data-validate") === "require" && !this.toggleMandatoryElement(elt)) {
            elt.parents(".field").find(".help.invalid").hide();
            return;
        }

        const handler = elt.attr("data-handler");
        if (!handler) {
            return;
        }
        if (elt.val() === "") {
            elt.parents(".field").find(".help.invalid").hide();
            elt.removeClass("is-danger");
            return;
        }
        this.toggleValidateElement(elt, handler);
    }

    isFormValid() {
        //--- Removing any previously error marked
        $('.validation-form .label.has-text-danger').removeClass("has-text-danger")

        const invalid = $('.validation-form .input.is-danger');
        if (invalid.length) {
            //--- Add red mark on labels, the first one focused
            invalid.each(function () {
                $(this).parents(".field").find(".label").addClass("has-text-danger");
            });
            invalid.first().trigger("focus");
        }

        return invalid.length === 0;
    }

    // https://www.w3resource.com/javascript/form/email-validation.php
    isValidEmail(email) {
        return (/^\w+([\.\+-]?\w+)*@\w+([\.-]?\w+)*(\.\w{2,3})+$/.test(email));
    }

    isValidImageFilename(filename) {
        return (/^([%a-zA-Z0-9\.\-_ ]+)\.((png)|(svg))$/.test(filename));
    }

    toggleValidateElement(elt, handler) {
        let bl = true;
        switch (handler) {
            case 'email':
                bl = this.isValidEmail(elt.val());
                break;
            case 'imageFilename':
                bl = this.isValidImageFilename(elt.val());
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

window.addEventListener('load', function () {
    new FormValidation().init();
})
