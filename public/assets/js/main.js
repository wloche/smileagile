/**
 * Main
 *
 * @namespace Core
 */
class Main {

    /** The app's languages, the footer's links (hreflang) to a profile's (Users\Entity::LANGUAGES) */
    static LANGUAGES = { en: "en-US", fr: "fr-FR" };

    /**
     * An email's shape, for the forms: a name, an @, a domain with a dot and an ending of 2 characters or more (.info,
     * .consulting); loose on purpose, the server judges (FILTER_VALIDATE_EMAIL)
     */
    static isValidEmail(email) {
        return /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)*\.[^\s@.]{2,}$/.test(email);
    }

    /**
     * A new password's rule broken, of the ones the browser checks: its length (its data-min, data-max), in characters as
     * the server counts them; the others (a common password, the email) are the server's
     */
    static passwordRule(elt) {
        const length = [...elt.val()].length;
        if (length < Number(elt.attr("data-min"))) {
            return "too-short";
        }
        if (length > Number(elt.attr("data-max"))) {
            return "too-long";
        }
        return null;
    }

    /** A password field's rule shown (its help, data-rule; the field marked), or none (the field neutral) */
    static showPasswordRule(elt, rule) {
        const helps = elt.parents(".field").find('.help.invalid[data-rule]');
        helps.hide();
        if (rule) {
            helps.filter('[data-rule="' + rule + '"]').show();
            elt.addClass("is-danger");
        } else {
            elt.removeClass("is-danger");
        }
    }

    /** The password's rule a refusal names (a 400: '... rule "common": ...'), or null */
    static refusedPasswordRule(jqXHR) {
        const error = jqXHR.responseJSON ? jqXHR.responseJSON.error : null;
        const match = jqXHR.status === 400 && typeof error === "string" ? /^"password" refused, rule "([a-z-]+)"/.exec(error) : null;
        return match ? match[1] : null;
    }

    /**
     * A wait's notification shown, from a Retry-After's seconds: its .wait text for the minutes left, rounded up, at
     * most its last one (the texts translated on the server, the plural by the language's rule)
     */
    static showWait(notification, seconds) {
        const waits = notification.find(".wait[data-minutes]");
        const last = Number(waits.last().attr("data-minutes"));
        const minutes = Math.min(Math.max(1, Math.ceil((seconds || 0) / 60)), last);
        waits.each(function () {
            $(this).toggleClass("is-hidden", Number($(this).attr("data-minutes")) !== minutes);
        });
        notification.removeClass("is-hidden").show();
    }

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

    /**
     * The sign in page, back to this page once signed in (the sign in page drops a back_uri not to go back to:
     * SocialLogin\ViewsController::backUri())
     */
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
            $("#logout").on("click",
                function () {
                    new Main().logout();
                }
            );
        }

        if ($("#login")) {
            $("#login").on("click",
                function () {
                    new Main().login();
                }
            );
        }

        if ($("#profile")) {
            $("#profile").on("click",
                function () {
                    new Main().profile();
                }
            );
        }

        // Check for click events on the navbar burger icon
        $(".navbar-burger").on("click",
            function() {
                // Toggle the "is-active" class on both the "navbar-burger" and the "navbar-menu"
                $(".navbar-burger").toggleClass("is-active");
                $(".navbar-menu").toggleClass("is-active");
            }
        );

        if ($('#theme')) {
            this.initTheme();
        }

        //--- The vote page's language selector: the page reloaded in the one picked (?lang=, its cookie)
        $("#language-select-lang").on("change", function () {
            $(this).closest("form").trigger("submit");
        });

        //--- The footer's language, signed in: the profile's too (the emails, the next sign-in), then the page in it;
        //--- a guest, or without JavaScript: the link alone (?lang=, its cookie)
        if ($("#logout").length) {
            $("#languages a[hreflang]").on("click", function (event) {
                new Main().setLanguage($(this), event);
            });
        }
    }

    /**
     * A language picked in the footer, signed in: saved in the profile (PATCH /api/users/current, /language), then its
     * link followed; failed, the link still switches the pages. A vote page's other languages: the link as is
     *
     * @param link jQuery The footer's link
     * @param event The click
     */
    setLanguage(link, event) {
        const language = Main.LANGUAGES[link.attr("hreflang")];
        if (!language) {
            return;
        }
        event.preventDefault();
        const href = link.prop("href");
        $.ajax({
            url: "/api/users/current",
            type: "PATCH",
            data: JSON.stringify([{ "op": "replace", "path": "/language", "value": language }]),
            contentType: "application/json; charset=utf-8"
        }).always(function () {
            window.location.href = href;
        });
    }

    initTheme() {
        //--- No theme chosen by the user: the system's (set by layout.html before the page is drawn), followed when it changes
        if (window.matchMedia) {
            window.matchMedia('(prefers-color-scheme: dark)')
                .addEventListener('change', event => {
                    if ($("html").is("[data-theme-system]")) {
                        Main.showTheme(event.matches ? "dark" : "light");
                    }
                });
        }

        //--- Light, Dark or System: a radio group, a click or the arrow keys (the current one focusable, as a radio)
        const choices = $("#theme [data-theme-choice]");
        choices.on("click", function () {
            new Main().setTheme($(this).attr("data-theme-choice"));
        });
        choices.on("keydown", function (event) {
            const step = {ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1}[event.key];
            if (!step) {
                return;
            }
            event.preventDefault();
            const next = choices.eq((choices.index(this) + step + choices.length) % choices.length);
            next.trigger("focus");
            new Main().setTheme(next.attr("data-theme-choice"));
        });
    }

    /**
     * The theme's switch: its choice checked (highlighted, focusable), the others not
     *
     * @param {string} choice "light", "dark" or "system"
     */
    static checkTheme(choice) {
        $("#theme [data-theme-choice]").each(function () {
            const checked = $(this).attr("data-theme-choice") === choice;
            $(this).attr("aria-checked", checked ? "true" : "false")
                .attr("tabindex", checked ? 0 : -1);
        });
    }

    /**
     * Show a theme, without keeping it
     *
     * @param {string} theme "dark" or "light"
     */
    static showTheme(theme) {
        Main.theme = theme;
        $("html").attr("data-theme", theme);
    }

    /**
     * The user's choice: shown, and kept (the theme cookie; signed in, the profile: Users\ApiController); System, the
     * device's theme, followed when it changes (an empty theme)
     *
     * @param {string} choice "dark", "light" or "system"
     */
    setTheme(choice) {
        let theme;
        if (choice === "system") {
            $("html").attr("data-theme-system", "");
            Main.showTheme(window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light");
            theme = "";
        } else {
            theme = (choice == "dark") ? "dark" : "light";
            $("html").removeAttr("data-theme-system");
            Main.showTheme(theme);
        }
        Main.checkTheme(choice === "system" ? "system" : theme);

        let jqxhr = $.ajax({
            url: "/api/users/current",
            type: "PATCH",
            data: JSON.stringify([ { "op": "replace", "path": "/theme", "value": theme } ]),
            contentType: "application/json; charset=utf-8"
        }).fail(function (jqXHR) {
            console.error("The theme could not stored in cookie: " + theme);
        });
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
            path = '/assets/js/' + version + '/' + url;
        } else {
            path = '/assets/js/' + url.replace('.min', '');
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
        //--- Below the sticky navbar (a desktop): the page's own `scroll-padding-top` (common.scss), 0 on a phone
        const offset = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0;
        $([document.documentElement, document.body]).animate({
            scrollTop: Math.max(0, e.offset().top - offset - 12)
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