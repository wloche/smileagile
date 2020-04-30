/**
 * Create a team logic
 *
 * @namespace Organizations
 */
class Organization {
    submit() {
        this.resetForm();

        if (!this.check()) {
            return false;
        }

        let name = $("#name").val();
        let surveyPattern = $("#survey_pattern").val();
        let chartFilename = $("#chart_filename").val();
        let surveyWording = $('input[name=survey_wording]:checked').val();

        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);

        const organizationId = this.getId("organizations");
        let type = '';
        let url = '';

        if (organizationId === "new") {
            type = "POST";
            url = "/api/teams";
        } else {
            type = "PUT";
            url = "/api/teams/" + organizationId;
        }

        let jqxhr = $.ajax({
            url: url,
            type: type,
            data: JSON.stringify({"name": name, "survey_pattern": surveyPattern, "chart_filename": chartFilename, "survey_wording": surveyWording}),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            new Team().submitPicture(jqXHR.team_id);
        }).fail(function (jqXHR) {
            if ($("#update-" + jqXHR.status)) {
                $("#update-" + jqXHR.status).show();
            } else {
                $("#update-error").show();
            }
            $("#button-submit").removeClass("is-loading");
            $("#button-submit").prop('disabled', false);
        });
    }

    check() {
        let bl = this.checkFieldNotEmpty("name");
        bl = this.checkFieldNotEmpty("survey_pattern") && bl;
        return bl;
    }

    checkFieldNotEmpty(fieldName) {
        let v = $("#" + fieldName).val();

        if (v === '') {
            $("#missing-" + fieldName).fadeIn( "slow");

            $([document.documentElement, document.body]).animate({
                scrollTop: $("#missing-" + fieldName).offset().top
            }, 1000);
            return false;
        } else {
            $( "#missing-" + fieldName).fadeOut("fast");
            return true;
        }
    }

    submitted(organizationId) {
        window.location.href = "/views/organizations?updated_organization=" + organizationId;
    }

    init() {
        $(".notification .delete").each(function (index) {
            $(this).click(function () {
                $(this).parent().fadeOut();
            });
        });

        $("#button-cancel").click(
            function () {
                window.location.href = "/views/organizations";
            }
        );
        $("#button-submit").click(
            function () {
                new Organization().submit();
            }
        );

        $("#survey_pattern-info").click(function (event) {
            event.stopPropagation();

            $("#pattern-information").fadeIn( "slow");
            $([document.documentElement, document.body]).animate({
                scrollTop: $("#pattern-information").offset().top
            }, 1000);
        });

        $("form div.field input").keydown(function( event ) {
            if (event.which == 13) {
                event.preventDefault();
                new Team().submit();
            }
        });

        const fileInput = $('#file-picture input[type=file]');
        fileInput.change(function (event) {
            event.preventDefault();
            if (this.files.length > 0) {
                const fileName = $('#file-picture .file-name');
                $(fileName[0]).text(this.files[0].name);
            }
        });

        this.resetForm();
    }

    resetForm() {
        $(".notification").each(function (index) {
            $(this).hide().removeClass('is-hidden');
        });
    }

    getId(prefix) {
        const pathname = window.location.pathname;

        const path = pathname.split("/");
        if (path[2] !== prefix) {
            return null;
        }
        return path[3];
    }
}

$(document).ready(function() {
    new Organization().init();
});
