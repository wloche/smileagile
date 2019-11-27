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
            url: "/teams/" + this.getTeamId() + "/surveys",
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
            alert(count);
            //new Surveys().submitted(jqXHR);
        })
    }

}

$(document).ready(function() {
    new Surveys().init();
});
