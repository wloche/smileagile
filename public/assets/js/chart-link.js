/**
 * A team's or a department's chart shared as a public link, on its morale page (chart-link.html): published, copied,
 * renewed, revoked (its API in data-api, f.e. /api/teams/{id}/token). Loaded when the panel opens: one link or none
 * (404). The link works for about 6 months: its expiry shown, a warning a month before; renewing replaces it (revoked,
 * then published again). A department's: published by an owner of all its teams only (else the Share button greyed,
 * or, a link published, Publish and Renew left out), refused once its publisher no longer owns them all
 * (not_owned_teams: said why).
 */

/** A link expiring within these days: a warning, Renew put forward */
const CHART_LINK_EXPIRING_DAYS = 30;
const CHART_LINK_DAY_MS = 86400000;

class ChartLink {

    init() {
        const that = this;
        this.panel = $("#chart-link");
        if (!this.panel.length) {
            return;
        }
        this.url = this.panel.attr("data-api");
        this.loaded = false;

        $("#chart-link-toggle").on("click", function () {
            that.toggle($(this));
        });
        $("#chart-link-publish").on("click", function () {
            that.publish($(this));
        });
        $("#chart-link-copy").on("click", function () {
            that.copy($(this));
        });
        $("#chart-link-renew").on("click", function () {
            that.renew($(this));
        });
        $("#chart-link-revoke").on("click", function () {
            that.revoke($(this));
        });
    }

    /**
     * Label from #chart-link-labels (translated by the template)
     */
    label(name) {
        return $("#chart-link-labels").attr("data-" + name) || name;
    }

    /**
     * The panel opened or closed: loaded the first time
     *
     * @param button jQuery
     */
    toggle(button) {
        const open = this.panel.hasClass("is-hidden");
        this.panel.toggleClass("is-hidden", !open);
        button.attr("aria-expanded", open ? "true" : "false").toggleClass("is-active", open);
        if (open && !this.loaded) {
            this.load();
        }
    }

    load() {
        const that = this;
        this.show("loading");

        $.ajax({
            url: this.url,
            type: "GET"
        }).done(function (link) {
            that.loaded = true;
            that.render(link);
        }).fail(function (xhr) {
            if (xhr.status === 404) {
                that.loaded = true;
                that.render(null);
            } else {
                that.show("error");
            }
        });
    }

    /**
     * One part of the panel shown: loading, none, published or error
     *
     * @param {string} part
     */
    show(part) {
        ["loading", "none", "published", "error"].forEach(function (name) {
            $("#chart-link-" + name).toggleClass("is-hidden", name !== part);
        });
    }

    /**
     * The link, or none: its address, its expiry, a warning when it's near or past
     *
     * @param {{url: string, expires_on: string}|null} link
     */
    render(link) {
        if (!link) {
            this.show("none");
            return;
        }
        this.show("published");
        $("#chart-link-url").val(link.url);

        const refused = link.not_owned_teams || [];
        $("#chart-link-refused").text(refused.length ? this.label("refused").replace("%s", refused.join(", ")) : "")
            .toggleClass("is-hidden", !refused.length);

        const expires = new Date(link.expires_on);
        const now = new Date();
        const date = expires.toLocaleDateString(document.documentElement.lang || undefined, {year: "numeric", month: "long", day: "numeric"});
        const expired = expires.getTime() <= now.getTime();
        $("#chart-link-expiry").text(this.label(expired ? "expired-on" : "expires-on").replace("%s", date))
            .attr("title", link.expires_on);

        const warning = $("#chart-link-warning").removeClass("is-warning is-danger");
        if (expired) {
            warning.addClass("is-danger").text(this.label("expired")).removeClass("is-hidden");
        } else if (expires.getTime() - now.getTime() <= CHART_LINK_EXPIRING_DAYS * CHART_LINK_DAY_MS) {
            warning.addClass("is-warning").text(this.label("expires-soon").replace("%s", ChartLink.relative(expires, now)))
                .removeClass("is-hidden");
        } else {
            warning.addClass("is-hidden").text("");
        }
        $("#chart-link-renew").toggleClass("is-warning", !warning.hasClass("is-hidden"));
    }

    /**
     * @param button jQuery
     */
    publish(button) {
        const that = this;
        button.addClass("is-loading").prop("disabled", true);

        $.ajax({
            url: this.url,
            type: "POST"
        }).done(function (link) {
            that.render(link);
        }).fail(function () {
            that.show("error");
        }).always(function () {
            button.removeClass("is-loading").prop("disabled", false);
        });
    }

    /**
     * A new link instead of the current one, once confirmed: revoked, then published again
     *
     * @param button jQuery
     */
    renew(button) {
        const that = this;
        Confirm.ask({title: this.label("renew-title"), message: this.label("renew-confirm"), action: this.label("renew")})
            .then(function (confirmed) {
                if (!confirmed) {
                    return;
                }
                button.addClass("is-loading").prop("disabled", true);
                $.ajax({
                    url: that.url,
                    type: "DELETE"
                }).done(function () {
                    that.publish(button);
                }).fail(function () {
                    that.show("error");
                    button.removeClass("is-loading").prop("disabled", false);
                });
            });
    }

    /**
     * The link revoked, once confirmed: it stops working at once
     *
     * @param button jQuery
     */
    revoke(button) {
        const that = this;
        Confirm.ask({title: this.label("revoke-title"), message: this.label("revoke-confirm"), action: this.label("revoke"), danger: true})
            .then(function (confirmed) {
                if (!confirmed) {
                    return;
                }
                button.addClass("is-loading").prop("disabled", true);
                $.ajax({
                    url: that.url,
                    type: "DELETE"
                }).done(function () {
                    that.render(null);
                }).fail(function () {
                    that.show("error");
                }).always(function () {
                    button.removeClass("is-loading").prop("disabled", false);
                });
            });
    }

    /**
     * @param button jQuery
     */
    copy(button) {
        const value = $("#chart-link-url").val();
        navigator.clipboard.writeText(value).then(function () {
            const text = button.text();
            button.text(button.attr("data-copied"));
            setTimeout(function () {
                button.text(text);
            }, 2000);
        });
    }

    /**
     * A date relative to now, in the page's language (dates.js), f.e. "in 3 weeks"; else the date
     *
     * @param {Date} date
     * @param {Date} now
     * @returns {string}
     */
    static relative(date, now) {
        if (window.Intl && Intl.RelativeTimeFormat && typeof RelativeDates !== "undefined") {
            const format = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, {numeric: "auto"});
            return RelativeDates.format(format, date, now);
        }
        return date.toISOString().slice(0, 10);
    }
}

window.addEventListener("load", function () {
    new ChartLink().init();
});
