/**
 * Create the Comments logic
 *
 * @namespace Teams
 */
class Comments {

    hideNonCommented() {
        $("ul.votes li").each(function (index) {
            if ($(this).children('p').length == 0) {
                 $(this).fadeOut();
            }
        });
    }

    showNonCommented() {
        $("ul.votes li").each(function (index) {
            if ($(this).children('p').length == 0) {
                 $(this).fadeIn();
            }
        });
    }

    init() {
        $("#check-comments").click(
            function () {
                if ($(this).prop("checked")) {
                    new Comments().showNonCommented()
                } else {
                    new Comments().hideNonCommented();
                }
            }
        );

        $("#button-cancel").click(
            function () {
                window.location.href = "/views/teams";
            }
        );

        this.hideNonCommented();
    }

}

$(document).ready(function() {
    new Comments().init();
});
