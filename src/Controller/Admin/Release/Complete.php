<?php

namespace Base\Music\Controller\Admin\Release;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Music\Controller\Admin\Crud\ReleaseCrudController;
use Base\Music\Entity\Release;
use Base\Music\Service\Importer;
use Omnisong\Exception\OmnisongException;
use Omnisong\Exception\UnavailableException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

/** What the catalogues know of this record, into its empty fields. */
#[CrudAction('/{entityId}/complete', crud: ReleaseCrudController::class)]
final class Complete extends AbstractCrudAction
{
    use ReportsImport;

    public function __construct(private readonly Importer $importer)
    {
    }

    public function __invoke(string $entityId): Response
    {
        /** @var Release $release */
        $release = $this->findEntity($entityId);
        try {
            $report = $this->importer->complete($release);
            $this->unitOfWork()->flush();
            $this->flashReport($report);
        } catch (\InvalidArgumentException) {
            $this->addFlash('warning', new TranslatableMessage('admin.release.flash.no_reference', [], 'music'));
        } catch (UnavailableException) {
            $this->addFlash('warning', new TranslatableMessage('admin.release.flash.unavailable', [], 'music'));
        } catch (OmnisongException|\LogicException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRecord($release);
    }
}
