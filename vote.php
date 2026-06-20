<?php
require_once __DIR__ . '/includes/bootstrap.php';
requireLogin();

$pageTitle = 'Cast Your Vote';
$voterId = (int)$_SESSION['voter_id'];
$canVote = Auth::canVote($voterId);

if (!empty($canVote['reason']) && $canVote['reason'] === 'already_voted') {
    require_once __DIR__ . '/includes/header.php';
    $alreadyVotedMsg = t('already_voted', getLang());
    ?>
<section class="max-w-2xl mx-auto px-4 py-20 text-center">
    <div class="glass-card rounded-2xl p-12">
        <div class="text-6xl mb-4">✓</div>
        <h1 class="text-3xl font-bold text-gov-primary"><?= htmlspecialchars($alreadyVotedMsg) ?></h1>
        <p class="mt-4 text-slate-600">Thank you for participating. View <a href="results.php" class="text-gov-accent underline">live results</a>.</p>
        <a href="dashboard.php" class="btn-primary mt-8 inline-block">Return to Dashboard</a>
    </div>
</section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$db = db();
$candidates = $db->query('
    SELECT c.*, p.name as party_name, p.acronym, p.color_hex, p.logo_path, p.manifesto
    FROM candidates c
    LEFT JOIN political_parties p ON c.party_id = p.id
    WHERE c.is_active = 1 ORDER BY c.sort_order
')->fetch_all(MYSQLI_ASSOC);

$receipt = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrf($_POST[CSRF_TOKEN_NAME] ?? '')) {
    if ($_POST['step'] === 'confirm') {
        $candidateId = (int)($_POST['candidate_id'] ?? 0);
        $result = VoteManager::castVote($voterId, $candidateId);
        if ($result['success']) {
            $receipt = $result;
        } elseif (!empty($result['already_voted'])) {
            redirect(APP_URL . '/vote.php');
        } else {
            setFlash('error', $result['error'] ?? 'Vote failed');
        }
    }
}

require_once __DIR__ . '/includes/header.php';

if ($receipt):
?>
<section class="max-w-2xl mx-auto px-4 py-16 text-center">
    <div class="glass-card rounded-2xl p-12 animate-fade-in">
        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto text-4xl">✓</div>
        <h1 class="text-2xl font-bold mt-6">Vote Recorded Successfully</h1>
        <div class="mt-6 text-left bg-slate-100 dark:bg-slate-800 p-6 rounded-xl text-sm font-mono">
            <p><strong>Receipt:</strong> <?= htmlspecialchars($receipt['receipt_code']) ?></p>
            <p class="mt-2"><strong>Transaction Hash:</strong><br><span class="text-xs break-all"><?= htmlspecialchars($receipt['transaction_hash']) ?></span></p>
            <p class="mt-2"><strong>Vote UUID:</strong> <?= htmlspecialchars($receipt['vote_uuid']) ?></p>
        </div>
        <p class="text-sm text-slate-500 mt-4">Confirmation email sent (simulation). Save your receipt code.</p>
        <a href="results.php" class="btn-primary mt-6 inline-block">View Live Results</a>
    </div>
</section>
<?php
require_once __DIR__ . '/includes/footer.php';
exit;
endif;

if (!$canVote['allowed']):
?>
<section class="max-w-2xl mx-auto px-4 py-16">
    <div class="bg-red-100 text-red-800 p-6 rounded-xl"><?= htmlspecialchars($canVote['reason']) ?></div>
    <a href="verify.php" class="btn-primary mt-4 inline-block">Complete Verification</a>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; exit; endif; ?>

<section class="max-w-7xl mx-auto px-4 py-8" x-data="{ compare: [], search: '' }">
    <h1 class="text-3xl font-bold mb-2">Official Ballot</h1>
    <p class="text-slate-600 mb-6">Select your candidate. Review carefully before submitting.</p>

    <div class="flex flex-wrap gap-4 mb-8">
        <input type="search" id="candidate-search" placeholder="Search candidates..." class="form-input max-w-xs">
        <select id="party-filter" class="form-input max-w-xs">
            <option value="">All Parties</option>
            <?php
            $parties = array_unique(array_column($candidates, 'party_name'));
            foreach ($parties as $p): if ($p): ?>
            <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
            <?php endif; endforeach; ?>
        </select>
    </div>

    <form method="POST" id="vote-form">
        <?= Security::csrfField() ?>
        <input type="hidden" name="step" value="confirm">
        <input type="hidden" name="candidate_id" id="selected_candidate" value="">

        <div class="grid md:grid-cols-2 gap-6" id="candidates-grid">
            <?php foreach ($candidates as $c): ?>
            <div class="candidate-card" data-candidate-id="<?= $c['id'] ?>" data-party="<?= htmlspecialchars($c['party_name'] ?? '') ?>" data-name="<?= htmlspecialchars(strtolower($c['full_name'])) ?>">
                <div class="h-3" style="background:<?= htmlspecialchars($c['color_hex'] ?? '#1e40af') ?>"></div>
                <div class="p-6">
                    <div class="flex gap-4">
                        <div class="w-20 h-20 rounded-full bg-slate-200 flex items-center justify-center text-2xl font-bold" style="color:<?= $c['color_hex'] ?>">
                            <?= strtoupper(substr($c['full_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <h3 class="font-bold text-lg"><?= htmlspecialchars($c['full_name']) ?></h3>
                            <p class="text-sm font-medium" style="color:<?= $c['color_hex'] ?>"><?= htmlspecialchars($c['party_name'] ?? 'Independent') ?> (<?= htmlspecialchars($c['acronym'] ?? '') ?>)</p>
                            <p class="text-xs text-slate-500">Vice: <?= htmlspecialchars($c['vice_name'] ?? 'N/A') ?></p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-600 dark:text-slate-400 mt-4 line-clamp-3"><?= htmlspecialchars($c['biography'] ?? '') ?></p>
                    <details class="mt-4 text-sm">
                        <summary class="cursor-pointer text-gov-accent font-medium">Manifesto & Campaign</summary>
                        <p class="mt-2"><?= htmlspecialchars(substr($c['manifesto'] ?? 'Party manifesto available on request.', 0, 300)) ?></p>
                        <?php if ($c['campaign_video_url']): ?>
                        <p class="mt-2"><a href="<?= htmlspecialchars($c['campaign_video_url']) ?>" class="text-gov-accent" target="_blank">Watch Campaign Video</a></p>
                        <?php endif; ?>
                    </details>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div id="vote-actions" class="hidden fixed bottom-0 left-0 right-0 bg-white dark:bg-slate-900 border-t p-4 shadow-lg z-30">
            <div class="max-w-7xl mx-auto flex justify-between items-center">
                <p class="font-medium">Ready to review your selection?</p>
                <button type="button" onclick="document.getElementById('confirm-modal').classList.remove('hidden')" class="btn-primary">Review & Submit Vote</button>
            </div>
        </div>
    </form>

    <!-- Confirm Modal -->
    <div id="confirm-modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" data-modal>
        <div class="glass-card rounded-2xl p-8 max-w-md w-full">
            <h2 class="text-xl font-bold mb-4">Confirm Your Vote</h2>
            <p class="text-sm text-slate-600 mb-6">This action cannot be undone. Your vote will be encrypted and recorded permanently.</p>
            <p id="selected-name" class="font-semibold text-lg mb-6"></p>
            <div class="flex gap-4">
                <button type="button" onclick="document.getElementById('confirm-modal').classList.add('hidden')" class="btn-secondary flex-1">Cancel</button>
                <button type="submit" form="vote-form" class="btn-primary flex-1" onclick="showLoading(true)">Confirm Vote</button>
            </div>
        </div>
    </div>
</section>

<script>
document.getElementById('candidate-search')?.addEventListener('input', filterCandidates);
document.getElementById('party-filter')?.addEventListener('change', filterCandidates);
function filterCandidates() {
    const q = document.getElementById('candidate-search').value.toLowerCase();
    const party = document.getElementById('party-filter').value;
    document.querySelectorAll('.candidate-card').forEach(card => {
        const matchName = !q || card.dataset.name.includes(q);
        const matchParty = !party || card.dataset.party === party;
        card.style.display = matchName && matchParty ? '' : 'none';
    });
}
document.querySelectorAll('.candidate-card').forEach(card => {
    card.addEventListener('click', () => {
        document.getElementById('selected-name').textContent = card.querySelector('h3').textContent;
    });
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
