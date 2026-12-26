document.querySelectorAll('.sb-pictrs-load').forEach(button => {
    const note = button.nextElementSibling;
    button.hidden = false;
    if (note?.classList.contains('sb-pictrs-note')) note.hidden = false;
    button.addEventListener('click', () => {
        const frame = document.createElement('iframe');
        frame.title = button.dataset.title;
        frame.src = button.dataset.url;
        frame.height = button.dataset.height;
        frame.width = '100%';
        frame.style.border = '0';
        frame.referrerPolicy = 'no-referrer';
        button.parentElement.append(frame);
        frame.focus();
        button.hidden = true;
        if (note?.classList.contains('sb-pictrs-note')) note.hidden = true;
    }, { once: true });
});
