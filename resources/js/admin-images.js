import Sortable from "sortablejs";

export async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: "application/json",
            "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                .content,
            ...options.headers,
        },
    });
    const data = response.headers
        .get("content-type")
        ?.includes("application/json")
        ? await response.json()
        : null;
    if (!response.ok) {
        const messages = data?.errors
            ? Object.values(data.errors).flat().join(" ")
            : data?.message;
        throw new Error(
            messages ||
                `Image request failed (HTTP ${response.status}). Please try again.`,
        );
    }
    if (data === null)
        throw new Error("The server returned an unexpected image response.");
    return data;
}

export function initPostImages(root) {
    const form = root.closest("form");
    const input = root.querySelector("[data-image-files]");
    const list = root.querySelector("[data-image-list]");
    const status = root.querySelector("[data-image-status]");
    const error = root.querySelector("[data-image-error]");
    let uploading = false;
    let items = [...list.children].map((item) => ({
        filename: item.dataset.filename,
        url: item.querySelector("img").src,
    }));

    function render() {
        list.replaceChildren();
        items.forEach((item, index) => {
            const row = document.createElement("li");
            row.dataset.filename = item.filename;
            row.className =
                "border rounded p-2 flex gap-3 items-center flex-wrap";
            const preview = document.createElement("img");
            preview.src = item.url;
            preview.alt = `Post image ${index + 1}`;
            preview.width = 120;
            preview.height = 120;
            preview.className = "object-cover rounded";
            const field = document.createElement("input");
            field.type = "hidden";
            field.name = "images[]";
            field.value = item.filename;
            const label = document.createElement("span");
            label.textContent =
                index === 0 ? "Main image" : `Attachment ${index}`;
            row.append(preview, field, label);

            function button(text, action, disabled = false) {
                const control = document.createElement("button");
                control.type = "button";
                control.textContent = text;
                control.className = "border rounded px-2 py-1 text-sm";
                control.disabled = disabled || uploading;
                control.setAttribute(
                    "aria-label",
                    `${text} image ${index + 1}`,
                );
                if (action) control.addEventListener("click", action);
                row.append(control);
                return control;
            }
            button("Drag", null).dataset.imageHandle = "";
            function move(offset) {
                [items[index], items[index + offset]] = [
                    items[index + offset],
                    items[index],
                ];
                render();
                list.children[index + offset].querySelector("button").focus();
                status.textContent =
                    "Image order updated. The first image is the main image.";
            }
            button("Move up", () => move(-1), index === 0);
            button("Move down", () => move(1), index === items.length - 1);
            button("Remove", () => {
                items.splice(index, 1);
                render();
                status.textContent =
                    "Image removed from this post. Save to apply the change.";
            });
            list.append(row);
        });
    }

    const sortable = Sortable.create(list, {
        animation: 150,
        draggable: "[data-filename]",
        handle: "[data-image-handle]",
        onEnd() {
            items = [...list.children].map((row) =>
                items.find((item) => item.filename === row.dataset.filename),
            );
            render();
            status.textContent =
                "Image order updated. The first image is the main image.";
        },
    });
    function setBusy(busy) {
        uploading = busy;
        input.disabled = busy;
        sortable.option("disabled", busy);
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = busy;
        });
        render();
    }

    const picker = root.querySelector("[data-media-picker]");
    const results = root.querySelector("[data-library-results]");
    const more = root.querySelector("[data-library-more]");
    let next = null;
    let inline = false;
    async function loadLibrary(url, append = false) {
        try {
            const data = await requestJson(url);
            if (!append) results.replaceChildren();
            next = data.next;
            more.hidden = !next;
            data.images.forEach((image) => {
                const card = document.createElement("div");
                const preview = document.createElement("img");
                preview.src = image.url;
                preview.alt =
                    image.alt || image.original_name || "Library image";
                preview.width = 120;
                preview.height = 120;
                const choose = document.createElement("button");
                choose.type = "button";
                choose.className = "border rounded p-2 block";
                choose.textContent = `Use ${image.original_name || image.filename}`;
                choose.addEventListener("click", () => {
                    if (uploading) {
                        error.textContent =
                            "Wait for uploads to finish before selecting library images.";
                        return;
                    }
                    if (inline) {
                        form.querySelector("[data-blog-editor]").dispatchEvent(
                            new CustomEvent("insert-media", { detail: image }),
                        );
                        picker.hidden = true;
                        return;
                    }
                    if (
                        items.some((item) => item.filename === image.filename)
                    ) {
                        status.textContent = "This image is already selected.";
                    } else if (items.length >= 20) {
                        error.textContent =
                            "A post can have at most 20 images.";
                    } else {
                        items.push(image);
                        render();
                        status.textContent =
                            "Library image added. Save the post to apply.";
                    }
                });
                card.append(preview, choose);
                results.append(card);
            });
            if (!data.images.length && !append)
                results.textContent = "No images found.";
        } catch (exception) {
            error.textContent = `Media library unavailable: ${exception.message}`;
        }
    }
    function openLibrary(useInline) {
        inline = useInline;
        picker.hidden = false;
        loadLibrary(root.dataset.libraryUrl);
        picker.querySelector("input").focus();
    }
    form.querySelector("[data-inline-library]").addEventListener("click", () =>
        openLibrary(true),
    );
    root.querySelector("[data-open-library]").addEventListener("click", () =>
        openLibrary(false),
    );
    root.querySelector("[data-close-library]").addEventListener("click", () => {
        picker.hidden = true;
    });
    const searchLibrary = () => {
        const url = new URL(root.dataset.libraryUrl);
        url.searchParams.set(
            "q",
            root.querySelector("[data-library-query]").value,
        );
        loadLibrary(url);
    };
    root.querySelector("[data-library-search]").addEventListener(
        "click",
        searchLibrary,
    );
    root.querySelector("[data-library-query]").addEventListener(
        "keydown",
        (event) => {
            if (event.key === "Enter") {
                event.preventDefault();
                searchLibrary();
            }
        },
    );
    more.addEventListener("click", () => {
        if (next) loadLibrary(next, true);
    });

    input.addEventListener("change", async () => {
        const files = [...input.files];
        error.textContent = "";
        if (!files.length) return;
        if (items.length + files.length > 20) {
            error.textContent =
                "A post can have at most 20 images. Remove an image before adding more.";
            input.value = "";
            return;
        }
        setBusy(true);
        const previews = files.map((file) => URL.createObjectURL(file));
        previews.forEach((url) => {
            const row = document.createElement("li");
            const image = document.createElement("img");
            image.src = url;
            image.alt = "Uploading image preview";
            image.width = 120;
            image.height = 120;
            row.append(image);
            list.append(row);
        });
        status.textContent = `Uploading and resizing ${files.length} image(s)...`;
        try {
            const data = new FormData();
            files.forEach((file) => data.append("files[]", file));
            const result = await requestJson(root.dataset.uploadUrl, {
                method: "POST",
                body: data,
            });
            if (
                !Array.isArray(result.images) ||
                result.images.length !== files.length ||
                result.images.some(
                    (image) =>
                        typeof image.filename !== "string" ||
                        typeof image.url !== "string",
                )
            ) {
                throw new Error(
                    "The server did not confirm all uploaded images.",
                );
            }
            items.push(...result.images);
            status.textContent = `${items.length} image(s) ready. The first image is the main image.`;
        } catch (exception) {
            error.textContent = exception.message;
            status.textContent =
                "Upload failed. Your previous images have not changed. Choose the files again to retry.";
        } finally {
            previews.forEach((url) => URL.revokeObjectURL(url));
            input.value = "";
            setBusy(false);
        }
    });
    form.addEventListener("submit", (event) => {
        if (uploading || items.length === 0) {
            event.preventDefault();
            error.textContent = uploading
                ? "Wait for image uploads to finish."
                : "Choose at least one main image before saving.";
        }
    });
    render();
}

