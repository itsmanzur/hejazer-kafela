---
name: finish-work
description: Save finished work for the next PC. Updates HANDOFF.md, commits and pushes both Hejazer Kafela plugin repositories, and checks that GitHub has everything. Use when Manzur says the work is finished or should be saved, for example "কাজ শেষ", "আজকের কাজ শেষ", "পুশ করো", "গিটে দাও", "সেভ করে রাখো", "finish", "wrap up", or before changing or resetting a PC.
---

# Finish work

After this, an agent on another PC must know from a `git pull` alone what was done, what is next and what to avoid.

The two repositories are sibling folders: `hejazer-kafela` (public) and `hejazer-kafela-pro` (private). Do every step for both. If only one is on this PC, do that one and say so.

Manzur asking for this skill is the approval to commit and push to the working branch. It is not approval to merge to `main`, tag, change the version or release.

## 1. Look

In each folder:

```
git fetch origin
git status -sb
git stash list
git log --branches --not --remotes --oneline
git status --short --ignored
```

- Behind origin: with a clean folder, `git pull --ff-only`. With local changes, commit first, then `git pull --no-rebase`. On a conflict you cannot settle safely, stop and ask Manzur.
- Never stash, reset or discard work to get a clean folder.
- Changes you did not make are Manzur's. Show them and include them unless they look accidental or unsafe.
- An ignored file that matters must be reported.

## 2. Check

- Run `php -l` on changed PHP files and the tests for the changed parts (see CLAUDE.md in the Pro folder).
- A failing test does not stop the save. Write it under "Not checked yet" or "Next" in HANDOFF.md and tell Manzur. Never write that something works if it was not checked.

## 3. Update HANDOFF.md in both folders

Rewrite the parts that changed so the file shows the state now. Keep it short:

- Date, working branch, last code commit, unmerged branches.
- Done: each new feature or fix in one or two lines.
- Next: in order, the first item clear enough to start on at once.
- What waits for Manzur or somebody else; what was not checked; new things not to do.
- Log: one new line on top. Keep the last ten.

Remove what is no longer true. Mark what Manzur decided and what was only suggested. A new Pro feature also gets its section in ROADMAP.md. A new lasting rule goes in CLAUDE.md. If this skill changes, change it in both repositories.

The free repository is public: technical notes about the free plugin only. Selling plans, prices, customers and Pro plans go in the Pro repository.

## 4. Commit and push

- Read `git diff` and the untracked files first. Never commit passwords, keys, tokens, `.env`, database dumps, zips or real pilgrim data.
- Stage files by name. Commit code and notes separately, with short English messages.
- `git push origin <current branch>` in each folder. Also push any other local branch that has unpushed commits, under its own name. If that branch is `main`, ask Manzur first. No force-push.

## 5. Prove it

In each folder, after `git fetch origin`:

- `git status --short` is empty.
- `git log --branches --not --remotes --oneline` is empty.
- `git rev-parse HEAD` equals `git rev-parse origin/<branch>`.

If a push failed, say plainly that the work is still only on this PC.

## 6. Tell Manzur, in Bangla

Whether everything is on GitHub, with branch and commit per repository; what was done; the next step; anything left only on this PC, such as the local site's database and uploads.
