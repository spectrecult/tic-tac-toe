<?php
namespace App\Patterns;

class GameHistoryCaretaker {
    private array $mementos = [];

    public function save(GameMemento $memento): void {
        $this->mementos[] = $memento;
    }

    public function rollback(): ?GameMemento {
        if (empty($this->mementos)) {
            return null;
        }
        return array_pop($this->mementos);
    }

    public function clear(): void {
        $this->mementos = [];
    }

    public function getHistoryCount(): int {
        return count($this->mementos);
    }
}