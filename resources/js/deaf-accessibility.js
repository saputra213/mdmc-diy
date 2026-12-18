// Deaf Accessibility Mode
const STORAGE_KEY = 'deafAccessibilityMode';
const MONOCHROME_KEY = 'monochromeMode';
const VISUAL_KEY = 'visual-mode';
const HIGH_CONTRAST_KEY = 'high-contrast';
const LARGE_TEXT_KEY = 'large-text';
const ZOOM_LEVEL_KEY = 'zoom-level';

// Ambang batas "ukuran besar": elemen dengan ukuran natural >= nilai ini
// DIBIARKAN apa adanya (tidak diubah/dikecilkan) saat mode tunarungu aktif.
const LARGE_TEXT_THRESHOLD_PX = 28;
const SIZE_PRESERVED_CLASS = 'deaf-size-preserved';

const STATUS_ICONS = {
    'error': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>`,
    'success': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>`,
    'warning': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`,
    'info': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>`,
    'important': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>`,
    'alert': `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 01-3.46 0"></path></svg>`
};

// Process all videos (always, not just in accessibility mode)
function processAllVideos() {
    const videos = document.querySelectorAll('video');

    videos.forEach(video => {
        if (video.dataset.deafAccessibilityBootstrap === 'true') return;
        video.dataset.deafAccessibilityBootstrap = 'true';
    });
}

function removeSkipLinks() {
    const skipLinkById = document.getElementById('skipLink');
    if (skipLinkById) skipLinkById.remove();

    document.querySelectorAll('a.skip-link, a[href="#main-content"]').forEach((el) => el.remove());
    document.querySelectorAll('a').forEach((el) => {
        const text = (el.textContent || '').trim().toLowerCase();
        if (text === 'lewati ke konten utama') el.remove();
    });

    const main = document.querySelector('main#main-content');
    if (main) {
        if (main.getAttribute('tabindex') === '-1') main.removeAttribute('tabindex');
        main.removeAttribute('id');
    }
}

function getStoredBool(key) {
    const raw = localStorage.getItem(key);
    if (raw === 'true') return true;
    if (raw === 'false') return false;
    if (raw === 'enabled') return true;
    if (raw === 'disabled') return false;
    return false;
}

function setStoredBool(key, value) {
    localStorage.setItem(key, value ? 'true' : 'false');
}

function getStoredZoom() {
    const raw = parseInt(localStorage.getItem(ZOOM_LEVEL_KEY) || '100', 10);
    if (Number.isNaN(raw)) return 100;
    return Math.min(150, Math.max(70, raw));
}

function setStoredZoom(value) {
    const clamped = Math.min(150, Math.max(70, value));
    localStorage.setItem(ZOOM_LEVEL_KEY, String(clamped));
    return clamped;
}

function applyHighContrast(enabled) {
    document.body.classList.toggle('high-contrast', enabled);
    setStoredBool(HIGH_CONTRAST_KEY, enabled);
}

function applyLargeText(enabled) {
    document.body.classList.toggle('text-large', enabled);
    setStoredBool(LARGE_TEXT_KEY, enabled);
}

function applyZoom(level) {
    const clamped = setStoredZoom(level);
    document.body.style.zoom = `${clamped}%`;
    return clamped;
}

function ensureVisualFlashOverlay() {
    let el = document.getElementById('deafVisualFlash');
    if (el) return el;

    el = document.createElement('div');
    el.id = 'deafVisualFlash';
    el.className = 'deaf-visual-flash';
    el.setAttribute('aria-hidden', 'true');
    document.body.appendChild(el);
    return el;
}

function flashScreenOnce() {
    const overlay = ensureVisualFlashOverlay();
    overlay.classList.add('active');
    window.clearTimeout(overlay._flashTimer);
    overlay._flashTimer = window.setTimeout(() => {
        overlay.classList.remove('active');
    }, 250);
}

function applyVisualMode(enabled) {
    setStoredBool(VISUAL_KEY, enabled);
    if (enabled) {
        ensureVisualFlashOverlay();
    }
}

