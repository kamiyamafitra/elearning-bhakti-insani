import 'bootstrap';
import { Modal } from 'bootstrap';
import { initFilePreview } from './file-preview';

initFilePreview();

// Quiz answer options: Enter and Arrow Down go to the next option, Arrow Up and Shift+Enter to the previous one.
// Enter never submits the form from here, so a teacher can type A to E in one go and save with the button.
// Listening on the document also covers question cards added later on the page.
document.addEventListener('keydown', (event) => {
    const input = event.target.closest?.('[data-option-input]');
    const step = { Enter: event.shiftKey ? -1 : 1, ArrowDown: 1, ArrowUp: -1 }[event.key];

    if (!input || step === undefined || event.isComposing || event.altKey || event.ctrlKey || event.metaKey) {
        return;
    }

    event.preventDefault();

    const options = [...input.closest('[data-option-list]').querySelectorAll('[data-option-input]')];
    const target = options[options.indexOf(input) + step];

    if (target) {
        target.focus();
        target.setSelectionRange(target.value.length, target.value.length);
    }
});

const rememberSetting = (key, value) => {
    try {
        localStorage.setItem(key, value);
    } catch (error) {
        // Private windows can block storage; the choice then only lasts for this page.
    }
};

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const root = document.documentElement;
        const theme = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';

        const apply = () => root.setAttribute('data-bs-theme', theme);
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduceMotion) {
            apply();
        } else if (document.startViewTransition) {
            // Cross-fade the whole page in one smooth step.
            document.startViewTransition(apply);
        } else {
            root.classList.add('theme-switching');
            apply();
            window.setTimeout(() => root.classList.remove('theme-switching'), 400);
        }
        rememberSetting('ui-theme', theme);
    });
});

// Collapsed sidebar shows icons only, so each link keeps its name as a tooltip.
document.querySelectorAll('.app-sidebar .nav-link').forEach((link) => {
    const label = link.querySelector('.nav-link__label');

    if (label && !link.title) {
        link.title = label.textContent.trim();
    }
});

document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    const root = document.documentElement;
    const sync = () => {
        const collapsed = root.getAttribute('data-sidebar') === 'collapsed';
        const label = collapsed ? 'Lebarkan menu' : 'Ciutkan menu';

        button.setAttribute('aria-label', label);
        button.title = label;
        button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    };

    sync();

    button.addEventListener('click', () => {
        if (root.getAttribute('data-sidebar') === 'collapsed') {
            root.removeAttribute('data-sidebar');
            rememberSetting('ui-sidebar', 'expanded');
        } else {
            root.setAttribute('data-sidebar', 'collapsed');
            rememberSetting('ui-sidebar', 'collapsed');
        }

        sync();
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.querySelector(button.dataset.passwordToggle);

    if (!input) {
        return;
    }

    button.addEventListener('click', () => {
        const isHidden = input.type === 'password';

        input.type = isHidden ? 'text' : 'password';
        button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
        button.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');

        const icon = button.querySelector('i');

        if (icon) {
            icon.classList.toggle('bi-eye', !isHidden);
            icon.classList.toggle('bi-eye-slash', isHidden);
        }
    });
});

// Tab strips that scroll sideways on phones: mark which edge still has tabs behind it (the CSS fades
// that edge as a "swipe for more" hint), and bring the active tab into view if it starts off-screen.
document.querySelectorAll('.nav-tabs').forEach((tabs) => {
    const update = () => {
        const max = tabs.scrollWidth - tabs.clientWidth;
        const atStart = tabs.scrollLeft <= 1;
        const atEnd = tabs.scrollLeft >= max - 1;
        tabs.classList.toggle('is-scroll-start', max > 1 && atStart);
        tabs.classList.toggle('is-scroll-end', max > 1 && atEnd && !atStart);
        tabs.classList.toggle('is-scroll-middle', max > 1 && !atStart && !atEnd);
    };

    const active = tabs.querySelector('.nav-link.active');
    if (active && tabs.scrollWidth > tabs.clientWidth) {
        const tabsBox = tabs.getBoundingClientRect();
        const activeBox = active.getBoundingClientRect();
        if (activeBox.right > tabsBox.right || activeBox.left < tabsBox.left) {
            tabs.scrollLeft += activeBox.left - tabsBox.left - 16;
        }
    }

    update();
    tabs.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
});

