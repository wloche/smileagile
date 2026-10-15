/**
 * The morale page of a team (teams.morale.html): a stacked bar per sprint, a segment per score (0 at the bottom, 5 at
 * the top), as each score's share (100%) or the numbers of votes; the average's trend below; drawn as SVG. A click (or
 * Enter) on a sprint shows its votes and comments below.
 *
 * The comments are the voters' words: always set as text (textContent), never as HTML.
 *
 * @namespace Teams
 */
class Morale {

    /** The layout, as the image chart (Charts\Grid): the numbers of votes on top, the scale on the left, the sprints'
        names below the bars, then the average's trend; the page's width (900 at most), the texts readable on a phone */
    static MARGIN = {top: 26, right: 8, left: 40, names: 24, trend: 96, bottom: 8};
    static SVG = 'http://www.w3.org/2000/svg';
    static SCALE_KEY = 'morale-scale';

    constructor() {
        this.sprints = JSON.parse(document.getElementById('morale-data').textContent);
        this.i18n = JSON.parse(document.getElementById('morale-i18n').textContent);
        this.chart = document.getElementById('morale-chart');
        this.details = document.getElementById('morale-details');
        this.download = document.getElementById('morale-download');
        this.bars = [];
        this.selected = -1;
        //--- The bars' scale: each score's share (100%) or the numbers of votes; the viewer's last choice
        this.scale = 'percent';
        try {
            if (localStorage.getItem(Morale.SCALE_KEY) === 'votes') {
                this.scale = 'votes';
            }
        } catch (e) {
            //--- No local storage: 100%
        }
    }

    init() {
        this.render();

        //--- The latest sprint with votes, shown first
        let selected = -1;
        this.sprints.forEach((sprint, i) => {
            if (sprint.total > 0) {
                selected = i;
            }
        });
        if (selected >= 0) {
            this.select(selected);
        }

        //--- The scale's switch
        document.querySelectorAll('#morale-scale [data-scale]').forEach(button => {
            button.addEventListener('click', () => this.setScale(button.dataset.scale));
        });
        this.showScale();

        //--- The bars grow (no animation for who asked for less motion: common.scss)
        requestAnimationFrame(() => this.chart.classList.add('is-drawn'));

        //--- Drawn again for a new width (a phone turned), the sprint kept
        let resizing = null;
        let width = this.chart.clientWidth;
        window.addEventListener('resize', () => {
            clearTimeout(resizing);
            resizing = setTimeout(() => {
                if (this.chart.clientWidth !== width) {
                    width = this.chart.clientWidth;
                    this.redraw();
                }
            }, 200);
        });
    }

    /**
     * The bars' scale: "percent" or "votes", kept for the next visit
     *
     * @param {string} scale
     */
    setScale(scale) {
        this.scale = scale === 'votes' ? 'votes' : 'percent';
        try {
            localStorage.setItem(Morale.SCALE_KEY, this.scale);
        } catch (e) {
            //--- Not kept
        }
        this.showScale();
        this.redraw();
    }

