<?php
namespace App\AI;

use App\Core\Board;

class EasyBotStrategy implements AiStrategyInterface {
    public function makeMove(Board $board, string $botSymbol): int {
        $available = $board->getAvailableMoves();
        if (empty($available)) {
            return -1;
        }
        return $available[array_rand($available)];
    }
}