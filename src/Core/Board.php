<?php
namespace App\Core;

class Board {
    private array $cells;
    private int $size;
    private int $winCondition;

    public function __construct(int $size = 3, int $winCondition = 3) {
        $this->size = $size;
        $this->winCondition = $winCondition;
        $this->cells = array_fill(0, $size * $size, '');
    }

    public function getSize(): int {
        return $this->size;
    }

    public function getWinCondition(): int {
        return $this->winCondition;
    }

    public function setCell(int $index, string $symbol): bool {
        if ($index >= 0 && $index < ($this->size * $this->size) && $this->cells[$index] === '') {
            $this->cells[$index] = $symbol;
            return true;
        }
        return false;
    }

    public function clearCell(int $index): void {
        if (isset($this->cells[$index])) {
            $this->cells[$index] = '';
        }
    }

    public function getAvailableMoves(): array {
        $moves = [];
        foreach ($this->cells as $index => $value) {
            if ($value === '') {
                $moves[] = $index;
            }
        }
        return $moves;
    }

    public function isFull(): bool {
        return !in_array('', $this->cells, true);
    }

    public function checkWin(string $symbol): bool {
        return $this->checkRows($symbol) || $this->checkColumns($symbol) || $this->checkDiagonals($symbol);
    }

    private function checkRows(string $symbol): bool {
        for ($row = 0; $row < $this->size; $row++) {
            $count = 0;
            for ($col = 0; $col < $this->size; $col++) {
                if ($this->cells[$row * $this->size + $col] === $symbol) {
                    $count++;
                    if ($count === $this->winCondition) return true;
                } else {
                    $count = 0;
                }
            }
        }
        return false;
    }

    private function checkColumns(string $symbol): bool {
        for ($col = 0; $col < $this->size; $col++) {
            $count = 0;
            for ($row = 0; $row < $this->size; $row++) {
                if ($this->cells[$row * $this->size + $col] === $symbol) {
                    $count++;
                    if ($count === $this->winCondition) return true;
                } else {
                    $count = 0;
                }
            }
        }
        return false;
    }

    private function checkDiagonals(string $symbol): bool {
        for ($row = 0; $row <= $this->size - $this->winCondition; $row++) {
            for ($col = 0; $col <= $this->size - $this->winCondition; $col++) {
                if ($this->checkMainDiagonal($row, $col, $symbol) || $this->checkAntiDiagonal($row, $col, $symbol)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function checkMainDiagonal(int $startRow, int $startCol, string $symbol): bool {
        for ($i = 0; $i < $this->winCondition; $i++) {
            if ($this->cells[($startRow + $i) * $this->size + ($startCol + $i)] !== $symbol) {
                return false;
            }
        }
        return true;
    }

    private function checkAntiDiagonal(int $startRow, int $startCol, string $symbol): bool {
        for ($i = 0; $i < $this->winCondition; $i++) {
            if ($this->cells[($startRow + $i) * $this->size + ($startCol + $this->winCondition - 1 - $i)] !== $symbol) {
                return false;
            }
        }
        return true;
    }

    public function getState(): array {
        return $this->cells;
    }

    public function setState(array $state): void {
        if (count($state) === $this->size * $this->size) {
            $this->cells = $state;
        }
    }
}