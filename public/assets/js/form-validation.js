/**
 * Generic Form validation logic
 *
 * @namespace Core
 */
class FormValidation
{

    init() {
        $('.input[data-handler]').on("keyup", function (event) {
            const handler = $(this).attr("data-handler");
            if (handler) {
                new FormValidation().toggleValidateElement($(this), handler);
            }
        });

        $('.input[data-validate="require"]').on("keyup", function (event) {
            new FormValidation().toggleMandatoryElement($(this));
        });


        $(".notification .delete").each(function (index) {
            $(this).on("click", function () {
                $(this).parent().fadeOut();
            });
        });

        new FormValidation().reset();
        $('.validation-form input').trigger('keyup');
    }

    reset() {
        $(".notification").hide().removeClass("is-hidden");
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");
    }

    isFormValid() {
        //--- Removing any previously error marked
        $('.validation-form .label.has-text-danger').removeClass("has-text-danger")

        const count = $('.validation-form .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('.validation-form .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    this.focus();
                }
            );
        }

        return count === 0;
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