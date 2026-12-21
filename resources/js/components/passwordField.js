// Password box for admins setting someone's password: visible text + "New" button
// that suggests an easy password such as "Mango@4821" (same format as the server).
const WORDS = ['Mango', 'Tiger', 'River', 'Lotus', 'Eagle', 'Cloud', 'Pearl', 'Maple', 'Coral', 'Solar',
    'Amber', 'Cedar', 'Delta', 'Ember', 'Falcon', 'Garden', 'Harbor', 'Indigo', 'Jasmine', 'Kite',
    'Lemon', 'Meadow', 'Nova', 'Orbit', 'Panda', 'Quartz', 'Rocket', 'Saffron', 'Tulip', 'Velvet'];

function randomInt(max) {
    const buf = new Uint32Array(1);
    window.crypto.getRandomValues(buf);
    return buf[0] % max;
}

export default () => ({
    generate() {
        const input = this.$refs.password;
        if (!input) return;
        input.value = WORDS[randomInt(WORDS.length)] + '@' + (1000 + randomInt(9000));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.focus();
        input.select();
    },
});
