/** Record a voice note on the lead detail page and upload it straight away. */
import { csrfToken, formatDuration, pickAudioMimeType } from './media';

export default () => {
    let recorder = null;
    let stream = null;
    let chunks = [];
    let timer = null;
    let startedAt = 0;

    return {
        url: '',
        maxSeconds: 300,
        maxKb: 10240,
        consentGiven: false,
        consent: false,
        recording: false,
        uploading: false,
        elapsed: 0,
        error: '',

        init() {
            const d = this.$el.dataset;
            this.url = d.url;
            this.maxSeconds = parseInt(d.maxSeconds || '300', 10);
            this.maxKb = parseInt(d.maxKb || '10240', 10);
            this.consentGiven = d.consent === '1';
        },

        get timerText() { return formatDuration(this.elapsed) + ' / ' + formatDuration(this.maxSeconds); },
        get startDisabled() { return this.uploading || (!this.consentGiven && !this.consent); },
        get startLabel() { return this.uploading ? 'Uploading…' : 'Record a voice note'; },

        async start() {
            this.error = '';
            if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder)) {
                this.error = 'Voice recording is not supported in this browser.';
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            } catch {
                this.error = 'Microphone permission was denied. (The microphone only works over HTTPS.)';
                return;
            }
            const mimeType = pickAudioMimeType();
            chunks = [];
            recorder = new MediaRecorder(stream, mimeType ? { mimeType, audioBitsPerSecond: 32000 } : undefined);
            recorder.ondataavailable = (e) => { if (e.data && e.data.size) chunks.push(e.data); };
            recorder.onstop = () => this.upload();
            recorder.start(1000);
            this.recording = true;
            this.elapsed = 0;
            startedAt = Date.now();
            timer = setInterval(() => {
                this.elapsed = Math.floor((Date.now() - startedAt) / 1000);
                if (this.elapsed >= this.maxSeconds) this.stop();
            }, 250);
        },

        stop() {
            clearInterval(timer);
            if (recorder && recorder.state !== 'inactive') recorder.stop();
            if (stream) stream.getTracks().forEach((t) => t.stop());
            this.recording = false;
        },

        async upload() {
            const type = (recorder && recorder.mimeType) || 'audio/webm';
            const blob = new Blob(chunks, { type });
            if (!blob.size) { this.error = 'Nothing was recorded.'; return; }
            if (blob.size > this.maxKb * 1024) { this.error = 'The recording is too large.'; return; }
            const ext = type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm');

            const fd = new FormData();
            fd.append('voice_note', blob, 'voice.' + ext);
            fd.append('duration', String(Math.max(1, this.elapsed)));
            if (this.consent || this.consentGiven) fd.append('voice_consent', '1');

            this.uploading = true;
            try {
                const res = await fetch(this.url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                if (res.ok) { window.location.reload(); return; }
                const json = await res.json().catch(() => ({}));
                this.error = json.message || 'Upload failed.';
            } catch {
                this.error = 'Network error. Please try again.';
            } finally {
                this.uploading = false;
            }
        },
    };
};
