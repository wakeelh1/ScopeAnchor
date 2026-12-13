// Small helpers for ScopeAnchor. No libraries needed.

// 1. Copy to clipboard: <button data-copy="text or #selector">
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;

    const source = button.dataset.copy;
    const element = source.startsWith('#') ? document.querySelector(source) : null;
    const text = element ? (element.value ?? element.textContent).trim() : source;

    try {
        await navigator.clipboard.writeText(text);
    } catch (error) {
        // Fallback for browsers that block the clipboard API.
        const temp = document.createElement('textarea');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        temp.remove();
    }

    const original = button.textContent;
    button.textContent = 'Copied';
    setTimeout(() => (button.textContent = original), 1500);
});

// 2. Ask before submitting: <form data-confirm="Are you sure?">
document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form.dataset?.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// 3. Stop double clicks: <form data-loading="Saving...">
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;

    const form = event.target;
    const text = form.dataset?.loading;
    if (!text) return;

    const button = form.querySelector('button[type="submit"]');
    if (!button) return;

    button.dataset.originalText = button.textContent;
    button.textContent = text;
    // Disable after the submit has started, so the form data still gets sent.
    setTimeout(() => (button.disabled = true), 0);
});

// Restore buttons if the user comes back with the browser Back button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-original-text]').forEach((button) => {
        button.textContent = button.dataset.originalText;
        button.disabled = false;
    });
});

// 4. Mobile menu: <button data-nav-toggle> and <div data-nav-menu>
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-nav-toggle]');
    if (!toggle) return;

    const menu = document.querySelector('[data-nav-menu]');
    if (menu) menu.classList.toggle('hidden');
});

// 5. Decision forms: show only the fields that belong to the chosen option.
//    <form data-decision-form> with radios named "decision" and blocks marked data-show-when="approve".
function syncDecisionFields(form) {
    const checked = form.querySelector('input[name="decision"]:checked');

    form.querySelectorAll('[data-show-when]').forEach((block) => {
        const values = block.dataset.showWhen.split(' ');
        const show = checked !== null && values.includes(checked.value);

        block.classList.toggle('hidden', !show);
        block.querySelectorAll('input, textarea').forEach((field) => {
            field.disabled = !show;
        });
    });
}

document.querySelectorAll('form[data-decision-form]').forEach(syncDecisionFields);

document.addEventListener('change', (event) => {
    const form = event.target.closest('form[data-decision-form]');
    if (form) syncDecisionFields(form);
});
