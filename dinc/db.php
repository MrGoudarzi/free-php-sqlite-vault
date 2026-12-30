<?php
declare(strict_types=1);

$vaultDataDir = getenv('VAULT_DATA_DIR');
if ($vaultDataDir === false || trim($vaultDataDir) === '') {
    $vaultDataDir = dirname(__DIR__, 3)
        . DIRECTORY_SEPARATOR
        . basename(dirname(__DIR__))
        . '_data';
}
$vaultDataDir = rtrim($vaultDataDir, "\\/");
if ($vaultDataDir === '' || preg_match('/^[A-Za-z]:$/D', $vaultDataDir) === 1) {
    throw new RuntimeException('VAULT_DATA_DIR must point to a dedicated directory.');
}

define('VAULT_DATA_DIR', $vaultDataDir);
define('VAULT_DB_FILE', VAULT_DATA_DIR . DIRECTORY_SEPARATOR . 'vault.sqlite');
define('VAULT_KEY_FILE', VAULT_DATA_DIR . DIRECTORY_SEPARATOR . 'key.txt');

/** Keep the database and encryption key outside Apache's document root. */
function vault_ensure_data_directory(): void
{
    if (!is_dir(VAULT_DATA_DIR) && !@mkdir(VAULT_DATA_DIR, 0700, true) && !is_dir(VAULT_DATA_DIR)) {
        throw new RuntimeException('Vault data directory could not be created.');
    }
    @chmod(VAULT_DATA_DIR, 0700);
}

function vault_key(): string
{
    static $key = null;
    if (is_string($key)) {
        return $key;
    }

    vault_ensure_data_directory();

    if (!is_file(VAULT_KEY_FILE)) {
        $newKeyHex = bin2hex(sodium_crypto_secretbox_keygen());
        // Exclusive create prevents two first requests from overwriting each other's key.
        $handle = @fopen(VAULT_KEY_FILE, 'x');
        if ($handle !== false) {
            $written = fwrite($handle, $newKeyHex);
            fflush($handle);
            fclose($handle);
            @chmod(VAULT_KEY_FILE, 0600);
            if ($written !== strlen($newKeyHex)) {
                @unlink(VAULT_KEY_FILE);
                throw new RuntimeException('Vault key could not be written.');
            }
        } elseif (!is_file(VAULT_KEY_FILE)) {
            throw new RuntimeException('Vault key could not be created.');
        }
    }

    $keyHex = trim((string) @file_get_contents(VAULT_KEY_FILE));
    $decoded = hex2bin($keyHex);
    if ($decoded === false || strlen($decoded) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('Vault key is invalid.');
    }

    $key = $decoded;
    return $key;
}

function vault_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    vault_ensure_data_directory();
    // Ensure the key exists before any encrypted record can be written.
    vault_key();

    $pdo = new PDO('sqlite:' . VAULT_DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    @chmod(VAULT_DB_FILE, 0600);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS cats (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        created_at TEXT,
        sort_order INTEGER NOT NULL DEFAULT 0
    )');
    $catColumnCheck = $pdo->prepare('PRAGMA table_info(cats)');
    $catColumnCheck->execute();
    $catColumnNames = array_column($catColumnCheck->fetchAll(), 'name');
    if (!in_array('sort_order', $catColumnNames, true)) {
        $pdo->exec('ALTER TABLE cats ADD COLUMN sort_order INTEGER NOT NULL DEFAULT 0');
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS tags (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL UNIQUE,
        created_at TEXT
    )');
    $tagColumnCheck = $pdo->prepare('PRAGMA table_info(tags)');
    $tagColumnCheck->execute();
    $tagColumnNames = array_column($tagColumnCheck->fetchAll(), 'name');
    if (!in_array('created_at', $tagColumnNames, true)) {
        $pdo->exec('ALTER TABLE tags ADD COLUMN created_at TEXT');
    }
    $pdo->exec("UPDATE tags SET created_at = datetime('now') WHERE created_at IS NULL");
    $pdo->exec("CREATE TABLE IF NOT EXISTS contents (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        cat_id INTEGER NOT NULL,
        title_en TEXT NOT NULL,
        title_fa TEXT NOT NULL,
        body_enc TEXT NOT NULL,
        is_compressed INTEGER NOT NULL DEFAULT 0,
        explanation_enc TEXT NOT NULL DEFAULT '',
        explanation_is_compressed INTEGER NOT NULL DEFAULT 0,
        created_at TEXT,
        updated_at TEXT,
        FOREIGN KEY (cat_id) REFERENCES cats(id) ON DELETE CASCADE
    )");
    // Upgrade an existing vault without changing its encrypted records.
    $columnCheck = $pdo->prepare('PRAGMA table_info(contents)');
    $columnCheck->execute();
    $columnNames = array_column($columnCheck->fetchAll(), 'name');
    if (!in_array('explanation_enc', $columnNames, true)) {
        $pdo->exec("ALTER TABLE contents ADD COLUMN explanation_enc TEXT NOT NULL DEFAULT ''");
    }
    if (!in_array('explanation_is_compressed', $columnNames, true)) {
        $pdo->exec('ALTER TABLE contents ADD COLUMN explanation_is_compressed INTEGER NOT NULL DEFAULT 0');
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS content_tags (
        content_id INTEGER NOT NULL,
        tag_id INTEGER NOT NULL,
        PRIMARY KEY (content_id, tag_id),
        FOREIGN KEY (content_id) REFERENCES contents(id) ON DELETE CASCADE,
        FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_contents_cat_id ON contents(cat_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_cats_sort_order ON cats(sort_order, id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_content_tags_tag_id ON content_tags(tag_id)');

    return $pdo;
}

/** Encrypt one record independently; long content is compressed before encryption. */
function vault_encrypt(string $plaintext): array
{
    $compressed = strlen($plaintext) > 1000;
    $payload = $compressed ? gzcompress($plaintext, 6) : $plaintext;
    if ($payload === false) {
        throw new RuntimeException('Vault content could not be compressed.');
    }

    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = sodium_crypto_secretbox($payload, $nonce, vault_key());
    return [base64_encode($nonce . $ciphertext), $compressed ? 1 : 0];
}

/** Decrypt and, when needed, decompress one record. */
function vault_decrypt(string $encoded, int $isCompressed): string
{
    $packed = base64_decode($encoded, true);
    if ($packed === false || strlen($packed) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        throw new RuntimeException('Vault data is invalid.');
    }

    $nonce = substr($packed, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = substr($packed, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, vault_key());
    if ($plaintext === false) {
        throw new RuntimeException('Vault data could not be decrypted.');
    }

    if ($isCompressed === 1) {
        $uncompressed = gzuncompress($plaintext);
        if ($uncompressed === false) {
            throw new RuntimeException('Vault data could not be decompressed.');
        }
        return $uncompressed;
    }

    return $plaintext;
}
