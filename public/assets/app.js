import { setupMedia } from './media.js';
import { setupAdmin } from './admin.js';

const find = (root, selector) => root.querySelector(selector);
const list = (root, selector) => [...root.querySelectorAll(selector)];
const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const sleep = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));

function loadMedia(container) {
    list(container, '[data-src]:is(img,video,audio)').forEach(element => {
        if (element.hasAttribute('src')) return;
        if (element.dataset.poster) element.poster = element.dataset.poster;
        if (element instanceof HTMLImageElement) {
            element.addEventListener('error', () => element.closest('.polaroid')?.classList.add('media-missing'), { once: true });
        }
        element.src = element.dataset.src;
    });
}

function counter(container) {
    if (!container) return;
    const timezone = container.dataset.timezone;
    const [year, month, day] = container.dataset.counter.split('-').map(Number);
    const formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: timezone, year: 'numeric', month: 'numeric', day: 'numeric',
        hour: 'numeric', minute: 'numeric', second: 'numeric', hourCycle: 'h23',
    });
    const outputs = list(container, 'strong');
    const daysIn = (y, m) => new Date(Date.UTC(y, m, 0)).getUTCDate();
    const anchor = months => {
        const y = year + Math.floor((month - 1 + months) / 12);
        const m = (month - 1 + months) % 12 + 1;
        return Date.UTC(y, m - 1, Math.min(day, daysIn(y, m)));
    };
    function update() {
        const parts = Object.fromEntries(formatter.formatToParts(new Date()).map(part => [part.type, Number(part.value)]));
        const midnight = Date.UTC(parts.year, parts.month - 1, parts.day);
        let months = Math.max(0, (parts.year - year) * 12 + parts.month - month);
        if (months && anchor(months) > midnight) months--;
        const values = [Math.floor(months / 12), months % 12, Math.max(0, (midnight - anchor(months)) / 86400000), parts.hour, parts.minute, parts.second];
        outputs.forEach((output, i) => { output.textContent = values[i]; });
    }
    update();
    setInterval(() => { if (!document.hidden && !container.closest('[hidden]')) update(); }, 1000);
}

function animateBloom(root, gsap, reveal) {
    const layer = find(root, '[data-bloom-layer]');
    const container = find(layer, '[data-bloom-flowers]');
    const seconds = Number(root.dataset.duration) || 8;
    const skip = find(layer, '[data-skip-bloom]');
    const entry = find(root, '[data-entry]');
    const card = find(root, '[data-invitation-card]');
    const short = Math.min(innerWidth, innerHeight);
    const compact = short < 560 || (navigator.hardwareConcurrency || 8) <= 4;
    const size = Math.max(compact ? 170 : 220, Math.min(320, short * .51));
    const cols = Math.ceil(innerWidth / (size * .53)) + 1;
    const rows = Math.ceil(innerHeight / (size * .53)) + 1;
    const fragment = document.createDocumentFragment();
    for (let row = 0; row < rows; row++) {
        for (let col = 0; col < cols; col++) {
            const flower = new Image();
            const i = row * cols + col;
            flower.src = root.dataset.assets + '/flower-' + (i * 7 + row) % 3 + '.svg';
            flower.alt = '';
            flower.style.left = (col / (cols - 1) * 100) + '%';
            flower.style.top = (row / (rows - 1) * 100) + '%';
            flower.style.width = size * (.92 + (i % 5) * .07) + 'px';
            flower.style.setProperty('--angle', ((i * 53) % 145 - 70) + 'deg');
            flower.style.setProperty('--delay', seconds * (.17 + (i % 9) * .018) + 's');
            fragment.append(flower);
        }
    }
    container.replaceChildren(fragment);
    layer.style.setProperty('--duration', seconds + 's');
    layer.hidden = false;
    entry.inert = true;
    skip.focus({ preventScroll: true });
    let timeline;
    let finishTimer;
    let revealTimer;
    let done = false;

    function finish() {
        if (done) return;
        done = true;
        timeline?.kill();
        clearTimeout(finishTimer);
        clearTimeout(revealTimer);
        reveal();
        entry.hidden = true;
        layer.hidden = true;
        container.replaceChildren();
        find(root, '.room h2')?.focus({ preventScroll: true });
    }
    skip.addEventListener('click', finish, { once: true });

    if (gsap) {
        const blooms = list(container, 'img');
        const unit = seconds / 8;
        timeline = gsap.timeline({ onComplete: finish });
        timeline.set(blooms, { scale: 0, opacity: 0, xPercent: -50, yPercent: -50, rotation: i => i * 35 % 80 - 40 }, 0)
            .to(card, { opacity: 0, y: -20, duration: unit, ease: 'power1.inOut' }, 0)
            .to(blooms, { opacity: 1, scale: 1.22, rotation: i => i * 53 % 145 - 70, duration: 2.05 * unit, stagger: { amount: .85 * unit, from: 'center', grid: [rows, cols] }, ease: 'back.out(1.08)' }, 1 * unit)
            .to(layer, { backgroundColor: '#a76370', duration: .28 * unit }, 3.95 * unit)
            .call(() => { entry.hidden = true; reveal(); }, [], 4.85 * unit)
            .to(layer, { backgroundColor: 'transparent', duration: .8 * unit }, 5 * unit)
            .to(blooms, { opacity: 0, scale: 1.6, yPercent: i => i % 2 ? -112 : 14, rotation: '+=35', duration: 2.45 * unit, stagger: { amount: .45 * unit, from: 'center' }, ease: 'power2.inOut' }, 5.1 * unit);
    } else {
        layer.classList.add('bloom-css');
        card.classList.add('invitation-fade');
        revealTimer = setTimeout(() => { entry.hidden = true; reveal(); }, seconds * 610);
        finishTimer = setTimeout(finish, seconds * 1000);
    }
}

