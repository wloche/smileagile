// The documentation's screenshots (screenshots.sh): a page, its demo data only, a clip from its title to its content, in
// English and in French (the page shows its language's)
import { writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';

const BASE = 'http://localhost:8080';
const OUT = new URL('../../public/assets/images/documentation/', import.meta.url);
const WIDTH = 1280;
const DEMO_TEAMS = ['phoenix', 'griffin', 'chimère'];
const DEMO_DEPARTMENT = 'Mythical Creatures';
const LANGUAGES = ['en', 'fr'];
// The Google "G" (users.social-login.html)
const GOOGLE_G = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>';
let language = 'en';

//--- The DevTools protocol: a command, its answer
const targets = await (await fetch(`http://127.0.0.1:${process.env.PORT}/json/list`)).json();
const ws = new WebSocket(targets.find(t => t.type === 'page').webSocketDebuggerUrl);
await new Promise(resolve => ws.addEventListener('open', resolve));
let lastId = 0;
const pending = {};
ws.addEventListener('message', event => {
    const message = JSON.parse(event.data);
    if (message.id && pending[message.id]) {
        pending[message.id](message);
        delete pending[message.id];
    }
});
const send = (method, params = {}) => new Promise(resolve => {
    const id = ++lastId;
    pending[id] = resolve;
    ws.send(JSON.stringify({ id, method, params }));
});
const sleep = ms => new Promise(resolve => setTimeout(resolve, ms));
const evaluate = async expression => {
    const answer = await send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (answer.result.exceptionDetails) {
        throw new Error(answer.result.exceptionDetails.exception?.description ?? expression);
    }
    return answer.result.result.value;
};
const open = async path => {
    await send('Page.navigate', { url: BASE + path + (path.includes('?') ? '&' : '?') + 'lang=' + language });
    await sleep(2500); // The fonts, the charts' animation
};

//--- Signed in, English, the light theme, a desktop
await send('Page.enable');
await send('Network.enable');
await send('Network.setCacheDisabled', { cacheDisabled: true });
await send('Network.setCookie', { name: 'token', value: process.env.JWT, url: BASE + '/' });
await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: 1000, deviceScaleFactor: 1, mobile: false });
await send('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }] });

/**
 * Saves a part of the page, as WebP: from its title (its h1) down to the bottom of `bottom`
 *
 * @param {string} name The file: product-{name}-v1.4-{language}.webp
 * @param {string} bottom A selector, its last visible match: where the picture ends
 * @param {string|null} top A selector, where the picture starts (its first match); null: the page's top
 */
const capture = async (name, bottom, top = 'h1.title') => {
    const clip = await evaluate(`(() => {
        const visible = selector => [...document.querySelectorAll(selector)].filter(e => e.offsetParent !== null || e === document.body);
        const start = ${JSON.stringify(top)} === null ? 0 : visible(${JSON.stringify(top)})[0].getBoundingClientRect().top + scrollY - 24;
        const ends = visible(${JSON.stringify(bottom)});
        const end = ends[ends.length - 1].getBoundingClientRect().bottom + scrollY + 24;
        return { x: 0, y: Math.round(Math.max(0, start)), width: innerWidth, height: Math.round(end - Math.max(0, start)), scale: 1 };
    })()`);
    const shot = await send('Page.captureScreenshot', { format: 'webp', quality: 85, clip, captureBeyondViewport: true });
    const file = `product-${name}-v1.4-${language}.webp`;
    writeFileSync(new URL(file, OUT), Buffer.from(shot.result.data, 'base64'));
    console.log(`public/assets/images/documentation/${file} (${clip.height}px)`);
};

/**
 * My teams with the demo data only: its teams (or one of them), its department, no other notification than `keep`
 *
 * @param {string[]} teams The cards kept, by name (lower case)
 * @param {string} keep A selector: the notifications kept
 */
const demoOnly = async (teams = DEMO_TEAMS, keep = '') => evaluate(`(() => {
    const demo = ${JSON.stringify(teams)};
    document.querySelectorAll('.team-card').forEach(card => demo.includes(card.dataset.name) || card.remove());
    document.querySelectorAll('.teams-department').forEach(a => a.textContent.includes(${JSON.stringify(DEMO_DEPARTMENT)}) || a.remove());
    document.querySelectorAll('.teams-admin-tab, .notification').forEach(e => (${JSON.stringify(keep)} && e.matches(${JSON.stringify(keep)})) || e.remove());
    document.querySelectorAll('.teams-tabs .teams-count').forEach(count => count.textContent = '0');
    const mine = document.querySelector('[for="teams-mine"] .teams-grid');
    document.querySelector('#teams-mine .teams-count').textContent = mine.children.length;
})()`);

//--- The demo data's IDs, from My teams: they differ between the databases
await open('/views/teams');
const ids = await evaluate(`(() => {
    const team = document.querySelector('.team-card[data-name="phoenix"]');
    const department = [...document.querySelectorAll('.teams-department')]
        .find(a => a.textContent.includes(${JSON.stringify(DEMO_DEPARTMENT)}));
    return { team: team && team.dataset.id, department: department && department.getAttribute('href') };
})()`);
if (!ids.team || !ids.department) {
    throw new Error('The demo data is missing: the team Phoenix, the department ' + DEMO_DEPARTMENT);
}

const shots = {
    // My teams: the demo teams' cards, the demo department
    teams: async () => {
        await open('/views/teams');
        await demoOnly();
        await capture('teams', '[for="teams-mine"] .team-card');
    },
    // A team's morale: its last 10 sprints, the one before the last selected (its votes, its comments: the last
    // one's repeat a comment)
    morale: async () => {
        await open(`/views/teams/${ids.team}/morale?nb_sprints=10`);
        await evaluate(`[...document.querySelectorAll('.morale-bar')].at(-2).dispatchEvent(new MouseEvent('click', { bubbles: true }))`);
        await sleep(800);
        await capture('morale', '.morale-layout');
    },
    // A team's comments: two sprints, the 2nd and the 4th last (the demo data repeats a comment in the others)
    comments: async () => {
        await open(`/views/teams/${ids.team}/comments`);
        await evaluate(`document.querySelectorAll('.comments-survey').forEach((box, i) => (i === 1 || i === 3) || box.remove())`);
        await capture('comments', '.comments-survey');
    },
    // The department's morale: 8 periods (13 cut the French dates), the last one selected (its votes, its teams)
    department: async () => {
        await open(`${ids.department}?nb_periods=8`);
        await evaluate(`[...document.querySelectorAll('.morale-bar')].pop().dispatchEvent(new MouseEvent('click', { bubbles: true }))`);
        await sleep(800);
        await capture('department', '.morale-layout');
    },

    //--- The Scrum Master's guide (guest.sm-step-by-step.html)
    // Signing up: a guest's page, its first step filled in; the dev stack's sign-in provider ("Dev") shown as the
    // production's (Google: its "G", as users.social-login.html draws it)
    signup: async () => {
        await send('Network.clearBrowserCookies');
        try {
            await open('/views/users/signup');
            await evaluate(`(() => {
                const button = document.querySelector('.social-login-dev');
                if (button) {
                    button.querySelector('.icon').innerHTML = ${JSON.stringify(GOOGLE_G)};
                    const label = button.querySelector('span:last-child');
                    label.textContent = label.textContent.replace('Dev', 'Google');
                }
                for (const [name, value] of [['email', 'alex@example.com'], ['password', 'correct-horse'], ['password_confirm', 'correct-horse']]) {
                    const input = document.querySelector('#user [name="' + name + '"]');
                    if (input) {
                        input.value = value;
                        input.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true }));
                    }
                }
            })()`);
            await sleep(300);
            await capture('signup', '.steps-actions');
        } finally {
            await send('Network.setCookie', { name: 'token', value: process.env.JWT, url: BASE + '/' });
        }
    },
    // The emails: the validation, the activation, as their recipient receives them (render-email.php)
    emails: async () => {
        await send('Emulation.setDeviceMetricsOverride', { width: 680, height: 1000, deviceScaleFactor: 1, mobile: false });
        try {
            for (const [name, template] of [['email-validation', 'users.validate-email'], ['email-activated', 'users.activated-account']]) {
                const html = execFileSync('docker', ['exec', '-w', '/var/www/src', 'smileagile-web-dev', 'php',
                    'scripts/screenshots/render-email.php', template, language]);
                await send('Page.navigate', { url: 'data:text/html;base64,' + html.toString('base64') });
                await sleep(1500);
                await capture(name, 'body', null);
            }
        } finally {
            await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: 1000, deviceScaleFactor: 1, mobile: false });
        }
    },
    // A new team: its name, down to the question's wordings
    team: async () => {
        await open('/views/teams/new');
        await evaluate(`(() => {
            const name = document.querySelector('#name');
            name.value = 'Phoenix';
            name.dispatchEvent(new KeyboardEvent('keyup', { bubbles: true }));
            name.blur();
            //--- Down to the wordings: the next settings (the owners) left out
            const wordings = document.querySelector('input[name="survey_wording"]').closest('form > *');
            wordings.dataset.shotEnd = '';
            let next = wordings.nextElementSibling;
            while (next) {
                const following = next.nextElementSibling;
                next.remove();
                next = following;
            }
        })()`);
        await sleep(500); // The border's transition, from the error's red
        await capture('team', '[data-shot-end]');
    },
    // A survey, from its creation to its closing: a real one on Phoenix, deleted afterwards
    survey: async () => {
        await open('/views/teams');
        await demoOnly(['phoenix']);
        await evaluate(`document.querySelector('.team-card[data-name="phoenix"] .add-survey').click()`);
        await sleep(800); // The modal, its name selected
        await capture('survey-new', '#modal-start-survey .modal-card', '#modal-start-survey .modal-card');
        await evaluate(`document.querySelector('#modal-start-survey button.start').click()`);
        await sleep(3000); // Created, My teams reloaded
        const uuid = await evaluate(`document.querySelector('.team-card[data-name="phoenix"] .close-survey')?.dataset.uuid`);
        if (!uuid) {
            throw new Error('The survey was not created');
        }
        try {
            await demoOnly(['phoenix'], '#survey-created');
            await capture('survey-created', '.team-card[data-name="phoenix"]');

            await open(`/views/surveys/${uuid}/votes`);
            await capture('vote', '.vote-form', null);

            await open('/views/teams');
            await demoOnly(['phoenix']);
            await evaluate(`document.querySelector('.team-card[data-name="phoenix"] .close-survey').click()`);
            await sleep(800);
            await capture('survey-close', '#modal-close-survey .modal-card', '#modal-close-survey .modal-card');
        } finally {
            const status = await evaluate(`fetch('/api/teams/${ids.team}/surveys/${uuid}', { method: 'DELETE' }).then(r => r.status)`);
            if (status >= 300) {
                throw new Error(`The survey ${uuid} could not be deleted (${status}): delete it by hand`);
            }
        }
    },

    //--- The AI assistants' guide (guest.mcp-step-by-step.html)
    // A personal access token: My Profile's form, filled in (the user's own tokens and data left out)
    token: async () => {
        await open('/views/users/current');
        await evaluate(`(() => {
            document.querySelectorAll('#api-tokens-table, #api-tokens-empty').forEach(e => e.remove());
            document.querySelector('#api-token-name').value = ${JSON.stringify(language === 'fr' ? 'Claude Code sur mon portable' : 'Claude Code on my laptop')};
            document.querySelector('#api-token-scope').value = 'write';
            document.querySelector('#api-token-expiration').value = '90';
        })()`);
        await capture('mcp-token', '#api-token-form', '#api-tokens h2');
    },
    // The consent an AI assistant asks for (OAuth): a client named as claude.ai's, registered then deleted
    consent: async () => {
        const client = await evaluate(`fetch('/oauth/register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ client_name: 'Claude', redirect_uris: ['https://claude.ai/api/mcp/auth_callback'] })
        }).then(r => r.json())`);
        if (!client.client_id) {
            throw new Error('The OAuth client was not registered: ' + JSON.stringify(client));
        }
        try {
            const params = new URLSearchParams({
                response_type: 'code', client_id: client.client_id, redirect_uri: 'https://claude.ai/api/mcp/auth_callback',
                code_challenge: 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', code_challenge_method: 'S256',
                scope: 'read write', state: 'screenshot',
            });
            await send('Emulation.setDeviceMetricsOverride', { width: 960, height: 1000, deviceScaleFactor: 1, mobile: false });
            await open('/oauth/authorize?' + params);
            await capture('mcp-consent', '.message.is-ai', '.message.is-ai');
        } finally {
            await send('Emulation.setDeviceMetricsOverride', { width: WIDTH, height: 1000, deviceScaleFactor: 1, mobile: false });
            execFileSync('docker', ['exec', '-w', '/var/www/src', 'smileagile-web-dev', 'php',
                'scripts/screenshots/delete-oauth-client.php', client.client_id]);
        }
    },
};

for (const name of process.argv.slice(2).length ? process.argv.slice(2) : Object.keys(shots)) {
    if (!shots[name]) {
        throw new Error(`Unknown shot: ${name} (${Object.keys(shots).join(', ')})`);
    }
    for (language of LANGUAGES) {
        await shots[name]();
    }
}
ws.close();
