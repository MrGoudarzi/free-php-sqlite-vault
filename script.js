(() => {
    'use strict';

    const cards = [...document.querySelectorAll('.content-card')];
    const searchInput = document.getElementById('search-input');
    const noResults = document.getElementById('no-results');
    const toast = document.getElementById('toast');
    const layout = document.querySelector('.layout');
    const sidebar = document.querySelector('.sidebar');
    const themeToggle = document.getElementById('theme-toggle');
    const themeToggleLabel = document.getElementById('theme-toggle-label');

    function getThemeCookie() {
        const cookie = document.cookie
            .split('; ')
            .find((entry) => entry.startsWith('vault-theme='));

        return cookie ? decodeURIComponent(cookie.slice('vault-theme='.length)) : null;
    }

    function setTheme(theme, savePreference = true) {
        const selectedTheme = theme === 'light' ? 'light' : 'dark';
        const isLight = selectedTheme === 'light';

        document.documentElement.dataset.theme = selectedTheme;
        themeToggleLabel.textContent = isLight ? 'Dark mode' : 'Light mode';
        themeToggle.setAttribute('aria-label', `Switch to ${isLight ? 'dark' : 'light'} theme`);
        themeToggle.setAttribute('aria-pressed', String(isLight));

        if (savePreference) {
            document.cookie = `vault-theme=${encodeURIComponent(selectedTheme)}; Max-Age=31536000; Path=/; SameSite=Lax`;
        }
    }

    const initialTheme = getThemeCookie() === 'dark' ? 'dark' : 'light';
    setTheme(initialTheme, false);

    function updateDividerGap() {
        const activeFilter = document.querySelector('.filter-button.is-active[data-cat-filter]');
        const activeRow = activeFilter?.closest('.category-row') ?? activeFilter;

        if (!activeRow) {
            layout.classList.remove('has-divider-gap');
            return;
        }

        const bounds = activeRow.getBoundingClientRect();
        const gapTop = Math.max(0, bounds.top);
        const gapBottom = Math.min(window.innerHeight, bounds.bottom);

        if (gapBottom <= gapTop) {
            layout.classList.remove('has-divider-gap');
            return;
        }

        layout.style.setProperty('--divider-gap-top', `${gapTop}px`);
        layout.style.setProperty('--divider-gap-bottom', `${gapBottom}px`);
        layout.classList.add('has-divider-gap');
    }

    let activeCategory = 'all';
    let activeTag = 'all';
    let toastTimer;
    let ignoreCategoryClick = false;

    function applyFilters() {
        const query = searchInput.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const categoryMatches = activeCategory === 'all'
                || card.dataset.catId === activeCategory;
            const itemTags = card.dataset.tagIds ? card.dataset.tagIds.split(' ') : [];
            const tagMatches = activeTag === 'all' || itemTags.includes(activeTag);
            const titles = `${card.dataset.titleEn} ${card.dataset.titleFa}`.toLocaleLowerCase();
            const searchMatches = query === '' || titles.includes(query);
            const isVisible = categoryMatches && tagMatches && searchMatches;

            card.hidden = !isVisible;
            if (isVisible) visibleCount++;
        });

        document.querySelectorAll('[data-category-group]').forEach((group) => {
            const hasVisibleCards = [...group.querySelectorAll('.content-card')]
                .some((card) => !card.hidden);

            group.hidden = !hasVisibleCards;
            group.classList.toggle(
                'selected-category',
                activeCategory !== 'all' && group.dataset.groupCatId === activeCategory
            );
        });

        noResults.hidden = visibleCount > 0;
    }

    function updateTagVisibility() {
        const tagButtons = [...document.querySelectorAll('[data-tag-filter]')];

        tagButtons.forEach((button) => {
            const isAllTags = button.dataset.tagFilter === 'all';
            const categories = (button.dataset.tagCategories || '').split(' ');
            button.hidden = !isAllTags
                && activeCategory !== 'all'
                && !categories.includes(activeCategory);
        });

        const activeTagButton = tagButtons.find((button) => button.dataset.tagFilter === activeTag);
        if (activeTag !== 'all' && activeTagButton?.hidden) {
            activeTag = 'all';
            tagButtons.forEach((button) => {
                const isActive = button.dataset.tagFilter === 'all';
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', String(isActive));
            });
        }
    }

    function selectCategory(button) {
        activeCategory = button.dataset.catFilter;

        document.querySelectorAll('[data-cat-filter]').forEach((item) => {
            const isActive = item === button;
            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-pressed', String(isActive));
            item.closest('.category-row')?.classList.toggle('is-active', isActive);
        });

        updateTagVisibility();
        applyFilters();
        updateDividerGap();
    }

    function categoryOrder() {
        return [...document.querySelectorAll('.category-list .sortable-category')]
            .map((row) => row.dataset.sortCat);
    }

    function enableCategorySorting() {
        const list = document.querySelector('.category-list');
        const form = document.getElementById('category-sort-form');
        const orderInput = document.getElementById('category-order');
        const rows = [...list.querySelectorAll('.sortable-category')];
        let draggedRow = null;
        let orderAtDragStart = '';

        list.addEventListener('drop', () => requestAnimationFrame(updateDividerGap));

        rows.forEach((row) => {
            row.addEventListener('dragstart', (event) => {
                draggedRow = row;
                orderAtDragStart = categoryOrder().join(',');
                row.classList.add('dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', row.dataset.sortCat);
            });

            row.addEventListener('dragover', (event) => {
                event.preventDefault();
                if (!draggedRow || draggedRow === row) return;

                const bounds = row.getBoundingClientRect();
                const isHorizontal = getComputedStyle(list).display === 'flex';
                const moveAfter = isHorizontal
                    ? event.clientX > bounds.left + bounds.width / 2
                    : event.clientY > bounds.top + bounds.height / 2;

                list.insertBefore(draggedRow, moveAfter ? row.nextSibling : row);
            });

            row.addEventListener('drop', (event) => event.preventDefault());
            row.addEventListener('dragend', () => {
                if (!draggedRow) return;

                draggedRow.classList.remove('dragging');
                draggedRow = null;

                const order = categoryOrder().join(',');
                if (order !== orderAtDragStart) {
                    orderInput.value = order;
                    form.hidden = false;
                }

                ignoreCategoryClick = true;
                setTimeout(() => { ignoreCategoryClick = false; }, 0);
            });
        });

        form.addEventListener('submit', () => {
            orderInput.value = categoryOrder().join(',');
        });
    }

    function currentTagFragment(input) {
        const cursor = input.selectionStart ?? input.value.length;
        const textBeforeCursor = input.value.slice(0, cursor);
        return (textBeforeCursor.match(/[^,\s]*$/) || [''])[0]
            .replace(/^#/, '')
            .trim();
    }

    function addTagSuggestion(input, list, tag) {
        const option = document.createElement('button');
        option.type = 'button';
        option.className = 'tag-suggestion';
        option.setAttribute('role', 'option');
        option.textContent = `#${tag}`;
        option.addEventListener('mousedown', (event) => event.preventDefault());
        option.addEventListener('click', () => {
            const selectionStart = input.selectionStart ?? input.value.length;
            const selectionEnd = input.selectionEnd ?? selectionStart;
            const tokenStart = input.value.slice(0, selectionStart).search(/[^,\s]*$/);
            const prefix = input.value.slice(0, tokenStart);
            const suffix = input.value.slice(selectionEnd);
            const separator = suffix !== '' && /^[,\s]/.test(suffix) ? '' : ', ';
            const nextPosition = prefix.length + tag.length + separator.length;

            input.value = `${prefix}${tag}${separator}${suffix}`;
            input.focus();
            input.setSelectionRange(nextPosition, nextPosition);
            hideTagSuggestions(input, list);
        });

        list.appendChild(option);
    }

    function hideTagSuggestions(input, list) {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    }

    function enableTagSuggestions(input) {
        const list = input.parentElement.querySelector('.tag-suggestions');
        let debounceTimer;
        let requestController;

        async function loadSuggestions() {
            requestController?.abort();
            requestController = new AbortController();

            const url = `actions.php?action=tag_suggest&q=${encodeURIComponent(currentTagFragment(input))}`;
            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: requestController.signal,
                });
                if (!response.ok) {
                    hideTagSuggestions(input, list);
                    return;
                }

                const result = await response.json();
                list.replaceChildren();
                (result.tags || []).forEach((tag) => addTagSuggestion(input, list, tag));
                list.hidden = list.childElementCount === 0;
                input.setAttribute('aria-expanded', String(!list.hidden));
            } catch (error) {
                if (error.name !== 'AbortError') hideTagSuggestions(input, list);
            }
        }

        function queueSuggestions() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(loadSuggestions, 160);
        }

        input.addEventListener('focus', queueSuggestions);
        input.addEventListener('input', queueSuggestions);
        input.addEventListener('blur', () => {
            setTimeout(() => hideTagSuggestions(input, list), 120);
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') hideTagSuggestions(input, list);
        });
    }

    function enableCopyButtons() {
        document.querySelectorAll('.copy-button').forEach((button) => {
            button.addEventListener('click', async () => {
                const text = button.closest('.content-card').querySelector('.copy-source').value;
                try {
                    await navigator.clipboard.writeText(text);
                    showToast('Content copied');
                } catch (error) {
                    showToast('Copy failed. Open the app from localhost.');
                }
            });
        });
    }

    function showToast(message) {
        toast.textContent = message;
        toast.classList.add('visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toast.classList.remove('visible'), 2200);
    }

    function enableEditButtons() {
        document.querySelectorAll('.toggle-edit').forEach((button) => {
            button.addEventListener('click', () => {
                const card = button.closest('.content-card');
                const panel = card.querySelector('.edit-panel');
                const isOpening = panel.hidden;

                panel.hidden = !isOpening;
                card.classList.toggle('is-editing', isOpening);
                button.setAttribute('aria-expanded', String(isOpening));
                button.classList.toggle('rotated', isOpening);
            });
        });
    }

    function enableCategoryAddButtons() {
        const panel = document.getElementById('new-item-panel');
        document.querySelectorAll('[data-add-category]').forEach((button) => {
            button.addEventListener('click', () => {
                panel.hidden = false;
                const categorySelect = panel.querySelector('[name="cat_id"]');
                if (categorySelect) categorySelect.value = button.dataset.addCategory;

                panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                panel.querySelector('[name="title_en"]')?.focus({ preventScroll: true });
            });
        });

        document.querySelector('.close-panel').addEventListener('click', () => {
            panel.hidden = true;
        });
    }

    function confirmDeletes() {
        document.querySelectorAll('.entry-form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (event.submitter?.dataset.delete !== 'true') return;
                if (!confirm('Delete this item?')) {
                    event.preventDefault();
                    return;
                }
                form.querySelector('[name="action"]').value = 'delete';
            });
        });

        document.querySelectorAll('.delete-button[data-delete-form]').forEach((button) => {
            button.addEventListener('click', () => {
                if (!confirm('Delete this item?')) return;

                const form = document.getElementById(button.dataset.deleteForm);
                if (!form) return;

                form.querySelector('[name="action"]').value = 'delete';
                form.submit();
            });
        });
    }

    function confirmCategoryDeletes() {
        document.querySelectorAll('.category-delete-form').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const name = form.dataset.categoryName || 'this category';
                if (!confirm(`Delete category "${name}"?`)) {
                    event.preventDefault();
                }
            });
        });
    }

    document.querySelectorAll('[data-cat-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!ignoreCategoryClick) selectCategory(button);
        });
    });

    document.querySelectorAll('[data-tag-filter]').forEach((button) => {
        button.addEventListener('click', () => {
            activeTag = button.dataset.tagFilter;
            document.querySelectorAll('[data-tag-filter]').forEach((item) => {
                const isActive = item === button;
                item.classList.toggle('is-active', isActive);
                item.setAttribute('aria-pressed', String(isActive));
            });
            applyFilters();
        });
    });

    document.querySelectorAll('.tag-input').forEach(enableTagSuggestions);
    enableCategorySorting();
    enableCopyButtons();
    enableEditButtons();
    enableCategoryAddButtons();
    confirmDeletes();
    confirmCategoryDeletes();

    searchInput.addEventListener('input', applyFilters);
    themeToggle.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
        setTheme(nextTheme);
    });

    sidebar.addEventListener('scroll', updateDividerGap);
    window.addEventListener('resize', updateDividerGap);

    applyFilters();
    updateDividerGap();
})();
