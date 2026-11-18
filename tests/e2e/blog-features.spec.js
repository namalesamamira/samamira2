const { test, expect } = require("@playwright/test");

async function login(page, role = "editor") {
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

test("search sorting persists and taxonomy links lead to public archives", async ({
    page,
}) => {
    await page.goto("/blog?q=Browser&sort=alphabetical");
    const titles = page.locator("article h2 a");
    const alphabetic = await titles.allTextContents();
    expect(alphabetic.length).toBeGreaterThanOrEqual(2);
    expect(alphabetic).toEqual(
        [...alphabetic].sort((a, b) => a.localeCompare(b)),
    );
    await page.getByLabel("Sort results").selectOption("created");
    await page.getByRole("button", { name: "Search", exact: true }).click();
    await expect(page).toHaveURL(/sort=created/);
    await expect(page.getByPlaceholder("Search posts...")).toHaveValue(
        "Browser",
    );
    await page.getByLabel("Sort results").selectOption("relevance");
    await page.getByRole("button", { name: "Search", exact: true }).click();
    await expect(page).toHaveURL(/sort=relevance/);
    await page.goto("/blog/browser-alpha");
    await expect(page).toHaveTitle("Browser Alpha SEO");
    await expect(
        page.locator('meta[property="og:description"]'),
    ).toHaveAttribute("content", "Browser Alpha description");
    const schema = JSON.parse(
        await page.locator('script[type="application/ld+json"]').textContent(),
    );
    expect(schema["@type"]).toBe("BlogPosting");
    await page
        .getByRole("link", { name: "Browser Topic", exact: true })
        .click();
    await expect(
        page.getByRole("heading", { name: "Tag: Browser Topic", exact: true }),
    ).toBeVisible();
    await expect(page.locator("article h2 a")).toHaveCount(2);
    await page.goto("/blog/browser-alpha");
    await page
        .getByRole("link", { name: "Browser Writer", exact: true })
        .click();
    await expect(page.getByText("Browser writer biography")).toBeVisible();
});

test("Markdown toolbar, live preview, library selection and inline insertion work together", async ({
    page,
}) => {
    await login(page);
    await page.goto("/admin/posts/create");
    const body = page.getByLabel("Body (Markdown)", { exact: true });
    await body.fill("Some words");
    await expect(page.locator("[data-word-count]")).toHaveText("2 words");
    await body.evaluate((element) => {
        element.focus();
        element.setSelectionRange(0, 4);
    });
    await page.getByRole("button", { name: "Bold", exact: true }).click();
    await expect(body).toHaveValue("**Some** words");
    await expect(page.locator("[data-markdown-preview] strong")).toHaveText(
        "Some",
    );
    await page
        .getByRole("button", { name: "Choose from media library", exact: true })
        .click();
    const picker = page.locator("[data-media-picker]");
    await picker.getByLabel("Search media library").fill("Reusable seed");
    await picker
        .getByRole("button", { name: "Find images", exact: true })
        .click();
    await picker
        .getByRole("button", {
            name: "Use Reusable seed image.jpg",
            exact: true,
        })
        .click();
    await expect(page.locator('input[name="images[]"]')).toHaveCount(1);
    await picker
        .getByRole("button", { name: "Close media library", exact: true })
        .click();
    await body.evaluate((element) => {
        element.focus();
        element.setSelectionRange(element.value.length, element.value.length);
    });
    await page
        .getByRole("button", { name: "Insert library image", exact: true })
        .click();
    await picker.getByLabel("Search media library").fill("Reusable seed");
    await picker
        .getByRole("button", { name: "Find images", exact: true })
        .click();
    await picker
        .getByRole("button", {
            name: "Use Reusable seed image.jpg",
            exact: true,
        })
        .click();
    await expect(body).toHaveValue(
        /!\[Seed image\]\(.*\/img\/large\/.*\.jpg\)/,
    );
    await expect(page.locator("[data-markdown-preview] img")).toBeVisible();
    await page.locator('input[name="title"]').fill("Library editor article");
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    await expect(
        page.getByText("Post created.", { exact: true }),
    ).toBeVisible();
});

test("reader comments remain private until approved and can be rejected afterwards", async ({
    page,
}) => {
    await page.goto("/blog/browser-alpha");
    await page.getByLabel("Name", { exact: true }).fill("Browser Commenter");
    await page
        .getByLabel("Email", { exact: true })
        .fill("browser-commenter@example.test");
    await page
        .getByLabel("Comment", { exact: true })
        .fill("Browser moderation workflow comment");
    // Retry after the server's minimum form-age spam guard.
    await expect(async () => {
        await page
            .getByRole("button", { name: "Submit comment", exact: true })
            .click();
        await expect(page.getByRole("status")).toContainText(
            "awaiting moderation",
        );
    }).toPass({ intervals: [3500], timeout: 10000 });
    await expect(
        page.getByText("Browser moderation workflow comment", { exact: true }),
    ).toHaveCount(0);
    await login(page);
    await page.goto("/admin/comments");
    const comment = page
        .locator("article")
        .filter({ hasText: "Browser moderation workflow comment" });
    await expect(comment).toHaveCount(1);
    await comment.getByRole("button", { name: "Approve", exact: true }).click();
    await page.goto("/blog/browser-alpha");
    await expect(
        page.getByText("Browser moderation workflow comment", { exact: true }),
    ).toBeVisible();
    await expect(
        page.getByText("browser-commenter@example.test", { exact: true }),
    ).toHaveCount(0);
    await page.goto("/admin/comments?status=approved");
    await page
        .locator("article")
        .filter({ hasText: "Browser moderation workflow comment" })
        .getByRole("button", { name: "Reject", exact: true })
        .click();
    await page.goto("/blog/browser-alpha");
    await expect(
        page.getByText("Browser moderation workflow comment", { exact: true }),
    ).toHaveCount(0);
});

test("media metadata can be edited and used images have no cleanup action", async ({
    page,
}) => {
    await login(page, "admin");
    await page.goto("/admin/media?q=Reusable+seed");
    await page
        .getByRole("link", { name: "Edit metadata and crop", exact: true })
        .click();
    await page
        .getByLabel("Caption", { exact: true })
        .fill("Shared library caption");
    await page
        .getByRole("button", { name: "Save image metadata", exact: true })
        .click();
    await expect(
        page.getByText(
            "Image metadata saved. Changed crops have been rebuilt.",
            { exact: true },
        ),
    ).toBeVisible();
    await expect(
        page.getByRole("button", { name: "Delete unused image permanently" }),
    ).toHaveCount(0);
    await page.goto("/blog/browser-alpha");
    await expect(
        page.getByText("Shared library caption", { exact: true }),
    ).toBeVisible();
});

test("RSS and sitemap endpoints provide XML documents", async ({ request }) => {
    const rss = await request.get("/blog/feed.xml");
    expect(rss.ok()).toBe(true);
    expect(rss.headers()["content-type"]).toContain("application/rss+xml");
    expect(await rss.text()).toContain('<rss version="2.0">');
    const sitemap = await request.get("/sitemap.xml");
    expect(sitemap.ok()).toBe(true);
    expect(await sitemap.text()).toContain("/blog/browser-alpha</loc>");
    expect(await sitemap.text()).not.toContain("/blog/browser-draft</loc>");
});
