<?php
namespace App\Core;

class Tournament {
    private ?int $id;
    private string $name;
    private array $players = [];
    private array $bracket = [];
    private string $status;
    private ?int $winnerId;

    public function __construct(?int $id, string $name, string $status = 'active', ?int $winnerId = null) {
        $this->id = $id;
        $this->name = $name;
        $this->status = $status;
        $this->winnerId = $winnerId;
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getStatus(): string { return $this->status; }
    public function getWinnerId(): ?int { return $this->winnerId; }
    public function getPlayers(): array { return $this->players; }
    public function getBracket(): array { return $this->bracket; }

    public function setPlayers(array $players): void { $this->players = $players; }
    public function setBracket(array $bracket): void { $this->bracket = $bracket; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setWinnerId(?int $winnerId): void { $this->winnerId = $winnerId; }

    public function initializeBracket(): void {
        if (count($this->players) < 4) return;

        $this->bracket = [
            'semi1' => ['p1' => $this->players[0], 'p2' => $this->players[1], 'winner' => null, 'match_id' => null],
            'semi2' => ['p1' => $this->players[2], 'p2' => $this->players[3], 'winner' => null, 'match_id' => null],
            'final' => ['p1' => null, 'p2' => null, 'winner' => null, 'match_id' => null]
        ];
    }
}