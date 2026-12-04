import { show } from '@/routes/products';
import type { ShopProduct } from '@/types';

/**
 * Get the address of a product page, which lives under the product's
 * category. The shop only lists products that have one.
 */
export function productUrl(
    product: Pick<ShopProduct, 'slug' | 'categorySlug'>,
): string {
    return show.url({
        category: product.categorySlug ?? '',
        product: product.slug,
    });
}
