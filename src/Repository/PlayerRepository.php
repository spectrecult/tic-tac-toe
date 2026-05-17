<?php
namespace App\Repository;

use App\Core\Player;
use PDO;

class PlayerRepository {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findOrCreate(string $username, string $symbol): Player {
        $stmt = $this->db->prepare("SELECT id, username FROM players WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            return new Player((int)$row['id'], $row['username'], $symbol);
        }

        $stmt = $this->db->prepare("INSERT INTO players (username) VALUES (?)");
        $stmt->execute([$username]);
        $id = (int)$this->db->lastInsertId();

        return new Player($id, $username, $symbol);
    }

    public function recordWin(int $playerId): void {
        $stmt = $this->db->prepare("UPDATE players SET wins = wins + 1 WHERE id = ?");
        $stmt->execute([$playerId]);
    }

    public function recordLoss(int $playerId): void {
        $stmt = $this->db->prepare("UPDATE players SET losses = losses + 1 WHERE id = ?");
        $stmt->execute([$playerId]);
    }

    public function recordDraw(int $playerId): void {
        $stmt = $this->db->prepare("UPDATE players SET draws = draws + 1 WHERE id = ?");
        $stmt->execute([$playerId]);
    }

    public function getLeaderboard(): array {
        $stmt = $this->db->query("SELECT username, wins, losses, draws FROM players ORDER BY wins DESC LIMIT 10");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}