// The documentation's screenshots (screenshots.sh): a page, its demo data only, a clip from its title to its content, in
// English and in French (the page shows its language's)
import { writeFileSync } from 'node:fs';

const BASE = 'http://localhost:8080';
const OUT = new URL('../../public/images/documentation/', import.meta.url);
const WIDTH = 1280;
const DEMO_TEAMS = ['phoenix', 'griffin', 'chimère'];
const DEMO_DEPARTMENT = 'Mythical Creatures';
const LANGUAGES = ['en', 'fr'];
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
 * Saves the page from its title (its h1) down to the bottom of `bottom`, as WebP
 *
 * @param {string} name The file: product-{name}-v1.4-{language}.webp
 * @param {string} bottom A selector, its last match: where the picture ends
 */
const capture = async (name, bottom) => {
    const clip = await evaluate(`(() => {
        const title = document.querySelector('h1.title');
        const ends = [...document.querySelectorAll(${JSON.stringify(bottom)})].filter(e => e.offsetParent !== null);
        const top = title.getBoundingClientRect().top + scrollY - 24;
        const end = ends[ends.length - 1].getBoundingClientRect().bottom + scrollY + 24;
        return { x: 0, y: Math.round(Math.max(0, top)), width: ${WIDTH}, height: Math.round(end - Math.max(0, top)), scale: 1 };
    })()`);
    const shot = await send('Page.captureScreenshot', { format: 'webp', quality: 85, clip, captureBeyondViewport: true });
    const file = `product-${name}-v1.4-${language}.webp`;
    writeFileSync(new URL(file, OUT), Buffer.from(shot.result.data, 'base64'));
    console.log(`public/images/documentation/${file} (${clip.height}px)`);
};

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
        await evaluate(`(() => {
            const demo = ${JSON.stringify(DEMO_TEAMS)};
            document.querySelectorAll('.team-card').forEach(card => demo.includes(card.dataset.name) || card.remove());
            document.querySelectorAll('.teams-department').forEach(a => a.textContent.includes(${JSON.stringify(DEMO_DEPARTMENT)}) || a.remove());
            document.querySelectorAll('.teams-admin-tab, .notification').forEach(e => e.remove());
            document.querySelectorAll('.teams-tabs .teams-count').forEach(count => count.textContent = '0');
            const mine = document.querySelector('[for="teams-mine"] .teams-grid');
            document.querySelector('#teams-mine .teams-count').textContent = mine.children.length;
        })()`);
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