function prepare(root) {
    const loader = find(root, '[data-loading]');
    const progress = find(loader, 'progress');
    const entry = find(root, '[data-entry]');
    const tasks = [0, 1, 2].map(index => new Promise(resolve => {
        const image = new Image();
        image.onload = image.onerror = resolve;
        image.src = root.dataset.assets + '/flower-' + index + '.svg';
    }));
    tasks.push(document.fonts?.ready || Promise.resolve());
    const tracked = tasks.map(task => task.finally(() => { progress.value++; }));
    loader.hidden = false;
    entry.inert = true;
    Promise.race([Promise.allSettled(tracked), sleep(1900)]).finally(() => {
        loader.hidden = true;
        entry.inert = false;
        find(entry, '[data-envelope]').disabled = false;
    });
}

function setupDateInvitation(invitation, saveResponse) {
    if (!invitation) return;
    const actions = find(invitation, '[data-date-actions]');
    const no = find(actions, '[data-date-no]');
    const yes = find(actions, '[data-date-yes]');
    const reply = find(invitation, '[data-date-reply]');
    const error = find(invitation, '[data-date-error]');
    let noRow = 1;

    const moveNo = () => {
        noRow = noRow % 3 + 1;
        no.style.setProperty('--date-no-row', noRow);
    };
    no.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse') moveNo();
    });
    no.addEventListener('pointerdown', event => {
        event.preventDefault();
        moveNo();
    });
    no.addEventListener('click', event => event.preventDefault());
    yes.addEventListener('click', async () => {
        if (yes.disabled || actions.hidden) return;
        yes.disabled = true;
        error.textContent = '';
        try {
            await saveResponse(invitation.dataset.dateInvitation);
        } catch (failure) {
            error.textContent = ['403', '404', '409'].includes(failure.message)
                ? 'Reload this page and open your invitation again to reply.'
                : 'Your RSVP could not be saved. Please try again.';
            yes.disabled = false;
            return;
        }
        actions.hidden = true;
        reply.hidden = false;
        reply.focus();
    });
}

