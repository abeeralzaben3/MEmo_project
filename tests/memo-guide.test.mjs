import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

function setup() {
    let mic, player, hidden, nextId = 0;
    const timers = new Map();
    const attrs = {};
    const buddy = {
        dataset: {page:'child.home', sounds:'/media/memo', chat:'/child/memo/chat'},
        querySelector: () => ({}),
        setAttribute(key,value) { attrs[key] = value; },
        getAttribute(key) { return attrs[key]; },
    };
    const document = {
        hidden:false,
        querySelector: key => key === '#memo-guide' ? buddy : { content:'test' },
        addEventListener(key,fn) { if (key === 'visibilitychange') hidden = fn; },
    };
    const window = {
        isSecureContext:true,
        addEventListener() {},
        SpeechRecognition:class {
            start() { mic = this; this.onstart(); }
            abort() { this.onend(); }
        },
    };
    runInNewContext(readFileSync(new URL('../public/js/memo-guide.js',import.meta.url),'utf8'), {
        window, document, AbortController,
        Audio: class {
            constructor() { player = this; }
            play() { this.onplaying(); return Promise.resolve(); }
            pause() {}
        },
        fetch: async () => ({ok:true, json:async () => ({reply:'أهلًا', audio:'abc'})}),
        setTimeout(fn,ms) { timers.set(++nextId,{fn,ms}); return nextId; },
        clearTimeout(id) { timers.delete(id); },
    });
    return {
        tap: () => buddy.onclick({detail:1}),
        state: () => buddy.dataset.state,
        end: () => player.onended(),
        say: transcript => mic.onresult({results:[[{transcript}]]}),
        hide() { document.hidden = true; hidden(); },
        tick(ms) {
            for (const [id,item] of [...timers]) {
                if (item.ms === ms) { timers.delete(id); item.fn(); }
            }
        },
    };
}

test('one tap supports multiple turns, then a spoken stop', async () => {
    const ui = setup();
    ui.tap();
    for (const phrase of ['بدي قصة','شو صار بعدها','يا ميمو وقف']) {
        assert.equal(ui.state(),'speaking');
        ui.end();
        assert.equal(ui.state(),'waiting');
        ui.tick(350);
        assert.equal(ui.state(),'listening');
        ui.say(phrase);
        await new Promise(setImmediate);
    }
    assert.equal(ui.state(),'idle');
});

for (const reason of ['tap','hide','silence']) {
    test('no automatic restart after '+reason, () => {
        const ui = setup();
        ui.tap();
        ui.end();
        if (reason === 'silence') { ui.tick(350); ui.tick(12000); }
        else ui[reason]();
        ui.tick(350);
        assert.equal(ui.state(),'idle');
    });
}
