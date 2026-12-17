# AGENTS.md

## 1. Runtime & Environment (Windows 11, native — no WSL)
- OS: **Windows 11 native**. There is no WSL; ignore any `/mnt/c/...`, `nvm`, or Linux-binary advice.
- Shells: **Git Bash** (POSIX syntax) or **PowerShell 5.1**. Write paths as `C:/Users/...` or `C:\Users\...`; inside Git Bash `/c/Users/...` also works, but never pass `/c/...` paths inside scripts read by Windows programs (Python, PHP, Node).
- Toolchain lives on Windows: Node/npm in `C:\Program Files\nodejs`, Git for Windows, Python 3.x. Check with `command -v node npm git python` (Git Bash) or `Get-Command node` (PowerShell) before running them.
- Line endings: keep `LF` in the repo (`.gitattributes` with `* text=auto eol=lf`) so PHP/Python/shell files behave the same on every laptop.
- **Brave** (`C:\Program Files\BraveSoftware\Brave-Browser\Application\brave.exe`) is the browser engine for tests. Always run it **headless and isolated** (`--headless --isolated`) so the user's own Brave window is never touched.

## 2. Browser Testing & Debugging
- **Playwright MCP (`playwright`)**: end-to-end user-flow checks, navigation, DOM/accessibility snapshots.
- **Chrome DevTools MCP (`chrome-devtools`)**, driving Brave: console/network debugging and performance traces.
- Both are configured per project in `opencode.json` to launch Brave headless + isolated.
- Use browser checks only for tasks that change a page. No SEO audits (the app is an internal, login-only dashboard). Performance audit only for test T-07 (map with 48 machines loads in ≤ 2 s).
- Parallel workers: each worker runs its dev server on its own port (worker-1: 8001, worker-2: 8002) so browser sessions never collide.

## 3. Project-Local Skills
Skills live **in this project** under `.agents/skills/` (read by OpenCode). Claude Code reads `.claude/skills/`. Never install globally (no `-g`, even if a skill's own text suggests it). Read a skill before using it.
- **herdr**: `.agents/skills/herdr/SKILL.md` (from `herdr --skill`, v0.9.5). The installed `herdr` binary is the authority for syntax.
- **9router**: `.agents/skills/9router/SKILL.md` (AI gateway used by the OpenCode workers; not part of JelantahSync code).
- **find-skills**: `.agents/skills/find-skills/` (installed with `npx skills add https://github.com/vercel-labs/skills --skill find-skills -y -a claude-code opencode`).
- To add another skill: `npx skills add <source> --skill <name> -y -a claude-code opencode`, run from the project root.

## 4. Clarification, Risk & Git Safety
- Ask the user only when there is ambiguity, conflicting requirements, missing critical context, or a high-risk/irreversible action (worker count, architecture/scope change, destructive commands).
- Do not ask for confirmation on small, obvious, or already-specified steps.
- **Local commits are allowed** (needed for git worktrees and merging worker branches).
- **Never `git push`** or otherwise publish to GitHub/remote without explicit user instruction.

## 5. Role Boundaries (Planner vs. Worker)
- **Planner / Orchestrator** (Claude Code, Herdr pane `w1:p1`):
  - Reads `.ai/*`, `docs/*`, `README.md`.
  - Owns `.ai/IMPLEMENTATION-PLAN.md` (tasks + Definition of Done) and checks tasks off only after verifying them.
  - Creates a git worktree per worker, dispatches and polls workers through Herdr, reviews and merges their branches locally, and updates docs/README.
- **Workers** (OpenCode, Herdr agents `worker-1` and `worker-2`):
  - Work only inside their assigned worktree, on their assigned tasks and DoD.
  - **Must NOT** modify `.ai/IMPLEMENTATION-PLAN.md`, other `.ai/*` spec files, `docs/*`, or `README.md`.
  - Report progress only in their own block of `.ai/STATUS.md`.
  - May commit locally on their own branch; never push.

## 6. Where Documents Live
- `docs/PRD_JelantahSync.md`: product requirements, source of truth for FRs (stack updated to Laravel 13 + Livewire 4). The proposal stays in the root, untracked (personal data, public repo).
- `docs/superpowers/specs/`: design docs. `docs/superpowers/plans/`: full implementation plans.
- `.ai/IMPLEMENTATION-PLAN.md`, `.ai/STATUS.md`: Herdr coordination only (worker blocks, DoD, status). They link to the docs above instead of copying them.

## 7. Lessons Learned (`LESSONS.md`)
- Record root causes, Windows path/`PATH`/line-ending quirks, coordination bugs, and prevention rules in `LESSONS.md` so later agents do not repeat them.
