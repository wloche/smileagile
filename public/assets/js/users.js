/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Users {

    init() {
        $("#users tr").each(function () {
            $(this).click(function () {
                new Users().goTo($(this));
            });
        });
        $("#directory-reviewer-reset").click(function () {
            new Users().resetDirectoryReviewer($(this));
        });
    }

    /**
     * Reset the directory reviewer's copy of the demo (a site administrator), once confirmed: its counts updated
     * @param button The reset button, its texts in its data attributes (the page's language)
     */
    resetDirectoryReviewer(button) {
        if (!window.confirm(button.data("confirm"))) {
            return;
        }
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

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param row <tr>
     */
    goTo(row) {
        let id = row.attr('id');
        let userId = this.getUserId(id);
        if (userId) {
            window.location.href = "/views/users/" + userId;
        }
    }

    /**
     * Extract the user ID
     * @param id string f.e. user-2
     * @returns {null|string}
     */
    getUserId(id) {
        if (!id) {
            return null;
        }
        const a = id.split("-");
        if (a[0] !== "user") {
            return null;
        }
        return a[1];
    }
}

window.addEventListener('load', function () {
    new Users().init();
})