<?php
/**
 * Copyright © MageWorx. All rights reserved.
 * See LICENSE.txt for license details.
 */

declare(strict_types = 1);

namespace MageWorx\FaqGraphQl\Model\Resolver;

use Magento\Framework\GraphQl\Query\Resolver\IdentityInterface;

class FaqIdentity implements IdentityInterface
{
    private const CACHE_TAG_BLOCK    = 'mageworx_faq_block';
    private const CACHE_TAG_QUESTION = 'mageworx_faq_question';
    private const CACHE_TAG_ANSWER   = 'mageworx_faq_answer';

    /**
     * Return cache tags for all resolved blocks, questions, and answers.
     *
     * Tags mirror those emitted by FaqCacheInvalidator, ensuring GraphQL
     * cached responses are invalidated when any question or answer changes.
     *
     * @param array $resolvedData
     * @return string[]
     */
    public function getIdentities(array $resolvedData): array
    {
        $ids = [self::CACHE_TAG_BLOCK];

        foreach ($resolvedData['blocks'] ?? [] as $block) {
            if (isset($block['block_id'])) {
                $ids[] = self::CACHE_TAG_BLOCK . '_' . $block['block_id'];
            }

            foreach ($block['items'] ?? [] as $item) {
                if (isset($item['question_id'])) {
                    $ids[] = self::CACHE_TAG_QUESTION . '_' . $item['question_id'];
                }

                if (isset($item['answer_id'])) {
                    $ids[] = self::CACHE_TAG_ANSWER . '_' . $item['answer_id'];
                }
            }
        }

        return $ids;
    }
}
