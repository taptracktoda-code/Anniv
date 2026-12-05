const one = (root, selector) => root.querySelector(selector);
const all = (root, selector) => [...root.querySelectorAll(selector)];
const clock = seconds => Number.isFinite(seconds) ? Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0') : '0:00';

export function setupMedia(root) {
    const player = one(root, '[data-player]');
    const music = one(root, '[data-music]');
    const tracks = all(root, '[data-track]');
    let selected = 0;
    let shuffle = false;
    let resumeMusic = false;
    let active;
    let context;
    const analysers = new WeakMap();
    let volume = .8;
    try {
        const saved = localStorage.getItem('mixtape-volume');
        if (saved !== null && Number.isFinite(Number(saved))) volume = Math.min(1, Math.max(0, Number(saved)));
    } catch {}
    const pref = name => root.dataset[name] === '1';
    const status = message => { if (player) one(player, '[data-player-status]').textContent = message; };

    function play(element, fail) {
        if (element) element.play().catch(fail);
    }

    function select(index, shouldPlay = false) {
        if (!music || !tracks.length) return;
        selected = (index + tracks.length) % tracks.length;
        const track = tracks[selected].dataset;
        if (music.getAttribute('src') !== track.src) {
            music.src = track.src;
            music.load();
        }
        tracks.forEach((button, i) => button.setAttribute('aria-current', i === selected ? 'true' : 'false'));
        one(player, '[data-song-title]').textContent = track.title;
        one(player, '[data-song-artist]').textContent = track.artist;
        one(player, '[data-dedication]').textContent = track.dedication;
        const cover = one(player, '[data-song-cover]');
        if (track.cover) cover.src = track.cover; else cover.removeAttribute('src');
        cover.hidden = !track.cover;
        const video = one(player, '[data-song-video]');
        if (track.video) video.href = track.video; else video.removeAttribute('href');
        video.hidden = !track.video;
        status('');
        updateTime();
        if (shouldPlay) playMusic();
    }

    function step(direction) {
        const distance = shuffle && tracks.length > 1 ? 1 + Math.floor(Math.random() * (tracks.length - 1)) : 1;
        select(selected + distance * direction, true);
    }

    function playMusic() {
        play(music, error => {
            if (error.name === 'NotAllowedError') status('Tap Play to start the mixtape.');
            else if (error.name !== 'AbortError') status('This song could not be played. Try another track.');
        });
    }

    function updateTime() {
        const seek = one(player, '[data-seek]');
        seek.max = Number.isFinite(music.duration) ? music.duration : 0;
        seek.value = music.currentTime || 0;
        seek.disabled = !Number.isFinite(music.duration);
        one(player, '[data-current]').textContent = clock(music.currentTime);
        one(player, '[data-total]').textContent = clock(music.duration);
    }

    function stopOther({ restart = true, resume = true } = {}) {
        const previous = active;
        active = undefined;
        if (previous) {
            previous.pause();
            if (restart && previous.readyState) previous.currentTime = 0;
        }
        const shouldResume = resume && pref('resume') && resumeMusic;
        resumeMusic = false;
        if (shouldResume) playMusic();
    }

    function waveform(media, card) {
        const AudioContext = window.AudioContext || window.webkitAudioContext;
        if (!AudioContext) return;
        try {
            context ??= new AudioContext();
            let analyser = analysers.get(media);
            if (!analyser) {
                analyser = context.createAnalyser();
                analyser.fftSize = 128;
                const source = context.createMediaElementSource(media);
                source.connect(analyser);
                analyser.connect(context.destination);
                analysers.set(media, analyser);
            }
            context.resume().catch(() => {});
            const levels = new Uint8Array(analyser.frequencyBinCount);
            const bars = all(card, '.waveform i');
            cancelAnimationFrame(media.waveFrame);
            function paint() {
                if (media.paused || media.ended || active !== media || context.state !== 'running') {
                    bars.forEach(bar => bar.style.removeProperty('height'));
                    return;
                }
                analyser.getByteFrequencyData(levels);
                bars.forEach((bar, i) => bar.style.height = Math.max(5, levels[i] / 2.55) + '%');
                media.waveFrame = requestAnimationFrame(paint);
            }
            media.waveFrame = requestAnimationFrame(paint);
        } catch {}
    }

    const bound = new WeakSet();
    function bindMedia(container) {
        all(container, 'audio[data-voice],video').forEach(media => {
            if (bound.has(media)) return;
            bound.add(media);
            const card = media.closest('[data-voice-card]');
            const message = one(card || media.parentElement, '[data-media-status]');
            media.addEventListener('play', () => {
                if (!music?.paused && music) resumeMusic = true;
                music?.pause();
                if (active && active !== media) active.pause();
                active = media;
                if (message) message.textContent = '';
                if (card) {
                    card.classList.add('listening');
                    waveform(media, card);
                }
            });
            media.addEventListener('pause', () => card?.classList.remove('listening'));
            media.addEventListener('ended', () => {
                const after = card && one(card, '[data-after-voice]');
                if (after) after.hidden = false;
                if (media === active) stopOther({ restart: false });
            });
            media.addEventListener('error', () => {
                if (message) message.textContent = 'This recording could not be played.';
                media.closest('.polaroid')?.classList.add('media-missing');
                if (media === active) stopOther({ restart: false });
            });
            if (card) {
                const slider = one(card, '[data-voice-volume]');
                if (slider) {
                    slider.value = volume;
                    slider.addEventListener('input', () => { volume = Number(slider.value); applyVolume(); });
                }
                one(card, '[data-replay-voice]').addEventListener('click', () => {
                    media.currentTime = 0;
                    play(media, () => { if (message) message.textContent = 'This recording could not be played.'; });
                });
            }
            media.volume = volume;
        });
    }

    function applyVolume() {
        all(root, 'audio,video').forEach(element => { element.volume = volume; });
        all(root, '[data-voice-volume],[data-volume]').forEach(element => { element.value = volume; });
        try { localStorage.setItem('mixtape-volume', String(volume)); } catch {}
    }

    bindMedia(root);

    if (music) {
        const button = one(player, '[data-play]');
        one(player, '[data-volume]').value = volume;
        music.volume = volume;
        button.addEventListener('click', () => music.paused ? playMusic() : music.pause());
        one(player, '[data-prev]').addEventListener('click', () => step(-1));
        one(player, '[data-next]').addEventListener('click', () => step(1));
        one(player, '[data-seek]').addEventListener('input', event => { music.currentTime = Number(event.target.value); });
        one(player, '[data-volume]').addEventListener('input', event => { volume = Number(event.target.value); applyVolume(); });
        one(player, '[data-mute]').addEventListener('click', event => {
            music.muted = !music.muted;
            event.currentTarget.setAttribute('aria-pressed', music.muted);
            event.currentTarget.textContent = music.muted ? 'Unmute' : 'Mute';
        });
        one(player, '[data-shuffle]').addEventListener('click', event => event.currentTarget.setAttribute('aria-pressed', shuffle = !shuffle));
        one(player, '[data-repeat]').addEventListener('click', event => event.currentTarget.setAttribute('aria-pressed', music.loop = !music.loop));
        tracks.forEach((track, index) => track.addEventListener('click', () => select(index, true)));
        for (const event of ['loadedmetadata', 'durationchange', 'timeupdate', 'emptied']) music.addEventListener(event, updateTime);
        music.addEventListener('play', () => {
            stopOther({ restart: false, resume: false });
            status('');
            button.textContent = 'Ⅱ';
            button.setAttribute('aria-label', 'Pause song');
        });
        music.addEventListener('playing', () => player.classList.add('playing'));
        music.addEventListener('waiting', () => { player.classList.remove('playing'); status('Loading track…'); });
        music.addEventListener('playing', () => status(''));
        music.addEventListener('pause', () => {
            player.classList.remove('playing');
            button.textContent = '▶';
            button.setAttribute('aria-label', 'Play song');
        });
        music.addEventListener('error', () => status('This song could not be loaded.'));
        music.addEventListener('ended', () => {
            if (pref('autonext') && tracks.length > 1) step(1);
            else {
                player.classList.remove('playing');
                button.textContent = '▶';
                button.setAttribute('aria-label', 'Play song');
            }
        });
    }

    return {
        begin({ autoplay = true } = {}) {
            select(0);
            if (autoplay && pref('autoplay')) playMusic();
        },
        bindMedia,
        close: () => stopOther(),
        reload() {
            stopOther({ resume: false });
            music?.pause();
        },
    };
}
