/**
 * The confidential OAuth clients (users.html, a site administrator's): create one (its ID and secret shown once, its row
 * added), a new secret (shown once), delete one (its users disconnected); each change confirmed first (confirm.js).
 * The texts in the box's data attributes (the page's language); the values set as text, never as HTML
 *
 * @namespace OAuthClients
 */
class OAuthClients {

    init() {
        this.box = $("#oauth-clients");
        if (!this.box.length) {
            return;
        }
        const self = this;
        $("#oauth-client-form").on("submit", function (event) {
            event.preventDefault();
            self.create($(this));
        });
        $("#oauth-clients-table").on("click", ".oauth-client-rotate", function () {
            self.rotate($(this).closest("tr"));
        }).on("click", ".oauth-client-delete", function () {
            self.remove($(this).closest("tr"));
        });
    }

    /**
     * A new client: its name, its redirect URIs (one per line); the form reset once created, kept as typed if refused
     *
     * @param form jQuery
     */
    create(form) {
        const button = form.find("button[type=submit]").addClass("is-loading");
        const body = {
            name: $("#oauth-client-name").val().trim(),
            redirect_uris: $("#oauth-client-uris").val().split(/\s+/).filter(uri => uri !== "")
        };
        this.request("POST", "/api/admin/oauth-clients", body)
            .then(client => {
                this.showSecret(client.client_id, client.client_secret);
                this.addRow(client);
                //--- Ready for the next one: the name empty, the redirect URIs back to their default
                form[0].reset();
            })
            .finally(() => button.removeClass("is-loading"));
    }

    /**
     * A client's new secret, once confirmed
     *
     * @param row jQuery
     */
    rotate(row) {
        Confirm.ask({
            title: this.box.data("rotate-title"),
            message: this.box.data("rotate-confirm"),
            item: row.data("name"),
            action: row.find(".oauth-client-rotate").text().trim()
        }).then(confirmed => {
            if (confirmed) {
                this.request("POST", "/api/admin/oauth-clients/" + row.data("client-id") + "/secret")
                    .then(client => this.showSecret(client.client_id, client.client_secret));
            }
        });
    }

    /**
     * A client deleted, once confirmed: its row gone
     *
     * @param row jQuery
     */
    remove(row) {
        Confirm.ask({
            title: this.box.data("delete-title"),
            message: this.box.data("delete-confirm"),
            item: row.data("name"),
            action: row.find(".oauth-client-delete").text().trim(),
            danger: true
        }).then(confirmed => {
            if (confirmed) {
                this.request("DELETE", "/api/admin/oauth-clients/" + row.data("client-id"))
                    .then(() => {
                        this.hideSecret(row.data("client-id"));
                        row.remove();
                        this.toggleEmpty();
                    });
            }
        });
    }

    /**
     * An API call: its JSON answer, or its error shown
     *
     * @param method string
     * @param url string
     * @param body object|undefined
     * @returns Promise
     */
    request(method, url, body) {
        const result = $("#oauth-clients-result").text("");
        return fetch(url, {
            method: method,
            headers: {"Content-Type": "application/json"},
            body: body === undefined ? undefined : JSON.stringify(body)
        }).then(response => {
            if (response.status === 204) {
                return null;
            }
            return response.json().then(json => response.ok ? json : Promise.reject(json.error || response.status));
        }).catch(error => {
            result.text(this.box.data("failed") + " " + error);
            return Promise.reject(error);
        });
    }

    /**
     * The secret, shown once
     *
     * @param clientId string
     * @param secret string
     */
    showSecret(clientId, secret) {
        $("#oauth-client-secret-id").text(clientId);
        $("#oauth-client-secret-value").text(secret);
        $("#oauth-client-secret").prop("hidden", false)[0].scrollIntoView({block: "nearest"});
    }

    /**
     * The secret hidden, its values cleared, when it's the deleted client's (another one's, still to copy, stays)
     *
     * @param clientId string
     */
    hideSecret(clientId) {
        if ($("#oauth-client-secret-id").text() !== clientId) {
            return;
        }
        $("#oauth-client-secret-id, #oauth-client-secret-value").text("");
        $("#oauth-client-secret").prop("hidden", true);
    }

    /**
     * A new client's row, as the page draws it
     *
     * @param client object
     */
    addRow(client) {
        const row = $("<tr>").attr("data-client-id", client.client_id).attr("data-name", client.name);
        const name = $("<td>").text(client.name).append("<br>", $("<code class='is-size-7'>").text(client.client_id));
        const uris = $("<td class='is-size-7'>");
        client.redirect_uris.forEach((uri, index) => uris.append(index ? "<br>" : "", document.createTextNode(uri)));
        const actions = $("#oauth-clients-template").length ? $("#oauth-clients-template").html() : null;
        const buttons = $("<td class='has-text-right'>");
        if (actions !== null) {
            buttons.html(actions);
        }
        row.append(name, uris, $("<td>"), $("<td>").text("0"), $("<td>").text(this.box.data("never")), buttons);
        $("#oauth-clients-table tbody").prepend(row);
        this.toggleEmpty();
    }

    /**
     * The table, or "no client yet"
     */
    toggleEmpty() {
        const empty = $("#oauth-clients-table tbody tr").length === 0;
        $("#oauth-clients-table").prop("hidden", empty);
        $("#oauth-clients-empty").prop("hidden", !empty);
    }
}

window.addEventListener('load', function () {
    new OAuthClients().init();
})
