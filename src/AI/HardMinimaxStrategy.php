<?php
namespace App\AI;

use App\Core\Board;

class HardMinimaxStrategy implements AiStrategyInterface {
    public function makeMove(Board $board, string $botSymbol): int {
        if ($board->getSize() > 3) {
            return $this->makeHeuristicMove($board, $botSymbol);
        }

        $bestScore = -INF;
        $bestMove = -1;
        $availableMoves = $board->getAvailableMoves();

        foreach ($availableMoves as $move) {
            $board->setCell($move, $botSymbol);
            $score = $this->minimax($board, 0, false, $botSymbol, $this->getOpponentSymbol($botSymbol));
            $board->clearCell($move);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMove = $move;
            }
        }
        return $bestMove;
    }

    private function minimax(Board $board, int $depth, bool $isMaximizing, string $bot, string $human): int {
        if ($board->checkWin($bot)) return 10 - $depth;
        if ($board->checkWin($human)) return $depth - 10;
        if ($board->isFull()) return 0;

        if ($isMaximizing) {
            $bestScore = -INF;
            foreach ($board->getAvailableMoves() as $move) {
                $board->setCell($move, $bot);
                $score = $this->minimax($board, $depth + 1, false, $bot, $human);
                $board->clearCell($move);
                $bestScore = max($score, $bestScore);
            }
            return $bestScore;
        } else {
            $bestScore = INF;
            foreach ($board->getAvailableMoves() as $move) {
                $board->setCell($move, $human);
                $score = $this->minimax($board, $depth + 1, true, $bot, $human);
                $board->clearCell($move);
                $bestScore = min($score, $bestScore);
            }
            return $bestScore;
        }
    }

    private function makeHeuristicMove(Board $board, string $botSymbol): int {
        $available = $board->getAvailableMoves();
        $human = $this->getOpponentSymbol($botSymbol);

        foreach ($available as $move) {
            $board->setCell($move, $botSymbol);
            if ($board->checkWin($botSymbol)) {
                $board->clearCell($move);
                return $move;
            }
            $board->clearCell($move);
        }

        foreach ($available as $move) {
            $board->setCell($move, $human);
            if ($board->checkWin($human)) {
                $board->clearCell($move);
                return $move;
            }
            $board->clearCell($move);
        }

        return $available[array_rand($available)];
    }

    private function getOpponentSymbol(string $botSymbol): string {
        return $botSymbol === 'X' ? 'O' : 'X';
    }
}