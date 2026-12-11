/**
 * A team's survey: started (its name in a modal), closed (confirmed first) or reopened
 *
 * @namespace Teams
 */
class Surveys {
    /**
     * A new survey, from Start a survey's modal: its name sent; an error said in the modal
     */
    start() {
        const modal = $("#modal-start-survey");
        const input = $("#start-survey-name");
        const name = input.val().trim();
        const teamId = Teams.starting;

        modal.find(".help.is-danger").addClass('is-hidden');
        input.removeClass('is-danger');
        if (name === '') {
            Surveys.startError('required');
            return;
        }

        const button = modal.find("button.start").addClass('is-loading').prop('disabled', true);
        $.ajax({
            url: "/api/teams/" + teamId + "/surveys",
            type: "POST",
            data: JSON.stringify({name: name}),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            window.location.href = "/views/teams?survey_op=created&updated_team=" + teamId;
        }).fail(function (jqXHR) {
            Surveys.startError([409, 429].includes(jqXHR.status) ? String(jqXHR.status) : 'other');
            button.removeClass('is-loading').prop('disabled', false);
        });
    }

    /**
     * Start a survey's modal: an error under the name, the name focused
     *
     * @param {string} error required, 409 (the name taken), 429 (the day's limit), other
     */
    static startError(error) {
        $('#modal-start-survey [data-error="' + error + '"]').removeClass('is-hidden');
        $("#start-survey-name").addClass('is-danger').trigger('focus');
    }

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
        $("button.favorite").on("click", function () {
            new Teams().favorite($(this));
        });

        //--- Starting a survey: its name from the team's pattern, in the modal
        $("button.add-survey").on("click", function () {
            Teams.openStartSurvey($(this));
        });
        $("#modal-start-survey button.start").on("click", function () {
            new Surveys().start();
        });
        $("#start-survey-name").on("keydown", function (e) {
            if (e.which == 13) {
                e.preventDefault();
                new Surveys().start();
            }
        });

        $("button.revert-survey").on("click", function () {
            new Surveys().revert($(this));
        });

        //--- Closing a survey: confirmed first, its name in the modal
        $("button.close-survey").on("click", function () {
            Teams.closing = $(this);
            $("#team-close-survey").text($(this).closest('.team-card').find('.team-card-name').text().trim() + ': ' + $(this).attr('data-name'));
            $("#modal-close-survey").addClass('is-active');
        });
        $("#modal-close-survey button.close").on("click", function () {
            $(this).addClass('is-loading');
            new Surveys().close(Teams.closing);
        });

        $("button.add-team").on("click", function () {
            new Teams().add($(this));
        });

        //--- The modal: closed by its cross, Cancel, Escape
        $(".modal .delete, .modal .cancel, .modal .modal-background").on("click", function () {
            $(this).parents(".modal").removeClass('is-active');
        });
        $("body").on("keydown", function (e) {
            if (e.which == 27) {
                $(".modal.is-active").removeClass('is-active');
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
        $('#copy_survey_link').on("click", function () {
            const button = $(".team-card.is-updated button.clipboard");
            if (button.length) {
                button.trigger("click");
                Teams.flash(this, 'has-succeeded');
            }
        });

        Teams.showUpdated();

        //--- The order of the cards
        $("#teams-sort").on("change", function () {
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
    /**
     * Start a survey's modal, for a card's button: the team, the next survey's name (selected: kept or retyped), the
     * team's pattern and the link to its settings (or: no pattern)
     *
     * @param {jQuery} button The card's Start a survey, its data-survey-name and data-survey-pattern
     */
    static openStartSurvey(button) {
        const modal = $("#modal-start-survey");
        const teamId = Teams.getTeamId(button);
        const pattern = button.attr('data-survey-pattern') || '';
        Teams.starting = teamId;

        $("#team-start-survey").text(button.closest('.team-card').find('.team-card-name').text().trim());
        $("#start-survey-pattern-value").text(pattern);
        $("#start-survey-pattern").toggleClass('is-hidden', pattern === '');
        $("#start-survey-no-pattern").toggleClass('is-hidden', pattern !== '');
        modal.find(".start-survey-settings").attr('href', '/views/teams/' + teamId + '#survey_pattern');
        modal.find(".help.is-danger").addClass('is-hidden');
        modal.find("button.start").removeClass('is-loading').prop('disabled', false);

        const input = $("#start-survey-name").removeClass('is-danger').val(button.attr('data-survey-name') || '');
        modal.addClass('is-active');
        input.trigger('focus').trigger('select');
    }

    /**
     * The card just updated (?updated_team=): scrolled into view if it isn't (just enough: the notice above may stay in
     * view), its flash done by the CSS (.team-card.is-updated)
     */
    static showUpdated() {
        const card = document.querySelector('.team-card.is-updated');
        if (card === null || card.offsetParent === null) {
            return;
        }
        const rect = card.getBoundingClientRect();
        if (rect.top < 0 || rect.bottom > window.innerHeight) {
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            card.scrollIntoView({block: 'nearest', behavior: reduced ? 'auto' : 'smooth'});
        }
    }

    static getTeamId(element) {
        return $(element).closest('.team-card').attr('data-id');
    }
}

window.addEventListener('load', function () {
    new Teams().init();
});
