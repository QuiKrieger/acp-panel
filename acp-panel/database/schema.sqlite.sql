CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT    NOT NULL UNIQUE,
    email         TEXT    NOT NULL,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'member' CHECK (role IN ('admin', 'editor', 'member')),
    active        INTEGER NOT NULL DEFAULT 1,
    display_name  TEXT    NOT NULL DEFAULT '',
    about         TEXT    NOT NULL DEFAULT '',
    team_visible  INTEGER NOT NULL DEFAULT 0,
    last_login    INTEGER NULL,
    created_at    INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS categories (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    type       TEXT    NOT NULL CHECK (type IN ('news', 'tutorial')),
    name       TEXT    NOT NULL,
    created_at INTEGER NOT NULL,
    UNIQUE (type, name)
);

CREATE TABLE IF NOT EXISTS posts (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    type        TEXT    NOT NULL CHECK (type IN ('news', 'tutorial')),
    title       TEXT    NOT NULL,
    summary     TEXT    NOT NULL DEFAULT '',
    body        TEXT    NOT NULL DEFAULT '',
    category_id INTEGER NULL REFERENCES categories (id) ON DELETE SET NULL,
    status      TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'published')),
    image_name  TEXT    NULL,
    image_mime  TEXT    NULL,
    owner_id    INTEGER NULL REFERENCES users (id) ON DELETE SET NULL,
    created_at  INTEGER NOT NULL,
    updated_at  INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_posts_list ON posts (type, status, id);
CREATE INDEX IF NOT EXISTS idx_posts_category ON posts (category_id);
CREATE INDEX IF NOT EXISTS idx_posts_owner ON posts (owner_id);

CREATE TABLE IF NOT EXISTS links (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    url         TEXT    NOT NULL,
    description TEXT    NOT NULL DEFAULT '',
    active      INTEGER NOT NULL DEFAULT 1,
    sort_order  INTEGER NOT NULL DEFAULT 0,
    created_at  INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS audit_log (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NULL,
    username   TEXT    NOT NULL DEFAULT '',
    action     TEXT    NOT NULL,
    target     TEXT    NULL,
    ip         TEXT    NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    username   TEXT    NOT NULL,
    ip         TEXT    NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_attempts_user ON login_attempts (username, created_at);
CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts (ip, created_at);

CREATE TABLE IF NOT EXISTS platforms (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL UNIQUE,
    sort_order INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS user_platforms (
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    platform_id INTEGER NOT NULL REFERENCES platforms (id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, platform_id)
);

CREATE TABLE IF NOT EXISTS games (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT    NOT NULL,
    name_key   TEXT    NOT NULL UNIQUE,
    created_at INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS user_games (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    game_id     INTEGER NOT NULL REFERENCES games (id) ON DELETE CASCADE,
    platform_id INTEGER NULL REFERENCES platforms (id) ON DELETE SET NULL,
    status      TEXT    NOT NULL CHECK (status IN ('playing', 'backlog', 'completed', 'dropped')),
    created_at  INTEGER NOT NULL,
    updated_at  INTEGER NOT NULL,
    UNIQUE (user_id, game_id)
);

CREATE INDEX IF NOT EXISTS idx_user_games_game ON user_games (game_id, status);
CREATE INDEX IF NOT EXISTS idx_user_games_user ON user_games (user_id, status);

CREATE TABLE IF NOT EXISTS forum_boards (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT    NOT NULL,
    description TEXT    NOT NULL DEFAULT '',
    sort_order  INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS forum_threads (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    board_id     INTEGER NOT NULL REFERENCES forum_boards (id) ON DELETE CASCADE,
    user_id      INTEGER NULL REFERENCES users (id) ON DELETE SET NULL,
    title        TEXT    NOT NULL,
    locked       INTEGER NOT NULL DEFAULT 0,
    created_at   INTEGER NOT NULL,
    last_post_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_threads_board ON forum_threads (board_id, last_post_at);

CREATE TABLE IF NOT EXISTS forum_posts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    thread_id  INTEGER NOT NULL REFERENCES forum_threads (id) ON DELETE CASCADE,
    user_id    INTEGER NULL REFERENCES users (id) ON DELETE SET NULL,
    body       TEXT    NOT NULL,
    created_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_posts_thread ON forum_posts (thread_id, id);

INSERT OR IGNORE INTO platforms (name, sort_order) VALUES
    ('PC', 1), ('PlayStation 5', 2), ('PlayStation 4', 3), ('Xbox Series X|S', 4), ('Xbox One', 5),
    ('Nintendo Switch', 6), ('Nintendo Switch 2', 7), ('Steam Deck', 8), ('Mobile', 9), ('Retro', 10);

INSERT OR IGNORE INTO forum_boards (id, name, description, sort_order) VALUES
    (1, 'Allgemein', 'Alles rund ums Spielen und die Community', 1),
    (2, 'Spiele-Talk', 'Eindrücke, Tipps und Empfehlungen zu einzelnen Spielen', 2),
    (3, 'Mitspieler gesucht', 'Gemeinsam zocken: Koop, Ranked, Clan-Suche', 3),
    (4, 'Hardware & Technik', 'Konsolen, PC, Zubehör, Probleme und Lösungen', 4)
