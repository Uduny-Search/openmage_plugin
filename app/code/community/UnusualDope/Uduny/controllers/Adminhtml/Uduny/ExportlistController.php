<?php
/**
 * Adminhtml Export Lists CRUD Controller (OpenMage)
 */

class UnusualDope_Uduny_Adminhtml_Uduny_ExportlistController extends Mage_Adminhtml_Controller_Action
{
    /**
     * @return bool
     */
    protected function _isAllowed(): bool
    {
        return (bool) Mage::getSingleton('admin/session')->isAllowed('uduny/exportlist');
    }

    /**
     * Init layout, active menu, and title
     *
     * @return $this
     */
    protected function _initAction(): self
    {
        $this->loadLayout()
            ->_setActiveMenu('uduny/exportlist')
            ->_title($this->__('Uduny'))
            ->_title($this->__('Export Lists'));

        return $this;
    }

    public function indexAction(): void
    {
        $this->_initAction()->renderLayout();
    }

    public function gridAction(): void
    {
        $this->loadLayout();
        $this->getResponse()->setBody(
            $this->getLayout()->createBlock('uduny/adminhtml_exportlist_grid')->toHtml()
        );
    }

    public function newAction(): void
    {
        $this->_forward('edit');
    }

    public function editAction(): void
    {
        $id = (int) $this->getRequest()->getParam('id', $this->getRequest()->getParam('entity_id', 0));
        /** @var UnusualDope_Uduny_Model_Exportlist $model */
        $model = Mage::getModel('uduny/exportlist');

        if ($id > 0) {
            $model->load($id);
            if (!$model->getId()) {
                Mage::getSingleton('adminhtml/session')->addError(
                    $this->__('This export list no longer exists.')
                );
                $this->_redirect('*/*/');
                return;
            }
        }

        $formData = Mage::getSingleton('adminhtml/session')->getUdunyExportlistFormData(true);
        if (!empty($formData) && is_array($formData)) {
            $model->setData($formData);
        }

        Mage::register('uduny_exportlist', $model);

        $this->_initAction()
            ->_title($model->getId() ? $model->getData('name') : $this->__('New Export List'))
            ->renderLayout();
    }

    public function saveAction(): void
    {
        $data = $this->getRequest()->getPost();
        if (!$data) {
            $this->_redirect('*/*/');
            return;
        }

        $entityId = !empty($data['entity_id']) ? (int) $data['entity_id'] : null;

        try {
            /** @var UnusualDope_Uduny_Model_Exportlist $model */
            $model = Mage::getModel('uduny/exportlist');
            if ($entityId) {
                $model->load($entityId);
                if (!$model->getId()) {
                    Mage::throwException($this->__('This export list no longer exists.'));
                }
            }

            $name = trim((string) ($data['name'] ?? ''));
            $slug = trim((string) ($data['slug'] ?? ''));

            if ($name === '') {
                Mage::throwException($this->__('Name is required.'));
            }
            if ($slug === '' || !preg_match('/^[a-zA-Z0-9_-]+$/', $slug)) {
                Mage::throwException($this->__('URL Slug may only contain letters, numbers, dashes, and underscores.'));
            }
            if (strtolower($slug) === 'index') {
                Mage::throwException($this->__('The slug "index" is reserved.'));
            }
            if ($model->slugExists($slug, $entityId)) {
                Mage::throwException($this->__('An export list with this slug already exists.'));
            }

            $model->setData('name', $name);
            $model->setData('slug', $slug);
            $model->setData('status_filter', (string) ($data['status_filter'] ?? UnusualDope_Uduny_Model_Exportlist::STATUS_ENABLED));
            $model->setData('stock_filter', (string) ($data['stock_filter'] ?? UnusualDope_Uduny_Model_Exportlist::STOCK_IN_STOCK));
            $model->setData('category_ids', $this->normalizeIdList($data['category_ids'] ?? null));
            $model->setData('exclude_category_ids', $this->normalizeIdList($data['exclude_category_ids'] ?? null));
            $model->setData('brand_ids', $this->normalizeIdList($data['brand_ids'] ?? null));
            $model->setData('store_id', (int) ($data['store_id'] ?? 0));
            $model->setData('is_active', (int) (!empty($data['is_active']) ? 1 : 0));

            $model->save();

            Mage::getSingleton('adminhtml/session')->addSuccess($this->__('The export list has been saved.'));
            Mage::getSingleton('adminhtml/session')->setUdunyExportlistFormData(false);

            if ($this->getRequest()->getParam('back')) {
                $this->_redirect('*/*/edit', ['id' => $model->getId()]);
                return;
            }

            $this->_redirect('*/*/');
            return;
        } catch (Mage_Core_Exception $e) {
            Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
        } catch (Exception $e) {
            Mage::getSingleton('adminhtml/session')->addException(
                $e,
                $this->__('Something went wrong while saving the export list.')
            );
        }

        Mage::getSingleton('adminhtml/session')->setUdunyExportlistFormData($data);
        if ($entityId) {
            $this->_redirect('*/*/edit', ['id' => $entityId]);
        } else {
            $this->_redirect('*/*/new');
        }
    }

