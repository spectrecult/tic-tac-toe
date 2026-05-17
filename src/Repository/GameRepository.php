<?php
namespace App\Repository;

use PDO;

class GameRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function saveMatch(int $p1Id, ?int $p2Id, int $boardSize, ?int $winnerId, string $mode): void {
        $stmt = $this->db->prepare("
            INSERT INTO game_history (player1_id, player2_id, board_size, winner_id, mode)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$p1Id, $p2Id, $boardSize, $winnerId, $mode]);
    }

    public function getRecentMatches(): array {
        $sql = "
            SELECT gh.id, p1.username as p1_name, p2.username as p2_name, gh.board_size, w.username as winner_name, gh.mode, gh.played_at
            FROM game_history gh
            JOIN players p1 ON gh.player1_id = p1.id
            LEFT JOIN players p2 ON gh.player2_id = p2.id
            LEFT JOIN players w ON gh.winner_id = w.id
            ORDER BY gh.played_at DESC LIMIT 10
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}