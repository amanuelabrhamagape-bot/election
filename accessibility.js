/**
 * WCAG Accessibility Features
 */

document.addEventListener('DOMContentLoaded', () => {
    initAccessibilityPanel();
    initKeyboardNav();
    initVoiceGuidance();
});

function initAccessibilityPanel() {
    const panel = document.getElementById('a11y-panel');
    if (!panel) return;

    document.getElementById('a11y-high-contrast')?.addEventListener('change', (e) => {
        document.body.classList.toggle('high-contrast', e.target.checked);
        localStorage.setItem('highContrast', e.target.checked);
    });

    document.getElementById('a11y-font-size')?.addEventListener('input', (e) => {
        document.documentElement.style.fontSize = e.target.value + '%';
    });

    document.getElementById('a11y-reduce-motion')?.addEventListener('change', (e) => {
        document.documentElement.classList.toggle('reduce-motion', e.target.checked);
        if (e.target.checked) {
            document.documentElement.style.setProperty('--animation-duration', '0s');
        }
    });

    if (localStorage.getItem('highContrast') === 'true') {
        document.body.classList.add('high-contrast');
        const cb = document.getElementById('a11y-high-contrast');
        if (cb) cb.checked = true;
    }
}

function initKeyboardNav() {
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.getElementById('chatbot-panel')?.classList.add('hidden');
            document.querySelectorAll('[data-modal]').forEach(m => m.classList.add('hidden'));
        }
    });
}

function initVoiceGuidance() {
    const btn = document.getElementById('voice-guidance-btn');
    if (!btn || !('speechSynthesis' in window)) return;

    btn.addEventListener('click', () => {
        const text = btn.dataset.speak || 'Welcome to the International National Online Voting System.';
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = 0.9;
        speechSynthesis.speak(utterance);
    });
}
