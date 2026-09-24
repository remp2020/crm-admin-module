<?php

namespace Crm\AdminModule\Presenters;

use Crm\ApplicationModule\Components\VisualPaginator\VisualPaginator;
use Crm\ApplicationModule\Repositories\AuditLogRepository;
use Crm\ApplicationModule\UI\Form;
use Nette\Application\Attributes\Persistent;
use Tomaj\Form\Renderer\BootstrapInlineRenderer;

class AuditLogAdminPresenter extends AdminPresenter
{
    #[Persistent]
    public $created_at_from;

    #[Persistent]
    public $created_at_to;

    #[Persistent]
    public $operation;

    #[Persistent]
    public $signature;

    #[Persistent]
    public $table;

    public function __construct(private AuditLogRepository $auditLogRepository)
    {
        parent::__construct();
    }

    /**
     * @admin-access-level read
     */
    public function renderDefault()
    {
        [$records, $hasFilter] = $this->getFilteredLogs();

        $this->template->hasFilter = $hasFilter;
        $this->template->createdAtFrom = $this->getRequest()->getParameter('created_at_from');
        $this->template->createdAtTo = $this->getRequest()->getParameter('created_at_to');

        if (!$hasFilter) {
            return;
        }

        $count = $records->count('*');
        $this->template->count = $count;

        $vp = new VisualPaginator();
        $this->addComponent($vp, 'vp');
        $paginator = $vp->getPaginator();
        $paginator->setItemCount($count);
        $paginator->setItemsPerPage($this->onPage);

        $this->template->vp = $vp;
        $this->template->records = $records->limit($paginator->getLength(), $paginator->getOffset());
    }

    public function createComponentFilterForm()
    {
        $form = new Form;
        $form->setRenderer(new BootstrapInlineRenderer());

        $form->addSelect('operation', '', [
            AuditLogRepository::OPERATION_CREATE => $this->translate('default.operation.create'),
            AuditLogRepository::OPERATION_UPDATE => $this->translate('default.operation.update'),
            AuditLogRepository::OPERATION_DELETE => $this->translate('default.operation.delete'),
        ])
            ->setPrompt($this->translate('default.operation.title'))
            ;

        $form->addText('table', $this->translate('default.table'))
            ->setHtmlAttribute('placeholder', $this->translate('default.eg') .' users');

        $form->addText('signature', $this->translate('default.signature'))
            ->setHtmlAttribute('placeholder', $this->translate('default.eg') .' 12345');

        $form->addText('created_at_from', $this->translate('default.created_at_from'))
            ->setHtmlAttribute('placeholder', $this->translate('default.eg').' 2016-02-29');

        $form->addText('created_at_to', $this->translate('default.created_at_to'))
            ->setHtmlAttribute('placeholder', $this->translate('default.eg').' 2020-02-29');

        $form->addSubmit('send', $this->translate('default.filter'))
            ->getControlPrototype()
            ->setName('button')
            ->setHtml('<i class="fa fa-filter"></i> ' . $this->translate('default.filter'));

        $presenter = $this;
        $form->addSubmit('cancel', $this->translate('default.cancel_filter'))
            ->onClick[] = function () use ($presenter) {
                $presenter->created_at_from = null;
                $presenter->created_at_to = null;
                $presenter->operation = null;
                $presenter->signature = null;
                $presenter->table = null;
                $presenter->redirect('AuditLogAdmin:Default');
            };

        $form->onSuccess[] = [$this, 'adminFilterSubmitted'];
        $form->setDefaults([
            'table' => $this->getRequest()->getParameter('table'),
            'signature' => $this->getRequest()->getParameter('signature'),
            'operation' => $this->getRequest()->getParameter('operation'),
            'created_at_from' => $this->getRequest()->getParameter('created_at_from'),
            'created_at_to' => $this->getRequest()->getParameter('created_at_to'),
        ]);
        return $form;
    }

    private function getFilteredLogs(): array
    {
        $hasFilter = false;

        $auditRecords = $this->auditLogRepository->getTable();
        if (($value = $this->getRequest()->getParameter('table')) !== null) {
            $hasFilter = true;
            $auditRecords->where('table_name', $value);
        }
        if (($value = $this->getRequest()->getParameter('signature')) !== null) {
            $hasFilter = true;
            $auditRecords->where('signature', $value);
        }
        if (($value = $this->getRequest()->getParameter('operation')) !== null) {
            $hasFilter = true;
            $auditRecords->where('operation', $value);
        }
        if (($value = $this->getRequest()->getParameter('created_at_from')) !== null) {
            $hasFilter = true;
            $auditRecords->where('created_at > ?', $value);
        }
        if (($value = $this->getRequest()->getParameter('created_at_to')) !== null) {
            $hasFilter = true;
            $auditRecords->where('created_at < ?', $value);
        }
        $auditRecords->order('created_at DESC, id DESC');
        return [$auditRecords, $hasFilter];
    }

    private function translate($key)
    {
        return $this->translator->translate('admin.admin.audit_log.' . $key);
    }
}
