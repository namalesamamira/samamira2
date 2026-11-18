const { test, expect } = require("@playwright/test");

test.skip(
    process.env.PLAYWRIGHT_BLOG_EDITOR !== "html",
    "Run with PLAYWRIGHT_BLOG_EDITOR=html",
);

test("HTML WYSIWYG formatting, cursor image insertion, save and reopening work on mobile", async ({
    page,
}) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto("/login");
    await page
        .getByLabel("Email", { exact: true })
        .fill("editor@blog.example.test");
    await page
        .getByLabel("Password", { exact: true })
        .fill("blog-test-password");
    await page.getByRole("button", { name: "Log in", exact: true }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    const previewRequests = [];
    page.on("request", (request) => {
        if (request.url().includes("/markdown/preview")) {
            previewRequests.push(request.url());
        }
    });
    await page.goto("/admin/posts/create");
    await expect(page.locator("[data-markdown-preview]")).toHaveCount(0);
    await expect(page.locator("[data-preview-url]")).toHaveCount(0);
    const body = page.getByRole("textbox", {
        name: "Body (HTML)",
        exact: true,
    });
    await body.fill("Some words");
    await expect(page.locator("[data-word-count]")).toHaveText("2 words");
    await body.evaluate((element) => {
        const range = document.createRange();
        range.setStart(element.firstChild, 0);
        range.setEnd(element.firstChild, 4);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    });
    await page.getByRole("button", { name: "Bold", exact: true }).click();
    await expect(body.locator("b, strong")).toHaveText("Some");
    const picker = page.locator("[data-media-picker]");
    await page
        .getByRole("button", { name: "Choose from media library", exact: true })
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
    await picker
        .getByRole("button", { name: "Close media library", exact: true })
        .click();
    await body.evaluate((element) => {
        element.focus();
        const range = document.createRange();
        range.setStart(element.lastChild, 1);
        range.collapse(true);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    });
    await page
        .getByRole("button", { name: "Insert library image", exact: true })
        .click();
    await picker
        .getByRole("button", {
            name: "Use Reusable seed image.jpg",
            exact: true,
        })
        .click();
    await expect(body.locator("img")).toHaveAttribute("alt", "Seed image");
    await expect(body.locator("img")).toHaveAttribute(
        "src",
        /\/img\/large\/.*\.jpg$/,
    );
    expect(
        await body
            .locator("img")
            .evaluate((image) => image.nextSibling.textContent),
    ).toBe("words");
    await expect(body.locator("img")).toBeVisible();
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth > window.innerWidth,
    );
    expect(overflow).toBe(false);
    await page.locator('input[name="title"]').fill("HTML WYSIWYG browser post");
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    const row = page
        .locator("tr")
        .filter({ hasText: "HTML WYSIWYG browser post" });
    await row.getByRole("link", { name: "Edit", exact: true }).click();
    await expect(body.locator("b, strong")).toHaveText("Some");
    await expect(body.locator("img")).toHaveAttribute("alt", "Seed image");
    await expect(page.locator('input[name="body_format"]')).toHaveValue("html");
    const original = await body.evaluate((element) => {
        const image = element.querySelector("img").outerHTML;
        element.innerHTML =
            '<h2><strong>Heading</strong></h2><p><em>First line</em><br><u>Second line</u><br><br>After blank line</p><ul><li>One</li><li><a href="https://example.test">Two</a></li></ul><blockquote><p>Quoted text</p></blockquote><pre>Code line\n\nNext code line</pre><p>Image ' +
            image +
            " end</p>";
        element.dispatchEvent(new Event("input", { bubbles: true }));
        element.focus();
        const range = document.createRange();
        range.selectNodeContents(element.querySelector("strong"));
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
        return {
            text: element.innerText,
            html: element.innerHTML,
            image: element.querySelector("img").getAttribute("src"),
        };
    });
    const originalCount = await page.locator("[data-word-count]").textContent();
    await page
        .getByRole("button", { name: "Clear formatting", exact: true })
        .click();
    expect(
        await body
            .locator(
                "strong, b, em, i, u, s, a, h1, h2, h3, h4, h5, h6, ul, ol, li, blockquote, pre, code, span, [style]",
            )
            .evaluateAll((elements) =>
                elements.map((element) => element.outerHTML),
            ),
    ).toEqual([]);
    expect(await body.innerText()).toBe(original.text);
    await expect(body.locator("img")).toHaveAttribute("src", original.image);
    await expect(body.locator("img")).toHaveAttribute("alt", "Seed image");
    await expect(page.locator("[data-word-count]")).toHaveText(originalCount);
    await page.getByRole("button", { name: "Undo", exact: true }).click();
    await page.getByRole("button", { name: "Undo", exact: true }).click();
    expect(await body.evaluate((element) => element.innerHTML)).toBe(
        original.html,
    );
    await page.getByRole("button", { name: "Redo", exact: true }).click();
    await page.getByRole("button", { name: "Redo", exact: true }).click();
    expect(await body.innerText()).toBe(original.text);
    await expect(body.locator("h2, ul, a")).toHaveCount(0);
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/posts$/);
    await row.getByRole("link", { name: "Edit", exact: true }).click();
    expect(await body.innerText()).toBe(original.text);
    await expect(body.locator("h2, ul, a")).toHaveCount(0);
    await expect(body.locator("img")).toHaveAttribute("alt", "Seed image");
    await body.fill("Formatting");
    await body.evaluate((element) => {
        const range = document.createRange();
        range.selectNodeContents(element);
        const selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    });
    await page.getByRole("button", { name: "Underline", exact: true }).click();
    await expect(body.locator("u")).toHaveText("Formatting");
    await page.getByRole("button", { name: "Italic", exact: true }).click();
    await expect(body.locator("i, em")).toHaveText("Formatting");
    await page.getByRole("button", { name: "Heading", exact: true }).click();
    await expect(body.locator("h2")).toHaveText("Formatting");
    await page.getByRole("button", { name: "List", exact: true }).click();
    await expect(body.locator("ul li")).toHaveText("Formatting");
    await page
        .getByRole("button", { name: "Numbered list", exact: true })
        .click();
    await expect(body.locator("ol li")).toHaveText("Formatting");
    expect(
        await body
            .locator("ol")
            .evaluate((element) => getComputedStyle(element).listStyleType),
    ).toBe("decimal");
    page.once("dialog", (dialog) => dialog.accept("javascript:alert(1)"));
    await page.getByRole("button", { name: "Link", exact: true }).click();
    await expect(page.locator("[data-editor-error]")).toContainText(
        "safe link URL",
    );
    page.once("dialog", (dialog) => dialog.accept("https://example.test"));
    await page.getByRole("button", { name: "Link", exact: true }).click();
    await expect(body.locator("a")).toHaveAttribute(
        "href",
        "https://example.test",
    );
    await body.evaluate((element) => {
        const clipboard = new DataTransfer();
        clipboard.setData("text/html", '<img src="bad" onerror="alert(1)">');
        clipboard.setData("text/plain", "Plain pasted text");
        element.dispatchEvent(
            new ClipboardEvent("paste", {
                clipboardData: clipboard,
                bubbles: true,
                cancelable: true,
            }),
        );
    });
    await expect(body).toContainText("Plain pasted text");
    await expect(body.locator("img")).toHaveCount(0);
    await body.fill("");
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page.locator("[data-editor-error]")).toHaveText(
        "Enter a body before saving.",
    );
    await body.fill("a".repeat(200001));
    await page.getByRole("button", { name: "Save", exact: true }).click();
    await expect(page.locator("[data-editor-error]")).toContainText("200,000");
    expect(previewRequests).toEqual([]);
});