    public function deleteAction(): void
    {
        $id = (int) $this->getRequest()->getParam('id', $this->getRequest()->getParam('entity_id', 0));
        if ($id > 0) {
            try {
                /** @var UnusualDope_Uduny_Model_Exportlist $model */
                $model = Mage::getModel('uduny/exportlist')->load($id);
                if (!$model->getId()) {
                    Mage::getSingleton('adminhtml/session')->addError($this->__('This export list no longer exists.'));
                } else {
                    $model->delete();
                    Mage::getSingleton('adminhtml/session')->addSuccess($this->__('The export list has been deleted.'));
                }
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
                $this->_redirect('*/*/edit', ['id' => $id]);
                return;
            }
        }

        $this->_redirect('*/*/');
    }

    public function massDeleteAction(): void
    {
        $ids = (array) $this->getRequest()->getParam('exportlist_ids', []);
        if (empty($ids)) {
            Mage::getSingleton('adminhtml/session')->addError($this->__('Please select export list(s).'));
        } else {
            try {
                $count = 0;
                foreach ($ids as $id) {
                    $model = Mage::getModel('uduny/exportlist')->load((int) $id);
                    if ($model->getId()) {
                        $model->delete();
                        $count++;
                    }
                }
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    $this->__('Total of %d record(s) have been deleted.', $count)
                );
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            }
        }

        $this->_redirect('*/*/');
    }

    public function massStatusAction(): void
    {
        $ids = (array) $this->getRequest()->getParam('exportlist_ids', []);
        $status = (int) $this->getRequest()->getParam('status', 0);

        if (empty($ids)) {
            Mage::getSingleton('adminhtml/session')->addError($this->__('Please select export list(s).'));
        } else {
            try {
                $count = 0;
                foreach ($ids as $id) {
                    $model = Mage::getModel('uduny/exportlist')->load((int) $id);
                    if ($model->getId()) {
                        $model->setData('is_active', $status ? 1 : 0)->save();
                        $count++;
                    }
                }
                Mage::getSingleton('adminhtml/session')->addSuccess(
                    $this->__('Total of %d record(s) have been updated.', $count)
                );
            } catch (Exception $e) {
                Mage::getSingleton('adminhtml/session')->addError($e->getMessage());
            }
        }

        $this->_redirect('*/*/');
    }

    /**
     * Normalize array or CSV string of IDs into CSV string or null
     *
     * @param mixed $value
     * @return string|null
     */
    private function normalizeIdList($value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        if (is_array($value)) {
            $ids = array_values(array_unique(array_filter(
                array_map(static function ($v): string {
                    return trim((string) $v);
                }, $value),
                'strlen'
            )));
            return !empty($ids) ? implode(',', $ids) : null;
        }

        $trimmed = trim((string) $value);
        return $trimmed !== '' ? $trimmed : null;
    }
}
