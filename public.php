<?php
/**
 * Public API simulation - election transparency
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$endpoint = $_GET['endpoint'] ?? 'status';

switch ($endpoint) {
    case 'status':
        $election = getElectionSettings();
        jsonResponse([
            'election' => $election['election_name'] ?? null,
            'status' => $election['status'] ?? null,
            'active' => isElectionActive(),
        ]);
    case 'results':
        $results = VoteManager::getResults();
        jsonResponse(['success' => true, 'data' => $results]);
    case 'turnout':
        jsonResponse(['success' => true, 'data' => getVoteStats()]);
    default:
        jsonResponse(['error' => 'Unknown endpoint'], 404);
}
