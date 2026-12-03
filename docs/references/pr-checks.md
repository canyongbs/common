# Pull Request Checks

The checks and the pull request comment that support [Reviewable Slices](../explanations/reviewable-slices.md). They are reusable GitHub Actions workflows in this repository, called by a small workflow in each application repository so that the rules and thresholds live in one place.

| Check                                             | Blocks merging?    | Purpose                                                                                                |
| ------------------------------------------------- | ------------------ | ------------------------------------------------------------------------------------------------------ |
| [Stack policy](#stack-policy)                     | Yes, once required | A pull request targets `main`, `release/*`, or the slice below it in a GitHub stack, and nothing else. |
| [No hold label](#no-hold-label)                   | Yes, once required | A pull request with the `Hold` label cannot merge, and neither can any slice stacked above it.         |
| [Readable lines comment](#readable-lines-comment) | Never              | One comment, updated on every push, estimating the lines a reviewer must read against the size budget. |

## Stack policy

**What it checks.**

1. A pull request whose base is **not** `main` or a `release/*` branch must be part of a GitHub stack, and that stack's bottom pull request must target `main` or `release/*`.
2. No pull request, whether it targets `main`, `release/*` or a slice below it in a stack, may contain a pull request that was merged into its branch as a plain pull request (outside a GitHub stack). That is the old pattern of chaining pull requests into each other's branches and merging them there, which bypasses `main`'s required reviews and checks. Release branches merging back into `main` (the hotfix flow) are not checked, and neither are pull requests from forks: the check enforces our own branching process, and a fork's pull request is still reviewed as one complete change. Merged pull requests that the target branch already contains are ignored.

Rule 2 is what actually blocks. A plain pull request into a feature branch can always be merged (that branch has no protection), but the work it brings can no longer reach `main`.

**If it fails.**

- _"Not a stacked pull request"_: link the pull requests into a stack. On GitHub, use the **Create stack** banner on any pull request in the chain; from the command line, run `gh stack init <bottom-branch> <next-branch> …` then `gh stack submit --auto`. Then **re-run the check**: it reads the current state, so no new commit is needed.
- _"Stack is not based on main or release/\*"_: retarget the stack's bottom pull request to `main` (or the release branch), then re-run the check.
- _"Contains pull requests merged outside a stack"_: the listed pull requests reached this branch without `main`'s rules. Recreate the work as a GitHub stack, or as one pull request, and close this one.

**Merge queue.** The check passes immediately for merge queue runs; it has already been enforced on each pull request before it was queued.

**Known limits.** The check catches the usual mistake of chaining pull requests and opening the last one against `main`. It only looks at pull requests merged into the branches of this pull request or its stack, by their merge commits, so it misses two less common cases:

- A plain pull request was merged into another branch, and this branch was then cut from that one.
- A plain pull request was merged into this branch, and the branch was then rebased, which rewrites the merge commit.

Closing these would mean many more API calls on every run, or blocking pull requests whose plain merge was genuinely removed. Reviewers should still question a pull request whose diff contains work that was reviewed somewhere other than in a stack.

## No hold label

**What it checks.** The pull request does not have the `Hold` label. The match ignores case, so `hold` also blocks merging.

**Why.** This is how a stack is held to land together (see `building-and-landing-stacks`). Merging a stacked pull request merges every unmerged pull request below it, and every pull request in a stack must pass `main`'s required checks, so `Hold` on the bottom pull request stops the whole stack from merging. Reviews, reviewer assignment and CI carry on as normal.

**To release a hold,** remove the label. The check re-runs when labels change; if it does not, re-run it. A hold has no time limit.

**Merge queue.** The check passes immediately for merge queue runs.

## Readable lines comment

**What it does.** Posts one comment on each pull request, and updates it in place on every push, estimating how many lines a reviewer actually has to read. It starts with a coloured marker for the [size budget](../explanations/reviewable-slices.md#our-size-budget-and-why):

| Marker | Readable lines | Meaning                                                                                    |
| ------ | -------------- | ------------------------------------------------------------------------------------------ |
| 🟢     | Up to 500      | Target.                                                                                    |
| 🟡     | 501 to 1,000   | Sometimes acceptable.                                                                      |
| 🟠     | 1,001 to 1,500 | Large: a warning box asks the author to say in the description why it is not split.        |
| 🔴     | Over 1,500     | Too large: a red caution box asks for an explanation and serious consideration of a stack. |

It never blocks merging.

**How it counts.** It diffs the pull request with `git` the same way GitHub's "Files changed" tab does (from where the branch left its base to its latest commit), so a stacked pull request is counted on its own slice only. Then:

- **Additions and deletions both count**, file by file.
- **Ignored files do not count.** Built in: `composer.lock`, `*package-lock.json`, `yarn.lock`, `pnpm-lock.yaml`, `phpstan-baseline.php` and `.neon`, Pest snapshots (`tests/.pest/snapshots/*`, `*.snap`), IDE helper files, minified and source-map files, images and PDFs. Binary files and submodule pointer changes never count.
- **Copyright headers do not count.** Lines inside the `<COPYRIGHT>` … `</COPYRIGHT>` block our copyright tooling adds, with its comment delimiters, are skipped, so new files and the yearly copyright update are not inflated.
- **A pure rename counts as zero**; a rename with edits counts only the edits.
- **A deleted file counts as one line.**

**Repository-specific ignores** go in `.github/pr-size-ignore.txt`: one pattern per line, `#` for comments. Patterns are matched against the full path with Python's `fnmatch`, where `*` also matches `/`. The file is read from the pull request's **base** commit, so a pull request cannot change how it is itself counted.

```text
# Bulk data a reviewer verifies with a tool, not by reading
resources/text/common-passwords.txt
public/vendor/*
```

The comment is skipped for merge queue runs, Dependabot, and pull requests from forks, whose tokens cannot comment.

## Enabling the checks in a repository

1. Add this workflow as `.github/workflows/pr-checks.yml`, pinning `common` to a commit SHA (Renovate or Dependabot keep the pin current):

    ```yaml
    name: PR Checks

    on:
        pull_request:
            types: [opened, reopened, synchronize, edited, labeled, unlabeled, ready_for_review]
        merge_group:
            types: [checks_requested]

    permissions: {}

    # Only runs for the same kind of event cancel each other, so adding a label does not cancel a push's size comment.
    concurrency:
        group: ${{ github.workflow }}-${{ github.event.pull_request.number || github.ref }}-${{ github.event.action }}
        cancel-in-progress: true

    jobs:
        policy:
            name: PR Policy
            uses: canyongbs/common/.github/workflows/pr-policy.yml@<commit-sha> # <tag>
            permissions:
                contents: read # compare commits
                pull-requests: read # read stacks and labels

        size:
            name: PR Size
            uses: canyongbs/common/.github/workflows/pr-size.yml@<commit-sha> # <tag>
            permissions:
                contents: read # fetch the pull request's commits
                pull-requests: write # create or update the size comment
    ```

2. Add `.github/pr-size-ignore.txt` if the repository has bulk or generated files beyond the built-in list.
3. Create the `Hold` label (Settings → Labels, or `gh label create Hold --description "Do not merge yet: this pull request, and any stacked above it, lands later" --color B60205`).
4. Open pull requests and confirm the checks behave as described above before making them required.
5. Make **`PR Policy / Stack policy`** and **`PR Policy / No hold label`** required status checks for `main` (in classic branch protection or the `main` ruleset) and in the `release/*` ruleset. GitHub evaluates every pull request in a stack against the rules of the stack's base branch, so requiring them there covers every slice of every stack.

Every repository with a merge queue must keep `merge_group` in the workflow's triggers, or required checks will never report for queued pull requests and the queue will stall.
