# Changelog

## Unreleased

- The releases' actions are pages of their own (omnipack/admin 2.2's `#[CrudAction]`, required):
  `Controller\Admin\Release\Lookup`, `Complete` (with the importer), `Peaks` (with `Service\Peaks`), their flashes and
  way back in `ReportsImport`. `ReleaseCrudController::setMusicServices()` is gone. Routes, addresses, tokens and
  permissions unchanged.

## 3.1.0

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2). Nothing changes in its code.

- `doctrine/orm`, `doctrine/doctrine-bundle` and `symfony/doctrine-bridge` leave `require` (they stay in `require-dev` for the Doctrine half of
  the suite). A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent` and makes its tables with `omnibridge:schema:create` (`omnibridge:schema:update --force` after
  an upgrade). `doctrine/collections` (the entities' collections, no ORM) is required; `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`; both bridges suggested. The suite's `omnipack/video` is `^3.1`.
- Tested without Doctrine: `tests/Kernel/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's namespaces
  absent, makes the schema with `omnibridge:schema:create` and writes and reads an instrument.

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
