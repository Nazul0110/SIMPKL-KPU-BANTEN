'use strict';
const button = document.getElementById('pr-print');
if (button) button.addEventListener('click', async () => {
    button.disabled = true;
    try {
        await Promise.all(Array.from(document.images).map(img => img.decode ? img.decode().catch(() => {}) : Promise.resolve()));
        window.print();
    } finally {
        button.disabled = false;
    }
});
