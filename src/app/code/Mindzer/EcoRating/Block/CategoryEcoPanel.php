<?php
declare(strict_types=1);

namespace Mindzer\EcoRating\Block;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Mindzer\EcoRating\Model\EcoRatingCalculator;

class CategoryEcoPanel extends Template
{
    /**
     * Only the attributes the eco rating needs - loaded in one query instead of
     * loading every product fully through the repository.
     */
    private const RATING_ATTRIBUTES = ['name', 'material', 'weight', 'eco_collection', 'performance_fabric'];

    public $registry;
    public $collectionFactory;
    public $calculator;

    public function __construct(
        Context $context,
        Registry $registry,
        CollectionFactory $collectionFactory,
        EcoRatingCalculator $calculator,
        array $data = []
    ) {
        $this->registry = $registry;
        $this->collectionFactory = $collectionFactory;
        $this->calculator = $calculator;
        parent::__construct($context, $data);
    }

    public function getRatings(): array
    {
        $category = $this->registry->registry('current_category');
        if (!$category) {
            return [];
        }

        $storeId = (int) $this->_storeManager->getStore()->getId();

        $collection = $this->collectionFactory->create();
        $collection->addCategoryFilter($category)
            ->addStoreFilter()
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->addAttributeToFilter('visibility', ['in' => [
                Visibility::VISIBILITY_IN_CATALOG,
                Visibility::VISIBILITY_BOTH,
            ]])
            ->setOrder('entity_id', 'ASC');

        // Same IDs, same order as before.
        $ids = $collection->getAllIds();
        if (!$ids) {
            return [];
        }

        // One query for all products, with only the attributes we need.
        $products = $this->collectionFactory->create()
            ->setStoreId($storeId)
            ->addIdFilter($ids)
            ->addAttributeToSelect(self::RATING_ATTRIBUTES);

        $ratings = [];
        foreach ($ids as $productId) {
            $product = $products->getItemById((int) $productId);
            if (!$product) {
                continue;
            }
            $ratings[] = [
                'name' => (string) $product->getName(),
                'rating' => $this->calculator->calculate($product),
                'materials' => implode(', ', $this->calculator->getMaterials($product)),
            ];
        }

        return $ratings;
    }
}
