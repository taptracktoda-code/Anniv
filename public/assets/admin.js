const query = (root, selector) => root.querySelector(selector);

export function setupAdmin() {
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', async event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    const sortable = document.querySelector('[data-sort-items]');
    if (sortable) {
        let dragged;
        for (const item of sortable.children) {
            item.addEventListener('dragstart', event => {
                dragged = item;
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', item.querySelector('input').value);
            });
            item.addEventListener('dragend', () => { dragged = undefined; });
            item.addEventListener('dragover', event => { if (dragged) event.preventDefault(); });
            item.addEventListener('drop', event => {
                if (!dragged || dragged === item) return;
                event.preventDefault();
                if (event.clientY > item.getBoundingClientRect().top + item.offsetHeight / 2) item.after(dragged);
                else item.before(dragged);
            });
            for (const button of item.querySelectorAll('[data-move]')) {
                button.addEventListener('click', () => {
                    if (button.dataset.move === '1') item.nextElementSibling?.after(item);
                    else item.previousElementSibling?.before(item);
                    button.focus();
                });
            }
        }
    }

    const form = document.querySelector('[data-uploader]');
    if (!form) return;
    const status = query(form, '[data-upload-status]');
    const bar = query(form, '[data-upload-progress]');
    let requestInFlight = false;
    let pendingRecording;
    const audioInput = query(form, '[name=audio_path]');
    const save = query(form, 'button[type=submit], button.primary');

    for (const input of form.querySelectorAll('input[type=file]')) {
        let urls = [];
        const container = query(form, '[data-file-preview="' + input.name + '"]');
        const previous = [...container.childNodes];
        input.addEventListener('change', () => {
            if (input === audioInput && input.files.length) pendingRecording = undefined;
            urls.forEach(url => URL.revokeObjectURL(url));
            urls = [];
            const previews = [...input.files].map(file => {
                const isImage = file.type.startsWith('image/') || /\.(jpe?g|png|webp)$/i.test(file.name);
                const media = document.createElement(isImage ? 'img' : input === audioInput ? 'audio' : 'video');
                const url = URL.createObjectURL(file);
                urls.push(url);
                media.src = url;
                media.width = 190;
                if (isImage) media.alt = file.name;
                else {
                    media.controls = true;
                    media.preload = 'metadata';
                }
                return media;
            });
            container.replaceChildren(...(previews.length ? previews : previous));
            status.textContent = previews.length ? previews.length + ' file(s) ready to upload.' : '';
        });
    }

    form.addEventListener('submit', async event => {
        const data = new FormData(form);
        if (pendingRecording) data.set('audio_path', pendingRecording);
        const files = [...data.values()].filter(value => value instanceof File && value.size);
        if (!files.length && !requestInFlight) return;
        event.preventDefault();
        if (requestInFlight) return;

        const fileLimit = Number(form.dataset.fileLimit);
        const postLimit = Number(form.dataset.postLimit);
        const tooLarge = files.find(file => fileLimit > 0 && file.size > fileLimit);
        if (tooLarge) {
            status.textContent = tooLarge.name + ' exceeds this server’s ' + fileLimit / 1048576 + ' MB per-file limit.';
            return;
        }
        if (postLimit > 0 && files.reduce((size, file) => size + file.size, 0) >= postLimit) {
            status.textContent = 'The selected files exceed this server’s ' + postLimit / 1048576 + ' MB request limit.';
            return;
        }

        const send = () => new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            const action = new URL(form.action);
            xhr.open('POST', action.pathname + action.search);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            bar.value = 0;
            status.textContent = 'Uploading…';
            xhr.upload.onprogress = e => {
                if (!e.lengthComputable) return;
                bar.value = e.loaded / e.total * 100;
                status.textContent = 'Uploading… ' + Math.floor(bar.value) + '%';
            };
            xhr.upload.onload = () => { status.textContent = 'Saving upload…'; };
            xhr.onload = () => resolve(xhr);
            xhr.onerror = () => reject(new Error('Connection interrupted. Check the list before trying again.'));
            xhr.send(data);
        });

        requestInFlight = true;
        save.disabled = true;
        bar.hidden = false;
        try {
            let xhr = await send();
            if (xhr.status === 419) {
                const session = await fetch(form.dataset.sessionUrl, { cache: 'no-store', headers: { Accept: 'application/json' } });
                if (session.ok && !session.redirected) {
                    const { token } = await session.json();
                    if (typeof token === 'string' && token) {
                        data.set('_token', token);
                        query(form, '[name=_token]').value = token;
                        xhr = await send();
                    }
                }
            }
            let response;
            try { response = JSON.parse(xhr.responseText); } catch {}
            const redirect = xhr.getResponseHeader('X-Upload-Redirect') || response?.redirect;
            if (xhr.status >= 200 && xhr.status < 300 && redirect) {
                const target = new URL(redirect, location.href);
                status.textContent = 'Upload saved.';
                window.location.assign(target.pathname + target.search);
                return;
            }
            if (response?.errors) status.textContent = Object.values(response.errors).flat().join(' ');
            else if (xhr.status === 413) status.textContent = 'The selected files exceed the server upload limit.';
            else if ([401, 403, 419].includes(xhr.status) || /\/admin\/login(?:$|\?)/.test(xhr.responseURL)) {
                status.textContent = 'Your session has expired. Sign in again before uploading.';
            } else status.textContent = 'The server could not confirm the upload. Check the list before trying again.';
        } catch (error) {
            status.textContent = error.message;
        } finally {
            save.disabled = false;
            requestInFlight = false;
            bar.hidden = true;
        }
    });

    const box = query(form, '[data-recorder]');
    if (!box) return;
    const recorderStatus = query(box, '[data-recorder-status]');
    const preview = query(box, '[data-record-preview]');
    const download = query(box, '[data-record-download]');
    const input = query(form, '[name=audio_path]');
    const buttons = Object.fromEntries([...box.querySelectorAll('[data-record]')].map(button => [button.dataset.record, button]));
    let recorder;
    let stream;
    let chunks = [];
    let start;
    let elapsed = 0;
    let discarded = false;
    let timer;
    let recordingUrl;
    buttons.start.disabled = false;

    function reflect(state, message) {
        buttons.start.disabled = state !== 'idle';
        buttons.pause.disabled = state !== 'recording';
        buttons.resume.disabled = state !== 'paused';
        buttons.stop.disabled = !['recording', 'paused'].includes(state);
        buttons.cancel.disabled = !['recording', 'paused', 'ready'].includes(state);
        recorderStatus.textContent = message;
    }

    function stopTracks() {
        stream?.getTracks().forEach(track => track.stop());
        stream = undefined;
        clearInterval(timer);
    }

    function clearRecording() {
        preview.pause();
        preview.removeAttribute('src');
        download.removeAttribute('href');
        preview.hidden = download.hidden = true;
        if (recordingUrl) URL.revokeObjectURL(recordingUrl);
        recordingUrl = undefined;
    }

    const timestamp = () => Math.floor((elapsed + (recorder?.state === 'recording' ? performance.now() - start : 0)) / 1000);
    const update = () => { recorderStatus.textContent = 'Recording · ' + timestamp() + 's'; };

    buttons.start.addEventListener('click', async () => {
        if (!window.MediaRecorder || !navigator.mediaDevices?.getUserMedia) {
            reflect('idle', 'Microphone recording requires HTTPS and a supported browser. You can upload a recording above.');
            return;
        }
        reflect('waiting', 'Waiting for microphone permission…');
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            if (document.hidden) {
                stopTracks();
                reflect('idle', 'Return to this tab to record.');
                return;
            }
            clearRecording();
            pendingRecording = undefined;
            const mimeType = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus'].find(type => MediaRecorder.isTypeSupported(type));
            recorder = new MediaRecorder(stream, mimeType ? { mimeType } : undefined);
            elapsed = 0;
            discarded = false;
            chunks = [];
            recorder.ondataavailable = event => { if (event.data.size) chunks.push(event.data); };
            recorder.onerror = () => {
                discarded = true;
                stopTracks();
                reflect('idle', 'The microphone recording failed. You can try again or upload a file.');
            };
            recorder.onstop = () => {
                stopTracks();
                if (discarded || !chunks.length) {
                    reflect('idle', discarded ? 'Recording discarded.' : 'No audio was recorded.');
                    return;
                }
                const mime = recorder.mimeType || chunks[0].type;
                const ext = mime.includes('mp4') ? 'm4a' : mime.includes('ogg') ? 'ogg' : 'webm';
                const file = new File(chunks, 'voice-message.' + ext, { type: mime });
                recordingUrl = URL.createObjectURL(file);
                preview.src = download.href = recordingUrl;
                download.download = file.name;
                preview.hidden = download.hidden = false;
                reflect('ready', 'Recording ready to save · ' + timestamp() + 's');
                buttons.start.disabled = false;
                input.value = '';
                input.dispatchEvent(new Event('change'));
                pendingRecording = file;
            };
            start = performance.now();
            recorder.start();
            reflect('recording', 'Recording · 0s');
            timer = setInterval(update, 250);
        } catch {
            stopTracks();
            reflect('idle', 'Microphone unavailable. Check browser permissions or upload a recording.');
        }
    });
    buttons.pause.addEventListener('click', () => {
        elapsed += performance.now() - start;
        recorder.pause();
        reflect('paused', 'Paused · ' + timestamp() + 's');
    });
    buttons.resume.addEventListener('click', () => {
        start = performance.now();
        recorder.resume();
        reflect('recording', 'Recording · ' + timestamp() + 's');
    });
    buttons.stop.addEventListener('click', () => {
        if (recorder.state === 'recording') elapsed += performance.now() - start;
        reflect('waiting', 'Preparing recording…');
        recorder.stop();
        stopTracks();
    });
    buttons.cancel.addEventListener('click', () => {
        discarded = true;
        if (recorder && recorder.state !== 'inactive') recorder.stop();
        stopTracks();
        pendingRecording = undefined;
        clearRecording();
        reflect('idle', 'Recording discarded.');
    });
    window.addEventListener('pagehide', stopTracks);
}
