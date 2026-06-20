<?php
require_once __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Live Support';
require_once __DIR__ . '/includes/header.php';
?>
<section class="max-w-4xl mx-auto px-4 py-12">
    <h1 class="text-3xl font-bold mb-4">Live Support</h1>
    <p class="text-slate-600 mb-8">Chat with our election support team or use the AI assistant (bottom right).</p>
    <div class="glass-card rounded-xl p-6 h-96 flex flex-col">
        <div id="support-chat" class="flex-1 overflow-y-auto space-y-3 mb-4"></div>
        <div class="flex gap-2">
            <input type="text" id="support-input" class="form-input flex-1" placeholder="Type your question...">
            <button onclick="sendSupport()" class="btn-primary">Send</button>
        </div>
    </div>
</section>
<script>
function sendSupport() {
    const input = document.getElementById('support-input');
    const chat = document.getElementById('support-chat');
    if (!input.value.trim()) return;
    chat.innerHTML += `<div class="text-right"><span class="inline-block bg-gov-accent text-white px-3 py-1 rounded">${input.value}</span></div>`;
    const msg = input.value; input.value = '';
    setTimeout(() => {
        chat.innerHTML += `<div><span class="inline-block bg-slate-200 dark:bg-slate-700 px-3 py-1 rounded">Thank you. A support agent will respond shortly. Reference: #${Date.now().toString(36)}</span></div>`;
        chat.scrollTop = chat.scrollHeight;
    }, 800);
}
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
