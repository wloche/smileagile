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
            } else if (jqXHR.status == 406) {
                window.location.href = '/guests/';
            } else if (jqXHR.status == 404) {
                $("#submitted-error-404").show();
            } else {
                $("#submitted-error").show();
            }
            $("#button-submit").removeClass("is-loading");
            $("#button-submit").prop('disabled', false);
        });
    }

    check() {
        let email = $("#email").val();
        if (email === '') {
            $("#missing-email").fadeIn( "slow");

            $([document.documentElement, document.body]).animate({
                scrollTop: $("#missing-email").offset().top
            }, 1000);
            return false;
        } else {
            $( "#missing-email" ).fadeOut("fast");
        }

        let password = $("#password").val();
        if (password === '') {
            $("#missing-password").fadeIn( "slow");

            $([document.documentElement, document.body]).animate({
                scrollTop: $("#missing-password").offset().top
            }, 1000);
            return false;
        } else {
            $( "#missing-password" ).fadeOut("fast");
        }
        return true;
    }

    /** @see https://github.com/js-cookie/js-cookie */
    submitted(jqXHR) {
        const token = jqXHR.getResponseHeader('Authorization');
        localStorage.setItem('token', token);
        Cookies.set('token', token);
        $("#submitted-complete").show();
        $("form[name=survey]").hide();

        //--- Back to the requested URI
        window.location.href = this.getUrlParam('back_uri', '/');
    }

    init() {
        $(".notification .delete").each(function (index) {
            $(this).click(function () {
                $(this).parent().fadeOut();
            });
        });

        $("#button-submit").click(
            function () {
                new UsersAuth().submit();
            }
        );

        $("form div.field input").keydown(function( event ) {
            if (event.which == 13) {
                event.preventDefault();
                new UsersAuth().submit();
            }
        });

        this.resetForm();
    }

    resetForm() {
        $("#missing-email").hide();
        $("#missing-password").hide();
        $("#submitted-complete").hide();
        $("#submitted-error").hide();
        $("#submitted-error-404").hide();
    }

}

$(document).ready(function() {
    new UsersAuth().init();
});
