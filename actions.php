<?php
declare(strict_types=1);

require_once __DIR__ . '/dinc/functions.php';

function get_tag_suggestions(PDO $pdo, string $term): array
{
    if ($term === '') {
        $stmt = $pdo->prepare(
            'SELECT name FROM tags ORDER BY created_at DESC, id DESC LIMIT 8'
        );
        $stmt->execute();
    } else {
        $escapedTerm = str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $term
        );
        $stmt = $pdo->prepare(
            "SELECT name FROM tags
             WHERE name LIKE :pattern ESCAPE '\\'
             ORDER BY created_at DESC, id DESC
             LIMIT 8"
        );
        $stmt->execute([':pattern' => $escapedTerm . '%']);
    }

    return array_column($stmt->fetchAll(), 'name');
}

function respond_with_tag_suggestions(): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    $term = $_GET['q'] ?? '';
    if (!is_string($term)) {
        http_response_code(400);
        echo json_encode(['tags' => []]);
        return;
    }

    try {
        $tags = get_tag_suggestions(vault_db(), trim($term));
        echo json_encode(['tags' => $tags], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $exception) {
        http_response_code(500);
        echo json_encode(['tags' => []]);
    }
}

function sync_content_tags(PDO $pdo, int $contentId, string $rawTags): void
{
    $pdo->prepare(
        'DELETE FROM content_tags WHERE content_id = :content_id'
    )->execute([':content_id' => $contentId]);

    $parts = preg_split('/[,\s]+/u', $rawTags, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $tags = [];
    foreach ($parts as $part) {
        $name = trim(ltrim($part, '#'));
        if ($name === '') {
            continue;
        }
        if (mb_strlen($name, 'UTF-8') > 80) {
            throw new InvalidArgumentException('Each tag must be 80 characters or fewer.');
        }
        $tags[mb_strtolower($name, 'UTF-8')] = $name;
    }

    $addTag = $pdo->prepare(
        'INSERT OR IGNORE INTO tags (name, created_at) VALUES (:name, :created_at)'
    );
    $findTag = $pdo->prepare('SELECT id FROM tags WHERE name = :name');
    $attachTag = $pdo->prepare(
        'INSERT INTO content_tags (content_id, tag_id) VALUES (:content_id, :tag_id)'
    );

    foreach ($tags as $name) {
        $addTag->execute([
            ':name' => $name,
            ':created_at' => gmdate('c'),
        ]);

        $findTag->execute([':name' => $name]);
        $tagId = (int) $findTag->fetchColumn();
        $attachTag->execute([
            ':content_id' => $contentId,
            ':tag_id' => $tagId,
        ]);
    }
}

function add_category(PDO $pdo): void
{
    $name = post_text('name', true);
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        throw new InvalidArgumentException(
            'A category name is required and must be 100 characters or fewer.'
        );
    }

    $nextOrder = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM cats');
    $nextOrder->execute();

    $stmt = $pdo->prepare(
        'INSERT INTO cats (name, created_at, sort_order)
         VALUES (:name, :created_at, :sort_order)'
    );
    $stmt->execute([
        ':name' => $name,
        ':created_at' => gmdate('c'),
        ':sort_order' => (int) $nextOrder->fetchColumn(),
    ]);

    set_flash('Category added.');
}

function delete_category(PDO $pdo): void
{
    $categoryId = filter_var(post_text('category_id', true), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($categoryId === false) {
        throw new InvalidArgumentException('The selected category is invalid.');
    }

    $delete = $pdo->prepare(
        'DELETE FROM cats
         WHERE id = :category_id
           AND NOT EXISTS (
               SELECT 1 FROM contents WHERE cat_id = :content_category_id
           )'
    );
    $delete->execute([
        ':category_id' => $categoryId,
        ':content_category_id' => $categoryId,
    ]);

    if ($delete->rowCount() !== 1) {
        $exists = $pdo->prepare('SELECT 1 FROM cats WHERE id = :id');
        $exists->execute([':id' => $categoryId]);
        if ($exists->fetchColumn() === false) {
            throw new InvalidArgumentException('The selected category no longer exists.');
        }
        throw new InvalidArgumentException('This category cannot be deleted because it contains items.');
    }

    set_flash('Category deleted.');
}

function save_category_order(PDO $pdo): void
{
    $rawOrder = trim(post_text('category_order'));
    $submittedIds = [];

    if ($rawOrder !== '') {
        foreach (explode(',', $rawOrder) as $part) {
            $id = filter_var($part, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($id === false) {
                throw new InvalidArgumentException('The category order is invalid.');
            }
            $submittedIds[] = (int) $id;
        }
    }

    $stmt = $pdo->prepare('SELECT id FROM cats ORDER BY id');
    $stmt->execute();
    $currentIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));

    $submittedSet = $submittedIds;
    $currentSet = $currentIds;
    sort($submittedSet, SORT_NUMERIC);
    sort($currentSet, SORT_NUMERIC);

    if (count($submittedIds) !== count(array_unique($submittedIds)) || $submittedSet !== $currentSet) {
        throw new InvalidArgumentException('The category order is invalid.');
    }

    $pdo->beginTransaction();
    $update = $pdo->prepare('UPDATE cats SET sort_order = :sort_order WHERE id = :id');
    foreach ($submittedIds as $position => $id) {
        $update->execute([
            ':sort_order' => $position,
            ':id' => $id,
        ]);
    }
    $pdo->commit();

    set_flash('Category order saved.');
}

