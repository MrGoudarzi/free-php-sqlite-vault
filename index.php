<?php
declare(strict_types=1);
require_once __DIR__ . '/dinc/functions.php';

$categories = [];
$tags = [];
$contents = [];
$loadError = '';

try {
    $pdo = vault_db();
    $stmt = $pdo->prepare('SELECT id, name, sort_order FROM cats ORDER BY sort_order, id');
    $stmt->execute();
    $categories = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT DISTINCT t.id, t.name, t.created_at FROM tags AS t
        INNER JOIN content_tags AS ct ON ct.tag_id = t.id
        ORDER BY t.created_at DESC, t.id DESC');
    $stmt->execute();
    $tagRows = $stmt->fetchAll();
    $tags = $tagRows;

    $stmt = $pdo->prepare('SELECT c.id, c.cat_id, c.title_en, c.title_fa, c.body_enc,
            c.is_compressed, c.explanation_enc, c.explanation_is_compressed
        FROM contents AS c
        INNER JOIN cats ON cats.id = c.cat_id
        ORDER BY cats.sort_order, cats.id, c.updated_at DESC, c.id DESC');
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $contentTags = [];
    $stmt = $pdo->prepare('SELECT ct.content_id, t.id AS tag_id, t.name
        FROM content_tags AS ct
        INNER JOIN tags AS t ON t.id = ct.tag_id
        ORDER BY t.name COLLATE NOCASE');
    $stmt->execute();
    $tagLinks = $stmt->fetchAll();
    foreach ($tagLinks as $link) {
        $contentTags[(int) $link['content_id']][] = [
            'id' => (int) $link['tag_id'],
            'name' => (string) $link['name'],
        ];
    }

    foreach ($rows as $row) {
        $row['body'] = vault_decrypt((string) $row['body_enc'], (int) $row['is_compressed']);
        $row['explanation'] = (string) $row['explanation_enc'] === ''
            ? ''
            : vault_decrypt((string) $row['explanation_enc'], (int) $row['explanation_is_compressed']);
        $row['tags'] = $contentTags[(int) $row['id']] ?? [];
        $contents[] = $row;
    }
} catch (Throwable $exception) {
    $loadError = 'Vault data could not be decrypted. The key may have changed or stored data may be damaged.';
    $categories = [];
    $tags = [];
    $contents = [];
}

$contentsByCategory = [];
$categoryCounts = [];
$tagCategoryIds = [];
foreach ($contents as $content) {
    $categoryId = (int) $content['cat_id'];
    $contentsByCategory[$categoryId][] = $content;
    $categoryCounts[$categoryId] = ($categoryCounts[$categoryId] ?? 0) + 1;
    foreach ($content['tags'] as $tag) {
        $tagCategoryIds[(int) $tag['id']][$categoryId] = true;
    }
}

$flash = take_flash();
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en" dir="ltr" data-theme="<?= ($_COOKIE['vault-theme'] ?? '') === 'dark' ? 'dark' : 'light' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vault | Personal Vault</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <div class="layout">
        <aside class="sidebar">
            <header class="topbar">
                <a class="brand" href="index.php" aria-label="Vault home">
                    <span class="brand-mark" aria-hidden="true">V</span>
                    <span><strong>Vault</strong></span>
                </a>
            </header>
            <button class="filter-button category-filter is-active" type="button" data-cat-filter="all" aria-pressed="true">
                <span>All items</span>
            </button>
            <nav class="category-list" aria-label="Filter by category">
                <?php foreach ($categories as $category): ?>
                    <?php $categoryItemCount = (int) ($categoryCounts[(int) $category['id']] ?? 0); ?>
                    <div class="category-row sortable-category" data-sort-cat="<?= (int) $category['id'] ?>" draggable="true" title="Drag to reorder">
                        <button class="filter-button category-filter" type="button" data-cat-filter="<?= (int) $category['id'] ?>" aria-pressed="false">
                            <span class="category-name"><?= h($category['name']) ?></span>
                        </button>
                        <?php if ($categoryItemCount > 0): ?>
                            <span class="filter-count"><?= $categoryItemCount ?></span>
                        <?php else: ?>
                            <form class="category-delete-form" method="post" action="actions.php" data-category-name="<?= h($category['name']) ?>" title="Delete category">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                                <button class="category-delete" type="submit" aria-label="Delete category <?= h($category['name']) ?>"><svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
                            </form>
                        <?php endif; ?>
                        <button class="category-add" type="button" data-add-category="<?= (int) $category['id'] ?>" title="Add item to <?= h($category['name']) ?>" aria-label="Add item to <?= h($category['name']) ?>">
                            <svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        </button>
                        <svg class="lucide drag-handle" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="5" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                    </div>
                <?php endforeach; ?>
            </nav>
            <form class="category-sort-form" id="category-sort-form" method="post" action="actions.php" hidden>
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="sort_categories">
                <input type="hidden" name="category_order" id="category-order" value="">
                <button class="save-order-button" type="submit">Save order</button>
            </form>

            <form class="new-category-form" method="post" action="actions.php">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="action" value="add_category">
                <label class="sr-only" for="new-category-name">New category name</label>
                <input id="new-category-name" name="name" type="text" maxlength="100" placeholder="New category name" required>
            <button class="small-add" type="submit" title="Add category" aria-label="Add category"><svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
            </form>
            <div class="sidebar-footer">
                <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Switch to light theme" aria-pressed="false">
                    <svg class="lucide sun-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg>
                    <svg class="lucide moon-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.985 12.486a9 9 0 1 1-9.473-9.472c.405-.022.617.463.402.807a6.5 6.5 0 0 0 8.268 8.268c.344-.215.829-.003.803.397"/></svg>
                    <span id="theme-toggle-label">Light mode</span>
                </button>
            </div>
        </aside>

        <main class="main-content">
            <label class="search-box top-search">
                <svg class="lucide search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <span class="sr-only">Search titles</span>
                <input id="search-input" type="search" autocomplete="off" placeholder="Find titles...">
            </label>
            <?php if ($flash !== null): ?>
                <div class="notice <?= h($flash['type'] ?? 'success') ?>" role="status"><?= h($flash['message'] ?? '') ?></div>
            <?php endif; ?>
            <?php if ($loadError !== ''): ?>
                <div class="notice error" role="alert"><?= h($loadError) ?></div>
            <?php endif; ?>
            <section class="new-item-panel" id="new-item-panel" hidden>
                <div class="panel-heading">
                    <button class="icon-button close-panel" type="button" aria-label="Close form"><svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg></button>
                </div>
                <?php if ($categories === []): ?>
                    <p class="empty-categories">Create a category in the sidebar before adding an item.</p>
                <?php else: ?>
                    <form class="entry-form" method="post" action="actions.php">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                        <input type="hidden" name="action" value="add">
                        <div class="form-grid">
                            <label>LTR title <input type="text" name="title_en" maxlength="200" dir="ltr" placeholder="e.g. Restart nginx"></label>
                            <label>RTL title <input type="text" name="title_fa" maxlength="200" dir="rtl" placeholder="Enter the RTL title"></label>
                            <label>Category
                                <select name="cat_id" required>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= (int) $category['id'] ?>"><?= h($category['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Tags
                                <span class="tag-input-wrap"><input class="tag-input" type="text" name="tags" maxlength="500" autocomplete="off" aria-autocomplete="list" aria-expanded="false" placeholder="Separate with commas or spaces, e.g. server, linux"><span class="tag-suggestions" role="listbox" hidden></span></span>
                            </label>
                        </div>
                        <label>Main content
                            <textarea name="body" rows="8" dir="ltr" spellcheck="false" placeholder="Enter a command, password, token, or other text..."></textarea>
                        </label>
                        <label>RTL explanation
                            <textarea name="explanation" rows="5" dir="rtl" spellcheck="true" placeholder="Write an RTL explanation for this item..."></textarea>
                        </label>
                        <div class="form-actions"><button class="primary-button" type="submit">Save securely</button></div>
                    </form>
                <?php endif; ?>
            </section>

            <div class="content-area content-workspace">
                <section class="tag-section" aria-label="Filter by tag">
                    <div class="tag-list">
                        <button class="tag-chip is-active" type="button" data-tag-filter="all" aria-pressed="true">All</button>
                        <?php foreach ($tags as $tag): ?>
                            <button class="tag-chip" type="button" data-tag-filter="<?= (int) $tag['id'] ?>" data-tag-categories="<?= h(implode(' ', array_keys($tagCategoryIds[(int) $tag['id']] ?? []))) ?>" aria-pressed="false">#<?= h($tag['name']) ?></button>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="content-list" id="content-list" aria-label="Content list">
                <?php foreach ($categories as $category): ?>
                    <?php $categoryItems = $contentsByCategory[(int) $category['id']] ?? []; ?>
                    <?php if ($categoryItems === []) continue; ?>
                    <section class="category-group" data-category-group data-group-cat-id="<?= (int) $category['id'] ?>">
                        <h2 class="category-group-title"><?= h($category['name']) ?></h2>
                        <div class="category-items">
                <?php foreach ($categoryItems as $item): ?>
                    <?php
                    $tagIds = array_map(static fn(array $itemTag): int => $itemTag['id'], $item['tags']);
                    $tagNames = array_map(static fn(array $itemTag): string => $itemTag['name'], $item['tags']);
                    ?>
                    <article class="content-card" data-cat-id="<?= (int) $item['cat_id'] ?>"
                             data-tag-ids="<?= h(implode(' ', $tagIds)) ?>"
                             data-title-en="<?= h($item['title_en'] !== '' ? $item['title_en'] : '#' . (int) $item['id']) ?>"
                             data-title-fa="<?= h($item['title_fa']) ?>">
                        <div class="content-row">
                            <div class="card-head">
                                <div class="item-titles">
                                    <h3 dir="ltr"><?= h($item['title_en'] !== '' ? $item['title_en'] : '#' . (int) $item['id']) ?></h3>
                                </div>
                                <div class="item-actions">
                                    <button class="icon-button copy-button" type="button" title="Copy content" aria-label="Copy content"><svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/></svg></button>
                                    <button class="icon-button delete-button" type="button" data-delete-form="edit-form-<?= (int) $item['id'] ?>" title="Delete item" aria-label="Delete item"><svg class="lucide" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg></button>
                                    <button class="icon-button toggle-edit" type="button" title="View and edit" aria-label="View and edit" aria-expanded="false"><svg class="lucide chevron-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
                                </div>
                            </div>
                            <div class="card-subrow">
                                <div class="rtl-title-row" dir="rtl"><?= h($item['title_fa']) ?></div>
                                <div class="item-tags">
                                    <?php foreach ($item['tags'] as $itemTag): ?>
                                        <span class="inline-tag">#<?= h($itemTag['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <textarea class="copy-source" tabindex="-1" aria-hidden="true" readonly><?= h($item['body']) ?></textarea>
                        <div class="edit-panel" hidden>
                            <form class="entry-form" id="edit-form-<?= (int) $item['id'] ?>" method="post" action="actions.php">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <div class="form-grid">
                                    <label>LTR title <input type="text" name="title_en" maxlength="200" value="<?= h($item['title_en']) ?>" dir="ltr"></label>
                                    <label>RTL title <input type="text" name="title_fa" maxlength="200" value="<?= h($item['title_fa']) ?>" dir="rtl"></label>
                                    <label>Category
                                        <select name="cat_id" required>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === (int) $item['cat_id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label>Tags
                                        <span class="tag-input-wrap"><input class="tag-input" type="text" name="tags" maxlength="500" autocomplete="off" aria-autocomplete="list" aria-expanded="false" value="<?= h(implode(', ', $tagNames)) ?>" placeholder="Separate with commas or spaces"><span class="tag-suggestions" role="listbox" hidden></span></span>
                                    </label>
                                </div>
                                <label>Main content
                                    <textarea name="body" rows="8" dir="ltr" spellcheck="false"><?= h($item['body']) ?></textarea>
                                </label>
                                <label>RTL explanation
                                    <textarea name="explanation" rows="5" dir="rtl" spellcheck="true"><?= h($item['explanation']) ?></textarea>
                                </label>
                                <div class="form-actions spread-actions">
                                    <button class="primary-button" type="submit">Save changes</button>
                                    <button class="danger-button" type="submit" data-delete="true" formnovalidate>Delete item</button>
                                </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
                <div class="no-results" id="no-results" <?= $contents === [] ? '' : 'hidden' ?>>
                    <?php if ($contents === [] && $loadError === ''): ?>
                        <svg class="lucide empty-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9M10 13h4"/></svg><strong>No items yet</strong><span>Select “New item” to add your first entry.</span>
                    <?php else: ?>
                        <svg class="lucide empty-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg><strong>No items found</strong><span>Try changing your search or filters.</span>
                    <?php endif; ?>
                </div>
                </section>
            </div>
        </main>
    </div>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="script.js" defer></script>
</body>
</html>
