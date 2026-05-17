<?php
namespace App\Patterns;

class GameMemento {
    private array $boardState;
    private int $currentPlayerIndex;
    private string $status;
    private ?int $winnerId;

    public function __construct(array $boardState, int $currentPlayerIndex, string $status, ?int $winnerId) {
        $this->boardState = $boardState;
        $this->currentPlayerIndex = $currentPlayerIndex;
        $this->status = $status;
        $this->winnerId = $winnerId;
    }

    public function getBoardState(): array {
        return $this->boardState;
    }

    public function getCurrentPlayerIndex(): int {
        return $this->currentPlayerIndex;
    }

    public function getStatus(): string {
        return $this->status;
    }

    public function getWinnerId(): ?int {
        return $this->winnerId;
    }
}