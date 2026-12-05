import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { join, resolve, sep } from 'node:path';
import { setTimeout as delay } from 'node:timers/promises';

const base = process.env.ANNIVERSARY_TEST_URL || 'http://127.0.0.1:8017';
const binary = process.env.ANNIVERSARY_BROWSER || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
const workspace = process.cwd();
const profile = await mkdtemp(join(workspace, '.browser-profile-'));
const child = spawn(binary, [
    '--headless=new', '--no-first-run', '--disable-background-networking', '--disable-extensions',
    '--remote-debugging-port=0', '--user-data-dir=' + profile,
    ...(process.env.ANNIVERSARY_TEST_FIXTURES ? ['--use-fake-device-for-media-stream', '--use-fake-ui-for-media-stream'] : []),
    'about:blank',
], { windowsHide: true, stdio: 'ignore' });
let launchError;
child.on('error', error => { launchError = error; });
let ws;

async function retry(callback, timeout = 8000) {
    const deadline = Date.now() + timeout;
    let error;
    while (Date.now() < deadline) {
        if (launchError) throw launchError;
        try {
            const result = await callback();
            if (result) return result;
        } catch (e) { error = e; }
        await delay(90);
    }
    throw error || Error('Browser step timed out.');
}

try {
    const pages = await retry(async () => {
        const [port] = (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split(/\r?\n/);
        const response = await fetch('http://127.0.0.1:' + port + '/json/list');
        return (await response.json()).find(page => page.type === 'page');
    });
    ws = new WebSocket(pages.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
        ws.addEventListener('open', resolve, { once: true });
        ws.addEventListener('error', reject, { once: true });
    });
    const pending = new Map();
    ws.addEventListener('close', event => {
        for (const item of pending.values()) item.reject(Error('DevTools closed: ' + event.code + ' ' + event.reason));
        pending.clear();
    });
    const exceptions = [];
    const uploads = [];
    let id = 0;

    ws.addEventListener('message', ({ data }) => {
        const message = JSON.parse(data);
        if (message.method === 'Runtime.exceptionThrown') exceptions.push(message.params.exceptionDetails);
        if (message.method === 'Network.responseReceived' && message.params.type === 'XHR') {
            const { status, url, mimeType } = message.params.response;
            if (url.endsWith('/admin/voice-messages')) uploads.push({ status, url, mimeType, requestId: message.params.requestId });
        }
        const handlers = pending.get(message.id);
        if (!handlers) return;
        pending.delete(message.id);
        if (message.error) handlers.reject(Error(message.error.message));
        else handlers.resolve(message.result);
    });

    function cdp(method, params = {}) {
        const messageId = ++id;
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => {
                pending.delete(messageId);
                reject(Error('DevTools timed out at ' + method));
            }, 8000);
            pending.set(messageId, {
                resolve: value => { clearTimeout(timer); resolve(value); },
                reject: error => { clearTimeout(timer); reject(error); },
            });
            ws.send(JSON.stringify({ id: messageId, method, params }));
        });
    }

    async function evaluate(expression, userGesture = false) {
        const result = await cdp('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true, userGesture });
        if (result.exceptionDetails) throw Error(result.exceptionDetails.exception?.description || expression);
        return result.result.value;
    }

    const state = (selector, hidden = false) => evaluate(
        'Boolean(document.querySelector(' + JSON.stringify(selector) + ')?.matches(' + JSON.stringify(hidden ? '[hidden]' : ':not([hidden])') + '))'
    );
    const click = selector => evaluate('document.querySelector(' + JSON.stringify(selector) + ').click()', true);
    const visible = selector => retry(() => state(selector));

    await cdp('Runtime.enable');
    await cdp('Page.enable');
    await cdp('Network.enable');
    await cdp('Emulation.setDeviceMetricsOverride', { width: 320, height: 700, deviceScaleFactor: 1, mobile: true });
    await cdp('Page.navigate', { url: base });
    await visible('[data-envelope]');
    await retry(() => evaluate('!document.querySelector("[data-envelope]").disabled'));
    assert(await evaluate('document.documentElement.scrollWidth === window.innerWidth'));
    assert(await state('[data-room]', true));
    await click('[data-envelope]');
    await visible('[data-invitation-card]');
    await evaluate('document.querySelector("meta[name=csrf-token]").content = "stale-token"');
    await click('[data-accept-button]');
    await visible('[data-bloom-layer]');
    assert(await evaluate('document.querySelector("meta[name=csrf-token]").content !== "stale-token"'));
    assert(await evaluate('document.querySelectorAll("[data-bloom-flowers] img").length >= 12'));
    await delay(4100);
    assert(await visible('[data-bloom-layer]'));
    await click('[data-skip-bloom]');
    await visible('[data-room]');
    assert(await state('[data-bloom-layer]', true));

    if (process.env.ANNIVERSARY_TEST_FIXTURES) {
        await click('[data-play]');
        await retry(() => evaluate('document.querySelector("[data-player]").classList.contains("playing")'));
        await click('[data-next]');
        assert(await evaluate('document.querySelector("[data-song-title]").textContent === "Second fixture song"'));
        await retry(() => evaluate('document.querySelector("[data-music]").duration > 10'));
        await evaluate('document.querySelector("[data-music]").currentTime = 5; true');
        await click('[data-mute]');
        assert(await evaluate('document.querySelector("[data-music]").muted'));
        await click('[data-mute]');
    }
    await click('[data-show-surprises]');
    assert(await evaluate('document.querySelector("[data-surprises]").open'));
    if (process.env.ANNIVERSARY_TEST_FIXTURES) {
        await click('[data-open-panel="voice-messages"]');
        await click('.sealed summary');
        await click('[data-replay-voice]');
        await retry(() => evaluate('!document.querySelector("[data-voice]").paused && document.querySelector("[data-music]").paused'));
        await visible('[data-after-voice]');
        await retry(() => evaluate('!document.querySelector("[data-music]").paused && document.querySelector("[data-music]").currentTime >= 5'));
        await click('[data-back-menu]');
        await click('[data-open-panel="love-letters"]');
        await click('[data-letter-open]');
        await visible('.letter-sheet');
        await click('[data-skip-letter]');
        assert(await evaluate('document.querySelector("[data-letter-text]").textContent === "A typed love letter."'));
        await click('[data-reread]');
        assert(await state('.letter-sheet', true));
        await click('[data-back-menu]');
        await click('[data-open-panel="memories"]');
        await retry(() => evaluate('document.querySelector(".polaroid img").naturalWidth > 0'));
        await click('[data-enlarge]');
        await visible('[data-lightbox]');
        await click('[data-close-photo]');
        await click('[data-back-menu]');
        await click('[data-open-panel="counter"]');
        assert(await evaluate('Number(document.querySelector(".counter strong").textContent) >= 5'));
        await click('[data-back-menu]');
        await click('[data-open-panel="love-reasons"]');
        await click('[data-reason]');
        assert(await evaluate('document.querySelector("[data-reason-count]").textContent.startsWith("1 / 1")'));
        await click('[data-reset-reasons]');
        assert(await evaluate('document.querySelector("[data-reason-count]").textContent.startsWith("0 / 1")'));
        await click('[data-back-menu]');
    }
    await click('[data-open-panel="bouquets"]');
    await visible('[data-panel="bouquets"]');
    await retry(() => evaluate('Boolean(document.querySelector(".bouquet.revealed"))'));
    await click('[data-replay-bouquet]');
    await retry(() => evaluate('Boolean(document.querySelector(".bouquet.revealed"))'));
    await click('[data-back-menu]');
    await click('[data-open-panel="final-surprises"]');
    await click('[data-open-gift]');
    await visible('.gift-content');
    if (process.env.ANNIVERSARY_TEST_FIXTURES) await visible('[data-locked-voice] [data-voice]');
    assert(await evaluate('document.querySelector(".gift-content").textContent.includes("Happy Anniversary")'));
    await click('[data-replay-experience]');
    await retry(() => state('[data-room]', true));

    await cdp('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-reduced-motion', value: 'reduce' }] });
    await retry(() => evaluate('!document.querySelector("[data-envelope]").disabled'));
    await click('[data-envelope]');
    await click('[data-accept-button]');
    await visible('[data-room]');
    assert(await state('[data-bloom-layer]', true));

    await cdp('Page.navigate', { url: base + '/admin/login' });
    await visible('input[autocomplete="username"]');
    if (process.env.ANNIVERSARY_TEST_FIXTURES) {
        await evaluate('document.querySelector("[name=email]").value = "browser-test@example.test"; document.querySelector("[name=password]").value = "fixture-only-password"; document.querySelector("form").requestSubmit();');
        try {
            await visible('.studio-main');
        } catch {
            throw Error(await evaluate('JSON.stringify({ page: location.pathname, title: document.title, errors: [...document.querySelectorAll(".error")].map(el => el.textContent) })'));
        }
        await cdp('Page.navigate', { url: base + '/admin/voice-messages/create' });
        await visible('[data-recorder]');
        await retry(() => evaluate('!document.querySelector("[data-record=start]").disabled'));
        await click('[data-record="start"]');
        try {
            await retry(() => evaluate('!document.querySelector("[data-record=pause]").disabled'));
        } catch {
            throw Error(await evaluate('document.querySelector("[data-recorder-status]").textContent'));
        }
        await delay(550);
        await click('[data-record="pause"]');
        await retry(() => evaluate('!document.querySelector("[data-record=resume]").disabled'));
        await click('[data-record="resume"]');
        await delay(550);
        await click('[data-record="stop"]');
        await visible('[data-record-preview]');
        await retry(() => evaluate('document.querySelector("[data-record-preview]").readyState > 0'));
        const recordingTitle = 'Browser microphone upload ' + Date.now();
        await evaluate('document.querySelector("[name=title]").value = ' + JSON.stringify(recordingTitle) + '; document.querySelector(".editor").requestSubmit();');
        try {
            await retry(() => evaluate('location.pathname === "/admin/voice-messages" && document.body.textContent.includes(' + JSON.stringify(recordingTitle) + ')'));
        } catch {
            const last = uploads.at(-1);
            if (last) {
                const response = await cdp('Network.getResponseBody', { requestId: last.requestId }).catch(() => null);
                console.error(last.status, last.mimeType, response?.body?.slice(0, 320));
            }
            throw Error(await evaluate('JSON.stringify({ page: location.pathname, upload: document.querySelector("[data-upload-status]")?.textContent, recorder: document.querySelector("[data-recorder-status]")?.textContent, alerts: [...document.querySelectorAll(".alert")].map(el => el.textContent), file: document.querySelector("input[name=audio_path]")?.files?.[0]?.type })'));
        }
        await cdp('Page.navigate', { url: base + '/admin/songs/create' });
        await retry(() => evaluate('location.pathname === "/admin/songs/create" && document.readyState === "complete"'));
        const songTitle = 'Browser 3 MB upload ' + Date.now();
        await evaluate(`(() => {
            const bytes = new Uint8Array(3 * 1024 * 1024 + 44);
            const view = new DataView(bytes.buffer);
            const text = (offset, value) => bytes.set(new TextEncoder().encode(value), offset);
            text(0, 'RIFF');
            view.setUint32(4, bytes.length - 8, true);
            text(8, 'WAVEfmt ');
            view.setUint32(16, 16, true);
            view.setUint16(20, 1, true);
            view.setUint16(22, 1, true);
            view.setUint32(24, 16000, true);
            view.setUint32(28, 16000, true);
            view.setUint16(32, 1, true);
            view.setUint16(34, 8, true);
            text(36, 'data');
            view.setUint32(40, bytes.length - 44, true);
            bytes.fill(128, 44);
            const data = new DataTransfer();
            data.items.add(new File([bytes], 'browser-song.wav', { type: 'audio/wav' }));
            const form = document.querySelector('.editor');
            const input = form.querySelector('[name=audio_path]');
            input.files = data.files;
            input.dispatchEvent(new Event('change'));
            form.querySelector('[name=title]').value = ${JSON.stringify(songTitle)};
            form.querySelector('input[type=checkbox][name=is_published]').checked = true;
            form.requestSubmit();
        })()`);
        await retry(() => evaluate('location.pathname === "/admin/songs" && document.body.textContent.includes(' + JSON.stringify(songTitle) + ')'));

        await cdp('Page.navigate', { url: base });
        await retry(() => evaluate('!document.querySelector("[data-envelope]").disabled'));
        await click('[data-envelope]');
        await click('[data-accept-button]');
        await visible('[data-room]');
        const letterTitle = 'Live update ' + Date.now();
        const changed = await evaluate(`(async () => {
            const token = document.querySelector('meta[name=csrf-token]').content;
            const result = await fetch('/admin/love-letters', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ title: ${JSON.stringify(letterTitle)}, content: 'Visible after live update.', is_published: true })
            });
            return result.status;
        })()`);
        assert.equal(changed, 200);
        await retry(() => evaluate('!document.querySelector("[data-room]").hidden && document.body.textContent.includes(' + JSON.stringify(letterTitle) + ')'));
        console.log('Extended checks passed including microphone upload, a 3 MB song upload, and live published updates.');
    }
    assert.equal(exceptions.length, 0, JSON.stringify(exceptions));
    console.log('Browser smoke passed at 320 px including bloom, skip, bouquet, gift, replay, reduced motion, and admin sign-in.');
} finally {
    ws?.close();
    if (child.pid && child.exitCode === null) {
        child.kill();
        await Promise.race([new Promise(resolve => child.once('exit', resolve)), delay(4000)]);
    }
    if (resolve(profile).startsWith(resolve(workspace) + sep + '.browser-profile-')) {
        await rm(profile, { recursive: true, force: true, maxRetries: 4, retryDelay: 100 }).catch(() => {});
    }
}
