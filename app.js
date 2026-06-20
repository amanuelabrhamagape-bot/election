/**
 * International Voting System - Main JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initMobileMenu();
    initLangSwitcher();
    initCountdown();
    initChatbot();
    initToasts();
    initResultsRefresh();
    initBiometricSim();
    initCandidateSelection();
});

function initTheme() {
    const toggle = document.getElementById('theme-toggle');
    const saved = localStorage.getItem('theme') || document.cookie.match(/theme=(\w+)/)?.[1] || 'light';
    if (saved === 'dark') document.documentElement.classList.add('dark');
    toggle?.addEventListener('click', () => {
        document.documentElement.classList.toggle('dark');
        const theme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        localStorage.setItem('theme', theme);
        document.cookie = `theme=${theme};path=/;max-age=31536000`;
    });
}

function initMobileMenu() {
    const btn = document.getElementById('mobile-menu-btn');
    const menu = document.getElementById('mobile-menu');
    btn?.addEventListener('click', () => menu?.classList.toggle('hidden'));
}

function initLangSwitcher() {
    const sel = document.getElementById('lang-switcher');
    sel?.addEventListener('change', (e) => {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', e.target.value);
        window.location.href = url.toString();
    });
}

function initCountdown() {
    const el = document.getElementById('election-countdown');
    if (!el) return;
    const end = new Date(el.dataset.end).getTime();
    function tick() {
        const diff = end - Date.now();
        if (diff <= 0) {
            el.innerHTML = '<span class="text-2xl font-bold">Election In Progress / Ended</span>';
            return;
        }
        const d = Math.floor(diff / 86400000);
        const h = Math.floor((diff % 86400000) / 3600000);
        const m = Math.floor((diff % 3600000) / 60000);
        const s = Math.floor((diff % 60000) / 1000);
        el.querySelector('[data-days]').textContent = String(d).padStart(2, '0');
        el.querySelector('[data-hours]').textContent = String(h).padStart(2, '0');
        el.querySelector('[data-mins]').textContent = String(m).padStart(2, '0');
        el.querySelector('[data-secs]').textContent = String(s).padStart(2, '0');
    }
    tick();
    setInterval(tick, 1000);
}

function initChatbot() {
    const toggle = document.getElementById('chatbot-toggle');
    const panel = document.getElementById('chatbot-panel');
    const input = document.getElementById('chat-input');
    const messages = document.getElementById('chat-messages');
    if (!toggle) return;

    const isAm = document.documentElement.lang === 'am' || document.documentElement.classList.contains('lang-am');
    const responses = isAm ? {
        register: 'የብሔራዊ መታወቂያዎን፣ ኢሜይልዎን እና አስፈላጊ ሰነዶችዎን ይዘው በተመዝገብ ገጽ ይመዝገቡ። ከምዝገባ በኋላ OTP ማረጋገጫ ያጠናቅቁ።',
        vote: 'ይግቡ፣ ባዮሜትሪክ ማረጋገጫ ያጠናቅቁ፣ ከዚያ ድምጽ ስጥ ይጫኑ። እርስዎን የመረጡትን እና ያረጋገጡትን ይመርጡ።',
        results: 'ቀጥታ ውጤቶች በውጤቶች ገጽ ላይ ክልላዊ ትንታኔ እና ግራፎች አሉ።',
        default: 'ስለ ምዝገባ፣ ምርጫ፣ ውጤቶች እና ደህንነት ልረዳዎ እችላለሁ። "ምዝገባ"፣ "ድምጽ" ወይም "ውጤት" ይበሉ።',
    } : {
        register: 'Visit the Register page with your National ID, email, and required documents. Complete OTP verification after registration.',
        vote: 'Log in, complete biometric verification, then go to Vote. Select your candidate and confirm on the review page.',
        results: 'Live results are available on the Results page with real-time charts and regional breakdowns.',
        default: 'I can help with registration, voting, results, and election security. Try asking about "register", "vote", or "results".',
    };

    toggle.addEventListener('click', () => panel?.classList.toggle('hidden'));
    input?.addEventListener('keypress', (e) => {
        if (e.key !== 'Enter') return;
        const q = input.value.trim().toLowerCase();
        if (!q) return;
        addChatMsg('user', input.value);
        let reply = responses.default;
        if (q.includes('register') || q.includes('ምዝገባ') || q.includes('ተመዝ')) reply = responses.register;
        else if (q.includes('vote') || q.includes('ድምጽ') || q.includes('ምርጫ')) reply = responses.vote;
        else if (q.includes('result') || q.includes('ውጤት')) reply = responses.results;
        setTimeout(() => addChatMsg('bot', reply), 500);
        input.value = '';
    });

    function addChatMsg(role, text) {
        const div = document.createElement('div');
        div.className = role === 'user' ? 'text-right' : 'text-left';
        div.innerHTML = `<span class="inline-block px-3 py-1 rounded-lg text-sm ${role === 'user' ? 'bg-gov-accent text-white' : 'bg-slate-200 dark:bg-slate-700'}">${escapeHtml(text)}</span>`;
        messages?.appendChild(div);
        messages.scrollTop = messages.scrollHeight;
    }
}

function initToasts() {
    window.showToast = (message, type = 'info') => {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        const colors = { success: 'bg-green-600', error: 'bg-red-600', info: 'bg-blue-600', warning: 'bg-amber-600' };
        toast.className = `${colors[type] || colors.info} text-white px-6 py-3 rounded-lg shadow-lg animate-slide-up`;
        toast.textContent = message;
        container?.appendChild(toast);
        setTimeout(() => toast.remove(), 4000);
    };
}

function initResultsRefresh() {
    const page = document.getElementById('results-live');
    if (!page) return;
    const appUrl = document.body.dataset.appUrl || '';
    setInterval(async () => {
        try {
            const res = await fetch(`${appUrl}/api/results.php`);
            const data = await res.json();
            if (data.success) updateResultsUI(data);
        } catch (e) { /* silent */ }
    }, 10000);
}