function setupSurprises(root, media, post) {
    const dialog = find(root, '[data-surprises]');
    if (!dialog) return;
    const trigger = find(root, '[data-show-surprises]');
    const back = find(dialog, '[data-back-menu]');
    const menu = find(dialog, '[data-surprise-menu]');
    const panels = list(dialog, '[data-panel]');
    let shown;
    let photoTrigger;
    const lightbox = find(dialog, '[data-lightbox]');
    const reasonButtons = list(dialog, '[data-reason]');
    const reasonCount = find(dialog, '[data-reason-count]');
    const timers = new WeakMap();

    trigger.addEventListener('click', () => { dialog.showModal(); document.body.classList.add('modal-open'); showMenu(); });
    find(dialog, '[data-close-surprises]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog && !event.composedPath().includes(find(dialog, '.split'))) {
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    } });
    dialog.addEventListener('close', () => {
        document.body.classList.remove('modal-open');
        media.close();
        showMenu({ focus: false });
        trigger.focus();
    });
    back.addEventListener('click', () => showMenu());
    function showMenu({ focus = true } = {}) {
        if (shown) media.close();
        panels.forEach(panel => { panel.hidden = true; });
        shown = undefined;
        if (lightbox) lightbox.hidden = true;
        menu.hidden = false;
        back.hidden = true;
        if (focus) find(menu, 'button')?.focus();
    }

    list(menu, 'button').forEach(button => button.addEventListener('click', () => {
        shown = panels.find(panel => panel.dataset.panel === button.dataset.openPanel);
        menu.hidden = true;
        back.hidden = false;
        shown.hidden = false;
        back.focus();
        if (shown.dataset.panel !== 'final-surprises') loadMedia(shown);
        else list(shown, '.gift-image[data-src]').forEach(image => { image.src = image.dataset.src; });
        list(shown, '[data-bouquet]').forEach(replayBouquet);
    }));
    counter(find(dialog, '[data-counter]'));
    setupDateInvitation(find(dialog, '[data-date-invitation]'), async url => {
        if (root.dataset.preview !== '1') await post(url, { invitation: root.dataset.invitation });
    });

    list(dialog, '[data-letter-open]').forEach(button => {
        const letter = button.closest('.letter');
        const sheet = find(letter, '.letter-sheet');
        const text = find(letter, '[data-letter-text]');
        const skip = find(letter, '[data-skip-letter]');
        const full = () => { clearInterval(timers.get(text)); text.textContent = text.dataset.letterText; if (skip) skip.hidden = true; };
        button.addEventListener('click', () => {
            if (!sheet.hidden) return;
            sheet.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            if (text.dataset.typewriter === '1' && !reduced()) {
                text.textContent = '';
                skip.hidden = false;
                let i = 0;
                const source = [...text.dataset.letterText];
                timers.set(text, setInterval(() => {
                    i += Math.max(1, Math.ceil(source.length / 520));
                    text.textContent = source.slice(0, i).join('');
                    if (i >= source.length) full();
                }, 18));
            } else full();
        });
        skip?.addEventListener('click', full);
        find(letter, '[data-reread]').addEventListener('click', () => {
            full();
            sheet.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            button.focus();
            media.close();
        });
    });

    list(dialog, '.sealed').forEach(details => details.addEventListener('toggle', () => {
        if (!details.open && find(details, 'audio')?.paused === false) media.close();
    }));

    if (lightbox) {
        const image = find(lightbox, 'img');
        const close = find(lightbox, 'button');
        const closePhoto = () => { lightbox.hidden = true; photoTrigger?.focus(); };
        lightbox.addEventListener('keydown', event => {
            if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); closePhoto(); }
        });
        close.addEventListener('click', closePhoto);
        list(dialog, '[data-enlarge]').forEach(button => button.addEventListener('click', () => {
            photoTrigger = button;
            image.src = button.dataset.enlarge;
            image.alt = find(button, 'img').alt;
            lightbox.hidden = false;
            close.focus();
        }));
    }

    function setReason(button, open) {
        button.setAttribute('aria-pressed', open);
        button.children[0].hidden = open;
        button.children[1].hidden = !open;
        button.children[2].hidden = open;
    }
    function countReasons() {
        reasonCount.textContent = reasonButtons.filter(button => button.getAttribute('aria-pressed') === 'true').length + ' / ' + reasonButtons.length + ' discovered';
    }
    reasonButtons.forEach(button => button.addEventListener('click', () => { setReason(button, true); countReasons(); }));
    find(dialog, '[data-reset-reasons]')?.addEventListener('click', () => { reasonButtons.forEach(button => setReason(button, false)); countReasons(); });
    function replayBouquet(bouquet) {
        bouquet.classList.remove('revealed');
        requestAnimationFrame(() => requestAnimationFrame(() => bouquet.classList.add('revealed')));
    }
    list(dialog, '[data-replay-bouquet]').forEach(button => button.addEventListener('click', () => replayBouquet(find(button.parentElement, '[data-bouquet]'))));

    list(dialog, '[data-open-gift]').forEach(button => button.addEventListener('click', async () => {
        if (button.disabled) return;
        button.disabled = true;
        const parent = button.closest('.gift-card');
        const error = find(parent, '[data-gift-error]');
        error.textContent = '';
        try {
            if (root.dataset.preview !== '1') {
                const response = await post(button.dataset.openGift);
                const { voice } = await response.json();
                const slot = find(parent, '[data-locked-voice]');
                if (slot && voice) {
                    slot.innerHTML = voice;
                    media.bindMedia(slot);
                }
            }
            const gift = find(parent, '.gift');
            const content = find(parent, '.gift-content');
            gift.classList.add('unwrapped');
            if (gift.classList.contains('animated') && !reduced()) await sleep(640);
            button.hidden = true;
            content.hidden = false;
            loadMedia(content);
            content.tabIndex = -1;
            content.focus();
        } catch {
            error.textContent = 'The gift could not be opened. Please try again.';
            button.disabled = false;
        }
    }));
    list(dialog, '[data-replay-experience]').forEach(button => button.addEventListener('click', async () => {
        if (button.disabled) return;
        button.disabled = true;
        try {
            if (root.dataset.preview !== '1') await post(root.dataset.replay);
            media.reload();
            location.reload();
        } catch {
            button.disabled = false;
            find(button.closest('.gift-card'), '[data-gift-error]').textContent = 'Replay could not start. Please try again.';
        }
    }));
}

