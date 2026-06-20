<?php
/**
 * Secure vote casting and results management
 */

declare(strict_types=1);

class VoteManager
{
    public static function castVote(int $voterId, int $candidateId, int $electionId = 1): array
    {
        $check = Auth::canVote($voterId);
        if (!$check['allowed']) {
            if (($check['reason'] ?? '') === 'already_voted') {
                return ['success' => false, 'already_voted' => true, 'message' => 'You Have Already Voted'];
            }
            return ['success' => false, 'error' => $check['reason'] ?? 'Cannot vote'];
        }

        $db = db();
        $db->begin_transaction();

        try {
            $stmt = $db->prepare('SELECT id FROM votes WHERE voter_id = ? FOR UPDATE');
            $stmt->bind_param('i', $voterId);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $db->rollback();
                return ['success' => false, 'already_voted' => true, 'message' => 'You Have Already Voted'];
            }

            $stmt = $db->prepare('SELECT id, full_name FROM candidates WHERE id = ? AND is_active = 1');
            $stmt->bind_param('i', $candidateId);
            $stmt->execute();
            $candidate = $stmt->get_result()->fetch_assoc();
            if (!$candidate) {
                $db->rollback();
                return ['success' => false, 'error' => 'Invalid candidate.'];
            }

            $voter = $check['voter'];
            $voteUuid = generateUuid();
            $receiptCode = generateReceiptCode();
            $ip = Security::getClientIp();
            $fp = Security::getDeviceFingerprint();
            $regionId = $voter['region_id'] ?? null;

            $ballotData = json_encode([
                'vote_uuid' => $voteUuid,
                'candidate_id' => $candidateId,
                'election_id' => $electionId,
                'timestamp' => date('c'),
            ]);
            $encrypted = Security::encryptVoteData($ballotData);

            $prevHash = $db->query('SELECT transaction_hash FROM votes ORDER BY id DESC LIMIT 1')->fetch_assoc()['transaction_hash'] ?? null;
            $txHash = Security::generateTransactionHash($encrypted, $prevHash);

            $stmt = $db->prepare('INSERT INTO votes (vote_uuid, voter_id, candidate_id, election_id, encrypted_ballot, transaction_hash, previous_hash, ip_address, device_fingerprint, region_id, receipt_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('siiisssssis', $voteUuid, $voterId, $candidateId, $electionId, $encrypted, $txHash, $prevHash, $ip, $fp, $regionId, $receiptCode);
            $stmt->execute();

            $upd = $db->prepare('UPDATE voters SET has_voted = 1, voted_at = NOW(), vote_locked = 1 WHERE id = ?');
            $upd->bind_param('i', $voterId);
            $upd->execute();

            $voteUpdate = $db->prepare('UPDATE candidates SET vote_count = vote_count + 1 WHERE id = ?');
            $voteUpdate->bind_param('i', $candidateId);
            $voteUpdate->execute();
            self::updateResultsCache($candidateId, $electionId, $regionId);

            $db->commit();

            simulateEmail($voter['email'], 'Vote Confirmation Receipt', "Receipt: $receiptCode\nTransaction: $txHash\nThank you for voting.");

            Security::logAudit('vote_cast', 'voter', $voterId, 'vote', (int)$db->insert_id, [
                'receipt' => $receiptCode,
                'tx_hash' => $txHash,
            ], 'info');

            return [
                'success' => true,
                'receipt_code' => $receiptCode,
                'transaction_hash' => $txHash,
                'vote_uuid' => $voteUuid,
            ];
        } catch (Exception $e) {
            $db->rollback();
            Security::logAudit('vote_failed', 'voter', $voterId, null, null, ['error' => $e->getMessage()], 'critical');
            return ['success' => false, 'error' => 'Vote could not be recorded. Please try again.'];
        }
    }

    public static function getResults(int $electionId = 1): array
    {
        $db = db();
        $stmt = $db->prepare('
            SELECT c.id, c.full_name, c.photo_path, c.vote_count, p.name as party_name, p.acronym, p.color_hex, p.logo_path
            FROM candidates c
            LEFT JOIN political_parties p ON c.party_id = p.id
            WHERE c.election_id = ? AND c.is_active = 1
            ORDER BY c.vote_count DESC
        ');
        $stmt->bind_param('i', $electionId);
        $stmt->execute();
        $candidates = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $total = array_sum(array_column($candidates, 'vote_count'));
        foreach ($candidates as &$c) {
            $c['percentage'] = $total > 0 ? round(($c['vote_count'] / $total) * 100, 2) : 0;
        }

        return ['candidates' => $candidates, 'total_votes' => $total, 'stats' => getVoteStats()];
    }

    public static function getRegionalResults(int $electionId = 1): array
    {
        $db = db();
        $sql = '
            SELECT r.id, r.name, r.state_province, c.id as candidate_id, c.full_name, COUNT(v.id) as votes
            FROM regions r
            CROSS JOIN candidates c
            LEFT JOIN votes v ON v.region_id = r.id AND v.candidate_id = c.id
            WHERE c.election_id = ? AND c.is_active = 1
            GROUP BY r.id, c.id
            ORDER BY r.name, votes DESC
        ';
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $electionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    private static function updateResultsCache(int $candidateId, int $electionId, ?int $regionId): void
    {
        $db = db();
        $stmt = $db->prepare('INSERT INTO election_results (election_id, candidate_id, region_id, vote_count) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE vote_count = vote_count + 1');
        $stmt->bind_param('iii', $electionId, $candidateId, $regionId);
        $stmt->execute();
    }
}