function applyDeafMode(enabled) {
    document.body.classList.toggle('deaf-accessibility', enabled);
    setStoredBool(STORAGE_KEY, enabled);
    toggleDeafUiVisibility(enabled);

    if (enabled) {
        const videos = document.querySelectorAll('video');
        videos.forEach(video => video.pause());

        const audios = document.querySelectorAll('audio');
        audios.forEach(audio => {
            audio.pause();
            audio.autoplay = false;
        });
    }
}

function applyMonochrome(enabled) {
    document.body.classList.toggle('monochrome-mode', enabled);
    document.documentElement.classList.toggle('monochrome-mode', enabled);
    localStorage.setItem(MONOCHROME_KEY, enabled ? 'enabled' : 'disabled');
    if (enabled) {
        processStatusElements();
    }
}

function toggleDeafUiVisibility(enabled) {
    document.querySelectorAll('.caption-badge, .transcript-btn').forEach((el) => {
        el.hidden = !enabled;
    });
}

function removeDeafAccessibilityDetail() {
    const detail = document.getElementById('deafAccessibilityDetail');
    if (detail) detail.remove();
}

function notifyDeafMode(enabled) {
    if (!window.Swal || typeof window.Swal.fire !== 'function') {
        window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: enabled ? 'Mode Ramah Tunarungu Aktif' : 'Mode Ramah Tunarungu Nonaktif' } }));
        return;
    }

    const zoom = getStoredZoom();

    if (!enabled) {
        window.Swal.fire({
            title: 'Mode Ramah Tunarungu Nonaktif',
            icon: 'info',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 2500,
            timerProgressBar: true,
            zIndex: 99999,
        });
        return;
    }

    const items = [
        'Subtitle otomatis aktif untuk video yang punya caption.',
        'Transkrip teks ditampilkan jika tersedia.',
        'Notifikasi tampil visual: notifikasi + kedip layar kuning.',
        'Ikon tanpa teks diberi label agar jelas dibaca.',
        'Kontras ditingkatkan untuk keterbacaan.',
        'Ukuran dan spasi teks diperbesar.',
        `Zoom saat ini: ${zoom}%.`,
        'Autoplay video/audio dimatikan.',
    ];

    const list = items.map((item) => `
        <li style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;border-radius:12px;background:#f1f5f9;">
            <span aria-hidden="true" style="flex:0 0 auto;color:#16a34a;font-weight:900;line-height:1.5;">&#10003;</span>
            <span style="font-size:0.95rem;font-weight:600;line-height:1.5;color:#0f172a;">${item}</span>
        </li>
    `).join('');

    window.Swal.fire({
        title: 'Mode Ramah Tunarungu Aktif',
        html: `<p style="margin:0 0 12px;text-align:left;font-size:0.95rem;font-weight:700;color:#475569;">Ringkasan perubahan tampilan:</p>
               <ul style="list-style:none;margin:0;padding:0;display:grid;gap:8px;">${list}</ul>`,
        icon: 'success',
        width: 560,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: '#1E66FF',
        allowOutsideClick: true,
        showConfirmButton: true,
        zIndex: 99999,
    });
}

function unwrapLegacyVideoWrappers() {
    const wrappers = Array.from(document.querySelectorAll('.deaf-accessibility-video-wrapper'));
    wrappers.forEach((wrapper) => {
        const video = wrapper.querySelector('video');
        if (!video) {
            wrapper.remove();
            return;
        }

        const parent = wrapper.parentNode;
        if (!parent) return;

        parent.insertBefore(video, wrapper);
        wrapper.remove();
    });
}

function setCaptionsAutoOn(video) {
    const tracks = Array.from(video.querySelectorAll('track[kind="captions"], track[kind="subtitles"]'));
    tracks.forEach((t) => {
        try {
            t.mode = 'showing';
        } catch (e) {}
    });
}

