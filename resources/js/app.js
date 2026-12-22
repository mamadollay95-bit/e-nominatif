import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.copyToClipboard = async function (text, buttonEl = null) {
    try {
        await navigator.clipboard.writeText(text);
        if (buttonEl) {
            const orig = buttonEl.innerText;
            buttonEl.innerText = 'Tersalin!';
            setTimeout(() => {
                buttonEl.innerText = orig;
            }, 1500);
        }
    } catch {
        const ta = document.createElement('textarea');
        ta.value = text;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
    }
};

Alpine.start();
