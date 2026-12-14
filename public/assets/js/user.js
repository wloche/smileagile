/**
 * Update a user logic
 *
 * @namespace Users
 */
class User {
    init() {
        $("#button-cancel").on("click",
            function () {
                window.location.href = new Main().getUrlParam('back_url', '/views/users');
            }
        );
        
        //--- On input, not on a key released: a paste, an autofill checked too
        $('.input[data-validate="require"]').on("input", function () {
            new User().checkField($(this));
        });

        $("#button-submit").on("click",
            function () {
                new User().submit();
            }
        );
        //--- My Profile (user.profile.html): a Save per section, saving its own fields only
        User.loaded = this.formData($("#user"));
        $(".user-submit").on("click",
            function () {
                new User().submitSection($(this).closest("section"), $(this));
            }
        );

        $("#button-activate").on("click",
            function () {
                new User().activate(true);
            }
        );

        $("#button-confirm").on("click",
            function () {
                new User().confirm();
            }
        );
        $("#button-inactivate").on("click",
            function () {
                new User().activate(false);
            }
        );

        $("#button-email-validate").on("click",
            function () {
                const uuid = $(this).attr("data-uuid");
                window.location.href = "/views/users/account-workflow/" + uuid;
            }
        );

        $("#button-delete").on("click",
            function () {
                new User().delete();
            }
        );
        this.resetForm();
    }

    serializedArrayToObject(a) {
        let o = {};
        $(a).each(function(index, elt){
            if (elt.name.endsWith('[]')) {
                if (!o[elt.name.replace('[]', '')]) {
                    o[elt.name.replace('[]', '')] = [];
                }
                o[elt.name.replace('[]', '')].push(elt.value);
            } else {
                o[elt.name] = elt.value;
            }
        });
        return o;
    }

