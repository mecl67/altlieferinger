document.documentElement.classList.add('js');

const menuButton = document.querySelector('.menu-button');
menuButton?.addEventListener('click', () => {
    const open = document.getElementById('hauptmenue').classList.toggle('is-open');
    menuButton.setAttribute('aria-expanded', String(open));
});

/** Diashow: Tastatur (Pfeile, Leertaste, Esc), Wischen, automatischer Ablauf. */
document.querySelectorAll('[data-slideshow]').forEach((root) => {
    const links = [...root.querySelectorAll('li a')];
    const start = root.querySelector('[data-start]');
    if (!links.length || !window.HTMLDialogElement) return;

    const make = (tag, props = {}) => Object.assign(document.createElement(tag), props);
    const dialog = make('dialog', { className: 'viewer' });
    dialog.setAttribute('aria-label', root.getAttribute('aria-label'));
    const image = make('img', { alt: '' });
    const caption = make('p');
    caption.setAttribute('aria-live', 'polite');
    const previous = make('button', { type: 'button', textContent: 'Zurück' });
    const play = make('button', { type: 'button', textContent: 'Abspielen' });
    const next = make('button', { type: 'button', textContent: 'Weiter' });
    const close = make('button', { type: 'button', textContent: 'Schließen' });
    const bar = make('div', { className: 'viewer-bar' });
    bar.append(caption, previous, play, next, close);
    dialog.append(image, bar);
    document.body.append(dialog);

    let index = 0;
    let timer = null;
    let touchX = null;

    const show = (target) => {
        index = (target + links.length) % links.length;
        const link = links[index];
        image.src = link.href;
        image.alt = link.querySelector('img').alt;
        caption.textContent = `${index + 1} / ${links.length}${link.dataset.caption ? ` – ${link.dataset.caption}` : ''}`;
        new Image().src = links[(index + 1) % links.length].href;
    };
    const setPlaying = (on) => {
        clearInterval(timer);
        timer = on ? setInterval(() => show(index + 1), 5000) : null;
        play.textContent = on ? 'Pause' : 'Abspielen';
        caption.setAttribute('aria-live', on ? 'off' : 'polite');
    };
    const step = (by) => { setPlaying(false); show(index + by); };
    const open = (at, playing) => { show(at); dialog.showModal(); setPlaying(playing); };

    start.hidden = false;
    start.addEventListener('click', () => open(0, true));
    links.forEach((link, i) => link.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        open(i, false);
    }));
    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    play.addEventListener('click', () => setPlaying(!timer));
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { setPlaying(false); links[index].focus(); });
    dialog.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowLeft') step(-1);
        if (event.key === 'ArrowRight') step(1);
        if (event.key === ' ' && event.target.tagName !== 'BUTTON') { event.preventDefault(); setPlaying(!timer); }
    });
    image.addEventListener('touchstart', (event) => { touchX = event.touches.length === 1 ? event.touches[0].clientX : null; }, { passive: true });
    image.addEventListener('touchend', (event) => {
        const distance = touchX === null ? 0 : event.changedTouches[0].clientX - touchX;
        if (Math.abs(distance) > 50) step(distance > 0 ? -1 : 1);
    });
});
