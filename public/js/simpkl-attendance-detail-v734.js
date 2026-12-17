(() => {
    'use strict';
    const dialog = document.getElementById('da21-detail-dialog');
    if (!dialog) return;
    const content = dialog.querySelector('[data-da21-content]');
    let opener = null;
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-da21-open]');
        if (!button || dialog.open) return;
        const template = button.parentElement.querySelector('template[data-da21-template]');
        if (!template) return;
        opener = button;
        content.replaceChildren(template.content.cloneNode(true));
        dialog.showModal();
        content.scrollTop = 0;
        content.querySelectorAll('img[data-da21-image]').forEach(img => {
            img.addEventListener('error', () => {
                img.hidden = true;
                const note = document.createElement('span');
                note.className = 'da21-evidence-error';
                note.textContent = 'Pratinjau foto tidak tersedia.';
                img.after(note);
            }, {once:true});
            img.src = img.dataset.da21Image;
        });
    });
    dialog.querySelectorAll('[data-da21-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => {
        content.replaceChildren();
        if (opener?.isConnected) opener.focus({preventScroll:true});
        opener = null;
    });
})();
