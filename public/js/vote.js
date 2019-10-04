function check_happiness() {
    let happiness = $( "input[type=radio][name=happiness]:checked" ).val();

    if (isNaN(happiness)) {
        $( "#missing-happiness" ).show();

        $([document.documentElement, document.body]).animate({
            scrollTop: $("#missing-happiness").offset().top
        }, 1000);

        return false;
    } else {
        $( "#missing-happiness" ).hide();
    }
}

function votes_submit(form) {
    let happiness = $( "input[type=radio][name=happiness]:checked" ).val();
    let comment = $( "#comment" ).val();

    if (isNaN(happiness)) {
        $( "#missing-happiness" ).show();

        $([document.documentElement, document.body]).animate({
            scrollTop: $("#missing-happiness").offset().top
        }, 1000);

        return false;
    } else {
        $( "#missing-happiness" ).hide();
    }

    $("#button-vote").addClass("is-loading");
    $("#button-vote").prop('disabled', true);

    let jqxhr = $.ajax({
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

    return false;
}

function get_survey_uuid() {
    const pathname = window.location.pathname;

    const path = pathname.split("/");
    if (path[1] !== "surveys") {
        console.error(path[1]);
        return null;
    }
    if (path[3] !== "votes") {
        console.error(path[3]);
        return null;
    }

    console.info(path[2]);
    return path[2];
}

function voted() {
    localStorage.setItem(get_survey_uuid(), '1');
    $( "#voting-complete" ).show();
    $( "form[name=vote]" ).hide();
}

function has_voted() {
    return localStorage.getItem(get_survey_uuid()) != null;
}

function init() {
    $( "#already-voted" ).hide();
    $( "#voting-error" ).hide();
    $( "#missing-happiness" ).hide();
    $( "#voting-complete" ).hide();

    if (has_voted()) {
        $( "#already-voted" ).show();
        $( "form[name=vote]" ).hide();
    }
}

$( document ).ready(function() {
    init();
});
/*
document.addEventListener('DOMContentLoaded', () => {
    (document.querySelectorAll('.notification .delete') || []).forEach(($delete) => {
        $notification = $delete.parentNode;
        $delete.addEventListener('click', () => {
            $notification.parentNode.removeChild($notification);
        });
    });
});
 */