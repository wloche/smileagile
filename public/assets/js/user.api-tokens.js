/**
 * Personal access tokens of the logged in user, for the MCP server
 *
 * The token value is only shown once, right after its creation. The active tokens by default, the inactive ones
 * (expired or revoked) in a second tab: split here, from each token's status. The ones expiring soon highlighted, the
 * ones expired in the last 30 days said above the tabs; each renewed in a click (a new token, the old one revoked), an
 * expiring one from its row, an expired one from the notice (its row: none); an OAuth connection reconnected from its AI
 * assistant instead.
 *
 * @namespace Users
 */
const API_TOKENS_URL = "/api/users/current/tokens";

/** An active token expiring within these days: highlighted, Renew offered */
const EXPIRING_SOON_DAYS = 7;
/** A token expired within these days, not renewed: a notice above the tabs */
const RECENTLY_EXPIRED_DAYS = 30;
const DAY_MS = 86400000;

class ApiTokens {

    init() {
        $("#api-token-create").on("click", function () {
            new ApiTokens().create();
        });
        $("#api-token-name").on("keydown", function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                new ApiTokens().create();
            }
        });
        $("#api-token-copy").on("click", function () {
            new ApiTokens().copy($(this));
        });
        $("#api-tokens-tabs li").on("click", function (event) {
            event.preventDefault();
            new ApiTokens().select($(this).attr("data-filter"));
        });

        this.load();
    }

    /**
     * Label from #api-token-labels (translated by the template)
     */
    label(name) {
        return $("#api-token-labels").attr("data-" + name) || name;
    }

    /**
     * @param {string|undefined} filter The tab to show once loaded, f.e. "active" after a creation: else the one shown
     * @param {Function|undefined} then Once shown
     */
    load(filter, then) {
        $.ajax({
            url: API_TOKENS_URL,
            type: "GET"
        }).done(function (tokens) {
            if (filter) {
                $("#api-tokens-tabs").attr("data-selected", filter);
            }
            $("#api-tokens-tabs").data("tokens", tokens);
            new ApiTokens().render(tokens);
            if (then) {
                then();
            }
        }).fail(function () {
            $("#api-token-error").removeClass("is-hidden").show();
        });
    }

    /**
     * Show a tab: its tokens, from the last ones loaded
     *
     * @param {string} filter "active" or "inactive"
     */
    select(filter) {
        $("#api-tokens-tabs").attr("data-selected", filter);
        this.render($("#api-tokens-tabs").data("tokens") || []);
    }

    render(tokens) {
        const tabs = $("#api-tokens-tabs");
        const selected = tabs.attr("data-selected") === "inactive" ? "inactive" : "active";
        //--- By priority of renewal: the active ones expiring first on top; the inactive ones, the expired (renewable)
        //--- before the revoked, the most recently expired first (the likeliest still used by an AI assistant)
        const expiry = token => ApiTokens.time(token.expires_on);
        const split = {
            active: tokens.filter(token => token.status === "active").sort((a, b) => expiry(a) - expiry(b)),
            inactive: tokens.filter(token => token.status !== "active").sort((a, b) =>
                (a.status === "expired" ? 0 : 1) - (b.status === "expired" ? 0 : 1)
                || (a.status === "expired" ? expiry(b) - expiry(a) : ApiTokens.time(b.revoked_on) - ApiTokens.time(a.revoked_on)))
        };
        const shown = split[selected];
        const now = Date.now();
        const recentlyExpired = token => token.status === "expired" && now - ApiTokens.time(token.expires_on) <= RECENTLY_EXPIRED_DAYS * DAY_MS;
        this.renderExpired(tokens.filter(recentlyExpired));

        //--- No token at all: no tab; else a tab per status, its count
        tabs.toggleClass("is-hidden", tokens.length === 0);
        $("#api-tokens-empty").toggleClass("is-hidden", tokens.length !== 0);
        const that = this;
        tabs.find("li").each(function () {
            const filter = $(this).attr("data-filter");
            $(this).toggleClass("is-active", filter === selected)
                .find("a").attr("aria-selected", filter === selected ? "true" : "false")
                .text(that.label("tab-" + filter).replace("%s", split[filter].length));
        });

        $("#api-tokens-panel").attr("aria-labelledby", "api-tokens-tab-" + selected);

        //--- An empty tab says so
        $("#api-tokens-table").toggleClass("is-hidden", shown.length === 0);
        $("#api-tokens-tab-empty").text(this.label("empty-" + selected))
            .toggleClass("is-hidden", tokens.length === 0 || shown.length !== 0);

        const tbody = $("#api-tokens-table tbody").empty();
        shown.forEach(function (token) {
            let status = $("<span>").addClass("tag").text(that.label(token.status))
                .addClass(token.status === "active" ? "is-success" : ""); // a plain tag: is-light alone is unreadable in the dark theme

            //--- The buttons spaced when they wrap (a narrow window)
            const actions = $("<div>").addClass("buttons are-small is-justify-content-flex-end");
            //--- Expiring soon: said, its Renew (an OAuth connection: reconnected from its assistant)
            const expires = ApiTokens.time(token.expires_on);
            if (token.status === "active" && expires - now <= EXPIRING_SOON_DAYS * DAY_MS) {
                status = status.add($("<span>").addClass("tag is-warning").attr("title", token.expires_on + " UTC")
                    .text(that.label("expires-soon").replace("%s", ApiTokens.relative(expires, now))));
                actions.append(that.renewAction(token));
            }
            if (token.status === "active") {
                $("<button>").addClass("button is-small is-danger is-outlined").attr("type", "button")
                    .text(that.label("revoke"))
                    .on("click", function () {
                        new ApiTokens().revoke(token, $(this));
                    })
                    .appendTo(actions);
            }

            //--- .text(): the names come from the users, never as HTML
            $("<tr>")
                .append($("<td>").text(token.name).attr("title", token.created_on ? that.label("created-on").replace("%s", token.created_on + " UTC") : null))
                .append($("<td>").append(token.is_oauth
                    ? $("<span>").text(that.label("oauth")) // An OAuth consent: no token value
                    : $("<code>").css("white-space", "nowrap").text(token.token_prefix + "…")))
                .append($("<td>").text(that.label(token.scope)))
                .append($("<td>").append($("<div>").addClass("tags").append(status)))
                .append(ApiTokens.dateCell(token.expires_on))
                .append(token.last_used_on ? ApiTokens.dateCell(token.last_used_on) : $("<td>").text(that.label("never")))
                .append($("<td>").append(actions))
                .appendTo(tbody);
        });
    }

    /**
     * The tokens expired recently, not renewed: a notice, each with its Renew (or the reconnect hint)
     *
     * @param {Object[]} expired
     */
    renderExpired(expired) {
        //--- Shown with .toggle(), not only its class: user.js hides the page's notifications inline at load (.hide())
        const notice = $("#api-tokens-expired").removeClass("is-hidden").toggle(expired.length > 0);
        const list = notice.find("ul").empty();
        const now = Date.now();
        const that = this;
        expired.forEach(function (token) {
            //--- .text(): the names come from the users, never as HTML
            $("<li>").addClass("mb-1")
                .append($("<strong>").text(token.name)).append(" ")
                .append($("<span>").attr("title", token.expires_on + " UTC")
                    .text(that.label("expired-ago").replace("%s", ApiTokens.relative(ApiTokens.time(token.expires_on), now))))
                .append(" ").append(that.renewAction(token))
                .appendTo(list);
        });
    }

    /**
     * Renew a token: its button; an OAuth connection, the reconnect hint (no token to copy)
     *
     * @param {Object} token
     * @returns jQuery
     */
    renewAction(token) {
        if (token.is_oauth) {
            return $("<span>").addClass("is-size-7").text(this.label("reconnect"));
        }
        return $("<button>").addClass("button is-small is-warning").attr("type", "button")
            .text(this.label("renew"))
            .on("click", function () {
                new ApiTokens().renew(token, $(this));
            });
    }

    /**
     * Renew a token, once confirmed: the new one's value shown once, as a creation (POST …/{id}/renew: the old one
     * revoked, in one transaction)
     *
     * @param {{api_token_id: number, name: string}} token
     * @param button jQuery
     */
    renew(token, button) {
        const that = this;
        Confirm.ask({title: this.label("renew-title"), message: this.label("renew-confirm"), item: token.name, action: this.label("renew")})
            .then(function (confirmed) {
                if (confirmed) {
                    that.sendRenew(token.api_token_id, button);
                }
            });
    }

    /**
     * A token renewed, confirmed
     *
     * @param {number} id
     * @param button jQuery
     */
    sendRenew(id, button) {
        $(".notification[id^='api-token-']").hide();
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: API_TOKENS_URL + "/" + encodeURIComponent(id) + "/renew",
            type: "POST",
            contentType: "application/json; charset=utf-8"
        }).done(function (token) {
            $("#api-token-value").val(token.token);
            $("#api-token-created").removeClass("is-hidden").show();
            //--- Once the list is reloaded (a long one takes a while), the new value in view, selected to be copied
            new ApiTokens().load("active", function () {
                new Main().scrollTo($("#api-token-created"));
                $("#api-token-value").trigger("focus").trigger("select");
            });
        }).fail(function (jqXHR) {
            const tooMany = jqXHR.status === 422 && (jqXHR.responseText || "").indexOf("Too many") !== -1;
            $(tooMany ? "#api-token-error-422" : "#api-token-error").removeClass("is-hidden").show();
            button.removeClass("is-loading").prop("disabled", false);
        });
    }

    /**
     * A date's cell: the day only (the table narrower), its time on hover
     *
     * @param {string|null} date The API's, UTC: "2026-11-25 14:00:00"
     * @returns jQuery
     */
    static dateCell(date) {
        return $("<td>").css("white-space", "nowrap").text(date ? String(date).slice(0, 10) : "").attr("title", date ? date + " UTC" : null);
    }

    /**
     * @param {string} date The API's, UTC: "2026-11-25 14:00:00"
     * @returns {number} Its time (ms)
     */
    static time(date) {
        return new Date(String(date).replace(" ", "T") + "Z").getTime();
    }

    /**
     * A time relative to now, in the page's language (dates.js), f.e. "in 3 days", "2 days ago"
     *
     * @param {number} time
     * @param {number} now
     * @returns {string}
     */
    static relative(time, now) {
        if (window.Intl && Intl.RelativeTimeFormat && typeof RelativeDates !== "undefined") {
            const format = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: "auto" });
            return RelativeDates.format(format, new Date(time), new Date(now));
        }
        return new Date(time).toISOString().slice(0, 10);
    }

    create() {
        const name = $("#api-token-name").val().trim();
        $("#api-token-name-mandatory").toggleClass("is-hidden", name !== "");
        if (name === "") {
            return;
        }

        //--- user.js hides the notifications with .hide() (display: none): show them with .show()
        $(".notification[id^='api-token-']").hide();
        $("#api-token-create").addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: API_TOKENS_URL,
            type: "POST",
            data: JSON.stringify({
                name: name,
                scope: $("#api-token-scope").val(),
                expires_in_days: parseInt($("#api-token-expiration").val(), 10)
            }),
            contentType: "application/json; charset=utf-8"
        }).done(function (token) {
            $("#api-token-value").val(token.token);
            $("#api-token-created").removeClass("is-hidden").show();
            $("#api-token-name").val("");
            new ApiTokens().load("active");
        }).fail(function (jqXHR) {
            $(jqXHR.status === 422 ? "#api-token-error-422" : "#api-token-error").removeClass("is-hidden").show();
        }).always(function () {
            $("#api-token-create").removeClass("is-loading").prop("disabled", false);
        });
    }

    /**
     * Revoke a token, once confirmed
     *
     * @param {{api_token_id: number, name: string}} token
     * @param button jQuery
     */
    revoke(token, button) {
        const that = this;
        Confirm.ask({title: this.label("revoke-title"), message: this.label("confirm"), item: token.name, action: this.label("revoke"), danger: true})
            .then(function (confirmed) {
                if (confirmed) {
                    that.sendRevoke(token.api_token_id, button);
                }
            });
    }

    /**
     * A token revoked, confirmed
     *
     * @param {number} id
     * @param button jQuery
     */
    sendRevoke(id, button) {
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: API_TOKENS_URL + "/" + encodeURIComponent(id),
            type: "DELETE"
        }).done(function () {
            new ApiTokens().load();
        }).fail(function () {
            $("#api-token-error").removeClass("is-hidden").show();
            button.removeClass("is-loading").prop("disabled", false);
        });
    }

    copy(button) {
        const value = $("#api-token-value").val();
        navigator.clipboard.writeText(value).then(function () {
            const text = button.text();
            button.text(button.attr("data-copied"));
            setTimeout(function () {
                button.text(text);
            }, 2000);
        });
    }
}

window.addEventListener('load', function () {
    new ApiTokens().init();
});