    /**
     * The switch's state, and the image to download at the same scale
     */
    showScale() {
        document.querySelectorAll('#morale-scale [data-scale]').forEach(button => {
            const on = button.dataset.scale === this.scale;
            button.classList.toggle('is-primary', on);
            button.classList.toggle('is-selected', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (this.download) {
            const url = new URL(this.download.href, window.location.href);
            url.searchParams.set('scale', this.scale);
            this.download.href = url.pathname + url.search;
        }
    }

    /**
     * Drawn again, the sprint kept (no growing bars)
     */
    redraw() {
        this.render();
        if (this.selected >= 0) {
            this.select(this.selected);
        }
    }

    /**
     * The chart, at the page's width
     */
    render() {
        const m = Morale.MARGIN;
        this.width = Math.round(Math.min(900, Math.max(320, this.chart.clientWidth)));
        this.height = (this.width < 600 ? 220 : 300) + m.names + m.trend + m.bottom;
        this.maxVotes = 0;
        if (this.scale === 'votes') {
            this.maxVotes = Morale.niceMax(Math.max(1, ...this.sprints.map(sprint => sprint.total)));
        }
        this.bars = [];
        this.chart.replaceChildren(this.draw());
    }

    /**
     * A round top for the numbers of votes: 4 steps of 1, 2, 5, 10, 20... (Charts\Grid::niceMax())
     *
     * @param {number} max
     * @returns {number}
     */
    static niceMax(max) {
        let step = 1;
        for (step of [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000]) {
            if (step * 4 >= max) {
                break;
            }
        }
        return step * 4;
    }

    /**
     * An SVG element
     *
     * @param {string} name
     * @param {Object} attributes
     * @returns {SVGElement}
     */
    static node(name, attributes = {}) {
        const element = document.createElementNS(Morale.SVG, name);
        Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, value));
        return element;
    }

    /**
     * Y of a bar's height
     *
     * @param {number} share 0 to 1: of 100%, or of the scale's top
     * @returns {number}
     */
    y(share) {
        const m = Morale.MARGIN;
        const bottom = this.height - m.bottom - m.trend - m.names;
        return bottom - (bottom - m.top) * share;
    }

    /**
     * Y of an average, in the trend's panel
     *
     * @param {number} average 0 to 5
     * @returns {number}
     */
    trendY(average) {
        const m = Morale.MARGIN;
        const bottom = this.height - m.bottom;
        const top = bottom - m.trend + 22;
        return bottom - (bottom - top) * Math.max(0, Math.min(5, average)) / 5;
    }

    /**
     * The least squares line of the averages, the sprints without votes left out (Charts\Grid::regression())
     *
     * @returns {number[]|null} [slope, intercept] by index, null with less than 2 averages
     */
    regression() {
        const points = this.sprints.map((sprint, i) => [i, sprint.average]).filter(([, average]) => average !== null);
        if (points.length < 2) {
            return null;
        }
        const meanX = points.reduce((sum, [x]) => sum + x, 0) / points.length;
        const meanY = points.reduce((sum, [, y]) => sum + y, 0) / points.length;
        let covariance = 0;
        let variance = 0;
        points.forEach(([x, y]) => {
            covariance += (x - meanX) * (y - meanY);
            variance += (x - meanX) ** 2;
        });
        const slope = covariance / variance;
        return [slope, meanY - slope * meanX];
    }

    /**
     * The chart
     *
     * @returns {SVGElement}
     */
    draw() {
        const m = Morale.MARGIN;
        const svg = Morale.node('svg', {
            viewBox: `0 0 ${this.width} ${this.height}`,
            class: 'morale-svg',
            role: 'group',
            'aria-label': document.title
        });
        const text = (x, y, value, className, anchor = 'middle') => {
            const t = Morale.node('text', {x: x, y: y, class: className, 'text-anchor': anchor});
            t.textContent = value;
            return t;
        };

        //--- The bars' scale: a line every quarter
        for (let quarter = 0; quarter <= 4; ++quarter) {
            const y = this.y(quarter / 4);
            svg.append(Morale.node('line', {x1: m.left, x2: this.width - m.right, y1: y, y2: y, class: 'morale-grid'}));
            svg.append(text(m.left - 6, y + 4, this.maxVotes ? String(this.maxVotes * quarter / 4) : (quarter * 25) + '%', 'morale-axis', 'end'));
        }

        //--- The trend's scale: 0, 2.5, 5
        [0, 2.5, 5].forEach(value => {
            const y = this.trendY(value);
            svg.append(Morale.node('line', {x1: m.left, x2: this.width - m.right, y1: y, y2: y, class: 'morale-grid'}));
            svg.append(text(m.left - 6, y + 4, String(value), 'morale-axis', 'end'));
        });

        const slot = (this.width - m.left - m.right) / this.sprints.length;
        const half = Math.min(30, slot * .3);
        const x = i => m.left + slot * (i + .5);

        this.sprints.forEach((sprint, i) => {
            const center = x(i);
            const bar = Morale.node('g', {
                class: 'morale-bar',
                tabindex: 0,
                role: 'button',
                'aria-label': this.describe(sprint)
            });

            //--- The whole slot is clickable, from the top to the trend
            bar.append(Morale.node('rect', {
                x: center - slot / 2, y: 0, width: slot, height: this.height, class: 'morale-hit'
            }));

            if (sprint.total > 0) {
                const height = this.maxVotes ? sprint.total / this.maxVotes : 1;
                let cumulated = 0;
                sprint.counts.forEach((n, score) => {
                    if (n === 0) {
                        return;
                    }
                    const bottom = this.y(height * cumulated / sprint.total);
                    cumulated += n;
                    const top = this.y(height * cumulated / sprint.total);
                    bar.append(Morale.node('rect', {
                        x: center - half, y: top, width: half * 2, height: bottom - top, class: `morale-segment score-${score}`
                    }));
                });
                bar.append(text(center, this.y(height) - 7, 'n=' + sprint.total, 'morale-axis'));
            } else {
                bar.append(text(center, this.y(.1), '-', 'morale-axis'));
            }

            bar.append(text(center, this.y(0) + 17, Morale.shorten(sprint.label, Math.max(3, Math.floor(slot / 7))), 'morale-name'));
            const title = Morale.node('title');
            title.textContent = sprint.name;
            bar.append(title);

            bar.addEventListener('click', () => this.select(i));
            bar.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    this.select(i);
                }
            });

            this.bars.push(bar);
            svg.append(bar);
        });

        //--- The average's trend: its regression (dashed), the averages' line and points, their values
        const trend = Morale.node('g', {class: 'morale-trend', 'aria-hidden': 'true'});
        const regression = this.regression();
        if (regression) {
            const [slope, intercept] = regression;
            const first = this.sprints.findIndex(sprint => sprint.average !== null);
            const last = this.sprints.length - 1 - [...this.sprints].reverse().findIndex(sprint => sprint.average !== null);
            trend.append(Morale.node('line', {
                x1: x(first), y1: this.trendY(intercept + slope * first),
                x2: x(last), y2: this.trendY(intercept + slope * last),
                class: 'morale-regression'
            }));
        }
        const points = this.sprints.map((sprint, i) => [i, sprint.average]).filter(([, average]) => average !== null);
        if (points.length > 1) {
            trend.append(Morale.node('polyline', {
                points: points.map(([i, average]) => `${x(i)},${this.trendY(average)}`).join(' '),
                class: 'morale-trend-line'
            }));
        }
        points.forEach(([i, average]) => {
            trend.append(Morale.node('circle', {cx: x(i), cy: this.trendY(average), r: 4, class: 'morale-trend-point'}));
            trend.append(text(x(i), this.trendY(average) - 9, average.toFixed(1), 'morale-average'));
        });
        svg.append(trend);

        return svg;
    }

    /**
     * A text shortened to a number of characters
     *
     * @param {string} text
     * @param {number} max
     * @returns {string}
     */
    static shorten(text, max) {
        return text.length > max ? text.slice(0, max - 1) + '…' : text;
    }

    /**
     * A sprint in words: its name, average and number of votes
     *
     * @param {Object} sprint
     * @returns {string}
     */
    describe(sprint) {
        if (sprint.total === 0) {
            return `${sprint.name}: ${this.i18n.noVote}`;
        }
        return `${sprint.name}: ${this.i18n.average} ${sprint.average.toFixed(1)}, ${this.count(sprint.total)}`;
    }

    /**
     * "1 vote", "7 votes"
     *
     * @param {number} n
     * @returns {string}
     */
    count(n) {
        return (n === 1 ? this.i18n.vote : this.i18n.votes).replace('%d', n);
    }

    /**
     * Show a sprint's votes and comments
     *
     * @param {number} index
     */
    select(index) {
        this.selected = index;
        const sprint = this.sprints[index];
        this.bars.forEach((bar, i) => {
            bar.classList.toggle('is-selected', i === index);
            bar.setAttribute('aria-pressed', i === index ? 'true' : 'false');
        });
        this.chart.classList.add('has-selection');

        const element = (name, className, text) => {
            const e = document.createElement(name);
            if (className) {
                e.className = className;
            }
            if (text !== undefined) {
                e.textContent = text;
            }
            return e;
        };

        const header = element('div', 'morale-details-header');
        header.append(element('h2', 'title is-4 mb-1', sprint.name));
        header.append(element('p', 'has-text-grey', sprint.total
            ? `${this.i18n.average} ${sprint.average.toFixed(1)} · ${this.count(sprint.total)}`
            : this.i18n.noVote));

        //--- The distribution: a row per score, the happiest on top (as the bar)
        const distribution = element('ul', 'morale-distribution');
        for (let score = sprint.counts.length - 1; score >= 0; --score) {
            const n = sprint.counts[score];
            const percent = sprint.total ? Math.round(100 * n / sprint.total) : 0;
            const row = element('li');
            const label = element('span', 'morale-distribution-label');
            label.append(element('span', `morale-swatch score-${score}`), document.createTextNode(`${score} ${this.i18n.scores[score]}`));
            const track = element('span', 'morale-distribution-track');
            const fill = element('span', `morale-distribution-fill score-${score}`);
            fill.style.width = percent + '%';
            track.append(fill);
            row.append(label, track, element('span', 'morale-distribution-count', `${n} (${percent}%)`));
            distribution.append(row);
        }

        //--- The comments, as cards: their score's color, their text as written
        const comments = element('div', 'morale-comments');
        comments.append(element('h3', 'title is-5 mt-5 mb-3', this.i18n.comments));
        if (sprint.comments.length === 0) {
            comments.append(element('p', 'has-text-grey', this.i18n.noComment));
        } else {
            const grid = element('div', 'morale-comment-grid');
            sprint.comments.forEach(([score, text]) => {
                const card = element('blockquote', `morale-comment score-border-${score}`);
                const meta = element('div', 'morale-comment-meta');
                meta.append(element('span', `tag is-small morale-comment-score score-${score}`, String(score)), document.createTextNode(this.i18n.scores[score]));
                card.append(meta, element('p', '', text));
                grid.append(card);
            });
            comments.append(grid);
        }

        this.details.replaceChildren(header, distribution, comments);
        this.details.classList.remove('is-hidden');
    }
}

window.addEventListener('load', function () {
    if (document.getElementById('morale-data')) {
        new Morale().init();
    }
});
