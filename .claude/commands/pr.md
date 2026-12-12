---
description: Commit, push and open the PR for the issue this branch implements
argument-hint: "[optional extra notes for the PR]"
allowed-tools: Bash(git status:*), Bash(git diff:*), Bash(git log:*), Bash(git branch:*), Bash(gh issue view:*)
---

Current state:
- Branch: !`git branch --show-current`
- Uncommitted: !`git status --short`

1. The issue is the number the branch name starts with (`<n>-<slug>`). Read it with
   `gh issue view <n>`. If the branch has no number, ask me which issue it is (or none).
2. Check the Definition of Done in `AGENTS.md`. If something is missing, tell me and stop.
3. Propose: 3 PR titles (Conventional Commits, different types) and the PR body:
   - what was done and why, what was ruled out and why;
   - how to test it, the risk level, and a `bash scripts/check.sh` summary;
   - `Closes #<n>`; plus my notes, if any: $ARGUMENTS
   Also propose, if any: an ADR in `docs/decisions/` for a structural decision, or one line
   for "Lessons learned" in `AGENTS.md` (better: a check that automates it).
4. Wait for my choice. Then commit, push and `gh pr create`. Never merge: I do that.
