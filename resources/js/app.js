import { createIcons, icons } from 'lucide';

function renderMoneyAppIcons() {
    createIcons({ icons });
}

function bootMoneyAppUi() {
    renderMoneyAppIcons();
    if (document.querySelector('canvas[data-moneyapp-chart]')) {
        import('./charts').then(({ renderMoneyAppCharts }) => renderMoneyAppCharts());
    }
}

document.addEventListener('DOMContentLoaded', () => {
    bootMoneyAppUi();
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }
});
document.addEventListener('livewire:navigated', bootMoneyAppUi);

window.MoneyApp = {
    refreshIcons: renderMoneyAppIcons,
    async togglePrivacy(url, csrfToken) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });
        if (res.ok) {
            const data = await res.json();
            window.dispatchEvent(new CustomEvent('privacy-mode-changed', { detail: data.privacy_mode }));
            window.location.reload();
        }
    },
};
