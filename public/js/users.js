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