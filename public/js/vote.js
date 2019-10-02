function check_happiness() {
    let happiness = $( "input[type=radio][name=happiness]:checked" ).val();

    if (isNaN(happiness)) {
        $( "#missing-happiness" ).show();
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
        return false;
    } else {
        $( "#missing-happiness" ).hide();
    }

    let jqxhr = $.ajax({
        type: "POST",
        data: JSON.stringify({ happiness: happiness, comment: comment }),
        contentType: "application/json; charset=utf-8"
    }).done(function() {
        $( "#voting-complete" ).show();
        $( "form[name=vote]" ).hide();
    })
    .fail(function() {
        $( "#voting-error" ).show();
    });

    return false;
}