function ensureMediaEnhancements(enabled) {
    document.querySelectorAll('video, audio').forEach((media, index) => {
        if (!enabled) {
            const parent = media.parentElement || document.body;
            parent.querySelectorAll('[data-deaf-generated="true"]').forEach((el) => el.remove());
            return;
        }

        media.removeAttribute('autoplay');
        media.autoplay = false;
        media.controls = true;
        if (!media.paused) {
            try { media.pause(); } catch (e) {}
        }

        if (media.tagName.toLowerCase() === 'video') {
            setCaptionsAutoOn(media);
        }

        const hasGeneratedBadge = (() => {
            const first = media.nextElementSibling;
            if (first && first.classList && first.classList.contains('deaf-accessibility-badge')) return true;
            if (first && first.nextElementSibling && first.nextElementSibling.classList && first.nextElementSibling.classList.contains('deaf-accessibility-badge')) return true;
            return false;
        })();

        if (!hasGeneratedBadge && media.tagName.toLowerCase() === 'video') {
            const hasCaption = media.querySelector('track[kind="captions"], track[kind="subtitles"]');
            const badge = document.createElement('div');
            badge.className = 'caption-badge deaf-accessibility-badge';
            badge.textContent = hasCaption ? 'Subtitle tersedia' : 'Subtitle belum tersedia';
            badge.dataset.deafGenerated = 'true';
            media.insertAdjacentElement('afterend', badge);
        }

        const transcriptTarget = document.getElementById('transcriptContainer');
        if (transcriptTarget && transcriptTarget.hidden) {
            transcriptTarget.hidden = false;
        }

        const hasGeneratedTranscriptButton = (() => {
            const first = media.nextElementSibling;
            if (first && first.classList && first.classList.contains('deaf-transcript-button')) return true;
            const second = first?.nextElementSibling;
            if (second && second.classList && second.classList.contains('deaf-transcript-button')) return true;
            const third = second?.nextElementSibling;
            if (third && third.classList && third.classList.contains('deaf-transcript-button')) return true;
            return false;
        })();

        if (!transcriptTarget && !hasGeneratedTranscriptButton) {
            const transcriptButton = document.createElement('button');
            transcriptButton.type = 'button';
            transcriptButton.className = 'transcript-btn deaf-transcript-button';
            transcriptButton.textContent = 'Lihat Transkrip';
            transcriptButton.setAttribute('aria-expanded', 'false');
            transcriptButton.setAttribute('data-media-index', String(index));
            transcriptButton.dataset.deafGenerated = 'true';

            transcriptButton.addEventListener('click', () => {
                const panel = document.getElementById('transcriptContainer');
                if (panel) {
                    panel.hidden = false;
                    panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    panel.setAttribute('tabindex', '-1');
                    try { panel.focus(); } catch (e) {}
                } else {
                    window.dispatchEvent(new CustomEvent('visual-feedback', { detail: { message: 'Transkrip belum tersedia untuk video ini.' } }));
                }
            });

            media.insertAdjacentElement('afterend', transcriptButton);
        }
    });
}

function ensureIconLabels(enabled) {
    if (!enabled) return;

    document.querySelectorAll('button, a').forEach((el) => {
        const text = (el.textContent || '').trim();
        const hasText = text.length > 0;
        const hasAriaLabel = el.hasAttribute('aria-label');

        if (!hasText && !hasAriaLabel) {
            el.setAttribute('aria-label', 'Tombol aksi');
        }
    });
}

function clearSizePreservation() {
    document.querySelectorAll('.' + SIZE_PRESERVED_CLASS).forEach((el) => {
        el.classList.remove(SIZE_PRESERVED_CLASS);
        el.style.removeProperty('font-size');
    });
}

function preserveLargeElementSizes(enabled) {
    // Mode mati: buang semua pembekuan ukuran agar kembali normal.
    if (!enabled) {
        clearSizePreservation();
        return;
    }

    const body = document.body;
    const hadDeaf = body.classList.contains('deaf-accessibility');
    const hadLarge = body.classList.contains('text-large');

    // Lepas kelas mode SESAAT agar getComputedStyle membaca ukuran NATURAL.
    if (hadDeaf) body.classList.remove('deaf-accessibility');
    if (hadLarge) body.classList.remove('text-large');

    const candidates = document.querySelectorAll(
        'h1, h2, h3, h4, h5, h6, [class*="text-3xl"], [class*="text-4xl"], [class*="text-5xl"], [class*="text-6xl"]'
    );

    candidates.forEach((el) => {
        // 1) PERIKSA dulu: berapa ukuran natural elemen ini?
        const naturalSize = parseFloat(window.getComputedStyle(el).fontSize) || 0;

        if (naturalSize >= LARGE_TEXT_THRESHOLD_PX) {
            // 2) Sudah kategori BESAR -> jangan ubah. Bekukan pada nilai saat ini.
            el.classList.add(SIZE_PRESERVED_CLASS);
            el.style.setProperty('font-size', naturalSize + 'px', 'important');
        } else {
            // Ukuran kecil -> boleh dinaikkan oleh aturan mode tunarungu.
            el.classList.remove(SIZE_PRESERVED_CLASS);
            el.style.removeProperty('font-size');
        }
    });

    // Kembalikan kelas mode.
    if (hadDeaf) body.classList.add('deaf-accessibility');
    if (hadLarge) body.classList.add('text-large');
}

