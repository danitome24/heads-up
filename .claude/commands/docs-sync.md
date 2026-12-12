---
description: Find outdated documentation in docs/ and AGENTS.md by comparing it with the code
argument-hint: "[optional folder or specific doc]"
allowed-tools: Bash(git log:*), Bash(git diff:*)
---

Review the project documentation (`docs/` and `AGENTS.md`; or only `$ARGUMENTS` if given)
and compare it with the current code.

Look for:
- Specs describing behavior different from what's implemented.
- Glossary terms the code uses under a different name (or vice versa).
- Rules in `docs/architecture.md` the code no longer follows.
- Commands, paths or files mentioned in `AGENTS.md` that no longer exist.
- Broken links between documents, and docs not linked from `AGENTS.md`.
- "Lessons learned" entries already covered by a hook/linter (redundant) or that could be automated.
- `AGENTS.md` over ~100 lines: propose what to move to docs/.

Hint: `git log --since="1 month ago" --name-only` helps see what code changed since each
doc was last updated.

For each mismatch give: document · what it says · what the code actually does · proposal.
Say whether the doc or the code is the one that's wrong (it may be a bug). Do NOT edit
anything until I confirm.
