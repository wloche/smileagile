/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Teams {

    init() {
        $("button.add-survey").each(function (index) {
            $(this).click(function () {
                new Teams().goTo($(this), 'surveys');
            });
        });

        $("button.chart").each(function (index) {
            $(this).click(function () {
                new Teams().goTo($(this), 'chart');
            });
        });

        $("button.comments").each(function (index) {
            $(this).click(function () {
                new Teams().goTo($(this), 'comments');
            });
        });
    }

    /**
     * Go To a subpage of /views/teams/{team_id}
     * @param <button> button
     * @param string page ['surveys', 'chart']
     */
    goTo(button, page) {
        let id = button.parents('tr').attr('id');
        let teamId = this.getTeamId(id);
        window.location.href = "/views/teams/" + teamId + "/" + page;
    }

    /**
     * Extract the team ID
     * @param string id f.e. team-2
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
