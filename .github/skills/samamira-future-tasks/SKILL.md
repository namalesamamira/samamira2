---
name: samamira-future-tasks
description: 'Capture necessary deferred work discovered during task planning or issue creation in the existing root TODO.md after approval and successful creation of the selected issue. Deduplicate evidence-backed reminders and persist only through an authorized isolated task branch and PR; never implement the follow-ups.'
---

# Samamira future-task capture

Follow [repository instructions](../../copilot-instructions.md) and the
[samamira-agentic procedure](../samamira-agentic/SKILL.md). Work only in
`namalesamamira/samamira2`. Use the existing root [TODO.md](../../../TODO.md),
not another backlog file.

## Sequence and authority

1. Discover evidence-backed candidates and deduplicate them against issues and
   PRs using `samamira-agentic`. Discovery remains read-only.
2. Obtain maintainer approval for the selected task and successfully create
   only that issue through an authorized integration, or confirm its actual
   creation by the maintainer. On resumption, verify and reuse the existing
   selected issue and its approval; do not create a duplicate.
3. Identify necessary work outside that approved issue's scope. Support each
   follow-up with current repository evidence or the approved issue's stated
   dependencies/deferred scope. Do not invent speculative improvements or copy
   the active issue's own acceptance criteria.
4. Obtain explicit authorization for the separate post-issue TODO persistence
   step, including task-branch/PR writes. Issue creation permission alone does
   not authorize repository edits. Perform this step outside read-only discovery
   and independent review; a reviewer returns proposals to an authorized writer.
5. Apply the capture and persistence rules below, then return the handoff.

If approval is absent or issue creation fails, do not update TODO. Return the
proposal or issue-creation blocker. Creating the selected issue does not require
creating separate issues for every reminder.

## Capture brief, outstanding reminders

1. Read the entire current TODO file, including completed entries. Deduplicate
   by meaning, not just exact wording, across all categories and within the
   proposed additions. Never reopen a completed checkbox or add a paraphrase
   of an existing task.
2. Inspect relevant issues, PRs and current repository state before treating
   each follow-up as still outstanding. A closed issue or merged PR alone is
   not proof that the requested work exists; check the relevant evidence.
   Omit completed, already represented, superseded or unnecessary work. Do not
   audit or repair unrelated stale TODO entries.
3. Keep evidence, issue links, uncertainty, decisions and implementation details
   in issues or the handoff, not in TODO. If essential verification is
   unavailable, report it and defer unsupported additions; an evidence-backed
   reminder to verify a documented prerequisite may state that action without
   asserting the setting is absent.
4. Use an existing relevant category. For workflow follow-ups without a suitable
   category, append `## Agentic workflow`. Each addition must be a single short,
   unchecked Markdown checklist line:

   ```markdown
   - [ ] <brief action>
   ```

   Do not add descriptions, nested lists, acceptance criteria, reproduction
   steps, logs or implementation plans. Preserve all existing text, categories,
   ordering and checkbox states; append within the relevant category rather
   than rewriting it.
5. Re-read TODO and relevant state before persisting, especially on retry.
   Repeating the same discoveries must add no entries. If nothing remains,
   return "no new entries" without editing or creating an empty category.

TODO entries are future-work reminders, not implementation approval or proof
that a linked issue is complete. Do not implement them, create their issues,
change settings or expand the active task without separate approval.

## Persist safely and report partial outcomes

Use an authorized isolated task checkout and short-lived branch from the trusted
base, following `samamira-agentic` implementation isolation and publishing rules.
Inspect Git status first; preserve user changes and commit only task-owned
changes. Never write directly to the default branch or use an unrelated/shared
checkout. Use the authorized task PR, or an explicitly authorized separate PR;
do not assume permission to publish elsewhere.

Review the Markdown diff, links and brief-line format, verify deduplication,
then commit/push through the supported integration and provide a reviewable PR.
Do not claim persistence until its actual stage is confirmed. If issue creation
succeeds but writing, committing, pushing or PR publication is unavailable,
report the partial outcome and return proposed brief entries for an authorized
follow-up. Reuse the created issue on retry.

If TODO is unexpectedly missing or conflicting changes cannot be safely
integrated, stop and report the blocker; do not replace TODO, overwrite user
changes or create an alternative file.

Keep human approval, permission, merge, release and production boundaries
unchanged. This skill installs no scheduler, event listener or automatic agent
dispatch and grants no access to protected controls or paid features.

### Post-issue handoff

```text
Selected created issue URL / approval:
Evidence and outstanding-state checks for each follow-up:
Added TODO entries (exact lines and categories), or no new entries:
Omitted duplicates/completed work and unresolved verification:
Persistence authorization / branch / commit SHA / PR:
Persistence status: proposed only / local edit / committed / pushed / PR published:
Blockers and proposed brief entries for any unpersisted work:
Next human decision (no follow-up implementation authorized):
```
