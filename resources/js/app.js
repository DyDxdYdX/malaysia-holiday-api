import './analytics-poster.js';

function closeDialogs() {
    document.querySelectorAll('[data-flux-modal] > dialog[open]').forEach(dialog => dialog.close());
}

document.addEventListener('livewire:navigating', closeDialogs);
window.addEventListener('pagehide', closeDialogs);
