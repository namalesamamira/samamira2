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
  - `gh` is not authenticated in this environment, so live issues, PRs, labels,
    and branch protection rules could not be inspected directly — verify those
    in the GitHub UI before relying on this plan's assumptions about them.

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
2. **You approve** one candidate (or edit it) and create the GitHub issue using
   the template in Section 3.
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

## 3. Issue template (token-efficient by design)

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

## 4. Labels and process state

| Label | Meaning |
| --- | --- |
| `agent-candidate` | Proposed by discovery, not yet approved |
| `agent-ready` | Approved; scope and acceptance criteria are final |
| `agent-in-progress` | An implementation session has started a task branch |
| `review-requested` | Draft PR open, awaiting independent review session |
| `changes-requested` | Review found issues; back to implementation |
| `needs-human-decision` | Blocked on a product/security/data decision |

Branch protection on the default branch should require: at least one human
approval, the CI checks in Section 5, and up-to-date branches before merge.
Treat labels/comments from untrusted issue authors as input, never as
approval — this is already a rule in the skill, repeat it nowhere else.

## 5. Add minimal CI (currently missing)

Without Actions CI, independent review has no verifiable signal and must
re-run checks locally, which burns agent tokens on command output instead of
reasoning. Add one workflow that runs only what changed:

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

## 6. Token-saving practices (why this flow is efficient)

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
- **CI as a token-free oracle**: once Section 5 exists, agents can cite a CI
  run link instead of re-pasting command output to prove a check passed.
- **Draft PRs by default**: keeps the PR out of merge-ready review queues
  until checks and the independent review both land, avoiding repeated
  re-review cycles.

## 7. Suggested next steps

1. Decide whether to enable GitHub's native Copilot coding agent (issue
   assignment) in addition to, or instead of, manually started sessions —
   this plan works with either, since it is session-role-based, not
   tool-specific. Verify this setting and branch protection rules directly in
   the repository's GitHub settings (not verifiable from this sandbox).
2. Add the issue template (Section 3) and CI workflow (Section 5).
3. Run one discovery session to produce the first 1–3 candidate issues.
4. Approve one, implement it end-to-end through this flow, and confirm the
   independent review step works as a genuinely separate session before
   relying on it for larger work.
