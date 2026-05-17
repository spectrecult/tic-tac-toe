<?php
namespace App\Repository;

use PDO;
use App\Core\Tournament;
use App\Core\Player;

class TournamentRepository {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function create(string $name, array $playerIds): Tournament {
        $stmt = $this->pdo->prepare("INSERT INTO tournaments (name, status) VALUES (?, 'active')");
        $stmt->execute([$name]);
        $tournamentId = (int)$this->getPDO()->lastInsertId();

        $stmtPlayer = $this->pdo->prepare("INSERT INTO tournament_players (tournament_id, player_id) VALUES (?, ?)");
        foreach ($playerIds as $pId) {
            $stmtPlayer->execute([$tournamentId, $pId]);
        }

        $tournament = new Tournament($tournamentId, $name);
        return $tournament;
    }

    public function saveBracket(int $tournamentId, array $bracket): void {
        $data = json_encode($bracket);
        $stmt = $this->pdo->prepare("UPDATE tournaments SET bracket_data = ? WHERE id = ?");
        $stmt->execute([$data, $tournamentId]);
    }

    public function find(int $id, array $allPlayersMapping): ?Tournament {
        $stmt = $this->pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;

        $tournament = new Tournament((int)$row['id'], $row['name'], $row['status'], $row['winner_id'] ? (int)$row['winner_id'] : null);

        if (!empty($row['bracket_data'])) {
            $tournament->setBracket(json_decode($row['bracket_data'], true));
        }

        $stmtP = $this->pdo->prepare("SELECT player_id FROM tournament_players WHERE tournament_id = ?");
        $stmtP->execute([$id]);
        $pRows = $stmtP->fetchAll();

        $tPlayers = [];
        foreach ($pRows as $pRow) {
            $pId = (int)$pRow['player_id'];
            if (isset($allPlayersMapping[$pId])) {
                $tPlayers[] = $allPlayersMapping[$pId];
            }
        }
        $tournament->setPlayers($tPlayers);

        return $tournament;
    }

    public function updateWinner(int $tournamentId, int $winnerId): void {
        $stmt = $this->pdo->prepare("UPDATE tournaments SET winner_id = ?, status = 'completed' WHERE id = ?");
        $stmt->execute([$winnerId, $tournamentId]);
    }

    public function getRecentTournaments(): array {
        $stmt = $this->pdo->query("SELECT t.*, p.username as winner_name FROM tournaments t LEFT JOIN players p ON t.winner_id = p.id ORDER BY t.id DESC LIMIT 5");
        return $stmt->fetchAll();
    }

    private function getPDO(): PDO {
        return $this->pdo;
    }
}