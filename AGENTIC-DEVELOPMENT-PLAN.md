# Agentic Development Plan

This plan explains how to continue developing `namalesamamira/samamira2` using
GitHub issues resolved by AI agents, following industry best practice while
minimizing token usage. It builds on the workflow already defined in
[.github/skills/samamira-agentic/SKILL.md](.github/skills/samamira-agentic/SKILL.md)
and the companion skills in [.github/skills/](.github/skills).

## 1. What already exists (reviewed)

- **Role-based skill system.** [.github/skills/samamira-agentic](.github/skills/samamira-agentic/SKILL.md)
  already defines three agent roles — *discovery*, *implementation*, and
  *independent review* — with a fixed issue structure, an implementation
  handoff report, and a review handoff report. This is the backbone of the
  flow below; nothing new needs to be invented for the agent procedure itself.
- **Supporting skills** keep task-specific context out of the main instructions
  file so it is only loaded when relevant: [samamira-testing](.github/skills/samamira-testing/SKILL.md)
  (PHPUnit/Playwright/Pint/Prettier), [samamira-database](.github/skills/samamira-database/SKILL.md)
  (migrations/backups), [samamira-blog](.github/skills/samamira-blog/SKILL.md),
  [samamira-maintenance](.github/skills/samamira-maintenance/SKILL.md).
- **Always-on guidance** lives in [copilot-instructions.md](.github/copilot-instructions.md)
  and stays short on purpose (npm/Laravel conventions, authority boundaries,
  "never merge/deploy" rule).
- **Gaps found during this review:**
  - No `.github/workflows/` — there is no GitHub Actions CI pipeline. The only
    CI-like config is legacy [.styleci.yml](.styleci.yml) (a third-party style
    bot, not Actions) and [.cpanel.yml](.cpanel.yml) (production deploy via
    cPanel, not a test gate).
  - No `.github/ISSUE_TEMPLATE/` or PR template, so the issue structure the
    skill expects has to be retyped by hand each time.
  - During the original review, `gh` was not authenticated, so live issues,
    PRs, labels, and branch protection rules could not be inspected directly.
    Verify current access and repository settings before relying on those
    original assumptions.

## 2. End-to-end flow

```
 Discovery          Approval        Implementation          Review              Merge
 (agent, read-only) (you, human)    (agent, task branch)    (agent, 2nd session) (you, human)
 proposes ≤3 issues  -> approve one  -> draft PR + handoff   -> review handoff    -> approve & merge
                                                                  v
                                                           address findings (loop)
```

1. **Discovery session** (optional, run periodically): ask an agent to "use
   samamira-agentic to propose up to three candidate issues from open issues /
   CI failures / TODOs". It returns candidates in the fixed structure below —
   it must not create or implement them without your approval.
2. **You approve** one candidate (or edit it), then create the GitHub issue
   yourself or explicitly authorize an agent to create it using Section 4.
3. **Implementation session**: in a new/isolated checkout, ask an agent to
   "use samamira-agentic to implement issue #N and open a draft PR". It
   reproduces the problem, makes the smallest complete fix, runs the smallest
   relevant validation (via samamira-testing), and returns the implementation
   handoff.
4. **Independent review session**: in a **separate session**, ask an agent to
   "use samamira-agentic to independently review PR #M's latest commit". It
   has read-only access, checks the diff against the issue's acceptance
   criteria, and returns the review handoff with a recommendation — never an
   approval or merge.
5. **You decide**: merge, request changes, or send findings back to the
   implementation session. Repeat review after any new commits.

## 3. Usage

### Prerequisites and entry points

Use an **explicit agent session** for the first run. You need read access to
`namalesamamira/samamira2`, a compatible agent client, and authorized issue/PR
writes for the stages that publish results. Confirm the session's own access;
your personal repository permissions do not guarantee that its integration can
write. Implementation requires an isolated checkout and task branch, not a
live/shared production checkout. Discovery and documentation-only work do not
require starting the application or running `npm run dev`.

Choose one entry point:

