import "./bootstrap";

import Alpine from "alpinejs";
import { initPostImages, initImageRebuild } from "./admin-images";
import { initMarkdownEditor } from "./markdown-editor";
import { initHtmlEditor } from "./html-editor";

window.Alpine = Alpine;

Alpine.start();

document.querySelectorAll("[data-post-images]").forEach(initPostImages);
document.querySelectorAll("[data-image-rebuild]").forEach(initImageRebuild);
document.querySelectorAll("[data-html-editor]").forEach(initHtmlEditor);
document.querySelectorAll("[data-markdown-editor]").forEach(initMarkdownEditor);