export async function initImageRebuild(root) {
    const button = root.querySelector("[data-resize-start]");
    const progress = root.querySelector("progress");
    const status = root.querySelector("[data-resize-status]");
    const error = root.querySelector("[data-resize-error]");
    const errors = root.querySelector("[data-resize-errors]");

    function render(job) {
        progress.max = job?.total || 1;
        progress.value = job?.processed || 0;
        status.textContent = job
            ? `${job.processed} / ${job.total} images processed; ${job.failed} failed. ${job.status.replaceAll("_", " ")}.`
            : "No previous resize job. Ready to start.";
        errors.replaceChildren();
        (job?.errors || []).forEach((failure) => {
            const row = document.createElement("li");
            row.textContent = `${failure.filename}: ${failure.message}`;
            errors.append(row);
        });
    }

    button.addEventListener("click", async () => {
        button.disabled = true;
        error.textContent = "";
        try {
            let { job } = await requestJson(root.dataset.startUrl, {
                method: "POST",
            });
            render(job);
            while (job.status === "running") {
                const url = root.dataset.stepUrl.replace(
                    "00000000-0000-0000-0000-000000000000",
                    job.id,
                );
                ({ job } = await requestJson(url, { method: "POST" }));
                render(job);
            }
        } catch (exception) {
            error.textContent = `${exception.message} Progress is saved. Use Start / resume to retry.`;
        } finally {
            button.disabled = false;
        }
    });

    try {
        const { job } = await requestJson(root.dataset.statusUrl);
        render(job);
    } catch (exception) {
        status.textContent = "Unable to load previous resize progress.";
        error.textContent = exception.message;
    }
}
