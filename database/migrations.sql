CREATE DATABASE IF NOT EXISTS tictactoe DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tictactoe;

DROP TABLE IF EXISTS game_history;
DROP TABLE IF EXISTS tournament_players;
DROP TABLE IF EXISTS tournaments;
DROP TABLE IF EXISTS players;

CREATE TABLE players (
                         id INT AUTO_INCREMENT PRIMARY KEY,
                         username VARCHAR(50) NOT NULL UNIQUE,
                         wins INT DEFAULT 0,
                         losses INT DEFAULT 0,
                         draws INT DEFAULT 0,
                         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tournaments (
                             id INT AUTO_INCREMENT PRIMARY KEY,
                             status VARCHAR(20) DEFAULT 'active',
                             winner_id INT NULL,
                             created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                             FOREIGN KEY (winner_id) REFERENCES players(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tournament_players (
                                    tournament_id INT NOT NULL,
                                    player_id INT NOT NULL,
                                    PRIMARY KEY (tournament_id, player_id),
                                    FOREIGN KEY (tournament_id) REFERENCES tournaments(id) ON DELETE CASCADE,
                                    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE game_history (
                              id INT AUTO_INCREMENT PRIMARY KEY,
                              player1_id INT NOT NULL,
                              player2_id INT NULL,
                              board_size INT NOT NULL,
                              winner_id INT NULL,
                              mode VARCHAR(20) NOT NULL,
                              played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                              FOREIGN KEY (player1_id) REFERENCES players(id) ON DELETE CASCADE,
                              FOREIGN KEY (player2_id) REFERENCES players(id) ON DELETE CASCADE,
                              FOREIGN KEY (winner_id) REFERENCES players(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO players (username, wins, losses, draws) VALUES ('EasyBot', 0, 0, 0);
INSERT INTO players (username, wins, losses, draws) VALUES ('HardBot', 0, 0, 0);