/**
 * A confirmation in the app's modal (confirm.html), not the browser's box: a title, the question, the item concerned
 * (as text: a user's or a token's name), Cancel and the action's button, red when it destroys
 *
 * @namespace Core
 */
class Confirm {

    /**
     * Ask: closed by the action's button (true), or by Cancel, its cross, its background, Escape (false); the focus on
     * Cancel meanwhile, then back on what had it
     *
     * @param {{title: string, message: string, item?: string, action: string, danger?: boolean}} options
     * @returns {Promise<boolean>}
     */
    static ask(options) {
        const modal = $("#confirm-modal");
        if (!modal.length) {
            console.error("confirm.html is not included in this page");
            return Promise.resolve(false);
        }
        const opener = document.activeElement;

        //--- .text(): the items come from the users, never as HTML
        $("#confirm-modal-title").text(options.title);
        $("#confirm-modal-message").text(options.message);
        $("#confirm-modal-item").text(options.item || "").parent().toggleClass("is-hidden", !options.item);
        $("#confirm-modal-action").text(options.action)
            .toggleClass("is-danger", !!options.danger).toggleClass("is-primary", !options.danger);

        return new Promise(function (resolve) {
            const close = function (confirmed) {
                modal.off(".confirm").removeClass("is-active");
                $(document).off(".confirm");
                $("html").removeClass("is-clipped");
                if (opener && typeof opener.focus === "function") {
                    opener.focus();
                }
                resolve(confirmed);
            };
            modal.off(".confirm")
                .on("click.confirm", "#confirm-modal-action", function () {
                    close(true);
                })
                .on("click.confirm", ".delete, .cancel, .modal-background", function () {
                    close(false);
                });
            //--- Escape closes it; Tab stays in it (its buttons)
            $(document).off(".confirm").on("keydown.confirm", function (event) {
                if (event.key === "Escape") {
                    event.preventDefault();
                    close(false);
                } else if (event.key === "Tab") {
                    const buttons = modal.find("button:visible");
                    const index = buttons.index(document.activeElement);
                    const next = event.shiftKey ? (index <= 0 ? buttons.length - 1 : index - 1) : (index + 1) % buttons.length;
                    event.preventDefault();
                    buttons.eq(next).trigger("focus");
                }
            });

            //--- The page behind not scrolled (Bulma's is-clipped)
            $("html").addClass("is-clipped");
            modal.addClass("is-active");
            modal.find(".cancel").trigger("focus");
        });
    }

    /**
     * A button's confirmation, its texts in its data attributes: data-confirm (the question), data-confirm-title,
     * data-confirm-item (optional), data-confirm-action (by default, the button's text); red when the button is
     * (is-danger) or data-confirm-danger
     *
     * @param button jQuery
     * @returns {Promise<boolean>}
     */
    static askFor(button) {
        return Confirm.ask({
            title: button.attr("data-confirm-title"),
            message: button.attr("data-confirm"),
            item: button.attr("data-confirm-item"),
            action: button.attr("data-confirm-action") || button.text().trim(),
            danger: button.hasClass("is-danger") || button.is("[data-confirm-danger]")
        });
    }
}
