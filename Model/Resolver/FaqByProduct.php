<?php
/**
 * Copyright © MageWorx. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types = 1);

namespace MageWorx\FaqGraphQl\Model\Resolver;

use MageWorx\Faq\Api\Data\FaqPageDataInterface;
use MageWorx\Faq\Api\FaqStorefrontServiceInterface;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;

class FaqByProduct extends AbstractFaqResolver
{
    /**
     * @inheritdoc
     */
    protected function extractEntityId(array $args): int
    {
        if (empty($args['product_id'])) {
            throw new GraphQlInputException(__('product_id is required.'));
        }

        return (int)$args['product_id'];
    }

    /**
     * @inheritdoc
     */
    protected function loadFaqData(
        FaqStorefrontServiceInterface $service,
        int $entityId,
        int $storeId
    ): FaqPageDataInterface {
        return $service->getForProduct($entityId, $storeId);
    }
}
