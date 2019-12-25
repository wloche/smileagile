/**
 * Main
 *
 * @namespace Core
 */
class Main {

    logout() {
        Cookies.remove('token');
        localStorage.removeItem('token');
        window.location.reload();
    }

    init() {
        if (Cookies.get('token')) {
            $("#login").addClass('is-hidden');
            $("#signup").addClass('is-hidden');

            $("#logout").removeClass('is-hidden');
            $("#logout").click(
                function () {
                    new Main().logout();
                }
            );
        }
    }
}

$(document).ready(function() {
    new Main().init();
});
