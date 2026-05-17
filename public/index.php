<?php
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/../src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) return;
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) require_once $file;
});

use App\Repository\PlayerRepository;
use App\Repository\GameRepository;
use App\Repository\TournamentRepository;
use App\Service\GameService;
use App\Service\AiEngineService;
use App\Patterns\GameStateFactory;
use App\Patterns\GameHistoryCaretaker;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfig = require __DIR__ . '/../config/database.php';
try {
    $dsn = "mysql:host={$dbConfig['host']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database Connection Failure.");
}

$playerRepo = new PlayerRepository($pdo);
$gameRepo = new GameRepository($pdo);
$tournamentRepo = new TournamentRepository($pdo);
$gameService = new GameService($playerRepo, $gameRepo);
$aiEngine = new AiEngineService();

if (!isset($_SESSION['caretaker'])) {
    $_SESSION['caretaker'] = new GameHistoryCaretaker();
}
$caretaker = $_SESSION['caretaker'];

$action = $_GET['action'] ?? 'menu';

if ($action === 'setup') {
    $mode = $_POST['mode'] ?? 'pvp';
    $size = (int)($_POST['size'] ?? 3);
    $winCond = $size === 3 ? 3 : 4;

    if ($mode === 'tournament') {
        $tName = trim($_POST['t_name'] ?? 'Epic Tournament');
        if ($tName === '') $tName = 'Epic Tournament';

        $pIds = [];
        $pNames = [];
        for ($i = 1; $i <= 4; $i++) {
            $name = trim($_POST["t_p{$i}"] ?? "Competitor {$i}");
            if ($name === '') $name = "Competitor {$i}";
            $pObj = $playerRepo->findOrCreate($name, 'X');
            $pIds[] = $pObj->getId();
            $pNames[$pObj->getId()] = $name;
        }

        $tournament = $tournamentRepo->create($tName, $pIds);

        $playersList = [];
        foreach ($pIds as $id) {
            $playersList[] = ['id' => $id, 'name' => $pNames[$id]];
        }
        $tournament->setPlayers($playersList);
        $tournament->initializeBracket();
        $tournamentRepo->saveBracket($tournament->getId(), $tournament->getBracket());

        $_SESSION['tournament_id'] = $tournament->getId();
        header('Location: index.php?action=tournament_bracket');
        exit;
    }

    $p1Name = trim($_POST['p1_name'] ?? 'Player 1');
    if ($p1Name === '') $p1Name = 'Player 1';
    $p1 = $playerRepo->findOrCreate($p1Name, 'X');

    if ($mode === 'ai') {
        $diff = $_POST['difficulty'] ?? 'easy';
        $p2Name = ($diff === 'hard') ? 'HardBot' : 'EasyBot';
        $p2 = $playerRepo->findOrCreate($p2Name, 'O');
    } else {
        $p2Name = trim($_POST['p2_name'] ?? 'Player 2');
        if ($p2Name === '') $p2Name = 'Player 2';
        $p2 = $playerRepo->findOrCreate($p2Name, 'O');
    }

    $_SESSION['game_data'] = [
        'board_size' => $size,
        'win_condition' => $winCond,
        'mode' => $mode,
        'difficulty' => $_POST['difficulty'] ?? 'easy',
        'p1_id' => $p1->getId(),
        'p1_name' => $p1->getUsername(),
        'p2_id' => $p2->getId(),
        'p2_name' => $p2->getUsername(),
        'board_state' => array_fill(0, $size * $size, ''),
        'current_player_index' => 0,
        'status' => 'active',
        'winner_side' => null
    ];

    $caretaker->clear();
    header('Location: index.php?action=play');
    exit;
}

if ($action === 'tournament_bracket') {
    if (!isset($_SESSION['tournament_id'])) {
        header('Location: index.php');
        exit;
    }

    $allP = [];
    foreach ($playerRepo->getLeaderboard() as $ld) {
        $pId = $ld['id'] ?? $ld['player_id'] ?? null;
        $pName = $ld['username'] ?? $ld['name'] ?? 'Unknown';
        if ($pId !== null) {
            $allP[$pId] = ['id' => $pId, 'name' => $pName];
        }
    }

    $tournament = $tournamentRepo->find($_SESSION['tournament_id'], $allP);
    if (!$tournament) {
        header('Location: index.php');
        exit;
    }

    if (isset($_GET['launch_match'])) {
        $matchKey = $_GET['launch_match'];
        $bracket = $tournament->getBracket();
        $mInfo = $bracket[$matchKey];

        $_SESSION['active_tournament_match_key'] = $matchKey;
        $_SESSION['game_data'] = [
            'board_size' => 3,
            'win_condition' => 3,
            'mode' => 'pvp',
            'difficulty' => 'easy',
            'p1_id' => $mInfo['p1']['id'],
            'p1_name' => $mInfo['p1']['name'],
            'p2_id' => $mInfo['p2']['id'],
            'p2_name' => $mInfo['p2']['name'],
            'board_state' => array_fill(0, 9, ''),
            'current_player_index' => 0,
            'status' => 'active',
            'winner_side' => null
        ];
        $caretaker->clear();
        header('Location: index.php?action=play');
        exit;
    }
}

