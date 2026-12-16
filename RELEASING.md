# Releasing

Versions follow [semantic versioning](https://semver.org) and are tagged `vX.Y.Z`.
Publishing a GitHub release runs CI, and when the tests pass it builds the production
image for amd64 and arm64 and publishes it as `ghcr.io/seanlw/board-game-inserts` with
the tags `X.Y.Z`, `X.Y` and `latest`.

## Steps

1. Make sure `main` is pushed and its CI run is green.
2. List what changed since the last release:
   `git log --reverse --format='%h %an | %s' vPREVIOUS..main`
3. Write the notes in the format below.
4. Create the release from `main`:
   `gh release create vX.Y.Z --target main --title vX.Y.Z --notes-file notes.md`
5. Watch the `publish-image` job of the release's CI run.

## Release notes

Modelled on [TeslaMate's releases](https://github.com/teslamate-org/teslamate/releases):
a short summary in plain sentences, then one line per change, each pointing to its pull
request or commit.

```markdown
One to three short paragraphs on what matters to people using the site: what's new, what
works better, anything to do when upgrading. Plain sentences, no jargon.

To make Board Game Inserts even better, we have made N improvements.

Enjoy!

### New features

- feat(scope): what changed, in words a user would use (#12 - @author)

### Improvements and bug fixes

- fix(scope): what was wrong and how it behaves now (a1b2c3d - @author)

#### Build, CI, internal

- ci: what changed (a1b2c3d - @author)
- build(deps): bump x from 1.0.0 to 2.0.0 (#13)

#### Documentation

- docs: what changed (a1b2c3d - @author)

[complete changelog](https://github.com/seanlw/board-game-inserts/compare/vPREVIOUS...vX.Y.Z)
```

- Each line starts with a conventional type and an optional scope: `feat`, `fix`, `ci`,
  `build(deps)`, `docs`, `test`, `refactor`. Scopes are areas of the site, such as
  `shelf`, `links`, `sync`, `geeklist` or `game`.
- Point to the pull request (`#12`) when there is one, otherwise to the short commit id,
  which GitHub turns into a link. List several ids when one change took several commits.
- Credit the author's GitHub handle; leave it out for bots like Dependabot.
- Leave out sections with nothing in them. N counts the lines.
- The first release has no previous tag, so its changelog link is the commit list:
  `https://github.com/seanlw/board-game-inserts/commits/vX.Y.Z`.
