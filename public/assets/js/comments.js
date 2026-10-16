/**
 * The votes and comments of a team (teams.comments.html): the votes without a comment on demand, a survey's votes to
 * copy (a wiki, the retrospective): a line per vote, its score and its comment, tab separated
 *
 * @namespace Teams
 */
class Comments {

    init() {
        const toggle = document.getElementById('check-comments');
        if (toggle) {
            toggle.addEventListener('change', () => this.showUncommented(toggle.checked));
        }

        document.querySelectorAll('.copy-survey-comments').forEach(button => {
            button.addEventListener('click', () => this.copy(button));
        });
    }

    /**
     * Show, or not, the votes without a comment
     *
     * @param {boolean} show
     */
    showUncommented(show) {
        document.querySelectorAll('.comments-uncommented').forEach(element => element.classList.toggle('is-hidden', !show));
    }

    /**
     * A survey's votes, to paste: the comments (as shown, the happiest first), then the votes without a comment when
     * they are shown
     *
     * @param {HTMLElement} button
     * @returns {string}
     */
    text(button) {
        const survey = button.closest('.comments-survey');
        const lines = [];
        survey.querySelectorAll('.morale-comment').forEach(comment => {
            lines.push(comment.dataset.score + '\t' + comment.querySelector('p').textContent);
        });
        if (document.getElementById('check-comments')?.checked) {
            survey.querySelectorAll('.comments-uncommented [data-score]').forEach(vote => lines.push(vote.dataset.score));
        }

        return lines.join('\n') + '\n';
    }

    /**
     * Copy a survey's votes, then say so on the button
     *
     * @param {HTMLElement} button
     */
    copy(button) {
        const label = button.querySelector('span:last-child');
        const done = () => {
            const text = label.textContent;
            label.textContent = button.dataset.copied;
            button.classList.add('is-success');
            setTimeout(() => {
                label.textContent = text;
                button.classList.remove('is-success');
            }, 1500);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(this.text(button)).then(done);
        } else {
            //--- Without the Clipboard API (not HTTPS): a hidden text area, copied
            const area = document.createElement('textarea');
            area.value = this.text(button);
            area.setAttribute('readonly', '');
            area.style.position = 'absolute';
            area.style.left = '-9999px';
            document.body.append(area);
            area.select();
            document.execCommand('copy');
            area.remove();
            done();
        }
    }
}

window.addEventListener('load', function () {
    new Comments().init();
});