if ($action === 'play') {
    if (!isset($_SESSION['game_data'])) {
        header('Location: index.php');
        exit;
    }

    $gData = $_SESSION['game_data'];
    $p1 = new App\Core\Player($gData['p1_id'], $gData['p1_name'], 'X');
    $p2 = new App\Core\Player($gData['p2_id'], $gData['p2_name'], 'O');

    $game = GameStateFactory::build($gData, $p1, $p2);

    if ($gData['status'] === 'active' && $gData['mode'] === 'ai' && $gData['current_player_index'] === 1) {
        $aiMove = $aiEngine->findBestMove($game, $gData['difficulty']);
        if ($aiMove !== -1) {
            header("Location: index.php?action=play&move={$aiMove}");
            exit;
        }
    }

    if (isset($_GET['move'])) {
        $moveIdx = (int)$_GET['move'];
        $caretaker->save($gameService->createMemento($game));

        if ($game->playTurn($moveIdx)) {
            $_SESSION['game_data']['board_state'] = $game->getBoard()->getState();
            $_SESSION['game_data']['current_player_index'] = $game->getCurrentPlayer()->getSymbol() === 'X' ? 0 : 1;
            $_SESSION['game_data']['status'] = $game->getStatus();

            if ($game->getStatus() !== 'active') {
                if ($game->getStatus() === 'won' && $game->getWinner()) {
                    $_SESSION['game_data']['winner_side'] = ($game->getWinner()->getId() === $p1->getId()) ? 1 : 2;
                }
                $gameService->handleGameEnd($game);

                if (isset($_SESSION['active_tournament_match_key']) && isset($_SESSION['tournament_id'])) {
                    $matchKey = $_SESSION['active_tournament_match_key'];

                    $allP = [];
                    foreach ($playerRepo->getLeaderboard() as $ld) {
                        $pId = $ld['id'] ?? $ld['player_id'] ?? null;
                        $pName = $ld['username'] ?? $ld['name'] ?? 'Unknown';
                        if ($pId !== null) {
                            $allP[$pId] = ['id' => $pId, 'name' => $pName];
                        }
                    }
                    $tournament = $tournamentRepo->find($_SESSION['tournament_id'], $allP);
                    $bracket = $tournament->getBracket();

                    $winnerData = null;
                    if ($game->getStatus() === 'won' && $game->getWinner()) {
                        $wObj = $game->getWinner();
                        $winnerData = ['id' => $wObj->getId(), 'name' => $wObj->getUsername()];
                    } else {
                        $winnerData = ['id' => $p1->getId(), 'name' => $p1->getUsername()];
                    }

                    $bracket[$matchKey]['winner'] = $winnerData;

                    if ($matchKey === 'semi1') {
                        $bracket['final']['p1'] = $winnerData;
                    } elseif ($matchKey === 'semi2') {
                        $bracket['final']['p2'] = $winnerData;
                    } elseif ($matchKey === 'final') {
                        $tournament->setWinnerId($winnerData['id']);
                        $tournament->setStatus('completed');
                        $tournamentRepo->updateWinner($tournament->getId(), $winnerData['id']);
                    }

                    $tournamentRepo->saveBracket($tournament->getId(), $bracket);
                    unset($_SESSION['active_tournament_match_key']);
                }
            }
        }
        header('Location: index.php?action=play');
        exit;
    }

    if (isset($_GET['undo'])) {
        $memento = $caretaker->rollback();
        if ($memento) {
            $gameService->restoreFromMemento($game, $memento);
            $_SESSION['game_data']['board_state'] = $game->getBoard()->getState();
            $_SESSION['game_data']['current_player_index'] = $memento->getCurrentPlayerIndex();
            $_SESSION['game_data']['status'] = $game->getStatus();
            $_SESSION['game_data']['winner_side'] = null;
        }
        header('Location: index.php?action=play');
        exit;
    }
}

