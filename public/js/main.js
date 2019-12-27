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
            $("#navbar").removeClass('is-hidden');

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

        // Check for click events on the navbar burger icon
        $(".navbar-burger").click(
            function() {
                // Toggle the "is-active" class on both the "navbar-burger" and the "navbar-menu"
                $(".navbar-burger").toggleClass("is-active");
                $(".navbar-menu").toggleClass("is-active");
            }
        );
    }

    /**
     * Cached version of getScript()
     * @see https://api.jquery.com/jQuery.getScript/
     * @param url
     * @param options
     * @returns jqXHR
     */
    getCachedScript(url, options) {
        options = $.extend( options || {}, {
            dataType: "script",
            cache: true,
            url: url
        });
        return jQuery.ajax( options );
    }
}

$(document).ready(function() {
    new Main().init();
});
