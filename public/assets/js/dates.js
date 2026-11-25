/**
 * Relative dates: a <time datetime="…" data-relative> shown as "3 days ago", in the page's language (Intl), its
 * date in words kept on hover (its title); without Intl, the server's text stays
 *
 * @namespace Core
 */
class RelativeDates {

    /** The largest unit first: seconds in each */
    static UNITS = [["year", 31536000], ["month", 2592000], ["week", 604800], ["day", 86400], ["hour", 3600], ["minute", 60]];

    init() {
        if (!window.Intl || !Intl.RelativeTimeFormat) {
            return;
        }
        const format = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: "auto" });
        document.querySelectorAll("time[data-relative]").forEach(function (element) {
            const date = new Date(element.getAttribute("datetime"));
            if (!isNaN(date)) {
                element.textContent = RelativeDates.format(format, date, new Date());
            }
        });
    }

    /**
     * @param {Intl.RelativeTimeFormat} format
     * @param {Date} date
     * @param {Date} now
     * @returns {string} f.e. "3 days ago", "just now" (under a minute)
     */
    static format(format, date, now) {
        const seconds = (date.getTime() - now.getTime()) / 1000;
        for (const [unit, size] of RelativeDates.UNITS) {
            if (Math.abs(seconds) >= size) {
                return format.format(Math.round(seconds / size), unit);
            }
        }
        return format.format(0, "second");
    }
}

window.addEventListener("load", function () {
    new RelativeDates().init();
});
