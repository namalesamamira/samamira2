const { test, expect } = require("@playwright/test");

async function login(page, role = "admin") {
    await page.goto("/login");
    await page
        .getByLabel("Email", { exact: true })
        .fill(`${role}@blog.example.test`);
    await page
        .getByLabel("Password", { exact: true })
        .fill("blog-test-password");
    await page.getByRole("button", { name: "Log in", exact: true }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

test("public blog lists published posts and supports search", async ({
    page,
}) => {
    await page.goto("/blog");
    await expect(
        page
            .locator("article h2")
            .getByRole("link", { name: "Browser Alpha", exact: true }),
    ).toBeVisible();
    await expect(
        page
            .locator("article h2")
            .getByRole("link", { name: "Browser Beta", exact: true }),
    ).toBeVisible();
    await expect(page.getByText("Browser Draft", { exact: true })).toHaveCount(
        0,
    );
    await expect(
        page.getByText("Browser Scheduled", { exact: true }),
    ).toHaveCount(0);
    await page.getByPlaceholder("Search posts...").fill("Browser Alpha");
    await page.getByPlaceholder("Search posts...").press("Enter");
    await expect(page).toHaveURL(/q=Browser\+Alpha/);
    await expect(
        page.getByRole("link", { name: "Browser Alpha", exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("link", { name: "Browser Beta", exact: true }),
    ).toHaveCount(0);
    await page.getByPlaceholder("Search posts...").fill("no-such-blog-article");
    await page.getByPlaceholder("Search posts...").press("Enter");
    await expect(page.getByText("No posts yet.")).toBeVisible();
});

test("article renders Markdown and approved comments", async ({ page }) => {
    await page.goto("/blog/browser-alpha");
    await expect(
        page.getByRole("heading", { name: "Browser Alpha", exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("heading", { name: "Browser article", exact: true }),
    ).toBeVisible();
    await expect(page.locator("strong")).toHaveText("bold");
    await expect(page.getByText("Visible browser comment")).toBeVisible();
    await expect(page.getByText("Hidden browser comment")).toHaveCount(0);
});

test("category includes descendant posts and child breadcrumbs", async ({
    page,
}) => {
    await page.goto("/blog/category/browser-news");
    await expect(
        page.getByRole("heading", { name: "Browser News", exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("link", { name: "Browser Alpha", exact: true }),
    ).toBeVisible();
    await page.getByRole("link", { name: "Browser Beta", exact: true }).click();
    await page
        .getByRole("link", { name: "Browser Updates", exact: true })
        .click();
    await expect(
        page.getByRole("heading", { name: "Browser Updates", exact: true }),
    ).toBeVisible();
    await expect(
        page.locator("main nav").getByRole("link", { name: "Browser News" }),
    ).toBeVisible();
    await expect(
        page.getByRole("link", { name: "Browser Alpha", exact: true }),
    ).toHaveCount(0);
});

test("draft and missing articles return 404", async ({ page }) => {
    for (const slug of ["browser-draft", "browser-scheduled", "no-such-post"]) {
        const response = await page.goto(`/blog/${slug}`);
        expect(response.status()).toBe(404);
    }
});

test("guest table access redirects to login", async ({ page }) => {
    await page.goto("/blogs/table");
    await expect(page).toHaveURL(/\/login$/);
});

test("admin table uses Tabler, shows actions and paginates", async ({
    page,
}) => {
    await login(page);
    await page.goto("/blogs/table");
    const table = page.getByRole("table", { name: "Blog posts" });
    await expect(table).toBeVisible();
    await expect(
        table.getByRole("columnheader", { name: "Actions" }),
    ).toBeVisible();
    await expect(table.getByRole("row")).toHaveCount(21);
    await expect(
        table.getByText("Browser Draft", { exact: true }),
    ).toBeVisible();
    await expect(
        table.getByText("Browser Scheduled", { exact: true }),
    ).toBeVisible();
    await expect(
        table.getByRole("link", { name: "Edit Browser Alpha", exact: true }),
    ).toHaveAttribute("href", /\/admin\/posts\/\d+\/edit$/);
    await expect(
        table.getByRole("button", {
            name: "Delete Browser Alpha",
            exact: true,
        }),
    ).toBeVisible();
    await expect(
        table.getByRole("columnheader", { name: "Title", exact: true }),
    ).toHaveCSS("text-transform", "uppercase");
    await page.getByRole("link", { name: /^Next/ }).click();
    await expect(page).toHaveURL(/page=2/);
    await expect(
        table.getByText("Archive draft 1", { exact: true }),
    ).toBeVisible();
});

test("table edit opens admin form and saves the post", async ({ page }) => {
    await login(page);
    await page.goto("/blogs/table");
    await page
        .getByRole("link", { name: "Edit Browser Editable", exact: true })
        .click();
    await expect(page).toHaveURL(/\/admin\/posts\/\d+\/edit$/);
    await expect(
        page.getByRole("heading", { name: "Edit post", exact: true }),
    ).toBeVisible();
    await page
        .locator('input[name="title"]')
        .fill("Browser Edited successfully");
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    await expect(
        page.getByText("Post updated.", { exact: true }),
    ).toBeVisible();
    await page.goto("/blogs/table");
    await expect(
        page.getByRole("link", {
            name: "Edit Browser Edited successfully",
            exact: true,
        }),
    ).toBeVisible();
});

test("admin can create a published article through the editor", async ({
    page,
}) => {
    await login(page);
    await page.goto("/blogs/table");
    await page.getByRole("link", { name: "New post", exact: true }).click();
    await page.locator('input[name="title"]').fill("Browser Created article");
    await page
        .locator('textarea[name="body"]')
        .fill("# Created through browser");
    await page.locator('select[name="status"]').selectOption("published");
    await page.locator('input[name="published_at"]').fill("2025-01-01T10:00");
    const bytes = Buffer.from(
        "R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7",
        "base64",
    );
    await page.getByLabel("Choose images (JPG, PNG or GIF)").setInputFiles([
        { name: "first.gif", mimeType: "image/gif", buffer: bytes },
        { name: "second.gif", mimeType: "image/gif", buffer: bytes },
    ]);
    await expect(page.locator('input[name="images[]"]')).toHaveCount(2);
    const uploaded = await page
        .locator('input[name="images[]"]')
        .evaluateAll((fields) => fields.map((field) => field.value));
    await page
        .getByRole("button", { name: "Move up image 2", exact: true })
        .click();
    await expect(page.locator('input[name="images[]"]').first()).toHaveValue(
        uploaded[1],
    );
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(
        page.getByText("Post created.", { exact: true }),
    ).toBeVisible();
    await page.goto("/blog/browser-created-article");
    await expect(
        page.getByRole("heading", {
            name: "Browser Created article",
            exact: true,
        }),
    ).toBeVisible();
    const main = page.locator("article > img");
    await expect(main).toHaveAttribute(
        "src",
        new RegExp(`/img/large/${uploaded[1]}$`),
    );
    await expect(main).toHaveJSProperty("naturalWidth", 1100);
    await expect(main).toHaveJSProperty("naturalHeight", 720);
    const api = await (
        await page.request.get("/api/posts/browser-created-article")
    ).json();
    expect(api.data.images).toEqual([uploaded[1], uploaded[0]]);
    await page.goto(`/admin/posts/${api.data.id}/edit`);
    await expect(page.locator('input[name="images[]"]')).toHaveCount(2);
    await page
        .getByRole("button", { name: "Remove image 1", exact: true })
        .click();
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    await page.goto("/blog/browser-created-article");
    await expect(page.locator("article > img")).toHaveAttribute(
        "src",
        new RegExp(`/img/large/${uploaded[0]}$`),
    );
    await page.goto("/blog?q=Browser+Created+article");
    await expect(page.locator("article > img")).toHaveAttribute(
        "src",
        new RegExp(`/img/thumb/${uploaded[0]}$`),
    );
    await expect(page.locator("article > img")).toHaveJSProperty(
        "naturalWidth",
        120,
    );
});

test("admin can rebuild images with visible progress", async ({ page }) => {
    await login(page);
    await page.goto("/admin/images/resize");
    await expect(
        page.getByRole("heading", { name: "Resize blog images" }),
    ).toBeVisible();
    await page.getByRole("button", { name: "Start / resume resizing" }).click();
    await expect(page.locator("[data-resize-status]")).toContainText(
        "completed.",
    );
    await expect(page.locator("[data-resize-status]")).toContainText(
        "0 failed",
    );
    const progress = page.getByRole("progressbar", {
        name: "Image resize progress",
    });
    expect(
        await progress.evaluate((element) => element.value === element.max),
    ).toBe(true);
    await page.reload();
    await expect(page.locator("[data-resize-status]")).toContainText(
        "completed.",
    );
});

test("invalid uploads show an error without losing form data", async ({
    page,
}) => {
    await login(page, "editor");
    await page.goto("/admin/posts/create");
    await page.locator('input[name="title"]').fill("Keep my unsaved title");
    await page.getByLabel("Choose images (JPG, PNG or GIF)").setInputFiles({
        name: "broken.png",
        mimeType: "image/png",
        buffer: Buffer.from("not an image"),
    });
    await expect(page.locator("[data-image-error]")).not.toBeEmpty();
    await expect(page.locator("[data-image-status]")).toContainText(
        "Upload failed.",
    );
    await expect(page.locator('input[name="title"]')).toHaveValue(
        "Keep my unsaved title",
    );
    await expect(page.locator('input[name="images[]"]')).toHaveCount(0);
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page.locator("[data-image-error]")).toContainText(
        "Choose at least one main image",
    );
    await expect(page).toHaveURL(/\/admin\/posts\/create$/);
});

test("delete confirmation can be cancelled", async ({ page }) => {
    await login(page);
    await page.goto("/blogs/table");
    page.once("dialog", (dialog) => dialog.dismiss());
    await page
        .getByRole("button", { name: "Delete Browser Keep", exact: true })
        .click();
    await page.reload();
    await expect(
        page.getByRole("button", { name: "Delete Browser Keep", exact: true }),
    ).toBeVisible();
});

test("confirmed deletion removes the post and returns to the table", async ({
    page,
}) => {
    await login(page);
    await page.goto("/blogs/table");
    page.once("dialog", (dialog) => dialog.accept());
    await page
        .getByRole("button", { name: "Delete Browser Deletable", exact: true })
        .click();
    await expect(page).toHaveURL(/\/blogs\/table$/);
    await expect(page.getByRole("status")).toHaveText("Post deleted.");
    await expect(
        page.getByRole("button", {
            name: "Delete Browser Deletable",
            exact: true,
        }),
    ).toHaveCount(0);
    await page.reload();
    await expect(
        page.getByRole("button", {
            name: "Delete Browser Deletable",
            exact: true,
        }),
    ).toHaveCount(0);
});

test("editor can edit but cannot delete even by direct request", async ({
    page,
}) => {
    await login(page, "editor");
    await page.goto("/blogs/table");
    await expect(page.getByRole("button", { name: /^Delete / })).toHaveCount(0);
    const href = await page
        .getByRole("link", { name: "Edit Browser Keep", exact: true })
        .getAttribute("href");
    const id = href.match(/\/posts\/(\d+)\/edit$/)[1];
    const token = await page
        .locator('meta[name="csrf-token"]')
        .getAttribute("content");
    const response = await page.request.delete(`/blogs/table/${id}`, {
        headers: { "X-CSRF-TOKEN": token, Accept: "application/json" },
    });
    expect(response.status()).toBe(403);
    await page.goto(href);
    await expect(
        page.getByRole("heading", { name: "Edit post", exact: true }),
    ).toBeVisible();
});

test("author role cannot access the management table", async ({ page }) => {
    await login(page, "author");
    const response = await page.goto("/blogs/table");
    expect(response.status()).toBe(403);
});

test("management table stays usable on mobile", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page);
    await page.goto("/blogs/table");
    await expect(
        page.getByRole("heading", { name: "Posts", exact: true }),
    ).toBeVisible();
    await expect(
        page.getByRole("link", { name: "New post", exact: true }),
    ).toBeVisible();
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth,
        ),
    ).toBe(true);
    expect(
        await page
            .locator(".table-responsive")
            .evaluate((element) => element.scrollWidth > element.clientWidth),
    ).toBe(true);
});
