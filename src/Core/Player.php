<?php
namespace App\Core;

class Player {
    private int $id;
    private string $username;
    private string $symbol;

    public function __construct(int $id, string $username, string $symbol) {
        $this->id = $id;
        $this->username = $username;
        $this->symbol = $symbol;
    }

    public function getId(): int {
        return $this->id;
    }

    public function getUsername(): string {
        return $this->username;
    }

    public function getSymbol(): string {
        return $this->symbol;
    }
}