/**
 * Create a Vote logic
 *
 * @namespace Votes
 */
class Votes {

    init() {
        this.resetNotifications();
        //--- The state shown before the page was drawn (vote.html, data-vote): from now on, the blocks below
        document.documentElement.removeAttribute('data-vote');
        document.documentElement.removeAttribute('data-vote-token');

        if (this.alreadyVoted() && !this.undoVote()) {
            $("#already-voted").show();

            if (this.hasUndoToken()) {
                $("#undo-votes").show();
            }

            $("#self-promotion").show();
            $("form[name=vote]").hide();
        } else {
            if (this.undoVote()) {
                $("#undo-vote").show();
            }

            $(".notification .delete").each(function( index ) {
                $( this ).on("click", function() {
                    $( this ).parent().fadeOut();
                });
            });
            this.resetForm();

            $("input[name='happiness']").on("change", function() {
                new Votes().isValidHappiness();
            });
            $("#comment").on("change", function() {
                new Votes().isValidComment();
            });

            $("#button-vote").on("click",
                function () {
                    new Votes().submit();
                }
            );
        }
    }

    isValid() {
        let bl = this.isValidHappiness();
        bl = this.isValidComment() && bl;

        return bl;
    }

    isValidHappiness() {
        let happiness = $("input[type=radio][name=happiness]:checked").val();

        if (isNaN(happiness)) {
            $("#missing-happiness").fadeIn( "slow");

            $([document.documentElement, document.body]).animate({
                scrollTop: $("#missing-happiness").offset().top
            }, 1000);
            return false;
        } else {
            $("#missing-happiness").fadeOut("fast");
            return true;
        }
    }

    isValidComment() {
        const elt = $("#comment");
        const eltHelp = elt.parents(".field").find(".help.invalid");

        if (elt.val().length > 500) {
            eltHelp.show();
            elt.addClass("is-danger").removeClass("is-hidden");

            $([document.documentElement, document.body]).animate({
                scrollTop: $(eltHelp).offset().top
            }, 1000);
            return false;
        } else {
            eltHelp.hide();
            elt.removeClass("is-danger");
            return true;
        }
    }

    submit() {
        if (!this.isValid()) {
            return;
        }

        $("#button-vote").addClass("is-loading");
        $("#button-vote").prop('disabled', true);

        let happiness = $("input[type=radio][name=happiness]:checked").val();
        let comment = $("#comment").val();

        if (this.hasUndoToken()) {
            let jqxhr = $.ajax({
                url: "/surveys/" + this.getUuid() + "/votes/" + localStorage.getItem(this.getUuid()),
                type: "PUT",
                data: JSON.stringify({ happiness: happiness, comment: comment }),
                contentType: "application/json; charset=utf-8"
            }).done(function(data, status, jqXHR) {
                let nbVotes = jqXHR.getResponseHeader('X-Total-Count');
                new Votes().voted(nbVotes, data);
                $("#undo-vote").hide();
                $("#undo-votes").show();
            }).fail(function() {
                $( "#voting-error" ).show();
                $("#button-vote").removeClass("is-loading");
                $("#button-vote").prop('disabled', false);
            });
        } else {
            let jqxhr = $.ajax({
                url: "/surveys/" + this.getUuid() + "/votes",
                type: "POST",
                data: JSON.stringify({ happiness: happiness, comment: comment }),
                contentType: "application/json; charset=utf-8"
            }).done(function(data, status, jqXHR) {
                let nbVotes = jqXHR.getResponseHeader('X-Total-Count');
                new Votes().voted(nbVotes, data);
                $("#undo-votes").show();
            }).fail(function() {
                $( "#voting-error" ).show();
                $("#button-vote").removeClass("is-loading");
                $("#button-vote").prop('disabled', false);
            });
        }

    }

    alreadyVoted() {
        return localStorage.getItem(this.getUuid()) != null;
    }
    hasUndoToken() {
        return localStorage.getItem(this.getUuid()) != null && localStorage.getItem(this.getUuid()) != "1";
    }
    undoVote() {
        return new Main().getUrlParam('undo') == 1;
    }

    voted(nbVotes, data) {
        localStorage.setItem(this.getUuid(), data.undo_token);

        if (nbVotes >= 1 && nbVotes <= 3) {
            $("#voted-nb_" + nbVotes).removeClass('is-hidden');
        }

        $("#voting-complete").show();
        $("#self-promotion").show();
        $("form[name=vote]").hide();
    }

    getUuid() {
        return new Main().getNextUriPart('/views/surveys');
    }

    resetNotifications() {
        $(".notification.is-hidden, #voting-complete, #undo-votes, #self-promotion").hide().removeClass("is-hidden");
    }

    resetForm() {
        $(".help").each(function (index) {
            $(this).hide().removeClass("is-hidden");
        });
    }
}

window.addEventListener('load', function () {
    new Votes().init();
})