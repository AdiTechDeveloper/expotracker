/**
 * New-lead screen: V-Card scan (upload / camera capture / live preview), OCR auto-fill,
 * duplicate check, voice notes (MediaRecorder) and AJAX submit with inline errors.
 *
 * Alpine CSP build: templates only reference properties and methods defined here.
 * Non-reactive objects (Blobs, MediaRecorder, MediaStream) live in this closure,
 * never on the reactive component, so they are not wrapped in proxies.
 */
import { csrfToken, shrinkImage, formatDuration, pickAudioMimeType } from './media';

export default () => {
    const blobs = new Map();
    let recorder = null;
    let micStream = null;
    let camStream = null;
    let chunks = [];
    let timer = null;
    let startedAt = 0;
    let nextId = 1;

    return {
        // config (from data-* attributes)
        ocrUrl: '',
        duplicateUrl: '',
        maxSeconds: 300,
        maxKb: 10240,

        // OCR
        scanning: false,
        scanMessage: '',
        scanFailed: false,
        cardToken: '',
        cardPreview: '',
        cameraOpen: false,
        canLiveCamera: false,

        // duplicate
        duplicate: null,
        otherEvents: [],
        saveAnyway: false,

        // voice
        consent: false,
        recording: false,
        elapsed: 0,
        recordings: [],
        voiceError: '',
        canRecord: false,

        // submit
        submitting: false,
        errorMessage: '',

        init() {
            const d = this.$el.dataset;
            this.ocrUrl = d.ocrUrl || '';
            this.duplicateUrl = d.duplicateUrl || '';
            this.maxSeconds = parseInt(d.maxSeconds || '300', 10);
            this.maxKb = parseInt(d.maxKb || '10240', 10);
            this.canRecord = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder);
            this.canLiveCamera = !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        },

        get form() { return this.$refs.form; },
        get timerText() { return formatDuration(this.elapsed) + ' / ' + formatDuration(this.maxSeconds); },
        get hasOtherEvents() { return this.otherEvents.length > 0; },
        get submitLabel() { return this.submitting ? 'Saving…' : 'Save lead'; },
        get recordDisabled() { return !this.consent || this.recording || this.submitting; },
        get recordingCount() { return this.recordings.length; },

        /* ---------------- V-Card scan ---------------- */
        pickCamera() { this.$refs.cameraInput.click(); },
        pickGallery() { this.$refs.galleryInput.click(); },

        async onCardSelected(e) {
            const file = e.target.files && e.target.files[0];
            e.target.value = '';
            if (file) await this.uploadCard(file);
        },

        async uploadCard(file) {
            if (!this.ocrUrl) return;
            this.scanning = true;
            this.scanFailed = false;
            this.scanMessage = 'Reading the card…';
            try {
                const small = await shrinkImage(file, 1600);
                if (this.cardPreview) URL.revokeObjectURL(this.cardPreview);
                this.cardPreview = URL.createObjectURL(small);

                const fd = new FormData();
                fd.append('card', small, 'card.jpg');
                const res = await fetch(this.ocrUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(json.message || (json.errors && Object.values(json.errors)[0][0]) || 'The card could not be read.');
                }
                this.cardToken = json.card_token || '';
                const filled = this.fillFields(json.fields || {});
                this.scanFailed = !json.ocr_ok;
                this.scanMessage = json.message
                    || (filled > 0 ? 'Details filled in. Please check them before saving.' : 'No details detected. Please type them in.');
                if (filled > 0 && this.form.elements.namedItem('mobile').value) this.checkDuplicate();
            } catch (err) {
                this.scanFailed = true;
                this.scanMessage = (err && err.message ? err.message : 'Scanning failed.') + ' You can still type the details below.';
            } finally {
                this.scanning = false;
            }
        },

        fillFields(fields) {
            let count = 0;
            ['name', 'mobile', 'email', 'company_name', 'designation', 'website', 'address', 'city'].forEach((key) => {
                const value = (fields[key] || '').toString().trim();
                const el = this.form.elements.namedItem(key);
                if (value && el) {
                    el.value = value;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    this.clearError(key);
                    count++;
                }
            });
            return count;
        },

        removeCard() {
            if (this.cardPreview) URL.revokeObjectURL(this.cardPreview);
            this.cardPreview = '';
            this.cardToken = '';
            this.scanMessage = '';
        },

        /* Live camera preview (enhancement; falls back to the file input). */
        async openCamera() {
            try {
                camStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false,
                });
                this.cameraOpen = true;
                this.$nextTick(() => {
                    const video = this.$refs.video;
                    video.srcObject = camStream;
                    video.play().catch(() => {});
                });
            } catch {
                this.scanMessage = 'Live camera is not available (it needs HTTPS and camera permission). Opening the camera app instead.';
                this.pickCamera();
            }
        },

        closeCamera() {
            if (camStream) camStream.getTracks().forEach((t) => t.stop());
            camStream = null;
            this.cameraOpen = false;
        },

        async capturePhoto() {
            const video = this.$refs.video;
            if (!video || !video.videoWidth) return;
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.9));
            this.closeCamera();
            if (blob) await this.uploadCard(blob);
        },

        /* ---------------- Duplicate check ---------------- */
        async checkDuplicate() {
            const mobile = this.form.elements.namedItem('mobile').value.trim();
            const pid = this.form.elements.namedItem('participation_id');
            this.duplicate = null;
            this.otherEvents = [];
            this.saveAnyway = false;
            if (!this.duplicateUrl || !pid || !pid.value || mobile.replace(/\D/g, '').length < 8) return;

            try {
                const fd = new FormData();
                fd.append('participation_id', pid.value);
                fd.append('mobile', mobile);
                const email = this.form.elements.namedItem('email');
                if (email && email.value) fd.append('email', email.value);
                const res = await fetch(this.duplicateUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                if (!res.ok) return;
                const json = await res.json();
                this.duplicate = json.duplicate || null;
                this.otherEvents = json.other_events || [];
            } catch { /* non-blocking */ }
        },

        /* ---------------- Voice notes ---------------- */
        async startRecording() {
            this.voiceError = '';
            if (!this.consent) { this.voiceError = 'Tick "Visitor consent taken" first.'; return; }
            if (!this.canRecord) { this.voiceError = 'Voice recording is not supported in this browser.'; return; }
            if (this.recordings.length >= 5) { this.voiceError = 'Up to 5 recordings per lead.'; return; }

            try {
                micStream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
            } catch {
                this.voiceError = 'Microphone permission was denied. (The microphone only works over HTTPS.)';
                return;
            }

            const mimeType = pickAudioMimeType();
            chunks = [];
            recorder = new MediaRecorder(micStream, mimeType ? { mimeType, audioBitsPerSecond: 32000 } : undefined);
            recorder.ondataavailable = (ev) => { if (ev.data && ev.data.size) chunks.push(ev.data); };
            recorder.onstop = () => this.finishRecording();
            recorder.start(1000);

            this.recording = true;
            this.elapsed = 0;
            startedAt = Date.now();
            timer = setInterval(() => {
                this.elapsed = Math.floor((Date.now() - startedAt) / 1000);
                if (this.elapsed >= this.maxSeconds) this.stopRecording();
            }, 250);
        },

        stopRecording() {
            clearInterval(timer);
            timer = null;
            if (recorder && recorder.state !== 'inactive') recorder.stop();
            if (micStream) micStream.getTracks().forEach((t) => t.stop());
            micStream = null;
            this.recording = false;
        },

        finishRecording() {
            const type = (recorder && recorder.mimeType) || 'audio/webm';
            const blob = new Blob(chunks, { type });
            chunks = [];
            recorder = null;
            if (!blob.size) { this.voiceError = 'Nothing was recorded. Please try again.'; return; }
            if (blob.size > this.maxKb * 1024) { this.voiceError = 'The recording is too large. Please record a shorter note.'; return; }

            const id = nextId++;
            const ext = type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm');
            const duration = Math.max(1, Math.min(this.elapsed, this.maxSeconds));
            blobs.set(id, { blob, filename: 'voice-' + id + '.' + ext });
            this.recordings.push({
                id,
                url: URL.createObjectURL(blob),
                duration,
                label: 'Recording ' + (this.recordings.length + 1) + ' · ' + formatDuration(duration),
            });
        },

        discard(index) {
            const rec = this.recordings[index];
            if (!rec) return;
            URL.revokeObjectURL(rec.url);
            blobs.delete(rec.id);
            this.recordings.splice(index, 1);
        },

        /* ---------------- Submit ---------------- */
        async submit(e) {
            e.preventDefault();
            if (this.submitting) return;
            if (this.recording) this.stopRecording();
            this.clearAllErrors();

            if (this.duplicate && !this.saveAnyway) {
                this.errorMessage = 'This visitor is already a lead at this event. Open the existing lead, or tick "Save anyway".';
                this.$refs.duplicatePanel && this.$refs.duplicatePanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const fd = new FormData(this.form);
            if (this.cardToken) fd.set('card_token', this.cardToken);
            if (this.saveAnyway) fd.set('save_anyway', '1');
            this.recordings.forEach((rec) => {
                const item = blobs.get(rec.id);
                if (item) {
                    fd.append('voice_notes[]', item.blob, item.filename);
                    fd.append('voice_durations[]', String(rec.duration));
                }
            });

            this.submitting = true;
            try {
                const res = await fetch(this.form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd,
                });
                const json = await res.json().catch(() => ({}));

                if (res.ok && json.redirect) {
                    window.location.assign(json.redirect);
                    return;
                }
                if (res.status === 422) {
                    this.showErrors(json.errors || {});
                    this.errorMessage = 'Please fix the highlighted fields.';
                } else if (res.status === 409) {
                    this.duplicate = json.duplicate || null;
                    this.otherEvents = json.other_events || [];
                    this.errorMessage = json.message || 'Possible duplicate.';
                } else if (res.status === 419) {
                    this.errorMessage = 'Your session expired. Reload the page (your typed details will be lost) and log in again.';
                } else if (res.status === 429) {
                    this.errorMessage = 'Too many submissions. Please wait a moment and try again.';
                } else if (res.status === 403) {
                    this.errorMessage = json.message || 'You cannot save leads for this event right now.';
                } else {
                    this.errorMessage = 'Something went wrong while saving. Please try again.';
                }
            } catch {
                this.errorMessage = 'Network error. Check the connection and try again. Nothing was lost.';
            } finally {
                this.submitting = false;
            }
            if (this.errorMessage) this.$refs.errorBox && this.$refs.errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        },

        showErrors(errors) {
            Object.entries(errors).forEach(([key, messages]) => {
                const name = key.split('.')[0];
                const el = this.form.elements.namedItem(name) || this.form.elements.namedItem(name + '[]');
                const msg = Array.isArray(messages) ? messages[0] : String(messages);
                if (el && el.classList) {
                    el.classList.add('input-error');
                    el.setAttribute('aria-invalid', 'true');
                    const p = document.createElement('p');
                    p.className = 'field-error js-error';
                    p.textContent = msg;
                    p.id = `lead-field-error-${name.replace(/[^a-zA-Z0-9_-]/g, '-')}`;
                    const anchor = ['checkbox', 'radio'].includes(el.type) ? (el.closest('label') || el) : el;
                    anchor.insertAdjacentElement('afterend', p);
                    const describedBy = new Set((el.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
                    describedBy.add(p.id);
                    el.setAttribute('aria-describedby', [...describedBy].join(' '));
                } else if (name.startsWith('voice')) {
                    this.voiceError = msg;
                }
            });
        },

        clearError(name) {
            const el = this.form.elements.namedItem(name);
            if (!el || !el.classList) return;
            el.classList.remove('input-error');
            el.removeAttribute('aria-invalid');
            const anchor = ['checkbox', 'radio'].includes(el.type) ? (el.closest('label') || el) : el;
            let next = anchor.nextElementSibling;
            while (next && next.classList.contains('field-hint')) next = next.nextElementSibling;
            if (next && next.classList.contains('field-error')) {
                const describedBy = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== next.id);
                if (describedBy.length) el.setAttribute('aria-describedby', describedBy.join(' '));
                else el.removeAttribute('aria-describedby');
                next.remove();
            }
        },

        clearAllErrors() {
            this.errorMessage = '';
            this.form.querySelectorAll('.js-error, .js-validation-error').forEach((error) => {
                const anchor = error.previousElementSibling;
                const fields = anchor?.matches('input, select, textarea')
                    ? [anchor]
                    : Array.from(anchor?.querySelectorAll('input, select, textarea') || []);
                fields.forEach((field) => {
                    field.classList.remove('input-error');
                    field.removeAttribute('aria-invalid');
                    const describedBy = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== error.id);
                    if (describedBy.length) field.setAttribute('aria-describedby', describedBy.join(' '));
                    else field.removeAttribute('aria-describedby');
                });
                error.remove();
            });
        },

        onFieldInput(e) {
            if (e.target && e.target.name) this.clearError(e.target.name);
        },
    };
};
