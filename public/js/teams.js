/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Teams {

    init() {
        $("button.add-survey").each(function (index) {
            $(this).click(function () {
                let id = $(this).parents('tr').attr('id');
                let teamId = new Teams().getTeamId(id);
                window.location.href = "/views/teams/" + teamId + "/surveys";
            });
        });

        $("button.chart").each(function (index) {
            $(this).click(function () {
                let id = $(this).parents('tr').attr('id');
                let teamId = new Teams().getTeamId(id);
                window.location.href = "/views/teams/" + teamId + "/chart";
            });
        });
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
