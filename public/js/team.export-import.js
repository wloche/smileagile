/**
 * Export/Import a team logic
 *
 * @namespace Teams
 */
class TeamExportImport {

    export() {
        const teamId = this.getTeamId();

        $("#button-export").addClass("is-loading");
        $("#button-export").prop('disabled', true);

        let jqxhr = $.ajax({
            url: "/api/teams/" + teamId + "/export",
            type: "GET",
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            console.log(jqXHR);
            console.log(JSON.stringify(jqXHR, null, 2));
            $('#json').val(JSON.stringify(jqXHR, null, 2));
        }).fail(function (jqXHR) {
            if ($("#export-" + jqXHR.status)) {
                $("#export-" + jqXHR.status).show();
            } else {
                $("#export-error").show();
            }
        });

        $("#button-export").removeClass("is-loading");
        $("#button-export").prop('disabled', false);
    }


    submit() {
        alert('not implemented');
        return false;

        // this.resetForm();
        //
        // if (!this.check()) {
        //     return false;
        // }
        //
        // let name = $("#name").val();
        // let surveyPattern = $("#survey_pattern").val();
        // let chartFilename = $("#chart_filename").val();
        //
        // $("#button-submit").addClass("is-loading");
        // $("#button-submit").prop('disabled', true);
        //
        // const teamId = this.getTeamId();
        // let type = '';
        // let url = '';
        //
        // if (teamId === "new") {
        //     type = "POST";
        //     url = "/api/teams";
        // } else {
        //     type = "PUT";
        //     url = "/api/teams/" + teamId;
        // }
        //
        // let jqxhr = $.ajax({
        //     url: url,
        //     type: type,
        //     data: JSON.stringify({"name": name, "survey_pattern": surveyPattern, "chart_filename": chartFilename}),
        //     contentType: "application/json; charset=utf-8"
        // }).done(function (jqXHR) {
        //     new Team().submitPicture(jqXHR.team_id);
        // }).fail(function (jqXHR) {
        //     if ($("#update-" + jqXHR.status)) {
        //         $("#update-" + jqXHR.status).show();
        //     } else {
        //         $("#update-error").show();
        //     }
        //     $("#button-submit").removeClass("is-loading");
        //     $("#button-submit").prop('disabled', false);
        // });
    }

    // submitPicture(teamId) {
    //     // Create an FormData object
    //     const data = new FormData($('#form-entity')[0]);
    //
    //     let jqxhr = $.ajax({
    //         type: "POST",
    //         enctype: 'multipart/form-data',
    //         // url: "/api/upload/multi",
    //         url: "/api/teams/" + teamId + "/picture",
    //         data: data,
    //         processData: false,
    //         contentType: false,
    //         cache: false,
    //         timeout: 600000,
    //     }).done(function (jqXHR) {
    //         new Team().submitted(teamId);
    //     }).fail(function (jqXHR) {
    //         if ($("#update-" + jqXHR.status)) {
    //             $("#update-" + jqXHR.status).show();
    //         } else {
    //             $("#update-error").show();
    //         }
    //         $("#button-submit").removeClass("is-loading");
    //         $("#button-submit").prop('disabled', false);
    //     });
    // }
    //
    // check() {
    //     let bl = this.checkFieldNotEmpty("name");
    //     bl = this.checkFieldNotEmpty("survey_pattern") && bl;
    //     return bl;
    // }
    //
    // checkFieldNotEmpty(fieldName) {
    //     let v = $("#" + fieldName).val();
    //
    //     if (v === '') {
    //         $("#missing-" + fieldName).fadeIn( "slow");
    //
    //         $([document.documentElement, document.body]).animate({
    //             scrollTop: $("#missing-" + fieldName).offset().top
    //         }, 1000);
    //         return false;
    //     } else {
    //         $( "#missing-" + fieldName).fadeOut("fast");
    //         return true;
    //     }
    // }
    //
    // submitted(teamId) {
    //     window.location.href = "/views/teams?updated_team=" + teamId;
    // }

    init() {
        $(".notification .delete").each(function (index) {
            $(this).click(function () {
                $(this).parent().fadeOut();
            });
        });

        $("#button-cancel").click(
            function () {
                window.location.href = "/views/teams";
            }
        );
        $("#button-export").click(
            function () {
                new TeamExportImport().export();
            }
        );
        $("#button-submit").click(
            function () {
                new TeamExportImport().submit();
            }
        );

        this.resetForm();
    }

    resetForm() {
        $(".notification").each(function (index) {
            $(this).hide().removeClass('is-hidden');
        });
    }

    getTeamId() {
        const pathname = window.location.pathname;

        const path = pathname.split("/");
        if (path[2] !== "teams") {
            return null;
        }
        return path[3];
    }
}

$(document).ready(function() {
    new TeamExportImport().init();
});
