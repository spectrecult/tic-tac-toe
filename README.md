# Tic-Tac-Toe Suite (Ultimate Arena)

Прогресивна веб-платформа для гри в «Хрестики-Нулики» з підтримкою розширюваних розмірів поля ($3 \times 3$, $5 \times 5$, $10 \times 10$), інтелектуального штучного інтелекту на базі алгоритму Minimax та повноцінною системою проведення кубкових турнірів для чотирьох гравців.

---

## Функціональність проєкту

- **Швидкий матч (PvP):** Класичний режим гри для двох гравців на одному пристрої з підтримкою різних масштабів поля.
- **Гра проти ШІ (PvAI):** Одиночний режим із вибором складності. Легкий рівень робить випадкові ходи, експертний — використовує повний прорахунок дерева рішень.
- **Кубковий Турнір (Tournament):** Автоматизована турнірна сітка на 4 учасники (Півфінали та Гранд-фінал) із збереженням проміжного стану.
- **Система логування та статистики:** Повна фіксація результатів матчів та глобальний Leaderboard гравців у базі даних.
- **Скасування ходів (Undo):** Можливість відкотити ігровий процес на крок назад в реальному часі.

---

## Структура проєкту та файлова система

Проєкт реалізовано за принципом «одна сутність — один файл» з чітким розділенням рівнів відповідальності:

```text
├── config/
│   └── database.php                # Конфігурація підключення до MySQL
├── public/
│   ├── css/
│   │   └── style.css               # Стилі інтерфейсу (UI частина)
│   ├── js/
│   │   └── app.js                  # Клієнтська валідація та динамічні ефекти
│   └── index.php                   # Точка входу, маршрутизатор (Front Controller)
├── src/
│   ├── Core/
│   │   ├── Board.php               # Сутність ігрового поля та його геометрії
│   │   ├── Game.php                # Сутність ігрової сесії та правил перемоги
│   │   ├── Player.php              # Сутність учасника гри
│   │   └── Tournament.php          # Сутність кубкової сітки турніру
│   ├── Patterns/
│   │   ├── GameHistoryCaretaker.php# Менеджер історії знімків стану (Caretaker)
│   │   ├── GameMemento.php         # Знімок стану гри (Memento)
│   │   └── GameStateFactory.php    # Фабрика відновлення об'єктів із сесії
│   ├── Repository/
│   │   ├── GameRepository.php      # Робота з таблицею матчів у БД
│   │   ├── PlayerRepository.php    # Робота з таблицею користувачів у БД
│   │   └── TournamentRepository.php# Робота з таблицею турнірів у БД
│   └── Service/
│       ├── AiEngineService.php     # Алгоритми легкого та експертного ШІ
│       └── GameService.php         # Оркестратор ігрових подій та збереження результатів
```

## Локальний запуск програми

### Передумови
Встановлений локальний веб-сервер **XAMPP** (або аналогічний стек Apache + MySQL з підтримкою PHP 8.x).

### Крок 1: Клонування та розміщення
Розмістіть папку з проєктом у робочу директорію локального веб-сервера (наприклад, `C:/xampp/htdocs/tic-tac-toe`).

### Крок 2: Налаштування бази даних
1. Відкрийте інструмент **phpMyAdmin** за адресою `http://localhost/phpmyadmin`.
2. Створіть нову базу даних з назвою `tictactoe`.
3. Виконайте наступний SQL-скрипт для генерації необхідних таблиць та зв'язків:

```sql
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
```

### Крок 3: Запуск
Відкрийте веб-браузер та перейдіть за адресою: `http://localhost/tic-tac-toe/public/index.php`.

---

## Programming Principles

У процесі побудови архітектури системи було чітко дотримано наступних принципів розробки програмного забезпечення:

