/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Teams {

    init() {
        $("button.add-survey").each(function () {
            $(this).click(function () {
                new Teams().goTo($(this), 'surveys');
            });
        });

        $("button.close-survey").each(function () {
            $(this).click(function () {
                new Teams().closeSurvey($(this));
            });
        });

        $("button.chart").each(function () {
            $(this).click(function () {
                new Teams().goTo($(this), 'chart');
            });
        });

        $("button.comments").each(function () {
            $(this).click(function () {
                new Teams().goTo($(this), 'comments');
            });
        });
    }

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param button <button>
     * @param page string ['surveys', 'chart']
     */
    goTo(button, page) {
        let id = button.parents('tr').attr('id');
        let teamId = this.getTeamId(id);
        if (page == 'chart') {
            let filename = button.attr('data-filename');
            window.location.href = "/views/teams/" + teamId + "/" + page + "?filename=" + filename;
        } else {
            window.location.href = "/views/teams/" + teamId + "/" + page;
        }
    }

    /**
     * Extract the team ID
     * @param id string f.e. team-2
     * @returns {null|string}
     */
    getTeamId(id) {
        const a = id.split("-");
        if (a[0] !== "team") {
            return null;
        }
        return a[1];
    }

    closeSurvey(button) {
        const uuid = button.attr("data-uuid");
        const id = button.parents('tr').attr('id');
        const teamId = this.getTeamId(id);

        let jqxhr = $.ajax({
            url: "/api/teams/" + teamId + "/surveys/" + uuid,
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
        });
    }
}

$(document).ready(function() {
    new Teams().init();
});
