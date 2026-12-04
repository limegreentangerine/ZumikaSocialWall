# Changelog

All notable changes to Zumika Social Wall are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and
the project uses [Semantic Versioning](https://semver.org/).

## [1.4.0] - 2026-12-04

### Added

- Block settings for a heading, and a button linking to a chosen page with
  editable text. The button only shows when both a page and text are set.
  Shown by the default template; custom templates get `$title`, `$linkUrl`
  and `$linkText`.

## [1.3.5] - 2026-12-02

### Changed

- RSS cards link to the original article again, opening in a new tab. Posts
  from social networks stay unlinked.

## [1.3.4] - 2026-12-02

### Added

- RSS posts show an RSS icon and "RSS" network name on stored walls.
- README documents running the sync from the command line with
  `concrete/bin/concrete task:sync-zumika-feeds`.

### Changed

- The ajax template no longer writes filter choices into the address bar; it
  only strips filter and page params that a shared or no-JS link brought in.

## [1.3.3] - 2026-12-02

### Fixed

- X videos play in the card again. X's video CDN blocks requests that carry
  another site's referrer, so X files now load in an iframe that sends none.
  If an X file link expires, the card shows the browser's error instead of
  opening the post.

## [1.3.2] - 2026-12-02

### Fixed

- The ajax template's masonry grid now shows posts in reading order (left to
  right, then down) instead of filling each column top to bottom. Without JS it
  falls back to the old column layout.

## [1.3.1] - 2026-12-02

### Changed

- Cards no longer link to the original post; only the video play button is
  interactive.

### Fixed

- The sync task now removes stored posts and sources that Zumika no longer
  returns (deleted, or rejected after approval). Posts are only pruned when the
  full post list loaded, so an API error or the page cap can't empty a wall.

## [1.3.0] - 2026-12-02

### Added

- Video posts play inside the card. The cover shows our own play button, and a
  click swaps in the player (YouTube via `youtube-nocookie.com`, TikTok, Vimeo
  or a native `<video>`) with autoplay and minimal network UI. A video file
  that fails to load opens the original post instead.

### Changed

- Video cards no longer link to the post, so the play button gets the click.
- The "Load more" button carries Bootstrap's `btn btn-secondary` classes to
  match the theme.

## [1.2.0] - 2026-12-01

### Added

- An **ajax** block template for stored mode: network tabs, a tag filter and
  "Load more" without a page reload.
- Stored walls filter by tag with the `zsw_tag` query parameter, alongside
  `zsw_network`. Lazy "Load more" keeps both filters.

## [1.1.0] - 2026-12-01

### Added

- **Sync Zumika feeds** task that copies the workspace's feeds, sources and
  approved posts into the database (`Feed`, `Source` and `Post` entities).
  Schedule it every 15 minutes to match the embed's refresh interval; see the
  README.
- The sync removes feeds deleted in Zumika, with their sources and posts. Posts
  of feeds that still exist are kept.
- A **Stored posts** mode for the block. It draws the wall on the site, with
  network filter tabs, a posts-per-page setting and an optional lazy "Load
  more". Existing blocks stay in **Zumika embed** mode.
- Posts store tags, ready for Zumika's planned tag support.
- `Zumika::getSources()` and `Zumika::getPosts()` API methods.

### Changed

- The block editor falls back to the stored feeds when the Zumika API can't be
  reached.
- Stored-mode block output is not cached, so new posts show after each sync.
  Embed-mode blocks are still cached.

## [2.0.0] - 2026-11-16

### Changed

- The API key and Zumika address are read from the site's `.env` file
  (`ZUMIKA_API_KEY`, `ZUMIKA_URL`) instead of Concrete's file config. Move the
  key into `.env` after upgrading; see the README.
- Settings moved from **System & Settings > Zumika** to a read-only
  **Dashboard > Zumika > Settings** page that reports which settings are
  populated and tests the connection. The old page is removed on upgrade.
- Rebuilt on the LGT package structure: the controller extends ClassKit's
  `PackageController`, and the API client extends ClassKit's
  `ConnectionController` (Guzzle) instead of using raw cURL.
- Namespace changed from `Zumika\` to `ZumikaSocialWall\`.
- The block now installs into the package's own block set.
- Requires Concrete CMS 9.5, PHP 8.4, and the `class_kit` package.

### Fixed

- The Zumika `embed.js` script now loads on pages whose block output is served
  from cache. It was added in `view()`, which Concrete skips for cached output.

### Security

- `ZUMIKA_URL` must be a plain `http(s)` address before it is used in the
  `embed.js` `<script>` tag or API requests; anything else falls back to the
  default address.
- The API key is no longer stored in `application/config`, and the dashboard
  never displays it.

### Added

- Zumika logger (channel `zumika`) for failed API requests.
- Package icon, README, `.env.example`, PHPUnit tests, PHPStan, php-cs-fixer,
  Prettier, and GitHub Actions workflows.

## [1.0.0]

### Added

- Initial release: Zumika Social Wall block and a System & Settings page for
  the API key.