// Filter bars marked data-auto-submit apply themselves: a dropdown as soon as it changes, the search
// box after a short pause in typing. The "Terapkan" button is then hidden (it stays when JS is off).
document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
    const FOCUS_KEY = 'auto-submit-focus';
    let timer = null;

    const submit = (field) => {
        window.clearTimeout(timer);
        try {
            // Put the cursor back in the search box after the reload, so typing can go on.
            sessionStorage.setItem(FOCUS_KEY, field?.name ?? '');
        } catch (error) {}
        form.requestSubmit ? form.requestSubmit() : form.submit();
    };

    form.querySelectorAll('[data-auto-submit-button]').forEach((button) => {
        button.hidden = true;
    });

    form.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => submit(null));
    });

    form.querySelectorAll('input[type="search"], input[type="text"]').forEach((input) => {
        const initial = input.value;
        let composing = false;

        input.addEventListener('compositionstart', () => { composing = true; });
        input.addEventListener('compositionend', () => { composing = false; });
        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            if (composing || input.value.trim() === initial.trim()) {
                return;
            }
            timer = window.setTimeout(() => submit(input), 500);
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                submit(input);
            }
        });
    });

    try {
        const name = sessionStorage.getItem(FOCUS_KEY);
        sessionStorage.removeItem(FOCUS_KEY);
        const field = name ? form.querySelector(`[name="${CSS.escape(name)}"]`) : null;

        if (field) {
            field.focus();
            const end = field.value.length;
            field.setSelectionRange?.(end, end);
        }
    } catch (error) {}
});

// After a form comes back with errors: put each message right under its own field (when the view
// did not already), tell screen readers which fields are wrong, and bring the first one into view.
(() => {
    const isMessage = (el) => el && (el.classList.contains('invalid-feedback') || el.classList.contains('text-danger'));
    const boxOf = (field) => field.closest('.input-group, .auth-input') ?? field;

    let serverErrors = {};
    try {
        serverErrors = JSON.parse(document.getElementById('form-errors')?.textContent || '{}');
    } catch (error) {}

    Object.entries(serverErrors).forEach(([key, message]) => {
        // "schedules.0.class_id" is the field named "schedules[0][class_id]"; "files" may be "files[]".
        const [head, ...rest] = key.split('.');
        const name = head + rest.map((part) => `[${part}]`).join('');
        const fields = [...document.querySelectorAll(`main form [name="${CSS.escape(name)}"], main form [name="${CSS.escape(name)}[]"]`)]
            .filter((field) => field.type !== 'hidden');

        if (fields.length === 0) {
            return;
        }

        fields.forEach((field) => field.classList.add('is-invalid'));

        const field = fields[0];
        const box = boxOf(field);
        // Leave it alone when the view already prints this message near the field.
        const nearby = field.closest('[class*="col-"], .mb-3, .mb-4, .card-body, fieldset') ?? field.parentElement;
        if (field.type === 'radio' || field.type === 'checkbox' || isMessage(box.nextElementSibling) || nearby.textContent.includes(message)) {
            return;
        }

        const feedback = document.createElement('div');
        feedback.className = 'invalid-feedback d-block';
        feedback.textContent = message;
        box.after(feedback);
    });

    let count = 0;
    document.querySelectorAll('.is-invalid').forEach((field) => {
        field.setAttribute('aria-invalid', 'true');

        const feedback = boxOf(field).nextElementSibling;
        if (isMessage(feedback)) {
            feedback.id ||= `field-error-${++count}`;
            const described = (field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
            if (!described.includes(feedback.id)) {
                field.setAttribute('aria-describedby', [...described, feedback.id].join(' '));
            }
        }
    });

    const first = [...document.querySelectorAll('main form .is-invalid')]
        .find((field) => field.getClientRects().length > 0);
    if (first) {
        first.scrollIntoView({ block: 'center' });
        first.focus({ preventScroll: true });
    }
})();

// On phones every data table turns into a stack of cards (see .table-stack in app.css). Here each
// cell gets its column name as a label, and the cells that need special placement are marked:
// the row's title, a running number, a row checkbox, and the buttons. Add data-table-scroll to a
// table to keep the sideways-scrolling layout instead.
document.querySelectorAll('table').forEach((table) => {
    const heads = table.tHead?.rows[0]?.cells;
    if (!heads || table.hasAttribute('data-table-scroll') || table.closest('[data-table-scroll]')) {
        return;
    }

    const names = [];
    [...heads].forEach((th) => {
        for (let i = 0; i < (th.colSpan || 1); i++) {
            names.push(th.textContent.replace(/\s+/g, ' ').trim());
        }
    });

    const onlyControls = (cell) => {
        const copy = cell.cloneNode(true);
        copy.querySelectorAll('a.btn, button, .btn, form, .directory-actions, [class*="action"], .visually-hidden').forEach((el) => el.remove());
        return copy.textContent.trim() === '' && cell.querySelector('a, button, form') !== null;
    };

    table.classList.add('table-stack');
    table.setAttribute('role', 'table');
    [...table.rows].forEach((row) => {
        row.setAttribute('role', 'row');
        let column = 0;
        let titled = false;

        [...row.cells].forEach((cell) => {
            const name = names[column] ?? '';
            column += cell.colSpan || 1;

            if (cell.tagName === 'TH') {
                cell.setAttribute('role', row.parentElement === table.tHead ? 'columnheader' : 'rowheader');
            } else {
                cell.setAttribute('role', 'cell');
            }

            if (row.parentElement === table.tHead) {
                return;
            }

            if (row.cells.length === 1 || cell.colSpan > 1) {
                cell.classList.add('cell-full');
            } else if (/^(no\.?|#)$/i.test(name)) {
                cell.classList.add('cell-index');
            } else if (cell.querySelector('input[type="checkbox"]') && cell.textContent.trim() === '') {
                cell.classList.add('cell-check');
            } else if (/^(aksi|rincian)$/i.test(name) || onlyControls(cell)) {
                cell.classList.add('cell-actions');
            } else if (!titled) {
                cell.classList.add('cell-title');
                titled = true;
            } else {
                cell.dataset.label = name;
            }
        });
    });
});

// A second tap on "Simpan" or "Kirim" while the page is still loading would send the form again
// (a duplicate reply, submission or record on a slow connection). Once a form is on its way, further
// submits of it are ignored and the button shows that it is working. Forms that stay on the page
// (a file download) unlock again after a few seconds. Add data-submit-guard="off" to opt a form out.
(() => {
    const UNLOCK_AFTER = 8000;

    const unlock = (form) => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('.is-busy').forEach((button) => {
            button.classList.remove('is-busy');
            button.removeAttribute('aria-disabled');
            button.querySelector('.btn-busy-spinner')?.remove();
        });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.submitGuard === 'off') {
            return;
        }

        // A confirm() that was cancelled, or a script that handles the form itself.
        if (event.defaultPrevented) {
            return;
        }

        if (form.dataset.submitting) {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        // After this tick, so the clicked button's name and value still go with the form.
        const button = event.submitter;
        window.setTimeout(() => {
            if (button?.classList.contains('btn')) {
                button.classList.add('is-busy');
                button.setAttribute('aria-disabled', 'true');
                button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm btn-busy-spinner" aria-hidden="true"></span>');
            }
        });
        window.setTimeout(() => unlock(form), UNLOCK_AFTER);
    });

    // Coming back with the browser's Back button shows the page as it was left; free its forms.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            document.querySelectorAll('form[data-submitting]').forEach(unlock);
        }
    });
})();

