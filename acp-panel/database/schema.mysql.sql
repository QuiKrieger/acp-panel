CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(32)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'editor', 'member') NOT NULL DEFAULT 'member',
    active        TINYINT(1)   NOT NULL DEFAULT 1,
    display_name  VARCHAR(50)  NOT NULL DEFAULT '',
    about         VARCHAR(500) NOT NULL DEFAULT '',
    team_visible  TINYINT(1)   NOT NULL DEFAULT 0,
    last_login    BIGINT       NULL,
    created_at    BIGINT       NOT NULL,
    UNIQUE KEY uq_users_username (username)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type       ENUM('news', 'tutorial') NOT NULL,
    name       VARCHAR(100) NOT NULL,
    created_at BIGINT       NOT NULL,
    UNIQUE KEY uq_categories_type_name (type, name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    type        ENUM('news', 'tutorial') NOT NULL,
    title       VARCHAR(200) NOT NULL,
    summary     VARCHAR(300) NOT NULL DEFAULT '',
    body        MEDIUMTEXT   NOT NULL,
    category_id INT UNSIGNED NULL,
    status      ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    image_name  VARCHAR(64)  NULL,
    image_mime  VARCHAR(32)  NULL,
    owner_id    INT UNSIGNED NULL,
    created_at  BIGINT       NOT NULL,
    updated_at  BIGINT       NOT NULL,
    KEY idx_posts_list (type, status, id),
    KEY idx_posts_category (category_id),
    KEY idx_posts_owner (owner_id),
    CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
    CONSTRAINT fk_posts_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS links (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    url         VARCHAR(255) NOT NULL,
    description VARCHAR(300) NOT NULL DEFAULT '',
    active      TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order  INT          NOT NULL DEFAULT 0,
    created_at  BIGINT       NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    username   VARCHAR(64)  NOT NULL DEFAULT '',
    action     VARCHAR(64)  NOT NULL,
    target     VARCHAR(190) NULL,
    ip         VARCHAR(45)  NOT NULL,
    created_at BIGINT       NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(64) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at BIGINT      NOT NULL,
    KEY idx_attempts_user (username, created_at),
    KEY idx_attempts_ip (ip, created_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS platforms (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(60)  NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0,
    UNIQUE KEY uq_platforms_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS user_platforms (
    user_id     INT UNSIGNED NOT NULL,
    platform_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, platform_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (platform_id) REFERENCES platforms (id) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS games (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(80)  NOT NULL,
    name_key   VARCHAR(80)  NOT NULL,
    created_at BIGINT       NOT NULL,
    UNIQUE KEY uq_games_key (name_key)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS user_games (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    game_id     INT UNSIGNED NOT NULL,
    platform_id INT UNSIGNED NULL,
    status      ENUM('playing', 'backlog', 'completed', 'dropped') NOT NULL,
    created_at  BIGINT       NOT NULL,
    updated_at  BIGINT       NOT NULL,
    UNIQUE KEY uq_user_game (user_id, game_id),
    KEY idx_user_games_game (game_id, status),
    KEY idx_user_games_user (user_id, status),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    FOREIGN KEY (platform_id) REFERENCES platforms (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS forum_boards (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL,
    description VARCHAR(200) NOT NULL DEFAULT '',
    sort_order  INT          NOT NULL DEFAULT 0
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS forum_threads (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    board_id     INT UNSIGNED NOT NULL,
    user_id      INT UNSIGNED NULL,
    title        VARCHAR(100) NOT NULL,
    locked       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   BIGINT       NOT NULL,
    last_post_at BIGINT       NOT NULL,
    KEY idx_threads_board (board_id, last_post_at),
    FOREIGN KEY (board_id) REFERENCES forum_boards (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS forum_posts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    thread_id  INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NULL,
    body       TEXT         NOT NULL,
    created_at BIGINT       NOT NULL,
    KEY idx_fposts_thread (thread_id, id),
    FOREIGN KEY (thread_id) REFERENCES forum_threads (id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

INSERT IGNORE INTO platforms (name, sort_order) VALUES
    ('PC', 1), ('PlayStation 5', 2), ('PlayStation 4', 3), ('Xbox Series X|S', 4), ('Xbox One', 5),
    ('Nintendo Switch', 6), ('Nintendo Switch 2', 7), ('Steam Deck', 8), ('Mobile', 9), ('Retro', 10);

INSERT IGNORE INTO forum_boards (id, name, description, sort_order) VALUES
    (1, 'Allgemein', 'Alles rund ums Spielen und die Community', 1),
    (2, 'Spiele-Talk', 'Eindrücke, Tipps und Empfehlungen zu einzelnen Spielen', 2),
    (3, 'Mitspieler gesucht', 'Gemeinsam zocken: Koop, Ranked, Clan-Suche', 3),
    (4, 'Hardware & Technik', 'Konsolen, PC, Zubehör, Probleme und Lösungen', 4)
