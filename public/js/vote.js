function check_happiness() {
    let happiness = $( "input[type=radio][name=happiness]:checked" ).val();

    if (isNaN(happiness)) {
        $( "#missing-happiness" ).fadeIn( "slow");

        $([document.documentElement, document.body]).animate({
            scrollTop: $("#missing-happiness").offset().top
        }, 1000);
        return false;
    } else {
        $( "#missing-happiness" ).fadeOut("fast");
    }
}

function votes_submit() {
    let happiness = $( "input[type=radio][name=happiness]:checked" ).val();
    let comment = $( "#comment" ).val();

    if (isNaN(happiness)) {
        $( "#missing-happiness" ).fadeIn( "slow");

        $([document.documentElement, document.body]).animate({
            scrollTop: $("#missing-happiness").offset().top
        }, 1000);

        return false;
    } else {
        $( "#missing-happiness" ).fadeOut("fast");
    }

    $("#button-vote").addClass("is-loading");
    $("#button-vote").prop('disabled', true);

    let jqxhr = $.ajax({
        url: "/surveys/" + get_survey_uuid() + "/votes",
        type: "POST",
        data: JSON.stringify({ happiness: happiness, comment: comment }),
        contentType: "application/json; charset=utf-8"
    }).done(function() {
        voted();
    })
    .fail(function() {
        $( "#voting-error" ).show();
        $("#button-vote").removeClass("is-loading");
        $("#button-vote").prop('disabled', false);
    });
}

function get_survey_uuid() {
    const pathname = window.location.pathname;

    const path = pathname.split("/");
    if (path[2] !== "surveys") {
        return null;
    }
    if (path[4] !== "votes") {
        return null;
    }

    return path[3];
}

function voted() {
    localStorage.setItem(get_survey_uuid(), '1');
    $( "#voting-complete" ).show();
    $( "#self-promotion" ).show();
    $( "form[name=vote]" ).hide();
}

function has_voted() {
    return localStorage.getItem(get_survey_uuid()) != null;
}

function init() {
    $( ".notification .delete" ).each(function( index ) {
        $( this ).click(function() {
            $( this ).parent().fadeOut();
        });
    });

    $(".votes input[name='happiness']").each(function() {
        let v = $(this).val();
        $(this).next().text(new Votes().getLabel(v));
    });

    $(".votes input[name='happiness']").change(function() {
        check_happiness();
    });

    $( "#button-vote" ).click(
        function () {
            votes_submit();
        }
    );

    $( "#already-voted" ).hide().removeClass("is-hidden");
    $( "#voting-error" ).hide().removeClass("is-hidden");
    $( "#missing-happiness" ).hide().removeClass("is-hidden");
    $( "#voting-complete" ).hide().removeClass("is-hidden");
    $( "#self-promotion" ).hide().removeClass("is-hidden");

    if (has_voted()) {
        $( "#already-voted" ).show();
        $( "#self-promotion" ).show();
        $( "form[name=vote]" ).hide();
    }
}

$( document ).ready(function() {
    init();
});
