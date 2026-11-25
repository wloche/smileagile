/**
 * Personal access tokens of the logged in user, for the MCP server
 *
 * The token value is only shown once, right after its creation.
 *
 * @namespace Users
 */
const API_TOKENS_URL = "/api/users/current/tokens";

class ApiTokens {

    init() {
        $("#api-token-create").click(function () {
            new ApiTokens().create();
        });
        $("#api-token-name").keydown(function (event) {
            if (event.key === "Enter") {
                event.preventDefault();
                new ApiTokens().create();
            }
        });
        $("#api-token-copy").click(function () {
            new ApiTokens().copy($(this));
        });

        this.load();
    }

    /**
     * Label from #api-token-labels (translated by the template)
     */
    label(name) {
        return $("#api-token-labels").attr("data-" + name) || name;
    }

    load() {
        $.ajax({
            url: API_TOKENS_URL,
            type: "GET"
        }).done(function (tokens) {
            new ApiTokens().render(tokens);
        }).fail(function () {
            $("#api-token-error").removeClass("is-hidden").show();
        });
    }

    render(tokens) {
        const tbody = $("#api-tokens-table tbody").empty();
        $("#api-tokens-table").toggleClass("is-hidden", tokens.length === 0);
        $("#api-tokens-empty").toggleClass("is-hidden", tokens.length !== 0);

        const that = this;
        tokens.forEach(function (token) {
            const status = $("<span>").addClass("tag").text(that.label(token.status))
                .addClass(token.status === "active" ? "is-success" : ""); // a plain tag: is-light alone is unreadable in the dark theme

            const actions = $("<td>");
            if (token.status === "active") {
                $("<button>").addClass("button is-small is-danger is-outlined").attr("type", "button")
                    .text(that.label("revoke"))
                    .click(function () {
                        new ApiTokens().revoke(token.api_token_id, $(this));
                    })
                    .appendTo(actions);
            }

            //--- .text(): the names come from the users, never as HTML
            $("<tr>")
                .append($("<td>").text(token.name))
                .append($("<td>").append(token.is_oauth
                    ? $("<span>").text(that.label("oauth")) // An OAuth consent: no token value
                    : $("<code>").text(token.token_prefix + "…")))
                .append($("<td>").text(that.label(token.scope)))
                .append($("<td>").append(status))
                .append($("<td>").text(token.created_on || ""))
                .append($("<td>").text(token.expires_on || ""))
                .append($("<td>").text(token.last_used_on || that.label("never")))
                .append(actions)
                .appendTo(tbody);
        });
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
            new ApiTokens().load();
        }).fail(function (jqXHR) {
            $(jqXHR.status === 422 ? "#api-token-error-422" : "#api-token-error").removeClass("is-hidden").show();
        }).always(function () {
            $("#api-token-create").removeClass("is-loading").prop("disabled", false);
        });
    }

    revoke(id, button) {
        if (!window.confirm(this.label("confirm"))) {
            return;
        }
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
