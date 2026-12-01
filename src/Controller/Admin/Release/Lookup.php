<?php

namespace Base\Music\Controller\Admin\Release;

use Base\Admin\Attribute\CrudAction;
use Base\Admin\Config\Action;
use Base\Admin\Controller\AbstractCrudAction;
use Base\Music\Controller\Admin\Crud\ReleaseCrudController;
use Base\Music\Service\Importer;
use Omnisong\Exception\OmnisongException;
use Omnisong\Exception\UnavailableException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

/** One URL (any platform) or one UPC: the record it names, made or completed. */
#[CrudAction('/lookup', methods: ['GET', 'POST'], crud: ReleaseCrudController::class)]
final class Lookup extends AbstractCrudAction
{
    use ReportsImport;

    public function __construct(private readonly Importer $importer)
    {
    }

    public function __invoke(Request $request): Response
    {
        $value = trim($request->request->getString('reference'));
        if ($request->isMethod('POST') && '' !== $value) {
            try {
                $release = $this->importer->import($this->importer->reference($value), $report);
                if (null !== $release) {
                    $this->unitOfWork()->flush();
                    $this->flashReport($report);

                    return $this->redirectToRecord($release, Action::EDIT);
                }
                $this->addFlash('warning', new TranslatableMessage($report?->isUnavailable() ? 'admin.release.flash.unavailable' : 'admin.release.flash.not_found', ['reference' => $value], 'music'));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('warning', new TranslatableMessage('admin.release.flash.bad_reference', ['reference' => $value], 'music'));
            } catch (UnavailableException) {
                $this->addFlash('warning', new TranslatableMessage('admin.release.flash.unavailable', [], 'music'));
            } catch (OmnisongException|\LogicException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->renderCrud('@Music/admin/release/lookup.html.twig', [
            'reference' => $value,
            'available' => $this->importer->isAvailable(),
        ]);
    }
}
