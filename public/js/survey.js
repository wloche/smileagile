/**
 * Create a survey logic
 *
 * @namespace Surveys
 */
class Surveys {

    submit() {
        this.resetForm();

        if (!this.check()) {
            return false;
        }

        let name = $("#name").val();

        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);

        let jqxhr = $.ajax({
            url: "/api/teams/" + this.getTeamId() + "/surveys",
            type: "POST",
            data: JSON.stringify({name: name}),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            new Surveys().submitted(jqXHR);
        })
        .fail(function (jqXHR) {
            if (jqXHR.status == 409) {
                $("#submitted-conflict").show();
            } else {
                $("#submitted-error").show();
            }
            $("#button-submit").removeClass("is-loading");
            $("#button-submit").prop('disabled', false);
        });
    }

    check() {
        let name = $("#name").val();

        if (name === '') {
            $("#missing-name").fadeIn( "slow");

            $([document.documentElement, document.body]).animate({
                scrollTop: $("#missing-name").offset().top
            }, 1000);
            return false;
        } else {
            $( "#missing-name" ).fadeOut("fast");
            return true;
        }
    }

    submitted(jqXHR) {
        let uuid = jqXHR.uuid;


        $("#survey-link").click(
            function () {
                window.location.href = "/views/surveys/" + uuid + "/votes";
            }
        );

        $("#submitted-complete").show();
        $("form[name=survey]").hide();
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

        $("#button-submit").click(
            function () {
                new Surveys().submit();
            }
        );

        $(".survey-info").each(function (index) {
            $(this).click(function (event) {
                event.stopPropagation();

                let uuid = $(this).parents(".survey").attr('id').replace('uuid-', '');
                new Surveys().getCountVotes(uuid);
            });
        });

        $("li.survey").each(function (index) {
            $(this).click(function () {
                let uuid = $(this).attr('id').replace('uuid-', '');
                window.location.href = "/views/surveys/" + uuid + "/votes";
            });
        });

        $("form div.field input").keydown(function( event ) {
            if (event.which == 13) {
                event.preventDefault();
                new Surveys().submit();
            }
        });

        this.resetForm();
    }

    resetForm() {
        $("#missing-name").hide();
        $("#submitted-complete").hide();
        $("#submitted-error").hide();
        $("#submitted-conflict").hide();
    }

    getTeamId() {
        const pathname = window.location.pathname;

        const path = pathname.split("/");
        if (path[2] !== "teams") {
            return null;
        }
        if (path[4] !== "surveys") {
            return null;
        }

        return path[3];
    }

    getCountVotes(uuid) {

        let jqxhr = $.ajax({
            url: "/surveys/" + uuid + "/votes/count",
            type: "GET",
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            let count = jqXHR.count;
            $('#badge-' + uuid).attr('data-badge', count);``
            new Surveys().initClose(uuid);
        })
    }

    initClose(uuid) {
        $('#uuid-' + uuid).find('.survey-info').addClass('is-hidden');
        $('#uuid-' + uuid).find('.survey-close').removeClass('is-hidden');

        $('#uuid-' + uuid).find('.survey-close').click(
            function (event) {
                event.stopPropagation();
                new Surveys().closeSurvey(uuid);
            }
        );
    }

    closeSurvey(uuid) {
        let jqxhr = $.ajax({
            url: "/api/teams/" + this.getTeamId() + "/surveys/" + uuid,
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_closed", "value": 1 } ]),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            //--- Reload the page to get rid of counting and empty list :)
            window.location.reload();
        }).fail(function (jqXHR) {
            if (jqXHR.status == 403) {
                $("#survey-update-403").removeClass('is-hidden');
            } else {
                $("#survey-update-error").removeClass('is-hidden');
            }
            $('#uuid-' + uuid).addClass('is-warning');
        });
    }
}

$(document).ready(function() {
    new Surveys().init();
});
