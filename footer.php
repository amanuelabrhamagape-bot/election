</main>

<footer class="bg-gov-primary text-white mt-auto">
    <div class="max-w-7xl mx-auto px-4 py-12 grid md:grid-cols-4 gap-8">
        <div>
            <h3 class="font-bold text-lg mb-3">INTL-VOTE</h3>
            <p class="text-slate-300 text-sm">International National Online Voting System. Secure, transparent, and accessible elections for all citizens.</p>
        </div>
        <div>
            <h4 class="font-semibold mb-3">Quick Links</h4>
            <ul class="space-y-2 text-sm text-slate-300">
                <li><a href="<?= APP_URL ?>/register.php" class="hover:text-white">Voter Registration</a></li>
                <li><a href="<?= APP_URL ?>/vote.php" class="hover:text-white">Cast Vote</a></li>
                <li><a href="<?= APP_URL ?>/results.php" class="hover:text-white">Live Results</a></li>
                <li><a href="<?= APP_URL ?>/locator.php" class="hover:text-white">Polling Station Locator</a></li>
                <li><a href="<?= APP_URL ?>/observers.php" class="hover:text-white">Election Observers</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold mb-3">Resources</h4>
            <ul class="space-y-2 text-sm text-slate-300">
                <li><a href="<?= APP_URL ?>/faq.php" class="hover:text-white">FAQ</a></li>
                <li><a href="<?= APP_URL ?>/support.php" class="hover:text-white">Live Support</a></li>
                <li><a href="<?= APP_URL ?>/analytics.php" class="hover:text-white">Analytics Center</a></li>
                <li><a href="<?= APP_URL ?>/contact.php" class="hover:text-white">Contact</a></li>
            </ul>
        </div>
        <div>
            <h4 class="font-semibold mb-3">Security & Compliance</h4>
            <p class="text-sm text-slate-300">WCAG 2.1 AA • End-to-end encryption • Audit trails • ISO 27001 aligned</p>
            <p class="text-xs text-slate-400 mt-4">© <?= date('Y') ?> National Election Commission. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- AI Chatbot -->
<div id="chatbot" class="fixed bottom-6 right-6 z-50">
    <button id="chatbot-toggle" class="w-14 h-14 rounded-full bg-gov-accent text-white shadow-lg hover:scale-105 transition flex items-center justify-center" aria-label="Open AI assistant">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
    </button>
    <div id="chatbot-panel" class="hidden absolute bottom-16 right-0 w-80 glass-card rounded-xl shadow-2xl p-4">
        <h4 class="font-bold mb-2">Election AI Assistant</h4>
        <div id="chat-messages" class="h-48 overflow-y-auto text-sm space-y-2 mb-3"></div>
        <input type="text" id="chat-input" placeholder="Ask about voting..." class="w-full border rounded px-3 py-2 text-sm dark:bg-slate-800">
    </div>
</div>

<div id="toast-container" class="fixed top-20 right-4 z-50 space-y-2"></div>
<div id="loading-overlay" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white dark:bg-slate-800 rounded-xl p-8 text-center">
        <div class="animate-spin w-12 h-12 border-4 border-gov-accent border-t-transparent rounded-full mx-auto"></div>
        <p class="mt-4 font-medium">Processing securely...</p>
    </div>
</div>
</body>
</html>
