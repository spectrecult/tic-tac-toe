<?php
namespace App\Service;

use PDO;

class TournamentService {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function startTournament(array $playerIds): int {
        if (count($playerIds) < 2) return 0;

        $this->db->beginTransaction();
        $stmt = $this->db->prepare("INSERT INTO tournaments (status) VALUES ('active')");
        $stmt->execute();
        $tId = (int)$this->db->lastInsertId();

        $stmtMap = $this->db->prepare("INSERT INTO tournament_players (tournament_id, player_id) VALUES (?, ?)");
        foreach ($playerIds as $pId) {
            $stmtMap->execute([$tId, $pId]);
        }

        $this->db->commit();
        return $tId;
    }

    public function getActiveTournaments(): array {
        return $this->db->query("SELECT id, created_at FROM tournaments WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
    }
}