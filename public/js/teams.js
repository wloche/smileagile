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
}

$(document).ready(function() {
    new Teams().init();
});
