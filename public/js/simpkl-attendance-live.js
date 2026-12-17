(() => {
    let busy = false;
    const canRefresh = () => {
        if (document.hidden || document.querySelector('details[open], dialog[open], [aria-modal="true"]')) return false;
        const focus = document.activeElement;
        if (focus && (focus.matches('input, select, textarea, button, a') || focus.isContentEditable)) return false;
        for (const input of document.querySelectorAll('.da21-filter input, .da21-filter select, .da21-search input')) {
            if (input.tagName === 'SELECT') {
                if ([...input.options].some(option => option.selected !== option.defaultSelected)) return false;
            } else if (input.value !== input.defaultValue) return false;
        }
        return true;
    };
    async function refresh() {
        if (busy || !canRefresh()) return;
        busy = true;
        try {
            const response = await fetch(location.href, {cache: 'no-store', credentials: 'same-origin'});
            if (!response.ok || response.redirected) return;
            const next = new DOMParser().parseFromString(await response.text(), 'text/html');
            const current = [...document.querySelectorAll('[data-attendance-live]')];
            const fresh = [...next.querySelectorAll('[data-attendance-live]')];
            if (!canRefresh() || current.length !== fresh.length || !current.length) return;
            current.forEach((node, index) => {
                if (node.getAttribute('aria-labelledby') === fresh[index].getAttribute('aria-labelledby')) {
                    if (node.innerHTML !== fresh[index].innerHTML) node.replaceWith(fresh[index]);
                }
            });
        } catch (_) {
        } finally {
            busy = false;
        }
    }
    setInterval(refresh, 60000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
})();
