# Changelog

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
