<?php
/**
 * Copyright © MageWorx. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types = 1);

namespace MageWorx\FaqGraphQl\Model\Resolver;

use MageWorx\Faq\Api\Data\FaqBlockDataInterface;
use MageWorx\Faq\Api\Data\FaqItemDataInterface;
use MageWorx\Faq\Api\Data\FaqPageDataInterface;
use MageWorx\Faq\Api\FaqStorefrontServiceInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

abstract class AbstractFaqResolver implements ResolverInterface
{
    /**
     * @param FaqStorefrontServiceInterface $storefrontService
     */
    public function __construct(
        private readonly FaqStorefrontServiceInterface $storefrontService
    ) {
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $entityId = $this->extractEntityId($args ?? []);
        $storeId  = (int)$context->getExtensionAttributes()->getStore()->getId();

        $pageData = $this->loadFaqData($this->storefrontService, $entityId, $storeId);

        return $this->convertPageData($pageData);
    }

    /**
     * Extract the entity ID from query arguments.
     *
     * @param array $args
     * @return int
     */
    abstract protected function extractEntityId(array $args): int;

    /**
     * Call the appropriate storefront service method.
     *
     * @param FaqStorefrontServiceInterface $service
     * @param int $entityId
     * @param int $storeId
     * @return FaqPageDataInterface
     */
    abstract protected function loadFaqData(
        FaqStorefrontServiceInterface $service,
        int $entityId,
        int $storeId
    ): FaqPageDataInterface;

    /**
     * Convert page DTO to GraphQL-compatible array.
     *
     * @param FaqPageDataInterface $pageData
     * @return array
     */
    private function convertPageData(FaqPageDataInterface $pageData): array
    {
        $blocks = [];

        foreach ($pageData->getBlocks() as $block) {
            $blocks[] = $this->convertBlock($block);
        }

        return ['blocks' => $blocks];
    }

    /**
     * Convert block DTO to array.
     *
     * @param FaqBlockDataInterface $block
     * @return array
     */
    private function convertBlock(FaqBlockDataInterface $block): array
    {
        $items = [];

        foreach ($block->getItems() as $item) {
            $items[] = $this->convertItem($item);
        }

        return [
            'block_id'    => $block->getBlockId(),
            'title'       => $block->getTitle(),
            'description' => $block->getDescription(),
            'type'        => $block->getType(),
            'sort_order'  => $block->getLinkSortOrder(),
            'items'       => $items,
        ];
    }

    /**
     * Convert item DTO to array.
     *
     * @param FaqItemDataInterface $item
     * @return array
     */
    private function convertItem(FaqItemDataInterface $item): array
    {
        return [
            'item_id'     => $item->getItemId(),
            'question_id' => $item->getQuestionId(),
            'answer_id'   => $item->getAnswerId(),
            'sort_order'  => $item->getSortOrder(),
            'question'    => $item->getQuestion(),
            'answer'      => $item->getAnswer(),
        ];
    }
}
