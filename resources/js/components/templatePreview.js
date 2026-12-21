// Live preview of a WhatsApp template body: {{n}} -> sample value of the mapped field.
// The form wrapper holds data-samples (JSON field => sample); the body textarea has
// x-ref="body" and each mapping select has data-placeholder="n".
export default () => ({
    preview: '',

    get previewText() {
        return this.preview || 'Type the body text to see a preview.';
    },

    init() {
        this.refresh();
    },

    refresh() {
        let samples = {};
        try {
            samples = JSON.parse(this.$el.dataset.samples || '{}');
        } catch (e) {
            samples = {};
        }

        const values = {};
        this.$el.querySelectorAll('select[data-placeholder]').forEach((select) => {
            if (select.value) {
                values[select.dataset.placeholder] = samples[select.value] || select.value;
            }
        });

        const body = this.$refs.body ? this.$refs.body.value : '';
        this.preview = body.replace(/\{\{\s*(\d+)\s*\}\}/g, (match, n) => (values[n] !== undefined ? values[n] : match));
    },
});
