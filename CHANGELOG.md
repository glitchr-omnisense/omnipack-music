# Changelog

## 3.2.0

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2). Nothing changes in its code.

- The releases' actions are pages of their own (omnipack/admin 2.2's `#[CrudAction]`, required):
  `Controller\Admin\Release\Lookup`, `Complete` (with the importer), `Peaks` (with `Service\Peaks`), their flashes and
  way back in `ReportsImport`. `ReleaseCrudController::setMusicServices()` is gone. Routes, addresses, tokens and
  permissions unchanged.
- `doctrine/orm`, `doctrine/doctrine-bundle` and `symfony/doctrine-bridge` leave `require` (they stay in `require-dev` for the Doctrine half of
  the suite). A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent` and makes its tables with `omnibridge:schema:create` (`omnibridge:schema:update --force` after
  an upgrade). `doctrine/collections` (the entities' collections, no ORM) is required; `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`; both bridges suggested. The suite's `omnipack/video` is `^3.1`.
- Tested without Doctrine: `tests/Kernel/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's namespaces
  absent, makes the schema with `omnibridge:schema:create` and writes and reads an instrument.

## 3.1.1

- The floating film is resized by its free side, the one away from the corner it is held in (`.music-film-resize`, a
  short line in its middle on hover): that corner stays put, the film keeps its proportions, between 15rem and what
  the window holds; the width is kept for the next films (localStorage `music-film-width`, `--music-film-width`). An
  edge rather than a corner grip: a platform's player keeps its controls in the corners.
- What the sheet says about a record is asked for as soon as the record plays, not when the sheet opens: it opened
  empty and filled a moment later. Shown with a short fade; two askings before the answer make one request.

## 3.1.0

- A platform's film asks for the platforms' players where it is: the first play, while they are off, lays a notice over
  its poster - who plays it, that its player sets its own cookies - with **Play**, which turns them on
  (omnipack/consent 2.2's `Consent.grant()`) and plays, and **Cookie settings**, which opens the panel. Escape or the
  film's cross puts the notice away. Without omnipack/consent 2.2 the panel opens, as before. New messages
  `@music.video.consent_notice`, `consent_play`, `consent_settings` (en, fr, de).
- A film playing for good takes the room it needs and stays while the visitor reads on: its frame lives in a layer at
  the page's root (`.music-film-layer`), laid over its poster - the card spanning the row of its grid - while that is in
  sight, floating at the bottom right (above the music's bar or bubble) once it is scrolled away, and through a
  navigation of @glitchr/flowjs, above its curtain: it keeps playing from page to page. Every move between the two,
  the growth included, is one animation from where it was to where it goes; the frame fades in over its poster once
  the platform's player has drawn itself. Floating, a strip above the frame holds its title, a return button (back to
  its poster, where it lands again) and its cross, in the host's colours (`--music-film-strip-bg`,
  `--music-film-strip-fg`; dark by default). New message `@music.video.return` (en, fr, de).
- The floating film is carried by its strip (its title, not its buttons) and, let go, glides to the corner nearest, as
  the bubble does; the corner is kept for the next films (localStorage `music-film-corner`). At the top it stands under
  the host's header: `--music-film-top` (5.5rem by default).
- A track started while a film plays for good pauses the film where it is - docked or floating - instead of closing
  it; played again from its own player, the film pauses the music. A file through its `<video>`, YouTube through its
  IFrame API (`enablejsapi=1` and the page's `origin` added to the frame's address, for a film played for good only),
  Vimeo through its player API (postMessage).

## 3.0.0

The bundle presumes no sister omnipack: omnipack/video, a track's films, is suggested.

### Changed

- `omnipack/video` moves from `require` to `suggest` (and `require-dev`, `^2.0|^3.0`). Without it the bundle boots:
  `Track::$videos` is unmapped and empty (no table `music_track_video`), `TrackType` has no `videos` field,
  `ReleaseRepository::findVideos()` and `Release::getVideos()` return none, the videos page is empty and a film's
  page answers 404. With it nothing changes: same mapping, same table.
- `Track::$videos` is declared by the trait `Entity\TrackVideos` (internal), mapped only where omnipack/video is
  installed.

### Added

- `tests/Kernel/WithoutSuggestedPackagesTest`: the bundle boots without omnipack/video.

## 2.0.0

omnibase/music is a musician's site on omnisense/omnibase: the records and their label, the repertoire, the films, the
instrument, the people who play along, and one player for the whole page. It names only `Base\` classes: its
repositories extend `Base\Database\Repository\ServiceEntityRepository` and speak the core's finder language, its
services write through `Base\Contract\UnitOfWork` and read other classes through
`Base\Database\Repository\Repositories`. Each query is written once in the finder language, a track's plays counted in
the database itself (`updateBy()` with `Change::add()`) and summed by the finder (`sumOfPlaysBy()`), and compiled by the
engine of the persistence chosen (omnibridge/doctrine or omnibridge/eloquent).
