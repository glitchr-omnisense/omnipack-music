<?php

namespace Base\Music\Controller\Admin\Release;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Music\Controller\Admin\Crud\ReleaseCrudController;
use Base\Music\Entity\Release;
use Base\Music\Service\Peaks as PeakFiles;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

/** The waveforms of this record's excerpts, with ffmpeg. */
#[CrudAction('/{entityId}/peaks', crud: ReleaseCrudController::class)]
final class Peaks extends AbstractCrudAction
{
    use ReportsImport;

    public function __construct(private readonly PeakFiles $peaks)
    {
    }

    public function __invoke(string $entityId): Response
    {
        /** @var Release $release */
        $release = $this->findEntity($entityId);
        if (!$this->peaks->isAvailable()) {
            $this->addFlash('warning', new TranslatableMessage('admin.release.flash.no_ffmpeg', [], 'music'));

            return $this->redirectToRecord($release);
        }
        $done = 0;
        foreach ($release->getTracks() as $track) {
            $done += $this->peaks->compute($track) ? 1 : 0;
        }
        $this->unitOfWork()->flush();
        $this->addFlash('success', new TranslatableMessage('admin.release.flash.peaks', ['count' => $done], 'music'));

        return $this->redirectToRecord($release);
    }
}
