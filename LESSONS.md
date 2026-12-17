# LESSONS.md

## 2026-12-17: Git Bash rewrites `/c` in arguments
- **What happened:** `claude mcp add ... -- cmd /c npx ...` run from Git Bash stored `"C:/"` instead of `"/c"` in `.mcp.json`, because Git Bash converts POSIX-looking arguments to Windows paths.
- **Prevention:** in Git Bash write `cmd //c ...`, or set `MSYS_NO_PATHCONV=1`, or run the command from PowerShell. Check the written config after any `add` command.
