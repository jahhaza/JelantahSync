# ORCHESTRATION.md

Rules for multi-agent work inside **Herdr** on **Windows 11 native (no WSL)**.

## 1. Pre-Flight
1. Follow `AGENTS.md`.
2. Confirm you are inside Herdr: `test "${HERDR_ENV:-}" = 1`. If not, stop.
3. Read the Herdr skill (`.agents/skills/herdr/SKILL.md`); check syntax with `herdr <group>` (never bare `herdr`, it opens the TUI).
4. Discover live state; never assume IDs:
   ```bash
   herdr agent list
   herdr pane list --workspace "$HERDR_WORKSPACE_ID"
   ```
5. Read `.ai/IMPLEMENTATION-PLAN.md` and `.ai/STATUS.md` if they exist, plus the design and plan in `docs/superpowers/`.

## 2. Session Topology (current)
| Pane | Agent | Role |
|---|---|---|
| `w1:p1` | Claude Code | Planner / orchestrator |
| `w1:p2` | OpenCode, named `worker-1` | Worker |
| `w1:p3` | OpenCode, named `worker-2` | Worker |

- Name workers once: `herdr agent rename <pane-id> worker-1`. Names are cleared when the agent exits; re-check with `herdr agent list` at the start of every session.
- Worker count is 2. Ask the user before adding or removing workers.

## 3. Plan Structure & Definition of Done
- The Planner writes `.ai/IMPLEMENTATION-PLAN.md` with one block per worker (`## Worker 1`, `## Worker 2`) and matching blocks in `.ai/STATUS.md`.
- Split tasks by **file/module ownership** so workers never edit the same files.
- Each task has an explicit DoD: tests/lint that must pass, plus a Playwright flow check (and console-error check) **only when the task changes a page**.

## 4. Plan Critique (once per plan)
1. When a new plan is ready, prompt both workers with their block and ask for critique: gaps, edge cases, ownership collisions.
2. Review the feedback with the user, revise the plan, then dispatch. Do not repeat this per task.

## 5. Git Worktree per Worker
- The repo needs at least one commit before worktrees can exist.
- Create worktrees next to the repo (outside it), one branch each:
  ```bash
  git worktree add ../jelantahsync-wt1 -b worker/1-<task>
  git worktree add ../jelantahsync-wt2 -b worker/2-<task>
  ```
- Copy untracked local setup into each worktree before dispatch (`.env`, `web/.env`, Python venvs are created per worktree).
- Windows notes: keep worktree paths short (long-path limit); enable `git config core.longpaths true` if a path exceeds 260 chars.
- Workers may commit on their own branch; nobody pushes without user instruction.

## 6. Dispatch, Status & Polling
1. Dispatch with the worktree path, assigned block, and DoD:
   ```bash
   herdr agent prompt worker-1 "<task, worktree path, DoD>" --wait --timeout 600000
   ```
2. If a wait returns `blocked`, `timeout`, or `agent_prompt_stalled`, inspect with `herdr agent get` / `herdr agent read <name> --source recent-unwrapped --lines 120` before sending anything. Never resend blindly; ask the user before answering an approval dialog.
3. Poll with `herdr agent wait <name>` at sensible intervals, not tight loops.
4. Workers update only their own block in `.ai/STATUS.md`.

## 7. Integrate, Verify, Clean Up
- Planner reviews each worker branch, merges it into the local integration branch, and re-runs the DoD there.
- Check off a task (`[x]`) only after its DoD passes on the integrated branch. Only the Planner checks off tasks and updates docs/README.
- After verification: `git worktree remove ../jelantahsync-wtN` and `git branch -d worker/N-<task>`.
- Record orchestration failures, Windows path/`PATH` issues, and merge conflicts in `LESSONS.md`.
