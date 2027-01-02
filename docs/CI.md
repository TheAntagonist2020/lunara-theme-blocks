# Theme CI scope

CI runs on every pull request and every push to `main`. The required check
remains **`ci`**, including for documentation-only changes. Branch protection,
the full behavior suites, the six browser shards, the three Safari shards and
`tests/ci-skip.txt` are unchanged by this routing policy.

## Documentation-only route

The complete Git comparison must contain at least one changed path, and every
path must be one of:

- `AGENTS.md`, `ARCHITECTURE.md`, `CLAUDE.md`, `DESIGN.md` or `README.md` at the
  repository root.
- A Markdown (`.md`) file inside `docs/`, including its subdirectories.

The `CI scope` job checks routing behavior and classifies the changes without
installing npm dependencies, PHP or browsers. For a documentation-only result,
the PHP/JS/CSS checks and both browser matrices are intentionally skipped. The final
`ci` job requires successful scope validation and those exact skipped results.
Review the documentation diff and links as part of the normal PR review.

## Full route

Any other path runs the existing checks, all six browser shards and all three Safari
shards. This includes runtime code, styles, templates, assets, configuration,
dependencies, lockfiles, test fixtures (even Markdown fixtures), CI scripts and
workflows.

The `safari` job runs the live Oscars front page, the Review Wall, Connect two
films, Live names, Draw your line, Name the film, the ballot, the Oscar
predictions, the headlines of the Journal, the scenes of About, Contact and the
scores, the Debrief stage and the walls of stills (`inc/frames.php`: the page of
a critic, a year, the Oscar facts and the search) in the engine of Safari
(WebKit), which every browser
on an iPhone uses. A new page that a finger drives gets its test in the list of that
job. WebKit needs about 2 to 3 times the time of Chrome, so these tests have machines
of their own: inside `checks` they took 7 of its 10 minutes, and a slow machine went
over the limit. Each machine runs 2 of them at a time. With 3, a screenshot of a large
page took more than its 8 seconds.
Their limit is 20 minutes, not 10: the server with the packages of the engine is slow on
some days (2027-01-02: 9 minutes), and a job that reaches its limit looks like a failure.
Adding documentation to a code change does not reduce its checks.

Missing/invalid event data, unknown events, a new branch without a previous
commit, unavailable Git history and an empty comparison default to the full
route. A failed scope job blocks the required check. On the full route,
failed, cancelled, missing or unexpectedly skipped jobs cannot pass `ci`.

PRs compare their merge base with the head of the branch; main pushes compare
the previous head with the final head, covering the entire push. Full Git
history avoids truncated API file lists. Rename detection is disabled so both
the old and new paths are considered: moving runtime code into `docs/` still
requires full CI. Deleting or renaming documentation within the allowed scope
remains documentation-only.

## The Oscars pages and the Journal on an iPhone

**iPhone Safari** (Actions, iPhone Safari, Run workflow) starts a simulated
iPhone on a Mac of GitHub and uses the Oscars pages in its real Safari, with
real taps and the real keyboard. It types names and takes the match, slides a
finger along the Wall, taps Pause in The Race while new rows come into view,
moves the slider, answers a question of Beat the Academy, goes down to its years
with a finger, slides a row of them, and draws the chain of 2 faces in Connect. In the list of ceremonies
(`/oscars/ceremonies-page/`) it stops the journey, winds the strip of the years,
and opens a night. On the page about the ledger (`/oscars/about-this-database-page/`)
it waits for the 4 numbers and touches a piece of the wall. In the Explorer
(`/oscars/explore/`) it opens a picture, goes to people, a decade, a year and a
name. Beside that person hangs a wide scene, and the first view must show the
main thing in it. Then it opens a closer look, and a film that has no scene: its
wall must still fill the screen. On the wall of the
predictions (`/oscar-picks/`) it opens a call, goes from call to call with a
finger, and takes the ways back. In the headlines of the Journal (`/journal/`,
and their list on `/`) it reads with a finger, opens an article, comes back to
the same place, follows a story, and types in the search.

It also uses the walls of stills. On the page of a critic
(`/author/lunarafilm/`) it moves the light along the city, opens a film and its
review, comes back, and slides along the colors of the wall. In the films of a
year (`/review-year/2025/`) it opens the strips and goes to other years. In the
Oscar facts (`/oscar-facts/`) it takes the next fact and a picture further
down. In a search with results (`/search/?q=spielberg`) it opens a strip and
the page of that film, comes back, and types another word. After a search
without a result (`/search/?q=opennheimer`) it types another word too.

At the end it turns the phone on its side and opens the first 2 pages of the
run again. There the camera covers 62 pixels at the left or at the right, so
the test looks for words behind it.

Start it before a release of the Oscars Ledger, with the name of the plugin
branch: it shows the live content with the files of that branch. Without a
branch it shows the live site. Safari on an iPhone does things that no engine
in CI does. For example, it gives up a tap when a link or a picture comes into
view during that tap.

The pictures and `report.json` are in the artifact `iphone-safari`. A run takes
15 to 20 minutes and only reads the site. It cannot show how smooth the motion
is; for that, take a phone. A new page gets its own tour in
`tests/tools/lunara-iphone.cjs`.

## Main push after a tested pull request

A pull request runs full CI on GitHub's merge of the branch with current
`main`. When it passes, the final `ci` job records that exact Git tree as a
small `ci-passed-tree-<tree>` artifact (kept 14 days). A later push to `main`
with the identical tree skips the PHP/JS/CSS checks and all browser shards, so the
merge does not run the same suite twice. `CI scope` still runs, and `ci` still
must pass.

`.github/scripts/ci-reuse.cjs` accepts only a completed, successful
`pull_request` run of this same workflow from this repository, never a fork.
Any other tree runs the full route: for example, `main` moved and the branch
was not updated, a pull request failed or is unfinished, the artifact expired,
or the GitHub API was unavailable. The `CI scope` log names the reused run. The
six plugin repositories use the same script in their own workflows.

## Browser shard balance

The full route splits browser test files across the six shards (and those of the
`safari` job across its three) by measured run time, not by name order. `.github/scripts/browser-shards.cjs` gives the
slowest files out first, each to the shard with the least planned time. Every
shard computes the same plan, so each discovered file runs exactly once. New
tests are included automatically at the median measured time; deleted tests
are ignored. Each shard log prints its planned seconds.

Stale times only make the shards uneven; they never skip a test. When one shard
becomes much slower than the others, refresh the table from a recent full run:

```sh
gh run view <run-id> --repo Lunara-Film/lunara-theme-blocks --log \
  | grep '^Browser tests' \
  | node .github/scripts/browser-shards.cjs timings > .github/scripts/browser-timings.json
```

## Changing or verifying the policy

Run the routing, shard and reuse tests locally with no dependency installation:

```sh
node --test .github/scripts/ci-policy.test.cjs .github/scripts/browser-shards.test.cjs .github/scripts/ci-reuse.test.cjs
```

These tests use temporary Git repositories for PR/push ranges, mixed changes,
renames, deletions, large diffs and unavailable comparisons. They also exercise
the Actions output, the reuse rules against a local fake GitHub API and the
final required-check policy. Changing the policy or its tests always takes the
full CI route. Inspect `CI scope` and the final `ci` job summary/log in Actions
to see which route was selected.

The documentation-only route belongs to the Theme repository; plugins keep
their own full workflows on pull requests. Neither route changes the separately
dispatched public design acceptance workflow. CI/docs-only changes need no
runtime version bump or site deployment.
