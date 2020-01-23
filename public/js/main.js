/**
 * Main
 *
 * @namespace Core
 */
class Main {

    logout() {
        let jqxhr = $.ajax({
            url: "/api/users/auth",
            type: "DELETE",
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            window.location.reload();
        }).fail(function (jqXHR) {
            window.location.reload();
        });
    }

    login() {
        const uri = window.location.pathname;
        window.location.href = "/views/users/auth?back_uri=" + encodeURIComponent(uri);
    }

    init() {
        if ($("#logout")) {
            $("#logout").click(
                function () {
                    new Main().logout();
                }
            );
        }

        if ($("#login")) {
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

        if ($('#languages')) {
            this.initLanguages();
        }
    }

    initLanguages() {
        const lang = $("html").attr("lang").split("-")[0];

        console.log(lang);

        $('#languages li').each(
            function( index ) {
                if ($(this).attr("value") == lang) {
                    $(this).addClass("is-selected");
                } else {
                    $(this).addClass("is-link ");
                    $(this).click(
                        function () {
                            window.location.href = window.location.pathname + "?lang=" + $(this).attr("value");
                        }
                    );
                }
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
