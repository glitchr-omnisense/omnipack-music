<?php

namespace Base\Music\Tests\Kernel;

use Base\Music\Entity\Track;
use Base\Music\Repository\ReleaseRepository;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/music 3.0 presumes no sister omnipack: omnipack/video (a track's films) is suggested. Without it the
 * bundle boots, a track has no films - the association is not mapped - and the site has no videos to show.
 */
final class WithoutSuggestedPackagesTest extends TestCase
{
    private const SUGGESTED = [
        'omnipack/video' => 'Base\\Video\\',
    ];

    private static function composer(): array
    {
        return json_decode((string) file_get_contents(\dirname(__DIR__, 2).'/composer.json'), true, flags: \JSON_THROW_ON_ERROR);
    }

    public function testTheFilmsAreSuggestedNotRequired(): void
    {
        $composer = self::composer();
        self::assertArrayNotHasKey('omnipack/video', $composer['require'], 'not required');
        self::assertArrayHasKey('omnipack/video', $composer['suggest'], 'suggested');
        self::assertArrayHasKey('omnipack/video', $composer['require-dev'], 'there for the bundle\'s own suite');
    }

    public function testWithTheFilmsATrackMapsThem(): void
    {
        if (!class_exists('Base\\Video\\Entity\\Video')) {
            self::markTestSkipped('omnipack/video (suggested) is not installed.');
        }
        self::assertNotSame([], (new \ReflectionProperty(Track::class, 'videos'))->getAttributes(), 'music_track_video');
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testWithoutThemATrackHasNone(): void
    {
        WithoutSuggestedPackagesKernel::hide(array_values(self::SUGGESTED));
        self::assertSame([], (new \ReflectionProperty(Track::class, 'videos'))->getAttributes(), 'not mapped: no target to read');
        self::assertCount(0, (new Track())->getVideos());
    }

    /**
     * @runInSeparateProcess
     *
     * @preserveGlobalState disabled
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheBundleBootsWithItsCoreOnly(): void
    {
        if (!class_exists('App\\Kernel')) {
            self::markTestSkipped('Needs a host application (its kernel).');
        }
        if ([] !== $dependents = self::dependents(array_keys(self::SUGGESTED))) {
            self::markTestSkipped('The host\'s other packages require what is hidden here: '.implode(', ', $dependents).'.');
        }
        WithoutSuggestedPackagesKernel::hide(array_values(self::SUGGESTED));
        $kernel = new WithoutSuggestedPackagesKernel('test', true);
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->boot();
        } catch (\Symfony\Component\DependencyInjection\Exception\RuntimeException $e) {
            // The host application's own services may name the films (its fixtures, its pages): it is not this
            // bundle's to boot without them then.
            if (preg_match('/service "App\\\\[^"]+".*Base\\\\Video\\\\/s', $e->getMessage())) {
                self::markTestSkipped('The host application\'s own services need omnipack/video: '.$e->getMessage());
            }
            throw $e;
        } finally {
            ob_end_clean();
        }
        try {
            $container = $kernel->getContainer();
            if (!$container->hasParameter('music.label_first')) {
                self::markTestSkipped('The host application does not load omnipack/music.');
            }
            self::assertFalse(class_exists('Base\\Video\\Entity\\Video'), 'hidden');
            self::assertInstanceOf(ReleaseRepository::class, $container->get('test.service_container')->get(ReleaseRepository::class));
        } finally {
            $kernel->shutdown();
            (new \Symfony\Component\Filesystem\Filesystem())->remove($kernel->getCacheDir());
        }
    }

    /** @return list<string> the host's installed packages, other than this one, that require one of these */
    private static function dependents(array $packages): array
    {
        $installed = \dirname((string) (new \ReflectionClass(\Composer\Autoload\ClassLoader::class))->getFileName()).'/installed.json';
        $data = is_file($installed) ? json_decode((string) file_get_contents($installed), true) : [];
        $found = [];
        foreach ($data['packages'] ?? $data as $package) {
            if (\is_array($package) && 'omnipack/music' !== ($package['name'] ?? '') && array_intersect($packages, array_keys($package['require'] ?? []))) {
                $found[] = $package['name'];
            }
        }

        return $found;
    }
}
