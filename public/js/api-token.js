const apiTokenInput = document.getElementById('api-token');
const generateApiTokenButton = document.getElementById('generate-api-token');

generateApiTokenButton.addEventListener('click', () => {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    const limit = Math.floor(256 / alphabet.length) * alphabet.length;
    let token = '';

    while (token.length < 32) {
        const bytes = crypto.getRandomValues(new Uint8Array(32));
        for (const byte of bytes) {
            if (byte < limit) {
                token += alphabet[byte % alphabet.length];
                if (token.length === 32) {
                    break;
                }
            }
        }
    }

    apiTokenInput.value = token;
});
