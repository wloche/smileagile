/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Team {
    submit() {
        this.resetForm();

        if (!new FormValidation().isFormValid()) {
            return;
        }

        let name = $("#name").val();
        let surveyPattern = $("#survey_pattern").val();
        let chartFilename = $("#chart_filename").val();
        let surveyWording = $('input[name=survey_wording]:checked').val();

        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);

        const teamId = this.getTeamId();
        let type = '';
        let url = '';

        if (teamId === "new") {
            type = "POST";
            url = "/api/teams";
        } else {
            type = "PUT";
            url = "/api/teams/" + teamId;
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

    submitPicture(teamId) {
        // Create an FormData object
        const data = new FormData($('#form-entity')[0]);

        let jqxhr = $.ajax({
            type: "POST",
            enctype: 'multipart/form-data',
            // url: "/api/upload/multi",
            url: "/api/teams/" + teamId + "/picture",
            data: data,
            processData: false,
            contentType: false,
            cache: false,
            timeout: 600000,
        }).done(function (jqXHR) {
            new Team().submitted(teamId);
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

    submitted(teamId) {
        window.location.href = "/views/teams?updated_team=" + teamId;
    }

    init() {

        $("#button-cancel").click(
            function () {
                window.location.href = "/views/teams";
            }
        );
        $("#button-submit").click(
            function () {
                new Team().submit();
            }
        );
        $("#button-export-import").click(
            function () {
                window.location.href = "/views/teams/" + new Team().getTeamId() + "/exportImport";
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
        new FormValidation().reset();
    }

    getTeamId() {
        return new Main().getNextUriPart('/views/teams');
    }
}

window.addEventListener('load', function () {
    new Team().init();
})