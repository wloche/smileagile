/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Surveys {

    confirm(button) {
        const uuid = button.attr("data-uuid");
        const id = button.parents('tr').attr('id');
        const teamId = new Teams().getTeamId(id);

        const team = button.parents('tr').find(".team").text();
        $("#team-close-survey").text(team);
        $("#modal-close-survey").addClass('is-active');

        $(".modal .close").each(function (index) {
            $(this).click(function () {
                new Surveys().close(teamId, uuid);
            });
            $(this).focus();
        });
    }

    revert(button) {
        const uuid = button.attr("data-uuid");
        const id = button.parents('tr').attr('id');
        const teamId = new Teams().getTeamId(id);

        this.patch(teamId, uuid, 0);
    }

    close(teamId, uuid) {
        this.patch(teamId, uuid, 1);
    }

    patch(teamId, uuid, value) {
        let jqxhr = $.ajax({
            url: "/api/teams/" + teamId + "/surveys/" + uuid,
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_closed", "value": value } ]),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            const op = (value == 1) ? "closed" : "reopened";
            window.location.href = "/views/teams?survey_op=" + op + "&updated_team=" + teamId;
        }).fail(function (jqXHR) {
            if (jqXHR.status == 403) {
                $("#survey-update-403").removeClass('is-hidden');
            } else {
                $("#survey-update-error").removeClass('is-hidden');
            }
        });
    }
}

/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Teams {

    init() {
        $("button.favorite").each(function () {
            $(this).click(function () {
                new Teams().favorite($(this));
            });
        });

        $("button.add-survey").each(function () {
            $(this).click(function () {
                new Teams().goTo($(this), 'surveys');
            });
        });

        $("button.revert-survey").each(function () {
            $(this).click(function () {
                new Surveys().revert($(this));
            });
        });

        $("button.close-survey").each(function () {
            $(this).click(function () {
                new Surveys().confirm($(this));
            });
        });

        $("button.comments").each(function () {
            $(this).click(function () {
                new Teams().goTo($(this), 'comments');
            });
        });
        $("button.add-team").each(function () {
            $(this).click(function () {
                new Teams().add($(this));
            });
        });

        //--- Close the survey confirmation Modal
        $(".modal .delete").each(function (index) {
            $(this).click(function () {
                $(this).parents(".modal").removeClass('is-active');
            });
        });
        $(".modal .cancel").each(function (index) {
            $(this).click(function () {
                $(this).parents(".modal").removeClass('is-active');
            });
        });
        $("body").keydown(function(e) {
            if (e.which == 27) {
                $("#modal-close-survey").removeClass('is-active');
            }
        });

        //-- ClipboardJS
        let clipboard = new ClipboardJS('.clipboard');

        clipboard.on('success', function(e) {
            new Teams().clipboardSuccess(e);
            e.clearSelection();
        });
        clipboard.on('error', function(e) {
            new Teams().clipboardError(e);
        });

        if ($("tr.is-selected button.clipboard").length && $('#copy_survey_link').length) {
            $('#copy_survey_link').click(function () {
                $("tr.is-selected button.clipboard").trigger("click");
            });
        }
    }

    /**
     *
     * @param e Event
     */
    clipboardSuccess(e) {
        $(e.trigger)
            .addClass('has-succeeded')
            .delay(1500)
            .queue(function (next) {
                $(this).removeClass('has-succeeded')
                next();
            });
    }

    /**
     *
     * @param e Event
     */
    clipboardError(e) {
        $(e.trigger)
            .addClass('has-failed')
            .delay(1500)
            .queue(function (next) {
                $(this).removeClass('has-failed')
                next();
            });
    }

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param button <button>
     * @param page string ['surveys', 'chart']
     */
    add(button) {
        let teamId = button.parents('tr').attr('data-id');

        let jqxhr = $.ajax({
            url: "/api/teams/" + teamId + "/ownership",
            type: "POST",
            data: JSON.stringify(
                {
                    "user_id": "current",
                    "resource": "teams",
                    "team_id": teamId,
                    "organization_id": null
                }
            ),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            //--- Reload the page to get the new sort (favorite are first)
            window.location.href = "/views/teams?updated_team=" + teamId;
        }).fail(function (jqXHR) {
            if (jqXHR.status == 401) {
                $("#team-update-401").removeClass('is-hidden');
            } else if (jqXHR.status == 403) {
                $("#team-update-403").removeClass('is-hidden');
            } else {
                $("#team-update-error").removeClass('is-hidden');
            }
        });
    }

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param button <button>
     * @param page string ['surveys', 'chart']
     */
    favorite(button) {
        let id = button.parents('tr').attr('id');
        let teamId = this.getTeamId(id);
        let isFavorite = button.data("value");
        let ownershipId = button.data("id");

        let jqxhr = $.ajax({
            url: "/api/teams/" + teamId + "/ownership/" + ownershipId,
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_favorite", "value": !isFavorite } ]),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            //--- Reload the page to get the new sort (favorite are first)
            window.location.href = "/views/teams?updated_team=" + teamId;
        }).fail(function (jqXHR) {
            if (jqXHR.status == 401) {
                $("#team-update-401").removeClass('is-hidden');
            } else if (jqXHR.status == 403) {
                $("#team-update-403").removeClass('is-hidden');
            } else {
                $("#team-update-error").removeClass('is-hidden');
            }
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
        window.location.href = "/views/teams/" + teamId + "/" + page;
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
}

window.addEventListener('load', function () {
    new Teams().init();
})