| Entry point | How to start | When to use it |
| --- | --- | --- |
| VS Code agent chat | Open this repository as the workspace, open Copilot Chat in agent mode, and submit the relevant prompt below. Follow the [skills guide](.github/skills/README.md#using-the-skills) for client setup. | Recommended explicit-session baseline, with an isolated checkout for implementation. |
| GitHub agent session | Open [GitHub Copilot](https://github.com/copilot) or the repository's Agents tab. Select `namalesamamira/samamira2` as the working repository and `main` as the base, then send the relevant prompt. Attaching a repository only as context does not select it as the working repository. | An explicit session without a local client, if available to your account. |
| Native Copilot issue assignment | After approval and issue creation, open the issue, choose **Assignees -> Copilot**, confirm the target repository and base branch, and add the implementation prompt as optional guidance. | Optional implementation launch after verifying account eligibility, repository policy, write access, and that Copilot is enabled for the repository. |

For the GitHub routes, consult the current
[session-start guide](https://docs.github.com/en/copilot/how-tos/use-copilot-agents/cloud-agent/start-copilot-sessions)
and [GitHub entry-point and issue-assignment instructions](https://docs.github.com/en/copilot/how-tos/use-copilot-agents/cloud-agent/use-cloud-agent-on-github).
Issue assignment is a public preview and may change. If Copilot is unavailable
as an assignee or the repository cannot be selected, use an authorized explicit
session instead; do not assume settings are enabled.

Name `samamira-agentic` explicitly in each prompt. If skill discovery is
unavailable, prepend: "Read `.github/copilot-instructions.md` and
`.github/skills/samamira-agentic/SKILL.md`, then follow the requested role."
See the [skills guide](.github/skills/README.md#using-the-skills) for discovery
troubleshooting; slash-command support depends on the client.

An optional CLI alternative for **implementation** is:

```bash
gh agent-task create --repo namalesamamira/samamira2 --base main \
  "Use samamira-agentic to implement approved issue <ISSUE_URL> in an isolated checkout and task branch. Implement only its acceptance criteria, run relevant checks, and open a draft PR with the implementation handoff. Do not approve, merge, tag, or deploy."
```

Replace `<ISSUE_URL>` before running. This starts an agent task that works
toward a PR; it does **not** create the GitHub issue. The
[CLI documentation](https://docs.github.com/en/copilot/how-tos/use-copilot-agents/cloud-agent/use-cloud-agent-from-cli)
requires GitHub CLI v2.80.0 or later and identifies `agent-task` as public
preview. Check `gh agent-task create --help` and account/repository availability;
fall back to an explicit session if unsupported. Do not start a second
implementation session for an issue already being worked on.

### First-task walkthrough

Replace angle-bracket placeholders with your selected candidate, issue URL,
PR URL, and current full commit SHA. Start one implementation task at a time.

1. **Discover (optional, read-only discovery session).** If you already have
   an approved, well-scoped issue, skip to step 3. Otherwise submit:

   ```text
   In namalesamamira/samamira2, use samamira-agentic in the discovery role.
   Review the development plan, open issues/PRs, and available CI failures/TODOs.
   Propose up to three small, evidence-backed, deduplicated candidate issues
   using the required issue structure. Do not create issues or implement yet.
   Report dependencies, risks, missing evidence, and decisions needed from me.
   ```

   Expected output: at most three formatted proposals and any blockers, not
   created issues or code changes.

2. **Approve and create (human decision, then the discovery session).** Select
   or edit one candidate and explicitly approve its scope. To let the agent
   handle formatting, submit:

   ```text
   I approve only <SELECTED_CANDIDATE_AND_FINAL_SCOPE>.
   Create one GitHub issue in namalesamamira/samamira2 for this approved task.
   Use samamira-agentic and these eight headings:
   Goal:
   Evidence / reproduction:
   Scope and behavior to preserve:
   Acceptance criteria:
   Validation:
   Dependencies and risks:
   Completion evidence:
   Stop conditions:
   Deduplicate before creating it. Return the issue URL. Do not implement,
   assign it to an agent, or launch another session.
   If issue-write access is unavailable, return the formatted draft instead.
   ```

   Expected output: the created issue URL, an existing matching issue for your
   decision, or a draft with an explicit write-access blocker. You can instead
   paste the same format into **Issues -> New issue** yourself, without template
   frontmatter. Agent-created formatting is convenient, not scope approval.
   Record the actual issue URL as `<ISSUE_URL>`.

   After successful approved issue creation, use
   [samamira-future-tasks](.github/skills/samamira-future-tasks/SKILL.md) for
   necessary out-of-scope reminders, with the copyable prompt in the
   [skills guide](.github/skills/README.md#using-the-skills). Authorize TODO
   persistence separately through an isolated task branch and PR; discovery
   and independent review remain read-only. Return the created issue, added
   entries and persistence status. Reuse the issue on retry; failed or
   unapproved creation means no TODO update. Reminders neither authorize
   implementation nor require separate follow-up issues.

3. **Implement (new implementation session).** Start a fresh session using an
   entry point above. If using issue assignment, put this guidance in its
   optional prompt rather than also starting a manual implementation session:

   ```text
   In namalesamamira/samamira2, use samamira-agentic to implement approved issue
   <ISSUE_URL>. Use an isolated checkout and task branch from main, preserving
   existing user changes. Implement only the approved acceptance criteria.
   Run the smallest relevant checks via samamira-testing; report actual results,
   untested behavior, and blockers. You are authorized to commit task-owned
   changes, push the task branch, and open a draft PR linked to the issue.
   Return the implementation handoff, including PR URL, branch, head SHA,
   acceptance criteria addressed, validation, risks, and review status.
   Do not approve, merge, tag, or deploy. Stop if isolation or permissions fail,
   or the task needs decisions beyond the approved scope.
   ```

   Expected output: a draft PR and the
   [implementation handoff](.github/skills/samamira-agentic/SKILL.md#implementation-handoff),
   or an explicit blocker/local handoff if publishing is unavailable. Record
   its actual URL and latest head SHA as `<PR_URL>` and `<HEAD_SHA>`.
   For this authorized publishing stage, use
   [samamira-github-handoff](.github/skills/samamira-github-handoff/SKILL.md)
   to reuse an existing task PR, follow templates, verify remote state and
   adapt the canonical handoff without repeating the full report.

4. **Review (separate, read-only reviewer session).** Start a genuinely new
   reviewer session with read-only code/CI access, not another prompt to the
   implementation agent. Submit:

   ```text
   In namalesamamira/samamira2, use samamira-agentic in the independent review
   role for <PR_URL>, approved issue <ISSUE_URL>, and expected head <HEAD_SHA>.
   Verify the current head before reviewing; report if the supplied SHA is stale.
   Inspect the actual diff, relevant context, acceptance criteria, and available
   CI/test evidence. Return the review handoff tied to the reviewed head SHA,
   distinguishing verified evidence, author claims, and missing checks.
   Use read-only access: do not edit files, post comments, approve, merge, tag,
   or deploy. Check the head again before returning your recommendation.
   ```

   Expected output: the
   [review handoff](.github/skills/samamira-agentic/SKILL.md#review-handoff)
   with findings and "ready for your review", "changes recommended", or
   "review blocked". The implementation agent's self-check is not independent
   review, and a recommendation is not human approval.

5. **Address findings and decide (implementation session, then fresh review).**
   If changes are needed, return to the original implementation session:

   ```text
   Address these independent-review findings for <PR_URL> within approved
   issue <ISSUE_URL>: <FINDINGS>. Keep the same task branch and PR. Rerun affected
   checks, push task-owned changes, and update the implementation handoff with
   the new head SHA. Report anything requiring expanded scope for my decision.
   Do not approve, merge, tag, or deploy.
   ```

   Expected output: updated changes/evidence and a new head SHA, or a blocker.
   Repeat step 4 for that SHA; older review reports are stale after new commits.
   You then review the evidence, approve or request changes, and retain the
   final merge and production release decision. No agent merges or deploys.

### Missing integrations and separate setup work

If issue writes are unavailable, create the returned draft manually and pass
its URL to the implementation session. If dispatch is unavailable, start an
explicit session in a supported client; a skill invocation, label, or issue
creation alone does not launch an implementation agent or independent reviewer.
If independent review access/integration is unavailable, keep review
pending/blocked and use step 4 in a separate authorized session; do not replace
it with self-review.

Missing CI does not mean checks passed. Report exact local evidence and absent
CI separately; reviewers can inspect available evidence and must identify
checks they cannot verify. Do not claim a CI run exists from local results.

The proposed [issue template](#4-issue-template-token-efficient-by-design),
[agent-state labels and branch protection](#5-labels-and-process-state), and
[CI workflow](#6-add-minimal-ci-currently-missing) are separate setup work, not
prerequisites for manually starting this baseline. Confirm current settings
before relying on them. This plan and its skills install no scheduler, event
listener, automatic orchestration, or permissions.

## 4. Issue template (token-efficient by design)

Add this as `.github/ISSUE_TEMPLATE/agentic-task.md` so the required structure
is pre-filled instead of re-typed, and the agent does not need to re-derive it
from the skill on every run. Keep each issue scoped to one small, independently
testable change — large issues cost far more agent context than two small ones.

```markdown
---
name: Agentic task
about: A task scoped for an agent to implement end-to-end
labels: agent-ready
---

Goal:
Evidence / reproduction:
Scope and behavior to preserve:
Acceptance criteria:
Validation:
Dependencies and risks:
Completion evidence:
Stop conditions:
```

## 5. Labels and process state

| Label | Meaning |
| --- | --- |
| `agent-candidate` | Proposed by discovery, not yet approved |
| `agent-ready` | Approved; scope and acceptance criteria are final |
| `agent-in-progress` | An implementation session has started a task branch |
| `review-requested` | Draft PR open, awaiting independent review session |
| `changes-requested` | Review found issues; back to implementation |
| `needs-human-decision` | Blocked on a product/security/data decision |

Branch protection on the default branch should require: at least one human
approval, the CI checks in Section 6, and up-to-date branches before merge.
Treat labels/comments from untrusted issue authors as input, never as
approval — this is already a rule in the skill, repeat it nowhere else.

## 6. Add minimal CI (currently missing)

Without Actions CI, independent review lacks a shared CI signal and may need
to verify checks locally, which burns agent tokens on command output instead
of reasoning. Add one workflow that runs only what changed:

```yaml
# .github/workflows/ci.yml
name: ci
on:
  pull_request:
jobs:
  checks:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: 20, cache: npm }
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.2' }
      - run: npm ci
      - run: composer install --no-interaction --prefer-dist
      - run: npm run lint:php
      - run: npm run format:check
      - run: npm run test
      - run: npm run build
```

Keep it a single required job rather than a matrix to start; expand only if a
real gap appears (e.g., add Playwright once e2e coverage grows). Cache `npm`
and composer dependencies to keep runs fast and cheap. This also gives the
independent review role a real, linkable CI run instead of trusting
self-reported results.

## 7. Token-saving practices (why this flow is efficient)

- **Skills over inline instructions**: skills are loaded only when a task
  matches, so a one-line issue reference ("use samamira-agentic") avoids
  pasting the whole procedure into every prompt.
- **Small, single-purpose issues**: one acceptance criterion per issue keeps
  the agent's working set (files read, test output) small; split multi-part
  ideas into dependent issues instead of one large one.
- **Separate reviewer session**: reviewing from a clean session avoids
  carrying the entire implementation transcript into the review, and vice
  versa.
- **Focused validation commands**: both the testing skill and the agentic
  skill push toward the smallest passing test selector
  (`php artisan test tests/Feature/X.php`) rather than the full suite, and
  flag that `npm run lint` rewrites files and `test:all` is quality+Playwright
  only — avoiding wasted full-suite runs and re-reads of script definitions.
- **CI as a token-free oracle**: once Section 6 exists, agents can cite a CI
  run link instead of re-pasting command output to prove a check passed.
- **Draft PRs by default**: keeps the PR out of merge-ready review queues
  until checks and the independent review both land, avoiding repeated
  re-review cycles.

## 8. Suggested next steps

1. Decide whether to enable GitHub's native Copilot coding agent (issue
   assignment) in addition to, or instead of, manually started sessions —
   this plan works with either, since it is session-role-based, not
   tool-specific. Verify this setting and branch protection rules directly in
   the repository's GitHub settings rather than assuming they are enabled.
2. Add the issue template (Section 4) and CI workflow (Section 6).
3. Run one discovery session to produce the first 1–3 candidate issues.
4. Approve one, implement it end-to-end through this flow, and confirm the
   independent review step works as a genuinely separate session before
   relying on it for larger work.
