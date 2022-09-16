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

    profile() {
        const uri = window.location.pathname;
        if (uri == '/' || uri == '?' || uri == '/?' || uri == '') {
            window.location.href = "/views/users/current";
        } else {
            window.location.href = "/views/users/current?back_url=" + encodeURIComponent(uri);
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

        if ($("#profile")) {
            $("#profile").click(
                function () {
                    new Main().profile();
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

        if ($('#theme')) {
            this.initTheme();
        }
        if ($('#languages')) {
            this.initLanguages();
        }
    }

    initTheme() {
        let theme = $("html").attr("data-theme");
        if (theme === '') {
            //--- Theme has not be set by user or automatically yet
            if (window.matchMedia &&
                window.matchMedia('(prefers-color-scheme: dark)').matches) {
                theme = "dark"
            }
            this.setTheme(theme);
        }

        window.matchMedia('(prefers-color-scheme: dark)')
            .addEventListener('change', event => {
                if (event.matches) {
                    new Main().setTheme("dark");
                } else {
                    new Main().setTheme("light");
                }
            });

        $('#theme').click(
            function () {
                new Main().setTheme($(this).hasClass("dark") ? "light" : "dark");
            }
        );
    }

    setTheme(theme) {
        theme = (theme == "dark") ? "dark" : "light";
        //console.debug(theme);

        const themed = $("html").attr("data-theme"); //$('html').hasClass("dark") ? "dark" : "light";
        if (themed == theme) {
            //console.debug("Theme stays " + theme);
            return;
        }
        Main.theme = theme;
        $("html").attr("data-theme", theme);
        //console.debug("Theme was " + themed + ", changing to " + theme);
        $('#theme').removeClass(theme === "light" ? "dark" : "light");
        $('#theme').addClass(theme);

        const href = $('head link[data-id]').attr('href');
        $('head link[data-id]').attr('href', href.replace(/(dark)|(light)/, theme));

        const src = $('.navbar-brand img').attr('src');
        $('.navbar-brand img').attr('src', src.replace(/(dark)|(light)/, theme));

        let jqxhr = $.ajax({
            url: "/api/users/current",
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/theme", "value": theme } ]),
            contentType: "application/json; charset=utf-8"
        }).fail(function (jqXHR) {
            console.error("The theme could not stored in cookie: " + theme);
        });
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

    /**
     * Scroll to an element, show it in case it wasn't
     *
     * @see https://stackoverflow.com/questions/6677035/scroll-to-an-element-with-jquery
     *
     * @param e DOM element
     */
    scrollTo(e) {
        e.show();
        $([document.documentElement, document.body]).animate({
            scrollTop: e.offset().top
        }, 1500);
    }

    // @see https://html-online.com/articles/get-url-parameters-javascript/
    getUrlVars() {
        let vars = {};
        let parts = window.location.href.replace(/[?&]+([^=&]+)=([^&]*)/gi, function(m,key,value) {
            vars[key] = value;
        });
        return vars;
    }
    // @see https://html-online.com/articles/get-url-parameters-javascript/
    getUrlParam(parameter, defaultValue) {
        let urlparameter = defaultValue;
        if (window.location.href.indexOf(parameter) > -1){
            urlparameter = this.getUrlVars()[parameter];
        }
        return decodeURIComponent(urlparameter);
    }
}

window.addEventListener('load', function () {
    new Main().init();
})