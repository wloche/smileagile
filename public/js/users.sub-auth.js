/**
 * Users Signup logic
 *
 * @namespace Users
 */
class UsersSubAuth {
    init(url, callbackDone) {
        $('.input[data-validate="require"]').keyup(function (event) {
            const notEmpty = new UsersSubAuth().toggleMandatoryElement($(this));
            const handler = $(this).attr("data-handler");
            if (handler) {
                new UsersSubAuth().toggleValidateElement($(this), handler);
            }
        });

        $("#button-submit").click(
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

    isFormValid() {
        //--- Removing any previously error marked
        $('#user .label.has-text-danger').removeClass("has-text-danger")

        const count = $('#user .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('#user .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    $(this).focus();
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
            } else {
                window.location.href = window.location.href + "?auth-passed=1";
            }
        }).fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#submitted-error-409").show();
            } else if (jqXHR.status == 404) {
                $("#submitted-error-404").show();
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

        $('.input[data-validate="require"]').each(function (index) {
            new UsersSubAuth().toggleMandatoryElement($(this), false);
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
}

// $(document).ready(function() {
//     new UsersSubAuth().init();
// });
