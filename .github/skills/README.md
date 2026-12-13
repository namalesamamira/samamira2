# Project AI skills

These are workspace-scoped maintenance workflows for AI coding assistants.
Each skill has a `SKILL.md` with a discovery description and a step-by-step
procedure. Compatible agents load the relevant skill on demand rather than
loading all project documentation for every task.

| Skill | Use it for |
| --- | --- |
| [samamira-agentic](./samamira-agentic/SKILL.md) | Approved issue-to-PR work, candidate task discovery, and independent review summaries before the user's final decision |
| [samamira-github-handoff](./samamira-github-handoff/SKILL.md) | Explicitly authorized task-branch publication, draft PR reuse/preparation, remote verification, and concise implementation handoff |
| [samamira-docs](./samamira-docs/SKILL.md) | Focused documentation edits, links/anchors, copyable examples, workflow dry-walks, and compact acceptance evidence |
| [samamira-future-tasks](./samamira-future-tasks/SKILL.md) | Evidence-backed deferred-work reminders in root TODO.md after approved issue creation, with separately authorized branch/PR persistence |
| [samamira-maintenance](./samamira-maintenance/SKILL.md) | Local runtime, Docker, Vite builds, dependencies, caches, and diagnosing environment failures |
| [samamira-testing](./samamira-testing/SKILL.md) | Focused PHPUnit, Playwright, Node tests, formatting, and regression validation |
| [samamira-blog](./samamira-blog/SKILL.md) | Blog CRUD, Tabler, APIs, roles, navigation trees, uploads, main images, and image resizing |
| [samamira-database](./samamira-database/SKILL.md) | Additive migrations, database checks, backups, and explicitly requested restores |

## Using the skills

1. Open this repository as your VS Code workspace and use Copilot's agent chat.
2. Enable Agent Skills if required by your installed version.
3. Give the agent a normal maintenance task. A compatible client discovers the
   skill's `name` and `description`, then loads its full workflow when the task
   matches. The entire folder is not added to every chat message.
4. For predictable selection, explicitly name the skill in your request. You
   do not need to copy its contents into the conversation.

Examples:

- "Use samamira-agentic to implement this approved issue and prepare a draft PR. Do not merge or deploy."
- "Use samamira-github-handoff with samamira-agentic for approved issue <ISSUE_URL>, trusted base <BASE_BRANCH>, and isolated task branch <TASK_BRANCH>. I authorize committing/pushing task-owned changes and creating/updating a linked draft PR. Inspect templates and existing PRs, verify remote state and scope, reuse the canonical handoff, and prepare a separate-session reviewer request. Do not dispatch review, approve, merge, tag, or deploy."
- "Use samamira-docs with samamira-agentic to implement approved documentation issue <ISSUE_URL>. Edit only its approved scope, validate links and examples, and dry-walk instructions without executing mutating examples. Return compact acceptance mapping, actual checks and limitations. Keep independent review separate. Do not merge or deploy."
- "Use samamira-future-tasks after successful creation of approved issue <ISSUE_URL>. Reuse that issue; capture only necessary out-of-scope follow-ups. I authorize brief root TODO.md additions in an isolated task checkout/branch and publication through a draft PR. Return the created issue, exact added entries, and persistence status. Do not implement follow-ups or create their issues."
- "In a separate reviewer session, use samamira-agentic to review this PR's latest commit and summarize the changes, test evidence and risks for me."
- "Use samamira-maintenance to diagnose why the local application is not loading."
- "Use samamira-testing to test the blog image ordering change."
- "Use samamira-blog to add an image size and verify rebuilding."
- "Use samamira-database to prepare a non-destructive schema migration."

For the documentation example, replace `<ISSUE_URL>` with the approved issue's
actual URL before submitting. Documentation self-checks are not independent review.
For the GitHub handoff example, also replace `<BASE_BRANCH>` and `<TASK_BRANCH>`
with the trusted base and existing isolated task branch; use the approved issue's
actual URL for `<ISSUE_URL>`. Submit only if you authorize the stated writes.

When your client exposes skills as slash commands, type `/` and select
`samamira-agentic`, `samamira-github-handoff`, `samamira-docs`, `samamira-future-tasks`, `samamira-maintenance`,
`samamira-testing`, `samamira-blog`, or `samamira-database`.
Slash-command availability depends on the client/version;
explicitly naming the skill is an alternative.

For a combined change, ask the agent to use the blog skill for implementation
and the testing skill for verification. The database skill is relevant if a
schema migration is needed. The workflows tell the agent which existing files,
commands, safety checks, and tests to use; they are not executable automation.

If a skill is not discovered, check that the repository is the open workspace,
that the client supports workspace Agent Skills, and that the file remains at
`.github/skills/<name>/SKILL.md` with valid frontmatter. After creating or
changing skills, start a new chat or reload the workspace if your client does
not refresh discovery automatically. An agent without skill discovery can
still be told to read the relevant `SKILL.md` directly.

This folder does not install an extension, start services, grant command
permissions, or authorize destructive operations.
The agentic skill also does not create a scheduler or independent reviewer.
Arrange review in a separate session or supported integration; the user retains
final merge and release authority.
Future-task capture is a separately authorized post-issue persistence step,
not part of read-only discovery or independent review. TODO reminders do not
authorize implementation or require separate issues for every entry.

## Keeping the skills current

- Treat [the application README](../../README.md), source code, and
  [package scripts](../../package.json) as the current evidence; verify them
  before running a workflow.
- Keep always-on repository guidance in
  [copilot-instructions.md](../copilot-instructions.md). Skills provide
  task-specific procedures, not a second copy of that guidance.
- Update the relevant skill when routes, services, commands, or storage
  contracts change.
- Keep names identical to folder names and include a meaningful YAML
  `description` in every `SKILL.md`.
- Do not add credentials, database dumps, uploaded images, or machine-specific
  environment values to these files.
