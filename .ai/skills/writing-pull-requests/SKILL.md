---
name: writing-pull-requests
description: 'Use when opening a pull request in a Canyon GBS repository, writing or updating its title or description, filling in the repository pull request template, marking a pull request ready for review, or deciding what ticket information may appear in a pull request. Applies to single pull requests and to each slice of a stack. Covers opening as a draft, marking ready, the title format, what the description covers, keeping ticket content out of pull requests, the size and hold reasons, deployment steps and cleanup tasks. Do not use for: deciding whether or how to split work (use `planning-reviewable-slices`), building, rebasing or merging a stack (use `building-and-landing-stacks`), or reviewing a pull request (use `reviewing-reviewable-slices`).'
license: Elastic-2.0
metadata:
    author: canyongbs
---

# Writing Pull Requests

These rules apply to every pull request, whether it stands alone or is one slice of a stack. A reviewer must be able to understand the pull request from its title, description and diff, without reading other pull requests and often without access to the ticket. The reasoning is in [Reviewable Slices](https://github.com/canyongbs/common/blob/main/docs/explanations/reviewable-slices.md).

## Open as a draft, then mark it ready

1. Open every pull request as a **draft**: `gh pr create --draft` for a single pull request, or `gh stack submit --auto` for a stack (see `building-and-landing-stacks`). CI and Copilot code review run on drafts, so you see their results before involving a person.
2. When CI is green and you are happy with it, mark it ready (`gh pr ready <number>`). That triggers reviewer auto-assignment.
3. **As an agent, never mark a pull request ready for review unless the user asks you to.** Leave that to the author.

## Title

- `[KEY-N]: <what this pull request does>`, for example `[ADVAPP-3100]: Send pre-meeting reminder emails`.
- With no ticket, use `[Chore]: …` for maintenance, tooling or CI work, and `[Bugfix]: …` for a bug fix.
- Never use "and". If the title needs it, the work is two pull requests (see `planning-reviewable-slices`).
- In a stack, do not number the slices in their titles; the stack map shows the order.

## Description

Fill in every section of the repository's pull request template, and replace every placeholder block rather than leaving its instructions in place. In the technical description, cover **only this pull request**:

1. What the product does after it merges (for a chore, what changes).
2. What a reviewer should pay attention to.
3. How it was tested.
4. If the size comment marks it as large (over 1,000 readable lines), why it is not split.
5. If it carries the `hold` label, why.

Write it so a reviewer can understand this pull request without reading any other. In a stack, do not describe the other slices and do not paste the stack plan in.

- **Deployment steps:** commands to run or environment keys to add, or "No".
- **Cleanup tasks:** list any cleanup task the pull request adds or changes, and whether it is marked `ready` (see `managing-cleanup-tasks`), or "N/A".

## Keep ticket content out of pull requests

Several of our repositories are public, and Copilot code review cannot see Jira.

- Reference the ticket by its key only, in the title and the template's ticket section.
- **Never copy or quote anything from the ticket** into a pull request: its description, acceptance criteria, comments, customer or tenant names, or links to Sentry, support or other internal tools.
- Describe the change in your own words, so the description stands on its own for someone who cannot open the ticket.
- The same applies to commit messages and code comments.

## Do / Don't

- **Do** open every pull request as a draft.
- **Do** make every pull request understandable on its own.
- **Do** say why when a pull request is large or held.
- **Don't** copy ticket content into a pull request, a commit message or a code comment.
- **Don't** describe other slices or paste a stack plan into a description.
- **Don't** mark a pull request ready for review on the author's behalf.

---

Related: `building-and-landing-stacks`, `planning-reviewable-slices`, `reviewing-reviewable-slices`, `managing-cleanup-tasks`.
