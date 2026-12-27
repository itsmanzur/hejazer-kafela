# Hejazer Kafela (free): rules for every agent

WordPress plugin on WordPress.org: package pages, inquiries and receipts for Umrah and Hajj agencies. The current state and next work are in HANDOFF.md, loaded here:

@HANDOFF.md

**This repository is public.** Never write selling plans, prices, customer details, private notes, passwords or keys here.

## At the start of every session

1. Run `git fetch origin` and `git status -sb`. If the folder is clean and behind, run `git pull --ff-only`. If it has local changes, do not touch them; tell Manzur.
2. Check that the branch is the working branch named in HANDOFF.md. `main` does not have the new work.
3. If the sibling folder `../hejazer-kafela-pro` exists, do the same there and read its CLAUDE.md and HANDOFF.md. The full plan for both plugins is there.
4. Tell Manzur in Bangla, in a few lines: what is done, what is next, what waits for them.

## When Manzur says the work is finished

"কাজ শেষ", "পুশ করো", "সেভ করে রাখো" or similar: use the skill `finish-work` (`.claude/skills/finish-work/SKILL.md`).

## Do

- Answer Manzur in Bangla. Code, comments and commit messages are in English.
- Every new screen text in English and natural Bangla.
- Keep old data and old shortcode pages working and looking the same.
- Check nonces and capabilities, unslash and sanitize input, escape output. Plugin Check and phpcs (`phpcs.xml.dist`) must stay clean.
- Bundle fonts and scripts; no outside CDN.
- Small commits. Risky work goes on its own branch.

## Do not

- No release, version number change, tag, or merge to `main` until Manzur says all work is finished. Readme and changelog also wait until then.
- Do not use the dates in docs/FREE-RELEASE-PLAN.md; there are no release dates now.
- Do not rename `pothik` / `POTHIK` / `Pothik` in code, options, tables, hooks or old shortcodes. Only the visible name is Hejazer Kafela.
- No upsell or limits in the free plugin. It only offers hooks and filters.
- Do not force-push, and do not delete a branch that is not merged.

These notes and `.claude/` are left out of the release package by `.distignore` and `.gitattributes`.
