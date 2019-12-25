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

    login() {
        const uri = window.location.pathname;
        window.location.href = "/views/users/auth?back_uri=" + encodeURIComponent(uri);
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
        } else {
            $("#login").click(
                function () {
                    new Main().login();
                }
            );
        }
    }
}

$(document).ready(function() {
    new Main().init();
});
