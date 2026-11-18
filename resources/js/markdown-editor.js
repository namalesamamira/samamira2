import { requestJson } from "./admin-images";

export function initMarkdownEditor(root) {
    const textarea = root.querySelector("textarea");
    const preview = root.querySelector("[data-markdown-preview]");
    const error = root.querySelector("[data-preview-error]");
    const count = root.querySelector("[data-word-count]");
    let timer;
    let sequence = 0;
    let previewPending = false;
    let previewQueued = false;
    let submitting = false;
    let activePreview;

    async function update() {
        const current = sequence;
        try {
            const result = await requestJson(root.dataset.previewUrl, {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    body: textarea.value,
                    body_format: root.dataset.bodyFormat,
                }),
            });
            if (current !== sequence) return;
            preview.innerHTML = result.html;
            error.textContent = "";
        } catch (exception) {
            if (current === sequence) {
                error.textContent = `Preview unavailable: ${exception.message}`;
            }
        }
    }
    function refresh() {
        if (submitting) return;
        if (previewPending) {
            previewQueued = true;
            return;
        }
        previewPending = true;
        previewQueued = false;
        activePreview = update().finally(() => {
            previewPending = false;
            if (previewQueued) refresh();
        });
    }
    function changed() {
        sequence++;
        const words = textarea.value.trim().match(/\S+/gu) || [];
        count.textContent = `${words.length} words`;
        clearTimeout(timer);
        timer = setTimeout(refresh, 350);
    }
    function insert(before, after = "", placeholder = "text") {
        const start = textarea.selectionStart;
        const selected =
            textarea.value.slice(start, textarea.selectionEnd) || placeholder;
        textarea.setRangeText(
            before + selected + after,
            start,
            textarea.selectionEnd,
            "select",
        );
        textarea.focus();
        changed();
    }
    root.querySelectorAll("[data-markdown]").forEach((button) => {
        button.addEventListener("click", () => {
            const formats = {
                bold: ["**", "**"],
                italic: ["_", "_"],
                heading: ["\n## ", "\n", "Heading"],
                link: ["[", "](https://example.com)", "Link text"],
                list: ["\n- ", "\n", "List item"],
                quote: ["\n> ", "\n", "Quote"],
                code: ["\n```\n", "\n```\n", "code"],
            };
            insert(...formats[button.dataset.markdown]);
        });
    });
    root.addEventListener("insert-media", (event) => {
        const media = event.detail;
        const alt = (media.alt || media.original_name || "Image").replace(
            /[\[\]\\\r\n]/g,
            " ",
        );
        const start = textarea.selectionStart;
        textarea.setRangeText(
            `\n![${alt}](${media.large_url})\n`,
            start,
            textarea.selectionEnd,
            "end",
        );
        textarea.focus();
        changed();
    });
    textarea.addEventListener("input", changed);
    root.closest("form").addEventListener("submit", async (event) => {
        if (event.defaultPrevented) return;
        if (submitting) {
            if (previewPending) event.preventDefault();
            return;
        }
        submitting = true;
        clearTimeout(timer);
        if (previewPending) {
            // Finish session-writing preview requests before saving the post.
            event.preventDefault();
            const submitter = event.submitter;
            await activePreview;
            root.closest("form").requestSubmit(submitter);
        }
    });
    changed();
}
