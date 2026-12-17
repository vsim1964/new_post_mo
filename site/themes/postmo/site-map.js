'use strict';
(() => {
    const dialog = document.getElementById('postmo-site-map');
    const trigger = document.querySelector('[data-map-open]');
    if (!dialog || !trigger || typeof dialog.showModal !== 'function') return;
    const close = dialog.querySelector('[data-map-close]');
    const scroll = dialog.querySelector('[data-map-scroll]');
    const buttons = Array.from(dialog.querySelectorAll('[data-map-select]'));
    const panels = Array.from(dialog.querySelectorAll('[data-map-panel]'));
    let openedBy = null;
    let outsideDown = false;
    trigger.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        if (dialog.open) return;
        openedBy = trigger;
        dialog.showModal();
        document.documentElement.classList.add('postmo-map-open');
        close.focus();
    });
    close.addEventListener('click', () => dialog.close());
    // Close only when both pointer press and release are on the backdrop.
    const outside = event => {
        const rect = dialog.getBoundingClientRect();
        return event.clientX < rect.left || event.clientX > rect.right ||
            event.clientY < rect.top || event.clientY > rect.bottom;
    };
    dialog.addEventListener('pointerdown', event => { outsideDown = event.target === dialog && outside(event); });
    dialog.addEventListener('click', event => {
        if (outsideDown && event.target === dialog && outside(event)) dialog.close();
        outsideDown = false;
    });
    dialog.addEventListener('close', () => {
        outsideDown = false;
        document.documentElement.classList.remove('postmo-map-open');
        if (openedBy) openedBy.focus({preventScroll:true});
        openedBy = null;
    });
    // Native Escape and modal focus management remain enabled.
    buttons.forEach(button => button.addEventListener('click', () => {
        const id = button.dataset.mapSelect;
        buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        panels.forEach(panel => { panel.hidden = panel.dataset.mapPanel !== id; });
        if (scroll) scroll.scrollTop = 0;
    }));
})();
