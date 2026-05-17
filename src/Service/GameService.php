<?php
namespace App\Service;

use App\Core\Game;
use App\Repository\PlayerRepository;
use App\Repository\GameRepository;
use App\Patterns\GameMemento;

class GameService {
    private PlayerRepository $playerRepo;
    private GameRepository $gameRepo;

    public function __construct(PlayerRepository $playerRepo, GameRepository $gameRepo) {
        $this->playerRepo = $playerRepo;
        $this->gameRepo = $gameRepo;
    }

    public function handleGameEnd(Game $game): void {
        $p1 = $game->getPlayer1();
        $p2 = $game->getPlayer2();
        $winner = $game->getWinner();
        $status = $game->getStatus();

        $p2Id = $p2 ? $p2->getId() : null;
        $winnerId = $winner ? $winner->getId() : null;

        $this->gameRepo->saveMatch($p1->getId(), $p2Id, $game->getBoard()->getSize(), $winnerId, $game->getMode());

        if ($status === 'won' && $winner) {
            $this->playerRepo->recordWin($winner->getId());
            if ($winner->getId() === $p1->getId() && $p2) {
                $this->playerRepo->recordLoss($p2->getId());
            } elseif ($p2 && $winner->getId() === $p2->getId()) {
                $this->playerRepo->recordLoss($p1->getId());
            }
        } elseif ($status === 'draw') {
            $this->playerRepo->recordDraw($p1->getId());
            if ($p2) {
                $this->playerRepo->recordDraw($p2->getId());
            }
        }
    }

    public function createMemento(Game $game): GameMemento {
        $winnerId = $game->getWinner() ? $game->getWinner()->getId() : null;
        $activeIdx = $game->getCurrentPlayer()->getSymbol() === $game->getPlayer1()->getSymbol() ? 0 : 1;

        return new GameMemento(
            $game->getBoard()->getState(),
            $activeIdx,
            $game->getStatus(),
            $winnerId
        );
    }

    public function restoreFromMemento(Game $game, GameMemento $memento): void {
        $game->getBoard()->setState($memento->getBoardState());
        $game->setCurrentPlayerIndex($memento->getCurrentPlayerIndex());
        $game->setStatus($memento->getStatus());

        $wId = $memento->getWinnerId();
        if ($wId === null) {
            $game->setWinner(null);
        } else {
            if ($game->getPlayer1()->getId() === $wId) $game->setWinner($game->getPlayer1());
            if ($game->getPlayer2() && $game->getPlayer2()->getId() === $wId) $game->setWinner($game->getPlayer2());
        }
    }
}