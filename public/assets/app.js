// The only bespoke script: Bootstrap 5 supplies the rest of the front-end behaviour.
document.addEventListener('submit', (event) => {
    // Forms opt in via data-confirm; a dismissed dialog stops the request before it is sent.
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
    }
});