* **Single Responsibility Principle (SRP):** кожен клас відповідає виключно за одну ізольовану функцію. Сутність `src/Core/Board.php` керує геометрією та станом клітинок, тоді як `src/Repository/PlayerRepository.php` займається лише трансляцією стану у SQL-запити до бази даних.
* **Open/Closed Principle (OCP):** система є відкритою для розширення, але закритою для модифікацій. Логіка штучного інтелекту в `src/Service/AiEngineService.php` спроєктована таким чином, що додавання нових стратегій прийняття рішень або рівнів складності ШІ не вимагає переписування базових правил гри.
* **Don't Repeat Yourself (DRY):** дублювання логіки пошуку або автоматичного створення нових користувачів повністю усунено шляхом винесення цього функціоналу в універсальний метод `findOrCreate` репозиторію гравців.
* **Keep It Simple, Stupid (KISS):** архітектура збереження структури турнірної сітки не перевантажена десятками зв'язаних таблиць проміжних етапів та матчів кубку. Вся ієрархія зберігається у вигляді серіалізованого JSON-дерева в одному текстовому полі `bracket_data` таблиці `tournaments`.
* **Separation of Concerns (SoC):** чітко розмежовано рівень представлення даних користувачу (HTML-размітка та стилі в `public/index.php`), шар координації бізнес-подій (`src/Service/GameService.php`) та внутрішні математичні правила перевірки ліній.

---

## Design Patterns

У проєкті застосовано об'єктно-орієнтовані патерни проєктування для гнучкого управління станом гри та об'єктів:

### 1. Factory Method (`src/Patterns/GameStateFactory.php`)
* **Призначення:** використовується для інкапсуляції процесу покрокового збирання, конфігурування та відновлення екземплярів об'єктів `Game`, `Board` та `Player` на основі неструктурованих масивів, що зберігаються в сесії користувача `$_SESSION['game_data']`. Це повністю розвантажує контролер від рутинного процедурного коду ініціалізації об'єктів.

### 2. Memento (`src/Patterns/GameMemento.php`)
* **Призначення:** фіксує та зберігає копію внутрішнього стану ігрового поля (масив клітинок) та індекс активного гравця на поточному ході. Патерн дозволяє зберігати знімки стану системи, не порушуючи принцип інкапсуляції внутрішніх полів класів ядра.

### 3. Caretaker (`src/Patterns/GameHistoryCaretaker.php`)
* **Призначення:** виступає опікуном історії знімків. Він відповідає за збереження стек-масиву об'єктів `GameMemento` в межах поточної сесії браузера та забезпечує логіку послідовного вилучення станів для реалізації функції «Крок назад» (Undo) без втручання в бізнес-правила об'єкта `Game`.

---

## Refactoring Techniques

Під час оптимізації коду та усунення архітектурних запахів (Code Smells) було застосовано такі техніки рефакторингу:

* **Extract Method (Виділення методу):** об'ємні процедурні цикли перевірки переможних комбінацій по вертикалі, горизонталі та діагоналях у класі `src/Core/Game.php` були декомпозивані на окремі читабельні приватні методи: `checkRows()`, `checkColumns()` та `checkDiagonals()`.
* **Move Method (Переміщення методу):** операції з безпосереднього збереження фінальних результатів матчів та перерахунку очок Leaderboard, які спочатку виконувалися безпосередньо у файлі головного контролера `public/index.php`, перенесені до відповідних репозиторіїв через сервісний прошарок `src/Service/GameService.php`.
* **Replace Magic Number with Symbolic Constant:** усі жорстко прописані статичні ідентифікатори розмірів ігрових полів (наприклад, 3, 5, 10), умов перемоги та текстові режими гри (`pvp`, `ai`, `tournament`) замінені на динамічні властивості об'єктів та змінні конфігурації.
* **Rename Method / Variable (Перейменування):** абстрактні або скорочені імена змінних у циклах та масивах отримали чіткі, самодокументовані назви (`$moveIdx`, `$cells`, `$winnerSide`, `$leaderboard`), що значно підвищило індекс підтримуваності коду.
* **Remove Dead Code (Видалення мертвого коду):** з усього обсягу вихідного коду видалено незадіяні тимчасові змінні, старі закоментовані блоки ранніх тестових алгоритмів та налагоджувальні виводи інформації (такі як `var_dump`), забезпечуючи чистоту виробничої версії додатку.
