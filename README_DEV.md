# MageWorx_FaqGraphQl - Developer Guide

## Architecture

The module is a thin GraphQL layer over `MageWorx\Faq\Api\FaqStorefrontServiceInterface`. It does **not** duplicate any business logic — all data resolution, store scoping, caching, and value fallback is handled by the parent `MageWorx_Faq` module.

### Module Structure

```
MageWorx/FaqGraphQl/
├── etc/
│   ├── module.xml              # Module declaration; sequence: MageWorx_Faq, Magento_GraphQl
│   ├── schema.graphqls         # GraphQL schema (types, queries, StoreConfig)
│   └── graphql/
│       └── di.xml              # StoreConfig field → config path mapping
├── Model/Resolver/
│   ├── AbstractFaqResolver.php # Base resolver: service call + DTO → array
│   ├── FaqByProduct.php        # Query: faqByProduct(product_id)
│   ├── FaqByCategory.php       # Query: faqByCategory(category_id)
│   ├── FaqByCmsPage.php        # Query: faqByCmsPage(page_id)
│   ├── FaqByBlock.php          # Query: faqByBlock(block_id)
│   └── FaqIdentity.php         # Cache identity provider for @cache directive
└── registration.php
```

### Data Flow

```
GraphQL Query
  → Resolver (e.g. FaqByProduct)
    → FaqStorefrontServiceInterface::getForProduct($id, $storeId)
      → FaqContextResolverInterface (internal caching + value resolution)
        → FaqPageDataInterface (DTO tree)
    → AbstractFaqResolver::convertPageData() → array
  → GraphQL response
```

### Key Design Decisions

1. **Abstract base class** (`AbstractFaqResolver`) contains all shared logic. Concrete resolvers only implement `extractEntityId()` and `loadFaqData()`.

2. **No DI preferences needed** — resolvers are referenced by class name directly in `schema.graphqls` via `@resolver`.

3. **Store ID** is obtained from GraphQL context (`$context->getExtensionAttributes()->getStore()->getId()`), not from query arguments. This follows Magento's standard pattern where the `Store` HTTP header determines the store scope.

4. **Cache identity** (`FaqIdentity`) emits `mageworx_faq_block_{id}`, `mageworx_faq_question_{id}`, and `mageworx_faq_answer_{id}` tags for every block and every Q&A item in the resolved response. Tags mirror those used by `FaqCacheInvalidator`, so any admin edit of a question or answer also invalidates GraphQL cached responses — not just block-level changes.

5. **StoreConfig mapping** uses Magento's `extendedConfigData` pattern via `etc/graphql/di.xml`. No custom resolver needed.

6. **`question_id` in FaqItem** is the stable database ID of the question entity. Headless clients can use it to build deep-link anchor URLs (`#faq-question-{id}`) that match the standard frontend behaviour.

### Adding New Queries

To expose additional FAQ data:

1. Create a new resolver extending `AbstractFaqResolver`
2. Implement `extractEntityId()` and `loadFaqData()`
3. Add the query to `etc/schema.graphqls`

### Testing

No PHPUnit unit tests exist in this module. All business logic lives in `MageWorx_Faq` and is tested there. Integration-level testing is done via GraphQL endpoint:

```bash
curl -X POST https://your-store.com/graphql \
  -H "Content-Type: application/json" \
  -H "Store: default" \
  -d '{"query": "{ faqByProduct(product_id: 1) { blocks { block_id title items { question_id question answer } } } }"}'
```

Verify:

- Correct store-scoped values returned based on `Store` header
- `question_id` values match IDs in the `mageworx_faq_question` table
- Empty `blocks: []` returned for entities without FAQ assignments
- Cache invalidation after admin changes (check `X-Magento-Cache-Debug: MISS` on first request, `HIT` on repeat, `MISS` again after saving a question/answer)
