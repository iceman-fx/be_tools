'use strict';
// Vorschau in Gerätegrößen: der Reiter öffnet die Website in einem Rahmen über dem Backend
document.addEventListener('DOMContentLoaded', () => {
    const sizes = [
        ['Smartphone', 'fa-mobile-screen-button', 390, 800],
        ['Tablet', 'fa-tablet-screen-button', 768, 1024],
        ['Laptop', 'fa-laptop', 1024, 768],
        ['Desktop', 'fa-desktop', 1280, 1024],
        ['XL-Desktop', 'fa-display', 1900, 1280],
    ];
    const element = (tag, cls, text) => {
        const el = document.createElement(tag);
        el.className = cls;
        if (text) el.textContent = text;
        return el;
    };
    const button = (label, icon, run) => {
        const el = element('button', 'bet-preview-button');
        el.type = 'button';
        el.title = label;
        el.setAttribute('aria-label', label);
        const symbol = element('i', 'rex-icon ' + icon);
        symbol.setAttribute('aria-hidden', 'true');
        el.append(symbol);
        el.addEventListener('click', run);
        return el;
    };
    const clamp = (value) => Math.min(3000, Math.max(280, Math.round(value) || 280));

    function open(url) {
        let width = sizes[0][2];
        let height = sizes[0][3];
        let scale = 1;

        const dialog = element('dialog', 'bet-preview');
        dialog.setAttribute('aria-label', 'Vorschau in Gerätegrößen');
        const bar = element('div', 'bet-preview-bar');
        const stage = element('div', 'bet-preview-stage');
        const device = element('div', 'bet-preview-device');
        const frame = element('iframe', 'bet-preview-frame');
        frame.title = 'Website';
        const handle = element('div', 'bet-preview-handle');
        handle.title = 'Größe ziehen';
        device.append(frame, handle);
        stage.append(device);

        const field = (label) => {
            const input = element('input', 'bet-preview-input');
            input.type = 'number';
            input.min = '280';
            input.max = '3000';
            input.setAttribute('aria-label', label);
            return input;
        };
        const inputWidth = field('Breite in Pixel');
        const inputHeight = field('Höhe in Pixel');
        const percent = element('span', 'bet-preview-scale');
        const presets = [];

        const draw = () => {
            frame.style.width = width + 'px';
            frame.style.height = height + 'px';
            frame.style.transform = 'scale(' + scale + ')';
            device.style.width = width * scale + 'px';
            device.style.height = height * scale + 'px';
            inputWidth.value = width;
            inputHeight.value = height;
            percent.textContent = scale < 1 ? Math.round(scale * 100) + ' %' : '';
            presets.forEach(([el, w, h]) => el.setAttribute('aria-pressed', String(w === width && h === height)));
        };
        // das ganze Gerät bleibt sichtbar, damit neben dem der Website kein zweiter Scrollbalken entsteht
        const fit = () => {
            scale = Math.min(1, (stage.clientWidth - 32) / width, (stage.clientHeight - 32) / height);
            draw();
        };
        const size = (w, h) => { width = clamp(w); height = clamp(h); fit(); };

        sizes.forEach(([label, icon, w, h]) => {
            const el = button(label + ' (' + w + ' × ' + h + ')', icon, () => size(w, h));
            presets.push([el, w, h]);
            bar.append(el);
        });
        bar.append(
            button('Drehen', 'fa-rotate', () => size(height, width)),
            inputWidth, element('span', '', '×'), inputHeight, percent,
            button('Schließen (Esc)', 'fa-xmark bet-preview-close', () => dialog.close()),
        );
        [inputWidth, inputHeight].forEach((input) => input.addEventListener('change', () => size(inputWidth.value, inputHeight.value)));
        dialog.append(bar, stage);

        // Ziehen an der Ecke; das Gerät steht mittig, deshalb zählt die Breite doppelt
        handle.addEventListener('pointerdown', (start) => {
            start.preventDefault();
            const from = [width, height];
            handle.setPointerCapture(start.pointerId);
            device.classList.add('bet-dragging');
            const move = (e) => {
                width = clamp(from[0] + (e.clientX - start.clientX) * 2 / scale);
                height = clamp(from[1] + (e.clientY - start.clientY) / scale);
                draw();
            };
            handle.addEventListener('pointermove', move);
            handle.addEventListener('lostpointercapture', () => {
                handle.removeEventListener('pointermove', move);
                device.classList.remove('bet-dragging');
                fit();
            }, { once: true });
        });

        // Esc auch, wenn der Fokus in der Website liegt (nur bei gleicher Domain möglich)
        frame.addEventListener('load', () => {
            try {
                frame.contentDocument?.addEventListener('keydown', (e) => { if (e.key === 'Escape') dialog.close(); });
            } catch { /* andere Domain */ }
        });
        dialog.addEventListener('close', () => {
            removeEventListener('resize', fit);
            document.documentElement.classList.remove('bet-preview-open');
            dialog.remove();
        });

        document.body.append(dialog);
        document.documentElement.classList.add('bet-preview-open');
        dialog.showModal();
        addEventListener('resize', fit);
        fit();
        frame.src = url;
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-bet-preview]');
        if (!link) return;
        event.preventDefault();
        event.stopPropagation();
        if (link.dataset.betPreview) open(link.dataset.betPreview);
    }, true);
});