// Phone cameras take 3–6 MB photos, which is over the upload limit. A picture chosen in a file field
// with data-max-kilobytes that is too big is made smaller right here, before it is sent: at most
// 2048px on its long side. PNGs stay PNG (or WebP) so transparent logos keep their transparency;
// photos become JPEG. The field's own checks and preview then see the smaller file.
(() => {
    const LONG_SIDE = 2048;
    const redispatched = new WeakSet();

    const encode = (canvas, type, quality) => new Promise((resolve) => canvas.toBlob(resolve, type, quality));

    const shrink = async (file, maxBytes) => {
        if (file.size <= maxBytes || !/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) {
            return file;
        }

        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const keepsAlpha = file.type !== 'image/jpeg';
        const base = file.name.replace(/\.[^.]+$/, '');

        try {
            for (let side = LONG_SIDE; side >= 512; side = Math.round(side * 0.75)) {
                const scale = Math.min(1, side / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bitmap.width * scale);
                canvas.height = Math.round(bitmap.height * scale);
                const context = canvas.getContext('2d');

                if (!keepsAlpha) {
                    context.fillStyle = '#fff';
                    context.fillRect(0, 0, canvas.width, canvas.height);
                }
                context.imageSmoothingQuality = 'high';
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

                const tries = keepsAlpha ? [['image/png', undefined, 'png'], ['image/webp', 0.85, 'webp']] : [['image/jpeg', 0.85, 'jpg']];
                for (const [type, quality, extension] of tries) {
                    const blob = await encode(canvas, type, quality);
                    // Safari can't write WebP and quietly hands back a PNG; only accept what was asked for.
                    if (blob && blob.type === type && blob.size <= maxBytes) {
                        return new File([blob], `${base}.${extension}`, { type, lastModified: Date.now() });
                    }
                }
            }
        } finally {
            bitmap.close();
        }

        return file;
    };

    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.dataset.maxKilobytes || redispatched.has(event)) {
            return;
        }

        const maxBytes = Number(input.dataset.maxKilobytes) * 1024;
        const files = [...(input.files ?? [])];
        if (!files.some((file) => file.size > maxBytes) || typeof DataTransfer === 'undefined') {
            return;
        }

        // Hold the field's own handlers back until the smaller file is in place.
        event.stopImmediatePropagation();
        const status = document.createElement('div');
        status.className = 'form-text image-shrink-status';
        status.setAttribute('role', 'status');
        status.textContent = 'Memperkecil foto…';
        input.after(status);
        input.setAttribute('aria-busy', 'true');

        try {
            const smaller = await Promise.all(files.map((file) => shrink(file, maxBytes).catch(() => file)));
            const transfer = new DataTransfer();
            smaller.forEach((file) => transfer.items.add(file));
            input.files = transfer.files;

            const shrunk = smaller.filter((file, index) => file !== files[index]);
            status.textContent = shrunk.length
                ? `Foto diperkecil otomatis menjadi ${shrunk.map((file) => (file.size / 1048576).toFixed(1).replace('.', ',') + ' MB').join(', ')}.`
                : '';
        } finally {
            input.removeAttribute('aria-busy');
            if (!status.textContent) {
                status.remove();
            }
            const again = new Event('change', { bubbles: true });
            redispatched.add(again);
            input.dispatchEvent(again);
        }
    }, true);
})();

