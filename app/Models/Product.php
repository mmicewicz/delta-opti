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
