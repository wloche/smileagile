/**
 * Reset Password logic
 *
 * @namespace Users
 */

window.addEventListener('load', function () {
    new Main().getCachedScript("users.sub-auth.min.js").done(function( script, textStatus ) {
        new UsersSubAuth().init(
            "/api/users/reset-password/" + new Main().getNextUriPart('/views/users/reset-password'),
            function () {
                $("#submitted-complete").show();
                $("#user").hide();
            }
        );
    });
})