/**
 * The API reference (guest.api-reference.html): the OpenAPI description in Swagger UI (self-hosted), its dark mode the
 * page's theme (the html's data-theme, as the theme's switch changes it)
 */
$(function () {
    const root = document.getElementById("swagger-ui");
    if (root === null || typeof SwaggerUIBundle !== "function") {
        return;
    }

    //--- Swagger UI's dark mode: its class on the html, following the page's theme
    const html = document.documentElement;
    const sync = function () {
        html.classList.toggle("dark-mode", html.getAttribute("data-theme") === "dark");
    };
    sync();
    new MutationObserver(sync).observe(html, {attributes: true, attributeFilter: ["data-theme"]});

    SwaggerUIBundle({
        url: root.getAttribute("data-url"),
        dom_id: "#swagger-ui",
        deepLinking: true,
        docExpansion: "none",
        defaultModelsExpandDepth: 0,
        //--- Same origin: "Try it out" signed in with the page's own cookie
        withCredentials: true,
        //--- For the screen readers, once rendered: a name for the servers list (Swagger UI's label is empty); its title
        //    a level 2, under the page's own h1 and above its groups' h3
        onComplete: function () {
            $("#servers", root).attr("aria-label", root.getAttribute("data-servers-label"));
            $(".info h1.title", root).attr("aria-level", "2");
        }
    });
});