function updateResultsUI(data) {
    data.candidates?.forEach(c => {
        const bar = document.querySelector(`[data-candidate-id="${c.id}"] .vote-bar`);
        const pct = document.querySelector(`[data-candidate-id="${c.id}"] .vote-pct`);
        const count = document.querySelector(`[data-candidate-id="${c.id}"] .vote-count`);
        if (bar) bar.style.width = c.percentage + '%';
        if (pct) pct.textContent = c.percentage + '%';
        if (count) count.textContent = c.vote_count.toLocaleString();
    });
    const total = document.getElementById('total-votes');
    if (total) total.textContent = data.total_votes?.toLocaleString() || '0';
}

function initBiometricSim() {
    document.querySelectorAll('[data-biometric-scan]').forEach(btn => {
        btn.addEventListener('click', async function () {
            const type = this.dataset.biometricScan;
            this.disabled = true;
            this.textContent = 'Scanning...';
            await new Promise(r => setTimeout(r, 2000));
            const input = document.getElementById(type + '_sim');
            if (input) input.value = 'verified_' + Date.now();
            this.textContent = '✓ Verified';
            this.classList.add('bg-green-600');
            showToast?.(`${type} verification complete`, 'success');
        });
    });
}

function initCandidateSelection() {
    let selected = null;
    document.querySelectorAll('.candidate-card').forEach(card => {
        card.addEventListener('click', () => {
            document.querySelectorAll('.candidate-card').forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');
            selected = card.dataset.candidateId;
            const input = document.getElementById('selected_candidate');
            if (input) input.value = selected;
            document.getElementById('vote-actions')?.classList.remove('hidden');
        });
    });
}

function showLoading(show = true) {
    document.getElementById('loading-overlay')?.classList.toggle('hidden', !show);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

window.showLoading = showLoading;
