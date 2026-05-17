<?php
namespace App\Patterns;

use App\Core\Game;
use App\Core\Board;
use App\Core\Player;
use App\AI\EasyBotStrategy;
use App\AI\HardMinimaxStrategy;

class GameStateFactory {
    public static function build(array $data, Player $p1, ?Player $p2): Game {
        $boardSize = (int)($data['board_size'] ?? 3);
        $winCond = (int)($data['win_condition'] ?? 3);
        $board = new Board($boardSize, $winCond);

        if (isset($data['board_state']) && is_array($data['board_state'])) {
            $board->setState($data['board_state']);
        }

        $mode = $data['mode'] ?? 'pvp';
        $aiStrategy = null;

        if ($mode === 'ai') {
            $diff = $data['difficulty'] ?? 'easy';
            $aiStrategy = ($diff === 'hard') ? new HardMinimaxStrategy() : new EasyBotStrategy();
        }

        $game = new Game($board, $p1, $p2, $mode, $aiStrategy);

        if (isset($data['current_player_index'])) {
            $game->setCurrentPlayerIndex((int)$data['current_player_index']);
        }
        if (isset($data['status'])) {
            $game->setStatus($data['status']);
        }
        if (isset($data['winner_side'])) {
            if ($data['winner_side'] === 1) $game->setWinner($p1);
            if ($data['winner_side'] === 2) $game->setWinner($p2);
        }

        return $game;
    }
}