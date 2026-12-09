/* LabSync — small progressive enhancements. Everything works without JS. */
(function () {
    const $ = (s, r = document) => r.querySelector(s);
    const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

    // Mobile navigation
    $$('[data-open-nav]').forEach(b => b.addEventListener('click', () => document.body.classList.add('nav-open')));
    $$('[data-close-nav]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('nav-open')));

    // Live clock
    const clock = $('[data-clock-text]');
    if (clock) {
        const tick = () => {
            const d = new Date();
            clock.textContent = d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short' }) +
                ' · ' + d.toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' });
        };
        tick();
        setInterval(tick, 30000);
    }

    // Toasts: dismiss + auto-hide success messages
    $$('[data-toast]').forEach(t => {
        $('[data-dismiss]', t).addEventListener('click', () => t.remove());
        if (t.classList.contains('success')) setTimeout(() => t.remove(), 6000);
    });

    // Confirmation prompts
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-confirm]');
        if (b && !confirm(b.dataset.confirm)) e.preventDefault();
    });

    // Auto-submit selects
    $$('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form.submit()));

    // Show/hide password
    $$('[data-toggle-pw]').forEach(b => b.addEventListener('click', () => {
        const i = b.parentElement.querySelector('input');
        i.type = i.type === 'password' ? 'text' : 'password';
        b.textContent = i.type === 'password' ? 'Show' : 'Hide';
    }));

    // Directory search
    $$('[data-filter]').forEach(input => {
        const items = $$(input.dataset.filter);
        const msg = $('[data-empty-msg]');
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            let shown = 0;
            items.forEach(el => {
                const ok = !q || el.dataset.text.includes(q);
                el.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });
            if (msg) msg.hidden = shown !== 0;
        });
    });

    // Booking modal on the availability board
    const modal = $('#bookModal');
    if (modal) {
        const open = cell => {
            $('[data-f-lab]', modal).value = cell.dataset.lab;
            $('[data-f-period]', modal).value = cell.dataset.period;
            $('[data-f-title]', modal).textContent = cell.dataset.labName;
            const t = (window.LS_PERIODS || {})[cell.dataset.period] || '';
            $('[data-f-when]', modal).textContent = 'Period ' + cell.dataset.period + (t ? ' (' + t + ')' : '');
            modal.showModal();
            $('input[name=purpose]', modal).focus();
        };
        $$('[data-book]').forEach(c => {
            c.addEventListener('click', () => open(c));
            c.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(c); } });
        });
        $$('[data-close-modal]', modal).forEach(b => b.addEventListener('click', () => modal.close()));
    }

    // Timetable editor: colour cells as you type, clear a day, warn about unsaved changes
    const editor = $('[data-dirty-guard]');
    if (editor) {
        let dirty = false;
        const note = $('[data-dirty-note]', editor);
        const mark = input => {
            const td = input.closest('td');
            const v = input.value.trim();
            td.classList.toggle('free', v === '' || v.toUpperCase() === 'F');
            td.classList.toggle('class', !(v === '' || v.toUpperCase() === 'F'));
            td.classList.toggle('changed', v !== input.defaultValue);
            dirty = $$('td.changed', editor).length > 0;
            note.textContent = dirty ? $$('td.changed', editor).length + ' unsaved change(s)' : 'No unsaved changes';
            note.classList.toggle('dirty', dirty);
        };
        $$('td input', editor).forEach(i => i.addEventListener('input', () => mark(i)));
        $$('[data-clear-row]', editor).forEach(b => b.addEventListener('click', () => {
            $$('td input', b.closest('tr')).forEach(i => { i.value = ''; mark(i); });
        }));
        window.addEventListener('beforeunload', e => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
        editor.addEventListener('submit', () => { dirty = false; });
    }
})();