function add_content(PDO $pdo): void
{
    $titleEn = validate_title(post_text('title_en', true));
    $titleFa = validate_title(post_text('title_fa', true));
    $categoryId = require_category($pdo, $_POST['cat_id'] ?? null);
    $body = post_text('body');
    $explanation = post_text('explanation');
    $tags = post_text('tags', true);

    [$encryptedBody, $bodyCompressed] = vault_encrypt($body);
    [$encryptedExplanation, $explanationCompressed] = vault_encrypt($explanation);
    $now = gmdate('c');

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'INSERT INTO contents (
            cat_id, title_en, title_fa, body_enc, is_compressed,
            explanation_enc, explanation_is_compressed, created_at, updated_at
         ) VALUES (
            :cat_id, :title_en, :title_fa, :body_enc, :is_compressed,
            :explanation_enc, :explanation_is_compressed, :created_at, :updated_at
         )'
    );
    $stmt->execute([
        ':cat_id' => $categoryId,
        ':title_en' => $titleEn,
        ':title_fa' => $titleFa,
        ':body_enc' => $encryptedBody,
        ':is_compressed' => $bodyCompressed,
        ':explanation_enc' => $encryptedExplanation,
        ':explanation_is_compressed' => $explanationCompressed,
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    sync_content_tags($pdo, (int) $pdo->lastInsertId(), $tags);
    $pdo->commit();

    set_flash('New item saved.');
}

function update_content(PDO $pdo): void
{
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($id === false) {
        throw new InvalidArgumentException('The selected item is invalid.');
    }

    $titleEn = validate_title(post_text('title_en', true));
    $titleFa = validate_title(post_text('title_fa', true));
    $categoryId = require_category($pdo, $_POST['cat_id'] ?? null);
    $body = post_text('body');
    $explanation = post_text('explanation');
    $tags = post_text('tags', true);

    [$encryptedBody, $bodyCompressed] = vault_encrypt($body);
    [$encryptedExplanation, $explanationCompressed] = vault_encrypt($explanation);

    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'UPDATE contents SET
            cat_id = :cat_id,
            title_en = :title_en,
            title_fa = :title_fa,
            body_enc = :body_enc,
            is_compressed = :is_compressed,
            explanation_enc = :explanation_enc,
            explanation_is_compressed = :explanation_is_compressed,
            updated_at = :updated_at
         WHERE id = :id'
    );
    $stmt->execute([
        ':cat_id' => $categoryId,
        ':title_en' => $titleEn,
        ':title_fa' => $titleFa,
        ':body_enc' => $encryptedBody,
        ':is_compressed' => $bodyCompressed,
        ':explanation_enc' => $encryptedExplanation,
        ':explanation_is_compressed' => $explanationCompressed,
        ':updated_at' => gmdate('c'),
        ':id' => $id,
    ]);

    if ($stmt->rowCount() === 0) {
        $exists = $pdo->prepare('SELECT id FROM contents WHERE id = :id');
        $exists->execute([':id' => $id]);
        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException('Item not found.');
        }
    }

    sync_content_tags($pdo, (int) $id, $tags);
    $pdo->commit();

    set_flash('Changes saved.');
}

function delete_content(PDO $pdo): void
{
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
    if ($id === false) {
        throw new InvalidArgumentException('The selected item is invalid.');
    }

    $stmt = $pdo->prepare('DELETE FROM contents WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        set_flash('Item deleted.');
    } else {
        set_flash('Item not found.', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'tag_suggest') {
    respond_with_tag_suggestions();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Invalid request. Refresh the page and try again.');
}

try {
    $pdo = vault_db();
    $action = post_text('action', true);

    switch ($action) {
        case 'add_category':
            add_category($pdo);
            break;
        case 'delete_category':
            delete_category($pdo);
            break;
        case 'sort_categories':
            save_category_order($pdo);
            break;
        case 'add':
            add_content($pdo);
            break;
        case 'update':
            update_content($pdo);
            break;
        case 'delete':
            delete_content($pdo);
            break;
        default:
            throw new InvalidArgumentException('The requested action is invalid.');
    }
} catch (InvalidArgumentException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash($exception->getMessage(), 'error');
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('The item could not be saved. Check that the key and disk space are available.', 'error');
}

header('Location: index.php', true, 303);
exit;