export function startExperience(gsap) {
    setupAdmin();
    const root = document.getElementById('experience');
    if (!root) return;
    const entry = find(root, '[data-entry]');
    const envelope = find(root, '[data-envelope]');
    const card = find(root, '[data-invitation-card]');
    const accept = find(root, '[data-accept-button]');
    const room = find(root, '[data-room]');
    const error = find(root, '[data-accept-error]');
    const media = setupMedia(root);
    const csrf = document.querySelector('meta[name=csrf-token]');
    const sameOriginPath = url => {
        const target = new URL(url, location.href);
        return target.pathname + target.search;
    };
    const post = async (url, values = {}) => {
        const send = () => fetch(sameOriginPath(url), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf.content },
            body: JSON.stringify(values),
        });
        let response = await send();
        if (response.status === 419) {
            const session = await fetch(sameOriginPath(root.dataset.sessionUrl), {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (session.ok && !session.redirected) {
                const { token } = await session.json();
                if (typeof token === 'string' && token) {
                    csrf.content = token;
                    response = await send();
                }
            }
        }
        if (!response.ok || response.redirected) throw Error(String(response.status));
        return response;
    };
    find(room, 'h2').tabIndex = -1;
    prepare(root);
    setupSurprises(root, media, post);

    const reveal = () => {
        room.hidden = false;
        const image = find(room, '.room-background[data-src]');
        if (image && !image.hasAttribute('src')) image.src = image.dataset.src;
    };
    const openRoom = () => {
        entry.hidden = true;
        reveal();
        find(room, 'h2').focus();
    };

    if (root.dataset.preview !== '1' && root.dataset.revisionUrl) {
        const resumeKey = 'anniversary-live-refresh:' + location.pathname;
        try {
            if (sessionStorage.getItem(resumeKey) === root.dataset.invitation && root.dataset.accepted === '1') {
                openRoom();
                media.begin({ autoplay: false });
            }
            sessionStorage.removeItem(resumeKey);
        } catch {}

        let checking = false;
        setInterval(async () => {
            if (document.hidden || checking || !find(root, '[data-bloom-layer]').hidden) return;
            if (accept.disabled && room.hidden) return;
            checking = true;
            try {
                const response = await fetch(sameOriginPath(root.dataset.revisionUrl), {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if ([403, 404].includes(response.status)) {
                    location.reload();
                } else if (response.ok) {
                    const current = await response.json();
                    if (current.revision !== root.dataset.revision || String(current.invitation) !== root.dataset.invitation) {
                        if (!room.hidden) {
                            try { sessionStorage.setItem(resumeKey, root.dataset.invitation); } catch {}
                        }
                        location.reload();
                    }
                }
            } catch {
                // The next check can recover after a temporary connection failure.
            } finally {
                checking = false;
            }
        }, 5000);
    }

    envelope.addEventListener('click', () => {
        if (envelope.classList.contains('open')) return;
        envelope.classList.add('open');
        envelope.setAttribute('aria-expanded', 'true');
        card.hidden = false;
        accept.focus({ preventScroll: true });
    });

    accept.addEventListener('click', async () => {
        if (accept.disabled) return;
        accept.disabled = true;
        error.textContent = '';
        try {
            if (root.dataset.preview !== '1') await post(root.dataset.accept, { invitation: root.dataset.invitation });
        } catch (failure) {
            const messages = {
                403: 'Your invitation access has expired. Reload this page to open it again.',
                404: 'This invitation is no longer available.',
                409: 'The invitation has changed. Reload this page to see the latest version.',
                419: 'Your browser could not restore the invitation session. Reload this page and make sure cookies are enabled.',
                429: 'Too many attempts. Please wait a moment and try again.',
            };
            error.textContent = messages[failure.message] ?? 'The invitation could not be accepted. Please try again.';
            accept.disabled = false;
            return;
        }

        try {
            if (root.dataset.bloom === '1' && !reduced()) {
                animateBloom(root, gsap, reveal);
            } else {
                openRoom();
            }
        } catch (failure) {
            console.warn('The flower transition could not start.', failure);
            find(root, '[data-bloom-layer]').hidden = true;
            openRoom();
        }
        try {
            media.begin();
        } catch (failure) {
            console.warn('The mixtape could not start automatically.', failure);
        }
    });
}

if (document.querySelector('script[data-fallback]')) startExperience();
