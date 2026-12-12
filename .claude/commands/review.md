---
description: Independent review of the current work using the reviewer subagent (clean context)
argument-hint: "[base branch, default main]"
allowed-tools: Bash(git status:*), Bash(git diff:*), Bash(git merge-base:*), Bash(git log:*), Bash(git branch:*), Bash(gh issue view:*)
---

Current state:
- Branch: !`git branch --show-current`
- Files changed vs. base: !`git diff --stat $(git merge-base HEAD ${1:-main} 2>/dev/null || echo HEAD) 2>/dev/null | tail -n 30`
- Uncommitted: !`git status --short`

Launch the **reviewer** subagent to review this branch's changes against
`${1:-main}` (commits + uncommitted changes).

Give it as context:
- The issue it implements: the number the branch name starts with (`<n>-<slug>`).
  Read it with `gh issue view <n>`. If the branch has no number, ask me.
- The risk level from the approved plan.
- Do NOT pass it your reasoning or justifications: it must judge the code on its own.

When it finishes:
1. Show me its report as is.
2. Tell me which findings you think are correct and which aren't, and why.
3. Do NOT apply any changes until I confirm.
