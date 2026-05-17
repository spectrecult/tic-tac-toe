<?php
namespace App\Core;

use App\AI\AiStrategyInterface;

class Game {
    private Board $board;
    private Player $player1;
    private ?Player $player2;
    private int $currentPlayerIndex;
    private string $mode;
    private ?AiStrategyInterface $aiStrategy;
    private string $status;
    private ?Player $winner;

    public function __construct(Board $board, Player $player1, ?Player $player2, string $mode, ?AiStrategyInterface $aiStrategy = null) {
        $this->board = $board;
        $this->player1 = $player1;
        $this->player2 = $player2;
        $this->mode = $mode;
        $this->aiStrategy = $aiStrategy;
        $this->currentPlayerIndex = 0;
        $this->status = 'active';
        $this->winner = null;
    }

    public function getBoard(): Board {
        return $this->board;
    }

    public function getPlayer1(): Player {
        return $this->player1;
    }

    public function getPlayer2(): ?Player {
        return $this->player2;
    }

    public function getCurrentPlayer(): Player {
        return $this->currentPlayerIndex === 0 ? $this->player1 : $this->player2;
    }

    public function getMode(): string {
        return $this->mode;
    }

    public function getStatus(): string {
        return $this->status;
    }

    public function getWinner(): ?Player {
        return $this->winner;
    }

    public function playTurn(int $index): bool {
        if ($this->status !== 'active') {
            return false;
        }

        $activePlayer = $this->getCurrentPlayer();
        if (!$this->board->setCell($index, $activePlayer->getSymbol())) {
            return false;
        }

        if ($this->board->checkWin($activePlayer->getSymbol())) {
            $this->status = 'won';
            $this->winner = $activePlayer;
            return true;
        }

        if ($this->board->isFull()) {
            $this->status = 'draw';
            return true;
        }

        $this->switchPlayer();

        if ($this->mode === 'ai' && $this->status === 'active') {
            $this->executeAiMove();
        }

        return true;
    }

    private function switchPlayer(): void {
        $this->currentPlayerIndex = $this->currentPlayerIndex === 0 ? 1 : 0;
    }

    private function executeAiMove(): void {
        if (!$this->aiStrategy || !$this->player2) {
            return;
        }

        $aiMove = $this->aiStrategy->makeMove($this->board, $this->player2->getSymbol());
        if ($aiMove !== -1) {
            $this->board->setCell($aiMove, $this->player2->getSymbol());

            if ($this->board->checkWin($this->player2->getSymbol())) {
                $this->status = 'won';
                $this->winner = $this->player2;
                return;
            }

            if ($this->board->isFull()) {
                $this->status = 'draw';
                return;
            }

            $this->switchPlayer();
        }
    }

    public function setCurrentPlayerIndex(int $index): void {
        $this->currentPlayerIndex = $index;
    }

    public function setStatus(string $status): void {
        $this->status = $status;
    }

    public function setWinner(?Player $winner): void {
        $this->winner = $winner;
    }
}