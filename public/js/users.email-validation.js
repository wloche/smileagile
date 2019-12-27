/**
 * Users email validation logic
 *
 * @namespace Users
 */
$(document).ready(function() {
    new Main().getCachedScript("/js/users.sub-auth.js").done(function( script, textStatus ) {
        new UsersSubAuth().init("/api/users/email-validation");
    });
});
