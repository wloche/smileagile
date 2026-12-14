/**
 * Create a team logic
 *
 * @namespace Teams
 */
class Team {
    submit() {
        this.resetForm();

        //--- The values checked (the form isn't at load), the invalid ones marked
        if (!new FormValidation().validate()) {
            return;
        }

        let name = $("#name").val();
        let surveyPattern = $("#survey_pattern").val();
        let chartFilename = $("#chart_filename").val();
        let surveyWording = $('input[name=survey_wording]:checked').val();

        $("#button-submit").addClass("is-loading");
        $("#button-submit").prop('disabled', true);

        const teamId = this.getTeamId();
        let type = '';
        let url = '';

        if (teamId === "new") {
            type = "POST";
            url = "/api/teams";
        } else {
            type = "PUT";
            url = "/api/teams/" + teamId;
        }

        let jqxhr = $.ajax({
            url: url,
            type: type,
            data: JSON.stringify({"name": name, "survey_pattern": surveyPattern, "chart_filename": chartFilename, "survey_wording": surveyWording}),
            contentType: "application/json; charset=utf-8"
        }).done(function (jqXHR) {
            new Team().submitPicture(jqXHR.team_id);
        }).fail(function (jqXHR) {
            new Team().showError(jqXHR.status);
        });
    }

    submitPicture(teamId) {
        // Create an FormData object
        const data = new FormData($('#form-entity')[0]);

        let jqxhr = $.ajax({
            type: "POST",
            enctype: 'multipart/form-data',
            // url: "/api/upload/multi",
            url: "/api/teams/" + teamId + "/picture",
            data: data,
            processData: false,
            contentType: false,
            cache: false,
            timeout: 600000,
        }).done(function (jqXHR) {
            new Team().submitted(teamId);
        }).fail(function (jqXHR) {
            new Team().showError(jqXHR.status);
        });
    }

    /**
     * A failed request: its status's message (f.e. 422, the picture refused), else the generic one
     *
     * @param {number} status
     */
    showError(status) {
        const message = $("#update-" + status);
        (message.length ? message : $("#update-error")).removeClass("is-hidden").show();
        $("#button-submit").removeClass("is-loading");
        $("#button-submit").prop('disabled', false);
    }

    /**
     * The picture chosen: checked as the server does (Teams\Picture: 1200×630 at least, JPEG or PNG, 5 MB at most),
     * refused at once otherwise (the input cleared, the reason shown); a larger one: the chats may crop it
     *
     * @param {HTMLInputElement} input
     */
    checkPicture(input) {
        const invalid = $("#picture-invalid");
        const cropped = $("#picture-cropped");
        const labels = $("#picture-labels");
        const fileName = $('#file-picture .file-name');
        const refuse = function (message) {
            invalid.text(message).removeClass("is-hidden");
            input.value = "";
            fileName.text(fileName.data("empty"));
        };
        invalid.addClass("is-hidden");
        cropped.addClass("is-hidden");
        if (!input.files.length) {
            return;
        }

        const file = input.files[0];
        fileName.text(file.name);
        if (!["image/jpeg", "image/png"].includes(file.type)) {
            refuse(labels.data("type"));
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            refuse(labels.data("weight"));
            return;
        }
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = function () {
            URL.revokeObjectURL(url);
            if (image.naturalWidth < 1200 || image.naturalHeight < 630) {
                refuse(labels.data("size").replace("%1$s", image.naturalWidth + "×" + image.naturalHeight).replace("%2$s", "1200×630"));
            } else if (image.naturalWidth > 1200 || image.naturalHeight > 630) {
                cropped.find("span").text(labels.data("cropped"));
                cropped.removeClass("is-hidden");
            }
        };
        image.onerror = function () {
            URL.revokeObjectURL(url);
            refuse(labels.data("type"));
        };
        image.src = url;
    }

    /**
     * Remove the team's picture, confirmed first (confirm.js): its preview gone, the vote link back to SmileAgile's
     * image; the form's other fields untouched
     *
     * @param {jQuery} button
     */
    removePicture(button) {
        const team = this;
        Confirm.askFor(button).then(function (confirmed) {
            if (!confirmed) {
                return;
            }
            button.addClass("is-loading").prop("disabled", true);
            $.ajax({
                url: "/api/teams/" + team.getTeamId() + "/picture",
                type: "DELETE"
            }).done(function () {
                $(".team-picture-preview, #picture-cropped-current").remove();
                button.remove();
                $("#picture-removed").removeClass("is-hidden");
            }).fail(function (jqXHR) {
                button.removeClass("is-loading").prop("disabled", false);
                team.showError(jqXHR.status);
            });
        });
    }

    submitted(teamId) {
        window.location.href = "/views/teams?updated_team=" + teamId;
    }

    init() {

        $("#button-cancel").on("click",
            function () {
                window.location.href = "/views/teams";
            }
        );
        $("#button-submit").on("click",
            function () {
                new Team().submit();
            }
        );
        $("#button-export-import").on("click",
            function () {
                window.location.href = "/views/teams/" + new Team().getTeamId() + "/exportImport";
            }
        );

        $("#survey_pattern-info").on("click", function (event) {
            event.stopPropagation();

            $("#pattern-information").fadeIn( "slow");
            $([document.documentElement, document.body]).animate({
                scrollTop: $("#pattern-information").offset().top
            }, 1000);
        });

        $("form div.field input").on("keydown", function( event ) {
            if (event.which == 13) {
                event.preventDefault();
                new Team().submit();
            }
        });

        $("#button-remove-picture").on("click", function () {
            new Team().removePicture($(this));
        });

        const fileInput = $('#file-picture input[type=file]');
        $('#file-picture .file-name').data("empty", $('#file-picture .file-name').text());
        fileInput.on("change", function (event) {
            event.preventDefault();
            new Team().checkPicture(this);
        });

        this.resetForm();
    }

    resetForm() {
        new FormValidation().reset();
    }

    getTeamId() {
        return new Main().getNextUriPart('/views/teams');
    }
}

window.addEventListener('load', function () {
    new Team().init();
})