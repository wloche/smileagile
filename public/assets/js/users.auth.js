/**
 * Create a survey logic
 *
 * @namespace Surveys
 */
class UsersAuth {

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

    submit() {
        this.resetForm();

        if (!this.check()) {
            return false;
        }

        let email = $("#email").val();
        let password = $("#password").val();

        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);

        let jqxhr = $.ajax({
            url: "/api/users/auth",
            type: "POST",
            data: JSON.stringify({email: email, password: password}),
            contentType: "application/json; charset=utf-8"
        }).done(function (data, textStatus, jqXHR) {
            new UsersAuth().submitted(jqXHR);
        }).fail(function (jqXHR) {
            if (jqXHR.status == 416 && jqXHR.responseJSON && jqXHR.responseJSON.location) {
                window.location.href = jqXHR.responseJSON.location;
            } else if (jqXHR.status == 404) {
                $("#submitted-error-404").show();
            } else if (jqXHR.status == 429) {
                Main.showWait($("#submitted-error-429"), parseInt(jqXHR.getResponseHeader("Retry-After"), 10));
            } else {
                $("#submitted-error").show();
            }
            $("#button-submit").removeClass("is-loading");
            $("#button-submit").prop('disabled', false);
        });
    }

    /**
     * The email and the password checked (FormValidation): each field marked, its help shown, the first one focused
     *
     * @return {boolean}
     */
    check() {
        return new FormValidation().validate();
    }

    /** @see https://github.com/js-cookie/js-cookie */
    submitted(jqXHR) {
        $("#submitted-complete").show();
        $("form[name=survey]").hide();

        //--- Back to the requested URI
        window.location.href = this.getBackUri('/views/teams');
    }

    /**
     * back_uri, only when it is a path on this site (no open redirect), defaultValue otherwise; the page already
     * dropped one not to go back to (a sign-in page, an unknown page: SocialLogin\ViewsController::backUri()).
     * The query string is kept (OAuth authorize flow).
     */
    getBackUri(defaultValue) {
        let backUri;
        try {
            backUri = this.getUrlParam('back_uri', defaultValue);
        } catch (e) {
            return defaultValue; // Malformed URI sequence
        }

        if (typeof backUri !== 'string' || !backUri.startsWith('/')
            || backUri.startsWith('//') || backUri.startsWith('/\\')) {
            return defaultValue;
        }

        let url;
        try {
            url = new URL(backUri, window.location.origin);
        } catch (e) {
            return defaultValue;
        }
        if (url.origin !== window.location.origin) {
            return defaultValue;
        }

        return url.pathname + url.search + url.hash;
    }

    init() {
        $("#button-submit").on("click",
            function () {
                new UsersAuth().submit();
            }
        );

        $("form div.field input").on("keydown", function( event ) {
            if (event.which == 13) {
                event.preventDefault();
                new UsersAuth().submit();
            }
        });

        $('#email').trigger('focus');
        this.resetForm();
    }

    resetForm() {
        $("#submitted-complete").hide();
        $("#submitted-error").hide();
        $("#submitted-error-404").hide();
        $("#submitted-error-429").addClass("is-hidden");
    }
}

window.addEventListener('load', function () {
    new UsersAuth().init();
})