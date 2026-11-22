<?php

namespace Base\Music\Entity;

use Base\Mapping as ORM;
use Base\Video\Entity\Video;
use Doctrine\Common\Collections\Collection;

/*
 * A track's films are omnipack/video's (suggested): the association is mapped only where that package is
 * installed. Without it the collection stays, empty and unmapped - no table music_track_video, no target to read.
 */
if (class_exists(Video::class)) {
    /** @internal Track's films, mapped: omnipack/video is installed */
    trait TrackVideos
    {
        /**
         * Its films (omnipack/video's): none, one, or several - a concert, a studio take, a clip. The work played
         * and the performers are the track's; where and when each was filmed, the film's.
         *
         * @var Collection<int, Video>
         */
        #[ORM\ManyToMany(targetEntity: Video::class)]
        #[ORM\JoinTable(name: 'music_track_video')]
        protected Collection $videos;
    }
} else {
    /** @internal Track's films, without omnipack/video: none */
    trait TrackVideos
    {
        /** @var Collection<int, object> always empty: omnipack/video is not installed */
        protected Collection $videos;
    }
}
