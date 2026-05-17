<?php
namespace App\Service;

use App\Core\Game;
use App\Patterns\GameStateFactory;

class AiEngineService {

    public function findBestMove(Game $game, string $difficulty): int {
        $board = $game->getBoard();
        $cells = $board->getState();
        $availableMoves = [];

        foreach ($cells as $idx => $val) {
            if ($val === '') {
                $availableMoves[] = $idx;
            }
        }

        if (empty($availableMoves)) {
            return -1;
        }

        if ($difficulty === 'easy') {
            return $availableMoves[array_rand($availableMoves)];
        }

        $bestScore = -INF;
        $bestMove = $availableMoves[0];
        $aiSymbol = $game->getCurrentPlayer()->getSymbol();
        $opponentSymbol = ($aiSymbol === 'X') ? 'O' : 'X';

        foreach ($availableMoves as $move) {
            $cells[$move] = $aiSymbol;
            $score = $this->minimax($cells, $game->getBoardSize(), $game->getWinCondition(), 0, false, -INF, INF, $aiSymbol, $opponentSymbol);
            $cells[$move] = '';

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMove = $move;
            }
        }

        return $bestMove;
    }

    private function minimax(array &$cells, int $size, int $winCond, int $depth, bool $isMaximizing, float $alpha, float $beta, string $ai, string $opp): float {
        $status = $this->evaluateBoard($cells, $size, $winCond);

        if ($status === $ai) return 100 - $depth;
        if ($status === $opp) return $depth - 100;
        if ($status === 'draw' || $depth >= 4) return 0;

        $availableMoves = [];
        foreach ($cells as $idx => $val) {
            if ($val === '') $availableMoves[] = $idx;
        }

        if ($isMaximizing) {
            $maxEval = -INF;
            foreach ($availableMoves as $move) {
                $cells[$move] = $ai;
                $eval = $this->minimax($cells, $size, $winCond, $depth + 1, false, $alpha, $beta, $ai, $opp);
                $cells[$move] = '';
                $maxEval = max($maxEval, $eval);
                $alpha = max($alpha, $eval);
                if ($beta <= $alpha) break;
            }
            return $maxEval;
        } else {
            $minEval = INF;
            foreach ($availableMoves as $move) {
                $cells[$move] = $opp;
                $eval = $this->minimax($cells, $size, $winCond, $depth + 1, true, $alpha, $beta, $ai, $opp);
                $cells[$move] = '';
                $minEval = min($minEval, $eval);
                $beta = min($beta, $eval);
                if ($beta <= $alpha) break;
            }
            return $minEval;
        }
    }

    private function evaluateBoard(array &$cells, int $size, int $winCond): string {
        $lines = [];

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - $winCond; $c++) {
                $line = [];
                for ($i = 0; $i < $winCond; $i++) {
                    $line[] = $cells[$r * $size + ($c + $i)];
                }
                $lines[] = $line;
            }
        }

        for ($c = 0; $c < $size; $c++) {
            for ($r = 0; $r <= $size - $winCond; $r++) {
                $line = [];
                for ($i = 0; $i < $winCond; $i++) {
                    $line[] = $cells[($r + $i) * $size + $c];
                }
                $lines[] = $line;
            }
        }

        for ($r = 0; $r <= $size - $winCond; $r++) {
            for ($c = 0; $c <= $size - $winCond; $c++) {
                $line1 = [];
                $line2 = [];
                for ($i = 0; $i < $winCond; $i++) {
                    $line1[] = $cells[($r + $i) * $size + ($c + $i)];
                    $line2[] = $cells[($r + $i) * $size + ($c + $winCond - 1 - $i)];
                }
                $lines[] = $line1;
                $lines[] = $line2;
            }
        }

        foreach ($lines as $line) {
            $first = $line[0];
            if ($first !== '') {
                $match = true;
                foreach ($line as $cell) {
                    if ($cell !== $first) {
                        $match = false;
                        break;
                    }
                }
                if ($match) return $first;
            }
        }

        foreach ($cells as $cell) {
            if ($cell === '') return 'active';
        }

        return 'draw';
    }
}