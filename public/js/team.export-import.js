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
            // console.log(jqXHR);
            // console.log(JSON.stringify(jqXHR, null, 2));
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

    import() {
        if (!$("#json").val()) {
            return;
        }

        $("#button-export").addClass("is-loading");
        $("#button-export").prop('disabled', true);

        const teamName = $("#name").val();
        const json = JSON.parse($("#json").val());

        let progress = 1;
        progress += json.surveys.length * 2; // force the is_closed = false then PATCH the survey => 2 AJAX per survey
        progress += json.votes.length;

        (new ProgressBar()).init(progress);

        let jsonTeam = json.team;
        jsonTeam.name = teamName;

        $.when(this.importTeam(jsonTeam)).then(function (jsonNewTeam) {
            if (!jsonNewTeam) {
                console.error("No data on team insert");
                throw "No data on team insert";
            }
            return jsonNewTeam.team_id;
        }).then(function (team_id) {
            console.log("team_id: " + team_id);

            (new ProgressBar()).incr();

            for (let i = 0; i < json.surveys.length; i++) {
                console.log(json.surveys[i].name);

                $.when((new Surveys()).add(team_id, json.surveys[i])).then(function (jsonNewSurvey) {
                    if (!jsonNewSurvey) {
                        console.error("No data on survey insert");
                        throw "No data on survey insert";
                    }
                    return jsonNewSurvey;
                }).then(function (clonedSurvey) {
                    (new ProgressBar()).incr();
                    console.log("survey_id: " + clonedSurvey.survey_id);

                    const votes = (new Votes()).extract(json.surveys[i].survey_id, json.votes);
                    let ajaxVotes = [];
                    for (let i = 0; i < votes.length; i++) {
                        ajaxVotes.push((new Votes()).add(clonedSurvey.uuid, votes[i]));
                    }

                    $.when.apply($, ajaxVotes).then(function () {
                        $.when((new Surveys()).patch(clonedSurvey)).then(function (jsonNewSurvey) {
                            if (!jsonNewSurvey) {
                                console.error("No data on survey patch");
                                throw "No data on survey patch";
                            }
                            return jsonNewSurvey;
                        }).then(function (clonedSurvey) {
                            (new ProgressBar()).incr();
                            console.log("REAL PATCH on survey_id: " + clonedSurvey.survey_id);
                        });
                    });
                });

            }
            // $.when((new Surveys(team_id)).importSurvey())


        // .apply($, (new Surveys(team_id)).importSurvey())
        //         .then(r = >);


        })


        // this.importTeam(json.team);

        $("#button-export").removeClass("is-loading");
        $("#button-export").prop('disabled', false);
    }

    importTeam(json) {
        let deferred = $.Deferred();
        return $.ajax({
            url: "/api/teams",
            type: "POST",
            // data: JSON.stringify({"name": name, "survey_pattern": surveyPattern, "chart_filename": chartFilename, "survey_wording": surveyWording}),
            data: JSON.stringify(json),
            contentType: "application/json; charset=utf-8",
            'success': function(data) {
                deferred.resolve(data);
            },
            'error': function(error) {
                deferred.reject(error);
            }
        });
    }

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
        $("#button-import").click(
            function () {
                new TeamExportImport().import();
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

class Surveys {

    add(teamId, json) {
        json.team_id = teamId;
        json.is_closed = false;

        let deferred = $.Deferred();
        return $.ajax({
            url: "/api/teams/" + teamId + "/surveys",
            type: "POST",
            data: JSON.stringify(json),
            contentType: "application/json; charset=utf-8",
            'success': function(data) {
                deferred.resolve(data);
            },
            'error': function(error) {
                deferred.reject(error);
            }
        });
    }

    patch(survey) {
        let deferred = $.Deferred();
        return $.ajax({
            url: "/api/teams/" + survey.team_id + "/surveys/" + survey.uuid,
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_closed", "value": 1 } ]),
            contentType: "application/json; charset=utf-8",
            'success': function(data) {
                deferred.resolve(data);
            },
            'error': function(error) {
                deferred.reject(error);
            }
        });
    }
}

class Votes {

    extract(orgSurveyId, votes) {
        let res = [];
        for (let i = 0; i < votes.length; i++) {
            if (votes[i].survey_id == orgSurveyId) {
                res.push(votes[i]);
            }
        }
        return res;
    }

    add(uuid, json) {

        // console.log(uuid);
        // console.log(json);
        //
        // return;

        let deferred = $.Deferred();
        return $.ajax({
            url: "/surveys/" + uuid + "/votes",
            type: "POST",
            data: JSON.stringify(json),
            contentType: "application/json; charset=utf-8",
            'success': function(data) {
                (new ProgressBar()).incr();
                deferred.resolve(data);
            },
            'error': function(error) {
                deferred.reject(error);
            }
        });
    }

}

class ProgressBar {
    init(max) {
        $("#progress")
            .prop("max", max)
            .val(0)
            .removeClass("is-hidden");
    }

    incr() {
        const pg = $("#progress");
        const v = Number(pg.val()) + 1;
        pg.val(v);
    }
}

$(document).ready(function() {
    new TeamExportImport().init();
});