function applyDeafAccessibilityEnhancements(enabled) {
    removeDeafAccessibilityDetail();

    if (!enabled) {
        applyVisualMode(false);
        applyHighContrast(false);
        applyLargeText(false);
        preserveLargeElementSizes(false);
        ensureMediaEnhancements(false);
        return;
    }

    applyVisualMode(true);
    applyHighContrast(true);
    applyLargeText(true);
    preserveLargeElementSizes(true);

    unwrapLegacyVideoWrappers();
    ensureMediaEnhancements(true);
    processStatusElements();
    ensureIconLabels(true);
}

function applyStoredSettings() {
    applyHighContrast(getStoredBool(HIGH_CONTRAST_KEY));
    applyLargeText(getStoredBool(LARGE_TEXT_KEY));
    applyZoom(getStoredZoom());
    applyVisualMode(getStoredBool(VISUAL_KEY));

    const deafEnabled = getStoredBool(STORAGE_KEY);
    applyDeafMode(deafEnabled);
    applyDeafAccessibilityEnhancements(deafEnabled);

    const monoEnabled = getStoredBool(MONOCHROME_KEY);
    applyMonochrome(monoEnabled);
}

function initDeafAccessibility() {
    processAllVideos();

    removeSkipLinks();

    applyStoredSettings();

    // Check if wrapper already exists
    let wrapper = document.querySelector('.accessibility-floating-wrapper');
    if (!wrapper) {
        wrapper = document.createElement('div');
        wrapper.className = 'accessibility-floating-wrapper';
        document.body.appendChild(wrapper);
    }

    const legacyPanel = document.getElementById('deafAccessibilityPanel');
    if (legacyPanel) legacyPanel.remove();

    let mainBtn = wrapper.querySelector('.accessibility-floating-btn');
    if (!mainBtn) {
        mainBtn = document.createElement('button');
        mainBtn.type = 'button';
        mainBtn.className = 'accessibility-floating-btn';
        mainBtn.setAttribute('aria-label', 'Mode Ramah Tunarungu');
        mainBtn.setAttribute('title', 'Mode Ramah Tunarungu');
        mainBtn.setAttribute('aria-pressed', 'false');
        mainBtn.innerHTML = `
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="4.5" r="1.75"></circle>
                <path d="M7 8.5c1.8 1 3.3 1.5 5 1.5s3.2-.5 5-1.5"></path>
                <path d="M12 10v8"></path>
                <path d="M9 20l3-6 3 6"></path>
            </svg>
        `;
        wrapper.appendChild(mainBtn);
    }

    let monoBtn = wrapper.querySelector('#monochromeModeButton');
    if (!monoBtn) {
        monoBtn = document.createElement('button');
        monoBtn.id = 'monochromeModeButton';
        monoBtn.type = 'button';
        monoBtn.className = 'accessibility-option-button';
        monoBtn.setAttribute('aria-pressed', 'false');
        monoBtn.setAttribute('aria-label', 'Mode Monokrom: OFF');
        monoBtn.setAttribute('title', 'Mode Monokrom: OFF');
        monoBtn.innerHTML = `
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <path d="M12 2a10 10 0 000 20"></path>
            </svg>
        `;
        wrapper.appendChild(monoBtn);
    }

    function syncBtnState(enabled) {
        mainBtn.classList.toggle('active', enabled);
        mainBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    }

    function syncMonoState(enabled) {
        monoBtn.classList.toggle('active', enabled);
        monoBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        const label = enabled ? 'Mode Monokrom: ON' : 'Mode Monokrom: OFF';
        monoBtn.setAttribute('aria-label', label);
        monoBtn.setAttribute('title', label);
    }

    syncBtnState(getStoredBool(STORAGE_KEY));
    syncMonoState(getStoredBool(MONOCHROME_KEY));

    if (!mainBtn.dataset.deafToggleBound) {
        mainBtn.dataset.deafToggleBound = 'true';
        mainBtn.addEventListener('click', () => {
            const nextEnabled = !getStoredBool(STORAGE_KEY);
            applyDeafMode(nextEnabled);
            setStoredBool(STORAGE_KEY, nextEnabled);

            if (nextEnabled) {
                setStoredBool(VISUAL_KEY, true);
                setStoredBool(HIGH_CONTRAST_KEY, true);
                setStoredBool(LARGE_TEXT_KEY, true);
            } else {
                setStoredBool(VISUAL_KEY, false);
                setStoredBool(HIGH_CONTRAST_KEY, false);
                setStoredBool(LARGE_TEXT_KEY, false);
            }

            applyDeafAccessibilityEnhancements(nextEnabled);
            syncBtnState(nextEnabled);
            notifyDeafMode(nextEnabled);
        });
    }

    if (!monoBtn.dataset.monoToggleBound) {
        monoBtn.dataset.monoToggleBound = 'true';
        monoBtn.addEventListener('click', () => {
            const nextEnabled = !document.body.classList.contains('monochrome-mode');
            applyMonochrome(nextEnabled);
            syncMonoState(nextEnabled);
        });
    }

    // Process videos and status elements initially
    processVideos();
    processStatusElements();

    // Watch for DOM changes
    if (!window.__deafAccessibilityObserverSet) {
        window.__deafAccessibilityObserverSet = true;
        const observer = new MutationObserver(() => {
            removeSkipLinks();
            processAllVideos();
            processVideos();
            if (getStoredBool(STORAGE_KEY)) {
                processStatusElements();
            }
        });
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
}

function activateMode(button) {
    button.classList.add('active');
    button.setAttribute('aria-pressed', 'true');
    applyDeafMode(true);

    // Pause all media just in case
    const videos = document.querySelectorAll('video');
    videos.forEach(video => {
        video.pause();
    });

    const audios = document.querySelectorAll('audio');
    audios.forEach(audio => {
        audio.pause();
        audio.autoplay = false;
    });
}

function deactivateMode(button) {
    button.classList.remove('active');
    button.setAttribute('aria-pressed', 'false');
    applyDeafMode(false);
}

function activateMonochrome(button) {
    button.classList.add('active');
    button.setAttribute('aria-pressed', 'true');
    applyMonochrome(true);
}

function deactivateMonochrome(button) {
    button.classList.remove('active');
    button.setAttribute('aria-pressed', 'false');
    applyMonochrome(false);
}

function processVideos() {
    const enabled = getStoredBool(STORAGE_KEY);
    ensureMediaEnhancements(enabled);
    toggleDeafUiVisibility(enabled);
}

function processStatusElements() {
    const statusSelectors = [
        '.error',
        '.success',
        '.warning',
        '.info',
        '.important-info',
        '.alert'
    ];

    statusSelectors.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(element => {
            // Skip if already processed
            if (element.dataset.accessibilityStatusProcessed === 'true') {
                return;
            }
            element.dataset.accessibilityStatusProcessed = 'true';

            // Determine icon type from class
            let iconType = null;
            if (element.classList.contains('error')) iconType = 'error';
            else if (element.classList.contains('success')) iconType = 'success';
            else if (element.classList.contains('warning')) iconType = 'warning';
            else if (element.classList.contains('info')) iconType = 'info';
            else if (element.classList.contains('important-info')) iconType = 'important';
            else if (element.classList.contains('alert')) iconType = 'alert';

            if (iconType && STATUS_ICONS[iconType]) {
                // Check if icon already exists
                const existingIcon = element.querySelector('.status-icon');
                if (!existingIcon) {
                    const icon = document.createElement('span');
                    icon.className = 'status-icon';
                    icon.innerHTML = STATUS_ICONS[iconType];
                    element.prepend(icon);
                }
            }
        });
    });
}

// Initialize on DOMContentLoaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        processAllVideos();
        initDeafAccessibility();
    });
} else {
    processAllVideos();
    initDeafAccessibility();
}

document.addEventListener('livewire:navigated', () => {
    try {
        initDeafAccessibility();
    } catch (e) {}
});
