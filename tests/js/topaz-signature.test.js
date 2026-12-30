import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';
import { signatureCapture } from '../../resources/js/topaz-signature.js';

const sdk = readFileSync(new URL('../../public/vendor/sigweb/SigWebTablet.js', import.meta.url), 'utf8');
const flush = () => new Promise(resolve => setImmediate(resolve));

// Run the project's unmodified SDK in an isolated tab. No network or real image data.
function workstation() {
    const pad = { state: 0, points: 0, calls: [], offline: false, missing: false, locked: false };
    const locks = {
        async request(name, options, callback) {
            assert.equal(name, 'pigd-topaz');
            assert.equal(options.ifAvailable, true);
            if (pad.locked) return callback(null);
            pad.locked = true;
            try {
                await callback({ name });
            } finally {
                pad.locked = false;
            }
        },
    };
    function request(url) {
        const path = url.split('/SigWeb/')[1].split('?')[0];
        pad.calls.push(path);
        if (pad.offline) throw new Error('NetworkError');
        if (path === 'ClearSignature') pad.points = 0;
        if (path === 'TabletState/1' && !pad.missing) pad.state = 1;
        if (path === 'TabletState/0') pad.state = 0;
        if (path === 'TabletState') return String(pad.state);
        if (path === 'TotalPoints') return String(pad.points);
        return '';
    }
    pad.tab = () => {
        const timers = new Map();
        let nextId = 0;
        function schedule(fn, ms) {
            timers.set(++nextId, { fn, ms });
            return nextId;
        }
        const browser = {
            navigator: { locks, userAgent: 'Browser Chrome/145' },
            location: { protocol: 'https:' },
            URL,
            setInterval: schedule,
            setTimeout: schedule,
            clearInterval: id => timers.delete(id),
            clearTimeout: id => timers.delete(id),
            XMLHttpRequest: class {
                open(method, url) { this.url = url; }
                send() {
                    this.responseText = request(this.url);
                    this.readyState = 4;
                    this.status = 200;
                }
            },
            async fetch(url) {
                const result = request(url);
                return { ok: true, text: () => result, blob: () => new Blob(['synthetic']) };
            },
            Image: class {
                async decode() {
                    if (pad.invalid) throw new Error('invalid image');
                }
            },
        };
        browser.window = browser;
        runInNewContext(sdk, browser);
        const ui = signatureCapture(browser);
        const canvas = {
            width: 640, height: 220, draws: 0,
            getContext: () => context,
            toBlob: callback => callback(new Blob(['synthetic'])),
        };
        const context = { canvas, clearRect() {}, drawImage() { canvas.draws++; } };
        ui.$refs = { signatureCanvas: canvas };
        return {
            ui, timers, canvas, browser,
            async toggle() { ui.toggleTabletCommunication(); await flush(); },
            async tick() {
                assert.equal(timers.size, 1);
                const [id, { fn, ms }] = timers.entries().next().value;
                assert.equal(ms, 50);
                timers.delete(id);
                await fn();
            },
        };
    };
    return pad;
}

test('four independent workstations can capture while a second tab on one is refused', async () => {
    const pads = Array.from({ length: 4 }, workstation);
    const tabs = pads.map(pad => pad.tab());
    await Promise.all(tabs.map(tab => tab.toggle()));
    assert.ok(tabs.every(tab => tab.ui.capturing));
    const pad = pads[0];
    pad.points = 12;
    const other = pad.tab();
    const calls = pad.calls.length;
    await other.toggle();
    assert.match(other.ui.captureError, /en uso/);
    other.ui.clearSignature({});
    other.ui.selectMode('touch');
    other.ui.selectMode('tablet');
    assert.equal(pad.calls.length, calls);
    assert.equal(pad.points, 12);
    tabs[0].ui.destroy();
    await flush();
    await other.toggle();
    assert.equal(other.ui.capturing, true);
    other.ui.destroy();
    tabs.slice(1).forEach(tab => tab.ui.destroy());
    await flush();
    assert.ok(pads.every(device => device.state === 0 && !device.locked));
});

test('an already active external session is never reset or cleared', async () => {
    const pad = workstation();
    pad.state = 1;
    const tab = pad.tab();
    await tab.toggle();
    tab.ui.destroy();
    assert.deepEqual(pad.calls, ['TabletState']);
    assert.equal(tab.ui.capturing, false);
    assert.match(tab.ui.captureError, /en uso/);
});

test('checks activation under ComTest, refreshes only changed points, exports once and stops', async () => {
    const pad = workstation();
    const tab = pad.tab();
    await tab.toggle();
    const start = pad.calls.indexOf('TabletState/1');
    assert.ok(start > pad.calls.indexOf('TabletComTest/true'));
    assert.ok(pad.calls.lastIndexOf('TabletComTest/false') > start);
    assert.ok(pad.calls.includes('DisplayXSize/640') && pad.calls.includes('DisplayYSize/220'));
    await tab.ui.captureTabletSignature({});
    assert.match(tab.ui.captureError, /trazos/);
    assert.ok(tab.ui.capturing);
    await tab.tick();
    assert.equal(tab.canvas.draws, 0);
    pad.points = 23;
    await tab.tick();
    await tab.tick();
    assert.equal(tab.canvas.draws, 1);
    assert.equal(pad.calls.filter(call => call === 'ClearSignature').length, 1);
    const uploads = [];
    const wire = { upload: (name, file, done) => { uploads.push([name, file.type]); done('test'); } };
    await Promise.all([tab.ui.captureTabletSignature(wire), tab.ui.captureTabletSignature(wire)]);
    await flush();
    assert.deepEqual(uploads, [['signatureImage', 'image/png']]);
    assert.ok(pad.calls.includes('SigImage/1'));
    assert.equal(tab.timers.size, 0);
    assert.equal(pad.state, 0);
    assert.equal(pad.locked, false);
});

