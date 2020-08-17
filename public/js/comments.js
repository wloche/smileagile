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

    copyVotesComments(button) {
        const votes = $(button).parents('.card');
        const includeEmptyComments = $("#check-comments").prop("checked");

        let txt = "";
        $(votes).find("ul.votes li").each(function (index) {
            let comment = $(this).children('p');
            if (includeEmptyComments || comment.length !== 0) {
                txt += $(this).children('span').text();

                if (comment.length !== 0) {
                    txt += "\t" + comment.text();
                }

                txt += "\n";
            }
        });
        $(button).attr("data-clipboard-text", txt);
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

        $("#button-back").click(
            function () {
                window.location.href = "/views/teams";
            }
        );

        $(".copy-survey-comments").click(
            function () {
                new Comments().copyVotesComments(this);
            }
        );
        new ClipboardJS('.copy-survey-comments');

        this.hideNonCommented();
    }
}

window.addEventListener('load', function () {
    bulmaCarousel.attach('#carousel-votes', {
        slidesToScroll: 1,
        slidesToShow: 3
    });
    new Comments().init();
})