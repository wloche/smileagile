/**
 * Tabs management
 *
 * @namespace UI
 */
class Tabs {

    init() {
        if (!$("div.tabs").length) {
            //--- No tabs
            return;
        }

        Tabs.active = $("div.tabs li.is-active")[0];

        $("div.tabs li").on("click",
            function () {
                new Tabs().click($(this));
            }
        );
    }

    click(elt) {
        //--- Inactve the previous tab/Active the new tab
        $(Tabs.active).removeClass("is-active");
        elt.addClass("is-active");

        //--- Hide the previous content/show the new content
        let prevId = $(Tabs.active).attr("id");
        $("section.tab-content[for=" + prevId + "]").addClass("is-hidden");

        let newId = elt.attr("id");
        $("section.tab-content[for=" + newId + "]").removeClass("is-hidden");

        Tabs.active = elt;
    }

}

window.addEventListener('load', function () {
    new Tabs().init();
})