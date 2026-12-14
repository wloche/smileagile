/**
 * Create an organization logic
 *
 * @namespace Organizations
 */
class Organization {
    init() {
        $("#button-cancel").on("click",
            function () {
                window.location.href = "/views/organizations";
            }
        );

        //--- The day shift's help, shown and hidden by its icon (in the label: no focus on the input)
        $("#day_shift-info").on("click keydown", function (event) {
            if (event.type === "keydown" && event.key !== "Enter" && event.key !== " ") {
                return;
            }
            event.preventDefault();
            const help = $("#day_shift-help").toggleClass("is-hidden");
            $(this).attr("aria-expanded", help.hasClass("is-hidden") ? "false" : "true");
        });

        //--- On input, not on a key released: a paste, an autofill checked too
        $('.input[data-validate="require"]').on("input", function () {
            new Organization().checkField($(this));
        });

        //--- The chart's file name: a PNG or an SVG
        $('.input[data-handler="imageFilename"]').on("input change", function () {
            new Organization().toggleValidateElement($(this), "imageFilename");
        });

        $("#button-submit").on("click",
            function () {
                new Organization().submit();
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
        $('#organization .label.has-text-danger').removeClass("has-text-danger")
        $('#organization .input[data-validate="require"]').each(function () {
            new Organization().checkField($(this));
        });

        const count = $('#organization .input.is-danger').length;
        if (count) {
            //--- Add red mark on labels
            $('#organization .input.is-danger').each(
                function( index ) {
                    $(this).parents(".field").find(".label").addClass("has-text-danger");
                    this.focus();
                }
            );
        }

        return count === 0;
    }

    submit() {
        $('.input[data-handler="imageFilename"]').trigger("change");
        if (!this.isFormValid()) {
            return;
        }

        this.resetNotifications();
        this.disableButtons();
        const data = this.serializedArrayToObject($("#organization").serializeArray());

        const orgId = this.getId();
        let type = '';
        let url = '';

        if (orgId === "new") {
            type = "POST";
            url = "/api/organizations";
        } else {
            type = "PUT";
            url = "/api/organizations/" + orgId;
        }

        let jqxhr = $.ajax({
            url: url,
            type: type,
            data: JSON.stringify(data),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            window.location.href = "/views/organizations?updated_organization=" + data.organization_id;
        }).fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#update-409").show();
            } else if (jqXHR.status == 403) {
                $("#update-403").show();
            } else if (jqXHR.status == 404) {
                $("#update-404").show();
            } else {
                $("#update-error").show();
            }
            new Organization().enableButtons();
        });
    }

    disableButtons() {
        // $('a[data-nav="previous"]').attr("disabled", "disabled");
        $("#organization button").addClass("is-loading");
        $("#organization button").prop('disabled', true);
    }

    enableButtons() {
        // $('a[data-nav="previous"]').removeAttr("disabled");
        $("#organization button").removeClass("is-loading");
        $("#organization button").prop('disabled', false);
    }

    resetNotifications() {
        $(".notification").hide().removeClass("is-hidden");
    }

    resetForm() {
        $(".help.mandatory").hide().removeClass("is-hidden");
        $(".help.invalid").hide().removeClass("is-hidden");

        $(".notification.is-hidden").hide().removeClass("is-hidden");
    }

    // Its extension only, as the API checks it (any letter before: the download cleans the name); empty, a PNG
    isValidImageFilename(filename) {
        const name = filename.trim();
        return name === "" || /\.(png|svg)$/.test(name);
    }

    toggleValidateElement(elt, handler) {
        let bl = true;
        switch (handler) {
            case 'email':
                bl = Main.isValidEmail(elt.val());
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
        if (isValid) {
            eltHelp.hide();
            elt.removeClass("is-danger");
        } else {
            eltHelp.show();
            elt.addClass("is-danger");
        }
    }

    getId() {
        return new Main().getNextUriPart('/views/organizations');
    }
}

window.addEventListener('load', function () {
    new Organization().init();
})