import Sortable from 'sortablejs';

/**
 * Vanilla JS, no framework: plain fetch + SortableJS is enough for a nested
 * drag-and-drop tree, so there's no reason to pull in a component framework for this screen.
 */
function buildTree(list) {
    return [...list.children]
        .filter((el) => el.matches('li'))
        .map((li) => {
            const childList = li.querySelector(':scope > ul');
            return {
                id: Number(li.dataset.id),
                children: childList ? buildTree(childList) : [],
            };
        });
}

function makeSortable(list, onChange) {
    Sortable.create(list, {
        group: 'menu-tree',
        animation: 150,
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onEnd: onChange,
    });

    list.querySelectorAll(':scope > li > ul').forEach((nested) => makeSortable(nested, onChange));
}

export function initMenuTreeEditor(root, saveUrl) {
    const list = root.querySelector('[data-menu-tree]');
    if (!list) return;

    let saveTimer = null;
    const scheduleSave = () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ nodes: buildTree(list) }),
            });
        }, 300);
    };

    makeSortable(list, scheduleSave);
}
