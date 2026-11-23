<?php

namespace Base\Music\Tests\Kernel;

use Base\Database\Repository\Repositories;
use Base\Music\Entity\Instrument;
use Base\Music\MusicBundle;
use Base\Testing\PackageKernel;
use Base\Testing\WithoutPackages;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * omnipack/music 3.1 requires no Doctrine package: Doctrine's namespaces made absent from the process
 * (Base\Testing\WithoutPackages), the bundle on the core alone and omnibridge/eloquent on SQLite
 * (Base\Testing\PackageKernel). Its entities are discovered, omnibridge:schema:create makes their tables, an instrument
 * is written and read back through its repository.
 */
final class WithoutDoctrineTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testTheMusicRunsWithoutDoctrine(): void
    {
        if (!class_exists(PackageKernel::class) || !class_exists('Omnibridge\\Eloquent\\Omnibase\\EloquentPersistence') || !\extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Needs omnisense/omnibase 7.2, omnibridge/eloquent and pdo_sqlite.');
        }
        ini_set('memory_limit', '1G');
        // Doctrine, and the suggested videos (omnipack/video).
        WithoutPackages::install([...WithoutPackages::DOCTRINE, 'Base\\Video\\']);
        self::assertFalse(class_exists(\Doctrine\ORM\EntityManager::class));

        $kernel = new PackageKernel([\Base\Admin\AdminBundle::class, \Omnisong\Bridge\Symfony\OmnisongBundle::class, MusicBundle::class], ['framework' => ['http_client' => true]], name: 'music-without-doctrine');
        $kernel->clean();
        ob_start(); // omnibase's cache warmers say what they warm
        try {
            $kernel->createSchema();
        } finally {
            ob_end_clean();
        }
        $container = $kernel->getContainer();
        self::assertSame('eloquent', $container->getParameter('base.persistence'));

        $pdo = $container->get('omnibridge.eloquent.connection')->getPdo();
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['music_track', 'music_instrument', 'music_label', 'music_work'] as $table) {
            self::assertContains($table, $tables, $table.' made by omnibridge:schema:create');
        }

        $unitOfWork = $container->get(\Base\Contract\UnitOfWork::class);
        $unitOfWork->persist((new Instrument())->setName('Without Doctrine'));
        $unitOfWork->flush();
        $unitOfWork->clear();
        self::assertSame('Without Doctrine', $container->get(Repositories::class)->of(Instrument::class)->findOneBy(['name' => 'Without Doctrine'])?->getName());

        self::assertSame([], array_values(array_filter(get_declared_classes(), static fn (string $class): bool => str_starts_with($class, 'Doctrine\\ORM\\') || str_starts_with($class, 'Symfony\\Bridge\\Doctrine\\'))));
        $kernel->shutdown();
        $kernel->clean();
    }
}
