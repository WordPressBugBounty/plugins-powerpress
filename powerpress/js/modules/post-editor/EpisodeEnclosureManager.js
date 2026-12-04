/** stateless, mutates dom by id, event-delegated */

// =======
// HELPERS
// =======

function setDisplayById(id, display) {
    const el = document.getElementById(id);
    if (el) el.style.display = display;
}

/** media section + file details inert while locked */
function setMediaFormLocked(feedSlug, locked) {
    [`a-pp-selected-media-${feedSlug}`, `media-file-details-${feedSlug}`].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.toggleAttribute('inert', locked);
    });
}

// ==========
// UI ACTIONS
// ==========

/** media edit mode + edit-time field cache */
export function powerpressChangeMediaFile(feedSlug) {
    // EDIT-TIME FIELD CACHE
    const hiddenInput = document.getElementById(`powerpress_url_${feedSlug}`);
    if (hiddenInput) hiddenInput.dataset.original = hiddenInput.value;
    const displayInput = document.getElementById(`powerpress_url_display_${feedSlug}`);
    if (displayInput) displayInput.dataset.originalReadOnly = displayInput.readOnly ? '1' : '0';
    const hostingInput = document.getElementById(`powerpress_hosting_${feedSlug}`);
    if (hostingInput) hostingInput.dataset.original = hostingInput.value;

    // EDIT MODE CONTAINERS SHOWN
    setDisplayById(`pp-url-input-container-${feedSlug}`, '');
    setDisplayById(`powerpress_url_show_${feedSlug}`, 'none');
    setDisplayById(`edit-media-file-${feedSlug}`, 'none');
    setDisplayById(`pp-change-media-file-${feedSlug}`, '');
    setDisplayById(`ep-box-blubrry-service-${feedSlug}`, 'block');

    // BLUBRRY CONTAINER STYLED
    const container = document.getElementById(`pp-media-blubrry-container-${feedSlug}`);
    if (container) container.setAttribute('style', 'background-color: #f1f4f9; padding: 2ch;');

    // MEDIA BUTTONS HIGHLIGHTED
    powerpressHighlightMediaButtons(feedSlug);
}

/** media edit exit + edit-time field restore */
export function powerpressCancelMediaEdit(feedSlug) {
    // CACHED URL RESTORED
    const hiddenInput = document.getElementById(`powerpress_url_${feedSlug}`);
    const displayInput = document.getElementById(`powerpress_url_display_${feedSlug}`);

    const cachedUrl = hiddenInput ? hiddenInput.dataset.original : undefined;
    const original = cachedUrl
        || (hiddenInput && hiddenInput.value)
        || '';
    if (hiddenInput) hiddenInput.value = original;
    if (displayInput) displayInput.value = original;

    // EDIT-TIME HOSTING FLAG + NOTE RESTORED W/ CACHED URL
    const hostingInput = document.getElementById(`powerpress_hosting_${feedSlug}`);
    if (cachedUrl && hostingInput && hostingInput.dataset.original !== undefined) {
        hostingInput.value = hostingInput.dataset.original;
        setDisplayById(`powerpress_hosting_note_${feedSlug}`, hostingInput.value === '1' ? 'block' : 'none');
    }

    // EDIT-TIME READ-ONLY STATE RESTORED W/ CACHED URL
    if (cachedUrl && displayInput && displayInput.dataset.originalReadOnly !== undefined) {
        displayInput.readOnly = displayInput.dataset.originalReadOnly === '1';
    }

    // EDIT MODE CONTAINERS HIDDEN
    setDisplayById(`pp-url-input-container-${feedSlug}`, 'none');
    setDisplayById(`powerpress_url_show_${feedSlug}`, 'inline-block');
    setDisplayById(`edit-media-file-${feedSlug}`, 'inline-block');
    setDisplayById(`pp-change-media-file-${feedSlug}`, 'none');
    setDisplayById(`ep-box-blubrry-service-${feedSlug}`, 'none');
    setDisplayById(`file-change-warning-${feedSlug}`, 'none');

    // BLUBRRY CONTAINER STYLE CLEARED
    const container = document.getElementById(`pp-media-blubrry-container-${feedSlug}`);
    if (container) container.removeAttribute('style');
}