// Pictures in discussions and quizzes (links marked data-image-viewer) open full screen inside the app
// instead of a new tab. The picture first fits the screen; tapping it shows it at full size, to pan
// around a worksheet or diagram (pinch-zoom works too). Esc or the X closes it.
(() => {
    let viewer = null;

    const build = () => {
        const element = document.createElement('div');
        element.className = 'modal fade image-viewer';
        element.tabIndex = -1;
        element.setAttribute('aria-hidden', 'true');
        element.setAttribute('aria-labelledby', 'imageViewerTitle');
        element.innerHTML = `
            <div class="modal-dialog modal-fullscreen">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6 text-truncate" id="imageViewerTitle"></h2>
                        <button type="button" class="btn btn-sm btn-light ms-auto" data-image-viewer-size aria-pressed="false">
                            <i class="bi bi-zoom-in me-1" aria-hidden="true"></i><span>Ukuran asli</span>
                        </button>
                        <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body image-viewer__body">
                        <img class="image-viewer__image" alt="">
                    </div>
                </div>
            </div>`;
        document.body.append(element);

        const image = element.querySelector('.image-viewer__image');
        const sizeButton = element.querySelector('[data-image-viewer-size]');
        const setFull = (full) => {
            element.classList.toggle('is-full-size', full);
            sizeButton.setAttribute('aria-pressed', full ? 'true' : 'false');
            sizeButton.querySelector('span').textContent = full ? 'Sesuaikan layar' : 'Ukuran asli';
            sizeButton.querySelector('i').className = `bi ${full ? 'bi-zoom-out' : 'bi-zoom-in'} me-1`;
        };

        sizeButton.addEventListener('click', () => setFull(!element.classList.contains('is-full-size')));
        image.addEventListener('click', () => setFull(!element.classList.contains('is-full-size')));
        element.addEventListener('hidden.bs.modal', () => {
            setFull(false);
            image.removeAttribute('src');
        });

        return { element, image, setFull, modal: new Modal(element) };
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-image-viewer]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) {
            return;
        }

        event.preventDefault();
        viewer ??= build();
        const source = link.querySelector('img');
        viewer.setFull(false);
        viewer.image.src = link.href;
        viewer.image.alt = source?.alt ?? '';
        viewer.element.querySelector('.modal-title').textContent = source?.alt || 'Gambar';
        viewer.modal.show();
    });
})();

// A picture whose file is gone would show the browser's broken-image icon. Show a short note instead.
(() => {
    const replace = (image) => {
        if (image.dataset.missingHandled || !image.closest('main')) {
            return;
        }
        image.dataset.missingHandled = 'true';

        const note = document.createElement('div');
        note.className = 'image-missing';
        note.setAttribute('role', 'img');
        note.setAttribute('aria-label', `${image.alt || 'Gambar'} tidak dapat dimuat`);
        note.innerHTML = '<i class="bi bi-image" aria-hidden="true"></i><span>Gambar tidak dapat dimuat</span>';
        (image.closest('.image-zoom, .announcement-thumb') ?? image).replaceWith(note);
    };

    document.addEventListener('error', (event) => {
        if (event.target instanceof HTMLImageElement) {
            replace(event.target);
        }
    }, true);

    // Pictures that failed before this script ran.
    document.querySelectorAll('main img').forEach((image) => {
        if (image.complete && image.naturalWidth === 0 && image.getAttribute('src')) {
            replace(image);
        }
    });
})();
