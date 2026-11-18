export function initHtmlEditor(root) {
    const surface = root.querySelector("[data-html-surface]");
    const textarea = root.querySelector("textarea");
    const error = root.querySelector("[data-editor-error]");
    const count = root.querySelector("[data-word-count]");
    const form = root.closest("form");
    let savedRange;

    surface.hidden = false;
    textarea.hidden = true;

    function rememberSelection() {
        const selection = window.getSelection();
        if (
            selection.rangeCount &&
            surface.contains(selection.anchorNode) &&
            surface.contains(selection.focusNode)
        ) {
            savedRange = selection.getRangeAt(0).cloneRange();
        }
    }

    function restoreSelection() {
        surface.focus();
        const selection = window.getSelection();
        selection.removeAllRanges();
        if (
            savedRange &&
            surface.contains(savedRange.commonAncestorContainer)
        ) {
            selection.addRange(savedRange);
        } else {
            const range = document.createRange();
            range.selectNodeContents(surface);
            range.collapse(false);
            selection.addRange(range);
        }
    }

    function sync() {
        textarea.value = surface.innerHTML;
        error.textContent =
            textarea.value.length > 200000
                ? "The body must not exceed 200,000 characters. Shorten it before saving."
                : "";
        const words = surface.innerText.trim().match(/\S+/gu) || [];
        count.textContent = `${words.length} words`;
        rememberSelection();
    }

    function command(name, value = null) {
        restoreSelection();
        // Native editing keeps this small and preserves the browser's undo stack.
        if (!document.execCommand(name, false, value)) {
            error.textContent =
                "This formatting action is unavailable. Select some text and try again.";
            return false;
        }
        sync();
        return true;
    }

    function clearFormatting() {
        const plain = document.createElement("div");
        const blocks = new Set([
            "P",
            "DIV",
            "H1",
            "H2",
            "H3",
            "H4",
            "H5",
            "H6",
            "UL",
            "OL",
            "LI",
            "BLOCKQUOTE",
            "PRE",
        ]);
        function copy(node, target, preformatted = false) {
            if (node.nodeType === Node.TEXT_NODE) {
                const lines = preformatted
                    ? node.textContent.split("\n")
                    : [node.textContent];
                lines.forEach((line, index) => {
                    if (index) target.append(document.createElement("br"));
                    target.append(document.createTextNode(line));
                });
            } else if (node.nodeType === Node.ELEMENT_NODE) {
                const tag = node.tagName;
                if (tag === "BR" || tag === "HR") {
                    target.append(document.createElement("br"));
                } else if (tag === "IMG") {
                    const image = document.createElement("img");
                    ["src", "alt", "title"].forEach((attribute) => {
                        if (node.hasAttribute(attribute)) {
                            image.setAttribute(
                                attribute,
                                node.getAttribute(attribute),
                            );
                        }
                    });
                    target.append(image);
                } else {
                    const content = blocks.has(tag)
                        ? document.createElement(tag === "P" ? "p" : "div")
                        : document.createDocumentFragment();
                    node.childNodes.forEach((child) =>
                        copy(child, content, preformatted || tag === "PRE"),
                    );
                    target.append(content);
                }
            }
        }
        surface.childNodes.forEach((node) => copy(node, plain));
        savedRange = document.createRange();
        savedRange.selectNodeContents(surface);
        // Replacement alone can inherit the first heading's block formatting.
        if (!command("formatBlock", "div")) return;
        savedRange = document.createRange();
        savedRange.selectNodeContents(surface);
        command("insertHTML", plain.innerHTML);
    }

    document.addEventListener("selectionchange", rememberSelection);
    surface.addEventListener("input", sync);
    surface.addEventListener("paste", (event) => {
        event.preventDefault();
        command("insertText", event.clipboardData.getData("text/plain"));
    });
    surface.addEventListener("drop", (event) => {
        event.preventDefault();
        error.textContent =
            "Use the image upload and library buttons to insert images.";
    });
    root.querySelectorAll("[data-html-command]").forEach((button) => {
        button.addEventListener("mousedown", (event) => event.preventDefault());
        button.addEventListener("click", () => {
            const action = button.dataset.htmlCommand;
            if (action === "clearFormatting") {
                clearFormatting();
            } else if (action === "link") {
                const url = window.prompt(
                    "Link URL (https://, http://, mailto:, /path or #anchor)",
                );
                if (url === null) return;
                if (
                    !/^(?:https?:\/\/|mailto:|\/(?!\/)|#)/i.test(url) ||
                    /[\s\\\u0000-\u001f\u007f]/u.test(url)
                ) {
                    error.textContent =
                        "Enter a safe link URL (https://, http://, mailto:, /path or #anchor).";
                    return;
                }
                command("createLink", url);
            } else if (["heading", "paragraph", "quote"].includes(action)) {
                command(
                    "formatBlock",
                    { heading: "h2", paragraph: "p", quote: "blockquote" }[
                        action
                    ],
                );
            } else {
                command(action);
            }
        });
    });
    root.querySelector("[data-inline-library]").addEventListener(
        "mousedown",
        () => rememberSelection(),
    );
    root.addEventListener("insert-media", (event) => {
        const media = event.detail;
        const image = document.createElement("img");
        image.src = media.large_url;
        image.alt = media.alt || media.original_name || "Image";
        command("insertHTML", image.outerHTML);
    });
    form.addEventListener("submit", (event) => {
        sync();
        if (
            textarea.value.length > 200000 ||
            (!surface.textContent.trim() && !surface.querySelector("img"))
        ) {
            event.preventDefault();
            error.textContent =
                textarea.value.length > 200000
                    ? "The body must not exceed 200,000 characters. Shorten it before saving."
                    : "Enter a body before saving.";
            surface.focus();
        }
    });
    sync();
}
