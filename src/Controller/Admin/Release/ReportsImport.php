<?php

namespace Base\Music\Controller\Admin\Release;

use Base\Admin\Config\Action;
use Base\Music\Entity\Release;
use Base\Music\Service\ImportReport;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * What the release's actions share: the import report said in flashes, and the way back to the release.
 */
trait ReportsImport
{
    private function flashReport(?ImportReport $report): void
    {
        if (null === $report) {
            return;
        }
        if ($report->changedSomething()) {
            $this->addFlash('success', new TranslatableMessage('admin.release.flash.completed', [
                'fields' => \count($report->filled),
                'created' => $report->tracksCreated,
                'updated' => $report->tracksUpdated,
            ], 'music'));
        } else {
            $this->addFlash('info', new TranslatableMessage($report->found ? 'admin.release.flash.nothing_new' : 'admin.release.flash.not_found_here', [], 'music'));
        }
        if ($report->incomplete) {
            $this->addFlash('warning', new TranslatableMessage('admin.release.flash.incomplete', ['catalogues' => implode(', ', $report->incomplete)], 'music'));
        }
    }

    private function redirectToRecord(Release $release, string $action = Action::DETAIL): Response
    {
        return $this->redirect($this->crudUrl($action, $release));
    }
}
