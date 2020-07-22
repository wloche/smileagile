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
        if (uri == '/' || uri == '?' || uri == '/?' || uri == '') {
            window.location.href = "/views/users/auth";
        } else {
            window.location.href = "/views/users/auth?back_uri=" + encodeURIComponent(uri);
        }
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
     * @link https://stackoverflow.com/questions/2255689/how-to-get-the-file-path-of-the-currently-executing-javascript-code
     * @returns {string}
     */
    getScriptVersion() {
        const scripts = $("script[src]");
        const currentScript = scripts[ scripts.length - 1 ].src;
        const regex = /js\/([0-9]+\.[0-9]+\.[0-9]+)\//gm;
        const match = regex.exec(currentScript);

        if (match) {
            return match[1];
        }
        return '';
    }

    /**
     * Cached version of getScript()
     * @see https://api.jquery.com/jQuery.getScript/
     * @param url
     * @param options
     * @returns jqXHR
     */
    getCachedScript(url, options) {
        const version = this.getScriptVersion();
        let path = '';
        if (version) {
            path = '/js/' + version + '/' + url;
        } else {
            path = '/js/' + url.replace('.min', '');
        }

        options = $.extend( options || {}, {
            dataType: "script",
            cache: true,
            url: path
        });
        return jQuery.ajax( options );
    }

    /**
     * Get the next URI part
     *
     * e.g. "/views/users/reset-password"
     * on the path "/views/users/reset-password/aad37993daf4f5625cc2a752a47c86008173"
     * will return aad37993daf4f5625cc2a752a47c86008173
     *
     * @param uri
     * @returns {string|null}
     */
    getNextUriPart(uri) {
        const pathname = window.location.pathname;
        const path = pathname.split("/");
        const uriParts = uri.split("/");

        let i;

        if (uriParts.length >= path.length) {
            return null;
        }

        for (i = 0; i < uriParts.length; i++) {
            if (uriParts[i] !== path[i]) {
                return null;
            }
        }

        return path[i];
    }

    displayNotification() {
        if (Notification.permission == 'granted') {
            navigator.serviceWorker.getRegistration().then(function(reg) {
                const title = 'New Survey 2!!';
                const options = {
                    "body": "There is a new survey. Willing to vote now?",
                    // "icon": "/images/favicon-192.png",
                    icon: "/images/teams/99lb.jpg",
                    "vibrate": [200, 100, 200, 100, 200, 100, 400],
                    "tag": "request",
                    "actions": [
                        { "action": "yes", "title": "Yes", "icon": "/images/check.png" },
                        { "action": "no", "title": "No", "icon": "/images/times.png" }
                    ],
                    data: {
                        dateOfArrival: Date.now(),
                        primaryKey: 1
                    }
                }

                reg.showNotification(title, options);
            });
        }
    }
}

$(document).ready(function() {
    // Notification.requestPermission(function(status) {
    //     console.log('Notification permission status:', status);
    // });

    new Main().init();
    // new Main().displayNotification();
});
