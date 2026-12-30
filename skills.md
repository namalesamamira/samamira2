# Repository skills

This is the role index for the eight project skills in
[.github/skills](.github/skills). Each linked `SKILL.md` is the source of truth
for its workflow; this index is a summary, not a replacement.

## Roles and selection

| Skill | Role | When to use it |
| --- | --- | --- |
| [samamira-agentic](.github/skills/samamira-agentic/SKILL.md) | Coordinates task discovery, approved issue implementation and separate-session PR review, with explicit authority boundaries. | Proposing candidate tasks, implementing an approved issue, preparing a PR or independently reviewing one. Discovery does not authorize implementation; merge and release remain human decisions. |
| [samamira-github-handoff](.github/skills/samamira-github-handoff/SKILL.md) | Publishes authorized task-owned work and verifies the GitHub handoff. | Committing/pushing an isolated task branch, creating or reusing a draft PR, checking remote scope and issue linkage, and preparing a separate-session reviewer request. Each write needs authorization. |
| [samamira-docs](.github/skills/samamira-docs/SKILL.md) | Maintains focused documentation and checks its usability without executing mutating examples. | Editing Markdown, repairing links/anchors, checking copyable examples or dry-walking instructions. Reports acceptance evidence and limitations. |
| [samamira-future-tasks](.github/skills/samamira-future-tasks/SKILL.md) | Captures necessary, evidence-backed deferred work without implementing it. | After approval and successful creation of the selected issue, deduplicating brief reminders in root [TODO.md](TODO.md). Repository persistence requires separate authorization and an isolated branch/PR. |
| [samamira-maintenance](.github/skills/samamira-maintenance/SKILL.md) | Diagnoses and maintains the Laravel/npm/Vite runtime. | Local startup, Docker/PHP failures, dependency changes, builds, caches, route discovery or environment configuration. Verifies actual scripts and avoids unrelated services or destructive resets. |
| [samamira-testing](.github/skills/samamira-testing/SKILL.md) | Selects focused regression checks and reports actual validation evidence. | PHPUnit/Laravel feature tests, Playwright, Node workflow tests, Vite builds, Pint or formatting. Keeps databases, uploads and browser servers isolated from development/production data. |
| [samamira-blog](.github/skills/samamira-blog/SKILL.md) | Maintains blog/admin/API behavior, navigation, publishing and media contracts. | Post CRUD and Tabler, public visibility, roles, trees, search/archives/RSS/sitemap/SEO, Markdown previews, comment moderation, media-library metadata/cleanup, upload ordering, main images or image resizing/rebuilds. |
| [samamira-database](.github/skills/samamira-database/SKILL.md) | Maintains schemas and data safely, separating migrations from destructive operations. | Additive migrations, pending-migration/connectivity checks, backups or explicitly requested restores/resets. Confirms the target, preserves existing data and checks rollback risks. |

## How they work together

- For an ordinary local change, use the relevant domain skill and
  `samamira-testing` for validation; documentation-only work uses
  `samamira-docs` checks instead of application builds/tests.
- For approved issue-to-PR work, use `samamira-agentic` with the relevant domain
  skill. Add `samamira-github-handoff` only when publication is authorized.
- Use `samamira-future-tasks` only for the separately authorized post-issue
  reminder step, not routine discovery or independent review.
- Independent review must run in a separate reviewer session. No skill grants
  permissions, starts a scheduler, approves a PR, merges or deploys.
- See the [usage guide](.github/skills/README.md) for example requests and
  discovery troubleshooting.

## Keeping skills current with minimal overhead

The existing [Copilot instructions](.github/copilot-instructions.md) hold the
short maintenance rule. A dedicated updater skill is unnecessary for this
cross-cutting requirement.

When an approved change affects a documented workflow, update only the
affected skill and any changed role here. When adding, renaming or removing a
skill, update this index and affected references in the same change. Use
current source and [package scripts](package.json) as evidence; report anything
that cannot be verified instead of claiming it is current.

Keep detailed procedures in skills, not in always-on instructions. Load only
skills relevant to the task; do not reread the entire catalogue for every
change. This reduces duplicated context and avoids a separate updater workflow.
It does not guarantee a particular credit saving: billing depends on the
client, model and requests.

These are repository-owned skills. Client/plugin skills such as
`agent-customization` and `troubleshoot` are outside this repository and are not
maintained here.

Platform references: [VS Code Agent Skills](https://code.visualstudio.com/docs/agent-customization/agent-skills)
and [custom instructions](https://code.visualstudio.com/docs/agent-customization/custom-instructions)
(checked 2026-12-30). Skill discovery and loading depend on the installed client.
