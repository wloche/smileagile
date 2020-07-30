/**
 * Users account workflow logic
 *
 * @namespace Users
 */
window.onload = function () {
    new Main().getCachedScript("users.sub-auth.min.js").done(function( script, textStatus ) {
        new UsersSubAuth().init(
            "/api/users/email-validation",
            function () {
                window.location.href = window.location.href + "?auth-passed=1";
            }
        );
    });
}