export function powerpressHighlightMediaButtons(feedSlug) {
    const visible = document.getElementById(`powerpress_url_display_${feedSlug}`);
    const hidden = document.getElementById(`powerpress_url_${feedSlug}`);
    const value = (visible && visible.value) || (hidden && hidden.value) || '';
    const active = value.length > 0;
    [`save-media-${feedSlug}`, `continue-to-episode-settings-${feedSlug}`].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.classList.toggle('pp-action-active', active);
    });
}

export function powerpressUpdateMediaInput(feedSlug, value) {
    const hidden = document.getElementById(`powerpress_url_${feedSlug}`);
    if (hidden) hidden.value = value;
}

export function powerpressSaveMediaFile(feedSlug) {
    const input = document.getElementById(`powerpress_url_display_${feedSlug}`);
    const warning = document.getElementById(`file-change-warning-${feedSlug}`);
    if (input && input.value !== '') {
        powerpressVerifyMedia(feedSlug);
        if (warning) warning.style.display = 'none';
    } else if (warning) {
        warning.style.display = 'block';
        warning.classList.add('error');
    }
}

export function powerpressContinueToEpisodeSettings(feedSlug) {
    const input = document.getElementById(`powerpress_url_display_${feedSlug}`);
    const warning = document.getElementById(`file-select-warning-${feedSlug}`);
    if (input && input.value !== '') {
        powerpressVerifyMedia(feedSlug);
        if (warning) warning.style.display = 'none';
    } else if (warning) {
        warning.style.display = 'block';
        warning.classList.add('error');
    }
}

/** media verify w/ the media form locked until its reply */
export function powerpressVerifyMedia(feedSlug) {
    if (typeof window.powerpress_get_media_info !== 'function') return;

    // VERIFY REQUEST, NONE WHEN THE URL FAILS ITS CHECK OR ONE IS ALREADY OUT
    const request = window.powerpress_get_media_info(feedSlug);
    if (!request || typeof request.always !== 'function') return;

    // MEDIA FORM LOCKED UNTIL THE REQUEST SETTLES
    setMediaFormLocked(feedSlug, true);
    request.always(() => setMediaFormLocked(feedSlug, false));
}

export function powerpressSkipToEpisodeSettings(feedSlug) {
    const tab = document.getElementById(`tab-container-${feedSlug}`);
    const warning = document.getElementById(`file-select-warning-${feedSlug}`);
    const details = document.getElementById(`media-file-details-${feedSlug}`);
    const bluContainer = document.getElementById(`pp-media-blubrry-container-${feedSlug}`);
    if (tab) tab.style.display = 'block';
    if (warning) warning.style.display = 'none';
    if (details) details.style.display = 'inline-block';
    if (bluContainer) bluContainer.setAttribute('style', 'background-color: #f1f4f9; padding: 2ch;');
}

// ====
// INIT
// ====

export function initMediaEdit() {
    const actionHandlers = {
        save: powerpressSaveMediaFile,
        cancel: powerpressCancelMediaEdit,
        continue: powerpressContinueToEpisodeSettings,
        edit: powerpressChangeMediaFile,
    };

    document.addEventListener('click', function(e) {
        const target = e.target.closest('[data-action][data-feed-slug]');
        if (!target) return;
        const handler = actionHandlers[target.dataset.action];
        if (!handler) return;
        e.preventDefault();
        handler(target.dataset.feedSlug);
    });

    document.addEventListener('input', function(e) {
        const target = e.target;
        if (!target || !target.id || !target.id.startsWith('powerpress_url_display_')) return;
        const feedSlug = target.dataset.feedSlug;
        if (!feedSlug) return;
        powerpressUpdateMediaInput(feedSlug, target.value);
        powerpressHighlightMediaButtons(feedSlug);
    });

    document.querySelectorAll('[id^="powerpress_url_display_"]').forEach(input => {
        const feedSlug = input.dataset.feedSlug;
        if (feedSlug) powerpressHighlightMediaButtons(feedSlug);
    });

    document.querySelectorAll('.pp-init-skip-to-episode').forEach(el => {
        powerpressSkipToEpisodeSettings(el.dataset.feedSlug);
    });

    document.querySelectorAll('.pp-init-verify-media').forEach(el => {
        powerpressVerifyMedia(el.dataset.feedSlug);
    });
}
