<?php
namespace App\AI;

use App\Core\Board;

interface AiStrategyInterface {
    public function makeMove(Board $board, string $botSymbol): int;
}