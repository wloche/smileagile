/**
 * A team's survey: closed (confirmed first) or reopened
 *
 * @namespace Teams
 */
class Surveys {
    revert(button) {
        this.patch(button, 0);
    }

    close(button) {
        this.patch(button, 1);
    }

    patch(button, value) {
        const uuid = button.attr("data-uuid");
        const teamId = Teams.getTeamId(button);

        $.ajax({
            url: "/api/teams/" + teamId + "/surveys/" + uuid,
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_closed", "value": value } ]),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            const op = (value == 1) ? "closed" : "reopened";
            window.location.href = "/views/teams?survey_op=" + op + "&updated_team=" + teamId;
        }).fail(function (jqXHR) {
            $("#modal-close-survey").removeClass('is-active');
            if (jqXHR.status == 403) {
                $("#survey-update-403").removeClass('is-hidden');
            } else {
                $("#survey-update-error").removeClass('is-hidden');
            }
        });
    }
}

/**
 * The teams' page (teams.html): a card per team (teams-card.html), its survey's actions, the favorites, the order
 *
 * @namespace Teams
 */
class Teams {

    init() {
        $("button.favorite").click(function () {
            new Teams().favorite($(this));
        });

        $("button.add-survey").click(function () {
            window.location.href = "/views/teams/" + Teams.getTeamId($(this)) + "/surveys";
        });

        $("button.revert-survey").click(function () {
            new Surveys().revert($(this));
        });

        //--- Closing a survey: confirmed first, its name in the modal
        $("button.close-survey").click(function () {
            Teams.closing = $(this);
            $("#team-close-survey").text($(this).closest('.team-card').find('.team-card-name').text().trim() + ': ' + $(this).attr('data-name'));
            $("#modal-close-survey").addClass('is-active');
        });
        $("#modal-close-survey button.close").click(function () {
            $(this).addClass('is-loading');
            new Surveys().close(Teams.closing);
        });

        $("button.add-team").click(function () {
            new Teams().add($(this));
        });

        //--- The modal: closed by its cross, Cancel, Escape
        $(".modal .delete, .modal .cancel, .modal .modal-background").click(function () {
            $(this).parents(".modal").removeClass('is-active');
        });
        $("body").keydown(function (e) {
            if (e.which == 27) {
                $("#modal-close-survey").removeClass('is-active');
            }
        });

        //--- The vote link copied
        let clipboard = new ClipboardJS('.clipboard');
        clipboard.on('success', function (e) {
            Teams.flash(e.trigger, 'has-succeeded');
            e.clearSelection();
        });
        clipboard.on('error', function (e) {
            Teams.flash(e.trigger, 'has-failed');
        });
        //--- A survey just created: its link copied from the notice
        $('#copy_survey_link').click(function () {
            const button = $(".team-card.is-updated button.clipboard");
            if (button.length) {
                button.trigger("click");
                Teams.flash(this, 'has-succeeded');
            }
        });

        //--- The order of the cards
        $("#teams-sort").change(function () {
            Teams.sort($(this).val());
        });
    }

    /**
     * The cards of each tab, the favorites always first, then ordered: "action" (the server's order: an open survey, a
     * morale below its usual range, then the latest activity), "activity" or "name"
     *
     * @param {string} order
     */
    static sort(order) {
        $(".teams-grid").each(function () {
            const cards = $(this).children(".team-card").get();
            cards.sort(function (a, b) {
                const favorite = (b.dataset.favorite || 0) - (a.dataset.favorite || 0);
                if (favorite) {
                    return favorite;
                }
                const name = a.dataset.name.localeCompare(b.dataset.name);
                const activity = (b.dataset.activity || '').localeCompare(a.dataset.activity || '');
                if (order === 'name') {
                    return name;
                }
                if (order === 'activity') {
                    return activity || name;
                }
                return (a.dataset.rank - b.dataset.rank) || activity || name;
            });
            $(this).append(cards);
        });
    }

    /**
     * A button's success or failure, for a moment
     *
     * @param {HTMLElement} element
     * @param {string} className
     */
    static flash(element, className) {
        $(element).addClass(className).delay(1500).queue(function (next) {
            $(this).removeClass(className);
            next();
        });
    }

    /**
     * A teammate's team added to my list
     *
     * @param button
     */
    add(button) {
        const teamId = Teams.getTeamId(button);

        $.ajax({
            url: "/api/teams/" + teamId + "/ownership",
            type: "POST",
            data: JSON.stringify({ "user_id": "current", "resource": "teams", "team_id": teamId, "organization_id": null }),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            window.location.href = "/views/teams?updated_team=" + teamId;
        }).fail(Teams.failed);
    }

    /**
     * A team tagged as a favorite, or not
     *
     * @param button
     */
    favorite(button) {
        const teamId = Teams.getTeamId(button);

        $.ajax({
            url: "/api/teams/" + teamId + "/ownership/" + button.data("id"),
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/is_favorite", "value": !button.data("value") } ]),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            window.location.href = "/views/teams?updated_team=" + teamId;
        }).fail(Teams.failed);
    }

    /**
     * A team's update failed: why
     *
     * @param jqXHR
     */
    static failed(jqXHR) {
        if (jqXHR.status == 401) {
            $("#team-update-401").removeClass('is-hidden');
        } else if (jqXHR.status == 403) {
            $("#team-update-403").removeClass('is-hidden');
        } else {
            $("#team-update-error").removeClass('is-hidden');
        }
    }

    /**
     * The team of an element: its card's
     *
     * @param element
     * @returns {string}
     */
    static getTeamId(element) {
        return $(element).closest('.team-card').attr('data-id');
    }
}

window.addEventListener('load', function () {
    new Teams().init();
});
