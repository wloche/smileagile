/**
 * The users' administration (users.html): a row's actions (activate, inactivate, confirm), each confirmed first, then
 * the page again as it was (its tab, its search), the row outlined; the directory reviewer's reset
 *
 * @namespace Users
 */
class Users {

    init() {
        $(".users-action").on("click", function () {
            new Users().act($(this));
        });
        $("#directory-reviewer-reset").on("click", function () {
            new Users().resetDirectoryReviewer($(this));
        });
    }

    /**
     * A row's action, once confirmed (the app's modal: confirm.js): PATCH /api/users/{id} (the API checks again: a confirmed email and a role to
     * activate, 422 otherwise)
     *
     * @param button jQuery Its user's row, the path and the value in its data attributes
     */
    act(button) {
        Confirm.askFor(button).then(function (confirmed) {
            if (confirmed) {
                new Users().patch(button);
            }
        });
    }

    /**
     * A row's action, confirmed
     *
     * @param button jQuery
     */
    patch(button) {
        const userId = button.closest(".user-row").attr("data-user-id");
        $(".notification[id^='users-']").addClass("is-hidden");
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: "/api/users/" + encodeURIComponent(userId),
            type: "PATCH",
            data: JSON.stringify([{ "op": "replace", "path": button.attr("data-path"), "value": parseInt(button.attr("data-value"), 10) }]),
            contentType: "application/json; charset=utf-8"
        }).done(function () {
            //--- The same tab and search, the row outlined (it may have moved to another tab: its count says so)
            const params = new URLSearchParams(window.location.search);
            params.set("updated_user", userId);
            window.location.href = window.location.pathname + "?" + params.toString() + "#user-" + userId;
        }).fail(function (jqXHR) {
            //--- A 422: no role (a row without a confirmed email has no Activate), or its email unconfirmed since
            const error = jqXHR.status === 422 ? "#users-422-role" : "#users-error";
            $(error).removeClass("is-hidden");
            new Main().scrollTo($(error));
            button.removeClass("is-loading").prop("disabled", false);
        });
    }

    /**
     * Reset the directory reviewer's copy of the demo (a site administrator), once confirmed: its counts updated
     * @param button The reset button, its texts in its data attributes (the page's language)
     */
    resetDirectoryReviewer(button) {
        Confirm.askFor(button).then(function (confirmed) {
            if (confirmed) {
                new Users().reset(button);
            }
        });
    }

    /**
     * The directory reviewer's reset, confirmed
     *
     * @param button jQuery
     */
    reset(button) {
        const result = $("#directory-reviewer-result");
        button.addClass("is-loading");
        fetch("/api/admin/directory-reviewer/reset", {method: "POST", headers: {"Content-Type": "application/json"}})
            .then(response => response.ok ? response.json() : Promise.reject(response.status))
            .then(review => {
                const copy = button.data("copy").replace("%1$d", review.teams).replace("%2$d", review.surveys).replace("%3$d", review.added_surveys);
                $("#directory-reviewer-copy").text(copy);
                result.removeClass("is-danger").addClass("is-success").text(button.data("done"));
            })
            .catch(() => result.removeClass("is-success").addClass("is-danger").text(button.data("failed")))
            .finally(() => button.removeClass("is-loading"));
    }
}

window.addEventListener('load', function () {
    new Users().init();
})