$leaderboard = $playerRepo->getLeaderboard();
$recentMatches = $gameRepo->getRecentMatches();
$recentTournaments = $tournamentRepo->getRecentTournaments();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Tic-Tac-Toe Arena</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <?php if ($action === 'menu'): ?>
        <h1>Tic-Tac-Toe Suite</h1>

        <div class="menu-layout" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <div style="background: #222; padding: 20px; border-radius: 8px;">
                <h2>Швидкий матч</h2>
                <form action="index.php?action=setup" method="post" class="setup-form">
                    <input type="hidden" name="mode" id="modeField" value="pvp">
                    <div class="form-group">
                        <label>Тип суперника</label>
                        <select id="quickModeSelect" onchange="toggleQuickMode()">
                            <option value="pvp">Гравець проти Гравця</option>
                            <option value="ai">Гравець проти ШІ</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Розмір поля</label>
                        <select name="size">
                            <option value="3">Класичне (3x3)</option>
                            <option value="5">Розширене (5x5)</option>
                            <option value="10">Гігантське (10x10)</option>
                        </select>
                    </div>
                    <div class="form-group" id="quickDiffGroup" style="display:none;">
                        <label>Складність ШІ</label>
                        <select name="difficulty">
                            <option value="easy">Легка</option>
                            <option value="hard">Експерт (Minimax)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Ім'я Гравця 1 (X)</label>
                        <input type="text" name="p1_name" value="Гравець 1">
                    </div>
                    <div class="form-group" id="quickP2Group">
                        <label>Ім'я Гравця 2 (O)</label>
                        <input type="text" name="p2_name" value="Grad 2">
                    </div>
                    <button type="submit" class="btn">Запустити Арену</button>
                </form>
            </div>

            <div style="background: #222; padding: 20px; border-radius: 8px;">
                <h2>Новий Турнір (4 гравці)</h2>
                <form action="index.php?action=setup" method="post">
                    <input type="hidden" name="mode" value="tournament">
                    <div class="form-group">
                        <label>Назва Турніру</label>
                        <input type="text" name="t_name" value="Кубок Чемпіонів" required>
                    </div>
                    <div class="form-group"><label>Учасник 1</label><input type="text" name="t_p1" value="Альфа" required></div>
                    <div class="form-group"><label>Учасник 2</label><input type="text" name="t_p2" value="Бета" required></div>
                    <div class="form-group"><label>Учасник 3</label><input type="text" name="t_p3" value="Гамма" required></div>
                    <div class="form-group"><label>Учасник 4</label><input type="text" name="t_p4" value="Дельта" required></div>
                    <button type="submit" class="btn" style="background: #f1c40f; color: #000;">Створити Турнір</button>
                </form>
            </div>
        </div>

        <div class="stats-panel" style="margin-bottom: 30px;">
            <h2>Топ Гравців</h2>
            <table>
                <thead><tr><th>Гравець</th><th>В</th><th>П</th><th>Н</th></tr></thead>
                <tbody>
                <?php foreach ($leaderboard as $u): ?>
                    <tr><td><?=htmlspecialchars($u['username'])?></td><td><?=$u['wins']?></td><td><?=$u['losses']?></td><td><?=$u['draws']?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h2 style="margin-top:30px;">Останні турніри</h2>
        <table class="history-table" style="margin-bottom:20px;">
            <thead><tr><th>ID</th><th>Назва турніру</th><th>Статус</th><th>Переможець</th></tr></thead>
            <tbody>
            <?php foreach ($recentTournaments as $t): ?>
                <tr>
                    <td><?=$t['id']?></td>
                    <td><?=htmlspecialchars($t['name'])?></td>
                    <td><?=strtoupper($t['status'])?></td>
                    <td><?=$t['winner_name'] ? htmlspecialchars($t['winner_name']) : 'В процесі'?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Останні ігри</h2>
        <table class="history-table">
            <thead><tr><th>Дата</th><th>Режим</th><th>Поле</th><th>Гравець 1</th><th>Гравець 2</th><th>Переможець</th></tr></thead>
            <tbody>
            <?php foreach ($recentMatches as $m): ?>
                <tr>
                    <td><?=$m['played_at']?></td>
                    <td><?=htmlentities(strtoupper($m['mode']))?></td>
                    <td><?=$m['board_size']?>x<?=$m['board_size']?></td>
                    <td><?=htmlspecialchars($m['p1_name'])?></td>
                    <td><?=htmlspecialchars($m['p2_name'] ?? 'ШІ')?></td>
                    <td><?=$m['winner_name'] ? htmlspecialchars($m['winner_name']) : 'Нічия'?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($action === 'tournament_bracket' && isset($tournament)): ?>
        <?php $br = $tournament->getBracket(); ?>
        <h1>Турнірна Сітка: <?=htmlspecialchars($tournament->getName())?></h1>

        <div style="display:flex; justify-content:space-around; margin-top:40px; background:#222; padding:20px; border-radius:8px;">
            <div>
                <h3>Півфінал 1</h3>
                <p><?=htmlspecialchars($br['semi1']['p1']['name'] ?? 'Unknown')?> vs <?=htmlspecialchars($br['semi1']['p2']['name'] ?? 'Unknown')?></p>
                <?php if (!isset($br['semi1']['winner']) || !$br['semi1']['winner']): ?>
                    <a href="index.php?action=tournament_bracket&launch_match=semi1" class="btn">Грати матч</a>
                <?php else: ?>
                    <p style="color:gold;">Переможець: <?=htmlspecialchars($br['semi1']['winner']['name'])?></p>
                <?php endif; ?>
            </div>

            <div>
                <h3>Півфінал 2</h3>
                <p><?=htmlspecialchars($br['semi2']['p1']['name'] ?? 'Unknown')?> vs <?=htmlspecialchars($br['semi2']['p2']['name'] ?? 'Unknown')?></p>
                <?php if (!isset($br['semi2']['winner']) || !$br['semi2']['winner']): ?>
                    <a href="index.php?action=tournament_bracket&launch_match=semi2" class="btn">Грати матч</a>
                <?php else: ?>
                    <p style="color:gold;">Переможець: <?=htmlspecialchars($br['semi2']['winner']['name'])?></p>
                <?php endif; ?>
            </div>

            <div>
                <h3>Гранд-Фінал</h3>
                <?php if (isset($br['final']['p1']) && isset($br['final']['p2']) && $br['final']['p1'] && $br['final']['p2']): ?>
                    <p><?=htmlspecialchars($br['final']['p1']['name'])?> vs <?=htmlspecialchars($br['final']['p2']['name'])?></p>
                    <?php if (!isset($br['final']['winner']) || !$br['final']['winner']): ?>
                        <a href="index.php?action=tournament_bracket&launch_match=final" class="btn">Грати Фінал</a>
                    <?php else: ?>
                        <h2 style="color:cyan;">Чемпіон: <?=htmlspecialchars($br['final']['winner']['name'])?> 🏆</h2>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color:#666;">Очікування фіналістів</p>
                <?php endif; ?>
            </div>
        </div>
        <div style="margin-top:20px; text-align:center;">
            <a href="index.php" class="btn btn-exit">Повернутись в меню</a>
        </div>

    <?php elseif ($action === 'play' && isset($_SESSION['game_data'])): ?>
        <?php
        $g = $_SESSION['game_data'];
        $cells = $g['board_state'];
        $size = $g['board_size'];
        ?>
        <div class="game-header">
            <h2>Матч: <?=htmlspecialchars($g['p1_name'])?> vs <?=htmlspecialchars($g['p2_name'])?></h2>
            <p>Статус: <strong><?=strtoupper($g['status'])?></strong></p>
            <?php if ($g['status'] === 'active'): ?>
                <p>Хід: <?=($g['current_player_index'] === 0 ? htmlspecialchars($g['p1_name']) : htmlspecialchars($g['p2_name']))?> (<?=$g['current_player_index'] === 0 ? 'X' : 'O'?>)</p>
            <?php elseif ($g['status'] === 'won'): ?>
                <h3 class="winner-msg">Переміг: <?=($g['winner_side'] === 1 ? htmlspecialchars($g['p1_name']) : htmlspecialchars($g['p2_name']))?>!</h3>
            <?php else: ?>
                <h3 class="draw-msg">Бойова нічия!</h3>
            <?php endif; ?>
        </div>

        <div class="board" style="grid-template-columns: repeat(<?=$size?>, 1fr); max-width: <?=$size * 60?>px;">
            <?php foreach ($cells as $idx => $val): ?>
                <?php if ($val === '' && $g['status'] === 'active'): ?>
                    <a href="index.php?action=play&move=<?=$idx?>" class="cell free"></a>
                <?php else: ?>
                    <div class="cell taken <?=$val?>"><?=$val?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <div class="control-actions">
            <?php if ($g['status'] === 'active' && $caretaker->getHistoryCount() > 0 && $g['mode'] !== 'ai'): ?>
                <a href="index.php?action=play&undo=1" class="btn btn-undo">Крок назад</a>
            <?php endif; ?>

            <?php if (isset($_SESSION['tournament_id'])): ?>
                <a href="index.php?action=tournament_bracket" class="btn btn-exit">До турнірної сітки</a>
            <?php else: ?>
                <a href="index.php?action=menu" class="btn btn-exit">В головне меню</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    function toggleQuickMode() {
        var select = document.getElementById('quickModeSelect');
        var modeField = document.getElementById('modeField');
        var diffGroup = document.getElementById('quickDiffGroup');
        var p2Group = document.getElementById('quickP2Group');

        modeField.value = select.value;
        if (select.value === 'ai') {
            diffGroup.style.display = 'block';
            p2Group.style.display = 'none';
        } else {
            diffGroup.style.display = 'none';
            p2Group.style.display = 'block';
        }
    }
</script>
<script src="js/app.js"></script>
</body>
</html>