test('missing pad, failed service and null timer never light the connection indicator', async () => {
    for (const failure of ['missing', 'offline', 'noTimer']) {
        const pad = workstation();
        pad[failure] = true;
        const tab = pad.tab();
        if (failure === 'noTimer') tab.browser.setInterval = () => null;
        await tab.toggle();
        assert.equal(tab.ui.capturing, false);
        assert.equal(tab.ui.connecting, false);
        assert.match(tab.ui.captureError, failure === 'offline' ? /servicio SigWeb local/ : /Topaz/);
        assert.equal(tab.timers.size, 0);
        assert.equal(pad.locked, false);
    }
});

test('network loss while polling or capturing releases local timers and the lock', async () => {
    for (const phase of ['poll', 'capture']) {
        const pad = workstation();
        const tab = pad.tab();
        await tab.toggle();
        pad.offline = true;
        if (phase === 'poll') await tab.tick();
        else await tab.ui.captureTabletSignature({});
        await flush();
        assert.match(tab.ui.captureError, /servicio SigWeb local/);
        assert.equal(tab.ui.capturing, false);
        assert.equal(tab.timers.size, 0);
        assert.equal(pad.locked, false);
    }
});

test('invalid preview image stops capture and reports an error', async () => {
    const pad = workstation();
    const tab = pad.tab();
    await tab.toggle();
    pad.invalid = true;
    pad.points = 1;
    await tab.tick();
    assert.match(tab.ui.captureError, /imagen válida/);
    assert.equal(tab.timers.size, 0);
    assert.equal(pad.state, 0);
});

test('late preview cannot overwrite the touch canvas or restart polling', async () => {
    const pad = workstation();
    const tab = pad.tab();
    await tab.toggle();
    let finish;
    tab.browser.Image = class { decode() { return new Promise(resolve => { finish = resolve; }); } };
    pad.points = 3;
    const tick = tab.tick();
    await flush();
    tab.ui.selectMode('touch');
    finish();
    await tick;
    assert.equal(tab.canvas.draws, 0);
    assert.equal(tab.timers.size, 0);
    assert.equal(pad.state, 0);
});

test('an unresponsive service times out without overlapping requests or leaving a lock', async () => {
    const pad = workstation();
    const tab = pad.tab();
    await tab.toggle();
    tab.browser.fetch = (url, { signal }) => new Promise((resolve, reject) => {
        signal.addEventListener('abort', () => reject(new Error('timeout')));
    });
    const tick = tab.tick();
    const [timeout] = tab.timers.values();
    assert.equal(tab.timers.size, 1);
    assert.equal(timeout.ms, 5000);
    timeout.fn();
    await tick;
    await flush();
    assert.equal(tab.timers.size, 0);
    assert.equal(pad.locked, false);
    assert.match(tab.ui.captureError, /servicio SigWeb local/);
});

test('closing during final image processing cancels upload and releases the device', async () => {
    const pad = workstation();
    const tab = pad.tab();
    await tab.toggle();
    pad.points = 4;
    let finish;
    let uploaded = false;
    tab.browser.Image = class { decode() { return new Promise(resolve => { finish = resolve; }); } };
    const capture = tab.ui.captureTabletSignature({ upload: () => { uploaded = true; } });
    await flush();
    assert.equal(pad.locked, true);
    tab.ui.destroy();
    finish();
    await capture;
    await flush();
    assert.equal(uploaded, false);
    assert.equal(pad.locked, false);
    assert.equal(tab.timers.size, 0);
});

test('touch and file upload work without SigWeb or browser locks', async () => {
    const pad = workstation();
    const tab = pad.tab();
    delete tab.browser.navigator.locks;
    await tab.toggle();
    assert.match(tab.ui.captureError, /HTTPS/);
    const uploads = [];
    const wire = {
        upload: (name, file, done) => { uploads.push(file.name); done('temporary'); },
        removeUpload: (name, filename, done) => done(),
    };
    tab.ui.selectMode('touch');
    tab.ui.hasTouchSignature = true;
    await tab.ui.captureTouchSignature(wire);
    tab.ui.clearSignature(wire);
    tab.ui.selectMode('upload');
    tab.ui.selectSignatureFile(wire, { target: { files: [new File(['sample'], 'test.png')] } });
    assert.deepEqual(uploads, ['firma.png', 'test.png']);
    assert.deepEqual(pad.calls, []);
    tab.ui.destroy();
});

test('page dismissal and external deactivation both cancel the local timer', async () => {
    for (const leaving of [true, false]) {
        const pad = workstation();
        const tab = pad.tab();
        await tab.toggle();
        if (!leaving) pad.state = 0;
        tab.ui.stopCapture(leaving);
        await flush();
        assert.equal(tab.timers.size, 0);
        assert.equal(pad.state, 0);
        assert.equal(pad.locked, false);
    }
});
