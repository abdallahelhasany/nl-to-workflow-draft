// Fill the composer with an example request.
document.querySelectorAll('[data-example]').forEach((chip) => {
    chip.addEventListener('click', () => {
        const textarea = document.querySelector('#request');
        if (!textarea) return;
        textarea.value = chip.getAttribute('data-example');
        textarea.focus();
    });
});

// Show only the fields that belong to the selected step type.
document.querySelectorAll('form[data-step-form]').forEach((form) => {
    const select = form.querySelector('[data-step-type]');
    const groups = form.querySelectorAll('[data-type-group]');

    const sync = () => {
        groups.forEach((group) => {
            const active = group.getAttribute('data-type-group') === select.value;
            group.hidden = !active;
        });
    };

    select.addEventListener('change', sync);
    sync();
});