    /**
     * A form's (or a section's) fields, an unticked checkbox as 0: the PUT's body complete, an option off said, not
     * left out (the roles, `roles[]`: the ticked ones)
     *
     * @param container jQuery The form, or a part of it
     * @returns {Object}
     */
    formData(container) {
        const data = this.serializedArrayToObject(container.find(":input[name]").serializeArray());
        container.find('input[type="checkbox"][name]:not(:checked):not(:disabled)').each(function () {
            if (!this.name.endsWith("[]")) {
                data[this.name] = "0";
            }
        });
        return data;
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
            new User().checkField($(this));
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

    submit() {
        if (!this.isFormValid()) {
            return;
        }

        this.resetNotifications();

        //--- An active account keeps a role (checked again by the API): its last one unticked, refused
        if (this.getUserId() !== "current" && $("#button-inactivate").length && $('#user input[name="roles[]"]:checked').length === 0) {
            new Main().scrollTo($("#roles-422"));
            return;
        }
        this.disableButtons();
        const data = this.formData($("#user"));

        let jqxhr = $.ajax({
            url: "/api/users/" + this.getUserId(),
            type: "PUT",
            data: JSON.stringify(data),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            if (new User().getUserId() === "current") {
                window.location.href = new Main().getUrlParam(
                    'back_url',
                    "/"
                );
            } else {
                window.location.href = new Main().getUrlParam(
                    'back_url',
                    "/views/users?updated_user=" + data.user_id
                );
            }
        }).fail(function (jqXHR) {
            if (jqXHR.status == 422) {
                new Main().scrollTo($("#roles-422"));
            } else if (jqXHR.status == 409) {
                new Main().scrollTo($("#update-409"));
            } else if (jqXHR.status == 404) {
                new Main().scrollTo($("#update-404"));
            } else {
                new Main().scrollTo($("#update-error"));
            }
            new User().enableButtons();
        });
    }

    /**
     * My Profile: a section saved, its fields as they are, the other one's as loaded (the API takes the whole profile:
     * an unsaved change elsewhere isn't saved with it); the page kept, "Saved." said; its language changed: reloaded
     *
     * @param section jQuery Its <section>
     * @param button jQuery Its Save
     */
    submitSection(section, button) {
        section.find('.input[data-validate="require"]').each(function () {
            new User().checkField($(this));
        });
        if (section.find(".input.is-danger").length) {
            section.find(".input.is-danger").first().trigger("focus");
            return;
        }
        this.resetNotifications();

        //--- The loaded profile, this section's fields replaced: an unticked checkbox is sent as nothing (off)
        const data = Object.assign({}, User.loaded);
        section.find(":input[name]").each(function () {
            delete data[this.name.replace("[]", "")];
        });
        Object.assign(data, this.formData(section));

        button.addClass("is-loading").prop("disabled", true);
        $.ajax({
            url: "/api/users/current",
            type: "PUT",
            data: JSON.stringify(data),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            const languageChanged = data.language !== User.loaded.language;
            User.loaded = data;
            if (languageChanged) {
                window.location.reload();
                return;
            }
            const saved = section.find(".user-saved").removeClass("is-hidden");
            setTimeout(function () {
                saved.addClass("is-hidden");
            }, 3000);
        }).fail(function (jqXHR) {
            new Main().scrollTo($(jqXHR.status == 409 ? "#update-409" : "#update-error"));
        }).always(function () {
            button.removeClass("is-loading").prop("disabled", false);
        });
    }

    activate(bl) {
        if (!this.isFormValid()) {
            return;
        }

        this.resetNotifications();

        //--- Its email validated first (the validation email's button shown until then), then a role: without any,
        //--- every page would be refused once signed in (both checked again by the API)
        if (bl && $("#button-email-validate").length) {
            new Main().scrollTo($("#activate-email-422"));
            return;
        }
        if (bl && $('#user input[name="roles[]"]:checked').length === 0) {
            new Main().scrollTo($("#activate-422"));
            return;
        }
        this.isConfirmed($(bl ? "#button-activate" : "#button-inactivate")).then(function (confirmed) {
            if (confirmed) {
                new User().sendActivate(bl);
            }
        });
    }

    /**
     * Activate or inactivate the account, confirmed
     *
     * @param {boolean} bl
     */
    sendActivate(bl) {
        this.disableButtons();

        let jqxhr = $.ajax({
            url: "/api/users/" + this.getUserId(),
            type: "PATCH",
            data: JSON.stringify([{ "op": "replace", "path": "/is_active", "value": (bl?1:0) }]),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            window.location.href = "/views/users?updated_user=" + data.user_id;
        }).fail(function (jqXHR) {
            if (bl && jqXHR.status == 422) {
                new Main().scrollTo($($("#button-email-validate").length ? "#activate-email-422" : "#activate-422"));
            } else if (jqXHR.status == 409) {
                new Main().scrollTo($("#update-409"));
            } else if (jqXHR.status == 404) {
                new Main().scrollTo($("#update-404"));
            } else {
                new Main().scrollTo($("#update-error"));
            }
            new User().enableButtons();
        });
    }

    /**
     * An auto-activated account confirmed by the administrator: its quota lifted (Users\Limits)
     */
    confirm() {
        this.isConfirmed($("#button-confirm")).then(function (confirmed) {
            if (confirmed) {
                new User().sendConfirm();
            }
        });
    }

    /**
     * The account confirmed, confirmed by the administrator
     */
    sendConfirm() {
        this.resetNotifications();
        this.disableButtons();

        $.ajax({
            url: "/api/users/" + this.getUserId(),
            type: "PATCH",
            data: JSON.stringify([{ "op": "replace", "path": "/confirmed", "value": 1 }]),
            contentType: "application/json; charset=utf-8"
        }).done(function (data) {
            window.location.href = "/views/users?updated_user=" + data.user_id;
        }).fail(function (jqXHR) {
            new Main().scrollTo($(jqXHR.status == 404 ? "#update-404" : "#update-error"));
            new User().enableButtons();
        });
    }

    delete() {
        if (!this.isFormValid()) {
            return;
        }
        this.isConfirmed($("#button-delete")).then(function (confirmed) {
            if (confirmed) {
                new User().sendDelete();
            }
        });
    }

    /**
     * The user deleted, confirmed
     */
    sendDelete() {
        this.resetNotifications();
        this.disableButtons();

        const user_id = this.getUserId();
        let jqxhr = $.ajax({
            url: "/api/users/" + user_id,
            type: "DELETE",
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            window.location.href = "/views/users?deleted_user=" + user_id;
        }).fail(function (jqXHR) {
            if (jqXHR.status == 403) {
                new Main().scrollTo($("#delete-403"));
            } else if (jqXHR.status == 422 || jqXHR.status == 500) {
                new Main().scrollTo($("#delete-422"));
            } else {
                new Main().scrollTo($("#delete-error"));
            }
            new User().enableButtons();
        });
    }

    /**
     * An action confirmed first, in the app's modal (confirm.js), its texts on its button (data-confirm...); no
     * question: confirmed
     *
     * @param button jQuery
     * @returns {Promise<boolean>}
     */
    isConfirmed(button) {
        return button.attr("data-confirm") ? Confirm.askFor(button) : Promise.resolve(true);
    }

    disableButtons() {
        // $('a[data-nav="previous"]').attr("disabled", "disabled");
        //--- The form's, and an administrator's actions (user.html: outside the form)
        $("#user button, #user-actions button, #button-delete").addClass("is-loading").prop('disabled', true);
    }

    enableButtons() {
        // $('a[data-nav="previous"]').removeAttr("disabled");
        $("#user button, #user-actions button, #button-delete").removeClass("is-loading").prop('disabled', false);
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

    getUserId() {
        return new Main().getNextUriPart('/views/users');
    }
}

window.addEventListener('load', function () {
    new User().init();
})