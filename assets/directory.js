'use strict';
(() => {
    const directory = document.getElementById('directory');
    if (!directory) return;
    const status = document.getElementById('status');
    const details = document.getElementById('details');
    const fields = document.getElementById('fields');
    let active;
    let sequence = 0;
    directory.addEventListener('click', async (event) => {
        const link = event.target instanceof Element && event.target.closest('a[data-user-id]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        const id = link.dataset.userId;
        if (!/^(?:[1-9]|10)$/.test(id)) return;
        const current = ++sequence;
        active?.abort();
        active = new AbortController();
        const controller = active;
        const timer = setTimeout(() => controller.abort(), 9000);
        details.hidden = true;
        fields.replaceChildren();
        status.textContent = 'Loading user details…';
        try {
            const url = new URL(directory.dataset.ajax, window.location.href);
            if (url.origin !== window.location.origin) throw new Error('Invalid origin');
            url.searchParams.set('action', 'assessment_directory_user');
            url.searchParams.set('id', id);
            const response = await fetch(url, { signal: controller.signal, credentials: 'same-origin', redirect: 'error', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Request failed');
            const result = await response.json();
            if (current !== sequence) return;
            if (result.success !== true || String(result.data?.id) !== id) throw new Error('Invalid response');
            for (const [label, key] of [['ID','id'],['Name','name'],['Username','username'],['Email','email'],['Phone','phone'],['Website','website']]) {
                const term = document.createElement('dt');
                const value = document.createElement('dd');
                term.textContent = label;
                value.textContent = String(result.data[key] ?? '');
                fields.append(term, value);
            }
            details.hidden = false;
            status.textContent = 'User details loaded.';
        } catch (error) {
            if (current === sequence) status.textContent = 'Unable to load user details. Please try again.';
        } finally {
            clearTimeout(timer);
        }
    });
})();
