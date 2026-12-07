<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;

/**
 * @property int $id
 * @property int|null $default_category_id
 * @property string $name
 * @property string $sku
 * @property string $slug
 * @property string|null $short_description
 * @property string|null $description
 * @property list<string>|null $images
 * @property bool $is_promotion
 * @property bool $is_featured
 * @property bool $is_in_slider
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['default_category_id', 'name', 'sku', 'slug', 'short_description', 'description', 'images', 'is_promotion', 'is_featured', 'is_in_slider'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * The disk product images are stored on.
     */
    public const string IMAGES_DISK = 'public';

    /**
     * The directory product images are stored in.
     */
    public const string IMAGES_DIRECTORY = 'products';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_promotion' => 'boolean',
            'is_featured' => 'boolean',
            'is_in_slider' => 'boolean',
        ];
    }

    /**
     * Get the default (main) category of the product.
     *
     * @return BelongsTo<Category, $this>
     */
    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'default_category_id');
    }

    /**
     * Get the full price history of the product, in every currency.
     *
     * @return HasMany<ProductPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    /**
     * Get the stock of the product in each place.
     *
     * @return HasMany<ProductStock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    /**
     * Take units out of the product's stock in a place, when they are sent
     * to a buyer. The decrease only happens while the place still holds
     * that many units, so stock never goes below zero, even when two
     * fulfilments race.
     *
     * @throws LogicException when the place holds fewer units.
     */
    public function takeFromStock(int $placeId, int $quantity): void
    {
        $taken = $this->stocks()
            ->where('place_id', $placeId)
            ->where('quantity', '>=', $quantity)
            ->decrement('quantity', $quantity);

        if ($taken === 0) {
            throw new LogicException("Place {$placeId} holds fewer than {$quantity} units of product {$this->id}.");
        }
    }

    /**
     * Put units back into the product's stock in a place, when an order
     * they were sent with is cancelled. A place that no longer keeps the
     * product starts keeping it again.
     */
    public function returnToStock(int $placeId, int $quantity): void
    {
        $this->stocks()->firstOrCreate(['place_id' => $placeId], ['quantity' => 0])->increment('quantity', $quantity);
    }

    /**
     * Lock the given products until the end of the transaction, so stock
     * reservations for them are checked and written one at a time. Two
     * buyers taking the last unit at the same moment then queue up instead
     * of both getting it. The products are locked in id order, so two
     * transactions locking several products cannot deadlock. Call it first
     * in the transaction, before any other read: in MySQL the transaction
     * then sees what the one it waited for has written.
     *
     * @param  array<int, int>  $productIds
     */
    public static function lockForStockChange(array $productIds): void
    {
        self::query()
            ->whereKey($productIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id');
    }

    /**
     * Get the images with their public URLs. An image is either a path on
     * the images disk or an external URL (like the seeded demo images),
     * which is used as it is.
     *
     * @return list<array{path: string, url: string}>
     */
    public function imagesWithUrls(): array
    {
        $disk = Storage::disk(self::IMAGES_DISK);

        return array_map(
            fn (string $path): array => ['path' => $path, 'url' => self::isExternalImage($path) ? $path : $disk->url($path)],
            $this->images ?? [],
        );
    }

    /**
     * Keep only the images stored on the images disk, leaving out external
     * URLs, which have no file to delete.
     *
     * @param  array<int, string>  $images
     * @return list<string>
     */
    public static function storedImages(array $images): array
    {
        return array_values(array_filter($images, fn (string $image): bool => ! self::isExternalImage($image)));
    }

    /**
     * Determine whether the image is an external URL instead of a stored file.
     */
    public static function isExternalImage(string $image): bool
    {
        return Str::isUrl($image, ['http', 'https']);
    }
}
