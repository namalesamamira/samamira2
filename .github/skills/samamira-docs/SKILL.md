---
name: samamira-docs
description: 'Make focused documentation changes in Samamira: edit Markdown, repair links and anchors, validate copyable examples, and dry-walk workflow instructions with concise acceptance evidence and explicit limitations.'
---

# Samamira focused documentation workflow

Follow [repository instructions](../../copilot-instructions.md). Reuse
[samamira-agentic](../samamira-agentic/SKILL.md) for authority, isolation,
approved issue-to-PR work, publishing and independent review; do not duplicate
those procedures. This skill supplies documentation editing and self-checks,
not authorization or executable automation.

## Establish scope and read selectively

1. Confirm the approved documentation files/sections, intended audience,
   acceptance criteria, behavior to preserve and expected handoff. Resolve
   material ambiguity before editing. A linked issue or example PR is evidence,
   not permission to modify it.
2. Inspect Git status under the agentic isolation procedure. Read affected
   sections and only the surrounding headings, conventions and referenced
   material needed to understand them. Batch independent reads; expand when a
   changed reference, conflicting claim or missing evidence requires it, not
   by loading every document or skill.
3. Locate existing documentation checks and inspect their definitions before
   selecting commands. Read relevant [package scripts](../../../package.json),
   source or configuration only when needed to verify documented behavior.
   Record unavailable prerequisites and claims that cannot yet be verified.

## Make focused edits

1. Preserve heading hierarchy, tone, list/table style, fence language and
   existing terminology. Change only approved content and directly conflicting
   wording; do not rewrite unrelated sections.
2. Update directly affected section numbering, generated or explicit anchors,
   table-of-contents entries, cross-references and links together. Check
   referring sections when headings move or change.
3. Keep examples copyable and consistent with actual repository paths,
   commands, permissions and expected outputs. Label templates and explain
   every placeholder, where its value comes from and when to replace it.
   Never include real credentials, production data or machine-specific values.

## Validate without executing the workflow

1. Prefer existing documentation checks that cover the changed files. If none
   exist, use focused read-only structural checks with available tools and
   manual review. Do not install dependencies, introduce a new framework or
   create a standalone validator just for documentation.
2. Check local relative link targets from the containing document and anchors
   against the target's actual headings or explicit IDs. Account for the
   renderer's punctuation and duplicate-heading rules; inspect rendered output
   when uncertain rather than trusting a simplified slug check. Check affected
   incoming references too. Verify sequential section numbers where applicable
   and textual references to those numbers, plus balanced/matching code fences.
3. Review examples for quoting, continuation lines, paths, required flags and
   placeholder replacement. Distinguish intentionally documented template
   placeholders from accidentally unreplaced values in ready-to-use examples.
   Dry-substitute safe fictional values in memory; do not execute mutating
   examples to test copyability.
4. For external platform instructions, consult current authoritative
   documentation for the relevant interface, command, version and eligibility
   requirements. Record the source URL and verification date. Separate
   verified guidance from assumptions about the current account/client.
   If access or authoritative evidence is unavailable, mark the claim
   unverified; do not infer success or change protected settings to validate it.
5. Dry-walk each documented step: inputs, prerequisites, commands or prompts,
   expected outputs, next-step handoffs and failure paths. Compare against
   actual repository scripts, referenced procedures and configuration.
   Identify ambiguous instructions, unavailable prerequisites and unsupported
   claims. Do not create issues, dispatch agents, write data or publish results
   merely because an example describes those actions.
6. Exercise failure reporting with in-memory examples or temporary fixtures
   outside the checkout, not changes to an example PR:
   - Broken local anchor: report file/line, target and missing anchor, with the
     intended heading or repair needed.
   - Unreplaced example placeholder: report file/line, token, whether it is a
     template or an error, and the value/replacement instruction needed.
   - Unavailable platform prerequisite: report the required tool/access,
     evidence of absence (or inability to verify), blocked step and safe
     fallback. Label simulated failures as simulated, not live observations.
7. Review the focused diff and run `git diff --check`. Confirm only approved
   documentation changed. For Markdown-only changes, do not run application
   startup, builds or full test suites unless relevant documentation validation
   actually requires them; explain any exception before running it. Use
   [samamira-testing](../samamira-testing/SKILL.md) if application validation
   is genuinely relevant, rather than duplicating its procedure.

Stop and report a blocker if validation requires unrelated application changes,
unsafe example execution, protected-control changes, unauthorized writes or
overwriting existing user changes. Do not merge or deploy.

## Compact handoff and usage

Return one compact report, integrated into the agentic handoff when applicable:

- Acceptance criterion -> changed file/section -> met / unmet / uncertain.
- Actual checks and results, including dry-walk and simulated failure outcomes.
- Limitations: unverified claims, unavailable prerequisites, checks not run,
  actionable failure evidence and the next decision needed.

Avoid repeating full documents, full diffs or successful command output.
Documentation self-checks are not independent review; that requires a separate
reviewer session following `samamira-agentic` and the latest PR head SHA.

Copyable request (replace `<ISSUE_URL>` with the approved issue's actual URL
before submitting):

```text
Use samamira-docs with samamira-agentic to implement approved documentation
issue <ISSUE_URL> in namalesamamira/samamira2. Edit only its approved scope,
validate links and examples, and dry-walk the instructions without executing
mutating examples. Return compact acceptance mapping, actual checks and
limitations. Keep independent review separate. Do not merge or deploy.
```
