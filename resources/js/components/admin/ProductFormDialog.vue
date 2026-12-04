<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import ProductPrices from '@/components/admin/ProductPrices.vue';
import ProductStocks from '@/components/admin/ProductStocks.vue';
import InputError from '@/components/InputError.vue';
import TreeView from '@/components/TreeView.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/admin/products';
import type {
    Category,
    Place,
    PriceCurrency,
    Product,
    ProductImage,
    Tax,
    TreeViewNode,
} from '@/types';

type Props = {
    open: boolean;
    product: Product | null;
    places: Place[];
    taxes: Tax[];
    currencies: PriceCurrency[];
    categories: Category[];
};

type NewImage = {
    file: File;
    previewUrl: string;
};

const MAX_IMAGES = 10;

const props = defineProps<Props>();
const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const formKey = ref(0);
const activeTab = ref('general');
const keptImages = ref<ProductImage[]>([]);
const newImages = ref<NewImage[]>([]);
const fileInput = ref<HTMLInputElement | null>(null);
const defaultCategoryId = ref<number | null>(null);

const isEditing = computed(() => props.product !== null);

/**
 * Categories are flat for now; once they can be nested, their children go
 * into the nodes and the tree shows them.
 */
const categoryNodes = computed<TreeViewNode[]>(() =>
    props.categories.map((category) => ({
        id: category.id,
        label: category.name,
        badge: category.isActive ? undefined : 'Inactive',
        muted: !category.isActive,
    })),
);

const imagesCount = computed(
    () => keptImages.value.length + newImages.value.length,
);

const releasePreviews = () => {
    newImages.value.forEach((image) => URL.revokeObjectURL(image.previewUrl));
    newImages.value = [];
};

/**
 * The file input is the source of truth for uploads, so its FileList is
 * rebuilt whenever an image is added or removed.
 */
const syncFileInput = () => {
    if (!fileInput.value) {
        return;
    }

    const transfer = new DataTransfer();
    newImages.value.forEach((image) => transfer.items.add(image.file));
    fileInput.value.files = transfer.files;
};

const addImages = (event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    const room = Math.max(0, MAX_IMAGES - keptImages.value.length);

    const added = files.map((file) => ({
        file,
        previewUrl: URL.createObjectURL(file),
    }));

    newImages.value = [...newImages.value, ...added].slice(0, room);
    added
        .filter((image) => !newImages.value.includes(image))
        .forEach((image) => URL.revokeObjectURL(image.previewUrl));

    syncFileInput();
};

const removeNewImage = (image: NewImage) => {
    URL.revokeObjectURL(image.previewUrl);
    newImages.value = newImages.value.filter((item) => item !== image);
    syncFileInput();
};

const removeKeptImage = (image: ProductImage) => {
    keptImages.value = keptImages.value.filter((item) => item !== image);
};

const hasPriceErrors = (errors: Record<string, string>) =>
    Object.keys(errors).some((key) => key.startsWith('prices.'));

const hasStockErrors = (errors: Record<string, string>) =>
    Object.keys(errors).some((key) => key.startsWith('stocks.'));

const hasGeneralErrors = (errors: Record<string, string>) =>
    Object.keys(errors).some(
        (key) => !key.startsWith('prices.') && !key.startsWith('stocks.'),
    );

const imageErrors = (errors: Record<string, string>) =>
    Object.entries(errors)
        .filter(
            ([key]) =>
                key === 'images' ||
                key.startsWith('images.') ||
                key.startsWith('kept_images'),
        )
        .map(([, message]) => message);

const handleOpenChange = (nextOpen: boolean) => {
    emit('update:open', nextOpen);
};

const handleError = (errors: Record<string, string>) => {
    if (hasGeneralErrors(errors)) {
        activeTab.value = 'general';
    } else if (hasPriceErrors(errors)) {
        activeTab.value = 'prices';
    } else if (hasStockErrors(errors)) {
        activeTab.value = 'stock';
    }
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            releasePreviews();
            keptImages.value = [...(props.product?.images ?? [])];
            defaultCategoryId.value = props.product?.defaultCategoryId ?? null;
            activeTab.value = 'general';
            formKey.value++;
        }
    },
);

onBeforeUnmount(releasePreviews);
</script>

<template>
    <Dialog :open="props.open" @update:open="handleOpenChange">
        <DialogContent
            class="max-h-[95vh] grid-cols-1 overflow-x-hidden overflow-y-auto sm:max-w-3xl lg:max-w-5xl"
        >
            <Form
                :key="formKey"
                v-bind="
                    isEditing ? update.form(props.product!.id) : store.form()
                "
                class="min-w-0 space-y-6"
                v-slot="{ errors, processing }"
                @success="handleOpenChange(false)"
                @error="handleError"
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isEditing ? 'Edit product' : 'Add product' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isEditing
                                ? 'Update the product card, push new prices and set the stock.'
                                : 'Add a new product with its prices and stock in each place.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <Tabs v-model="activeTab" :unmount-on-hide="false">
                    <TabsList class="w-full sm:w-auto">
                        <TabsTrigger
                            value="general"
                            data-test="product-tab-general"
                        >
                            General
                            <span
                                v-if="hasGeneralErrors(errors)"
                                class="size-1.5 rounded-full bg-destructive"
                            />
                        </TabsTrigger>
                        <TabsTrigger
                            value="prices"
                            data-test="product-tab-prices"
                        >
                            Prices
                            <span
                                v-if="hasPriceErrors(errors)"
                                class="size-1.5 rounded-full bg-destructive"
                            />
                        </TabsTrigger>
                        <TabsTrigger
                            value="stock"
                            data-test="product-tab-stock"
                        >
                            Stock
                            <span
                                v-if="hasStockErrors(errors)"
                                class="size-1.5 rounded-full bg-destructive"
                            />
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="general" class="mt-4 min-w-0 space-y-6">
                        <div class="grid gap-6 lg:grid-cols-2">
                            <div class="space-y-3">
                                <Label>Images</Label>

                                <div class="grid grid-cols-3 gap-3">
                                    <div
                                        v-for="image in keptImages"
                                        :key="image.path"
                                        class="group relative aspect-square overflow-hidden rounded-md border bg-muted"
                                    >
                                        <img
                                            :src="image.url"
                                            alt=""
                                            class="size-full object-cover"
                                        />
                                        <input
                                            type="hidden"
                                            name="kept_images[]"
                                            :value="image.path"
                                        />
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            size="icon"
                                            class="absolute top-1 right-1 size-7"
                                            aria-label="Remove image"
                                            @click="removeKeptImage(image)"
                                        >
                                            <X class="size-4" />
                                        </Button>
                                    </div>

                                    <div
                                        v-for="image in newImages"
                                        :key="image.previewUrl"
                                        class="relative aspect-square overflow-hidden rounded-md border border-dashed bg-muted"
                                    >
                                        <img
                                            :src="image.previewUrl"
                                            alt=""
                                            class="size-full object-cover"
                                        />
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            size="icon"
                                            class="absolute top-1 right-1 size-7"
                                            aria-label="Remove image"
                                            @click="removeNewImage(image)"
                                        >
                                            <X class="size-4" />
                                        </Button>
                                    </div>

                                    <label
                                        v-if="imagesCount < MAX_IMAGES"
                                        for="images"
                                        class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-md border border-dashed text-sm text-muted-foreground hover:bg-accent"
                                    >
                                        <ImagePlus class="size-6" />
                                        Add images
                                    </label>
                                </div>

                                <input
                                    id="images"
                                    ref="fileInput"
                                    type="file"
                                    name="images[]"
                                    accept="image/jpeg,image/png,image/webp"
                                    multiple
                                    class="sr-only"
                                    data-test="product-images-input"
                                    @change="addImages"
                                />

                                <p class="text-xs text-muted-foreground">
                                    JPG, PNG or WebP, up to 4 MB each, at most
                                    {{ MAX_IMAGES }} images.
                                </p>
                                <InputError
                                    v-for="message in imageErrors(errors)"
                                    :key="message"
                                    :message="message"
                                />
                            </div>

                            <div class="space-y-4">
                                <div class="grid gap-2">
                                    <Label for="name">Name</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        data-test="product-name-input"
                                        placeholder="Wireless keyboard"
                                        :default-value="props.product?.name"
                                        required
                                    />
                                    <InputError :message="errors.name" />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="grid gap-2">
                                        <Label for="sku">SKU</Label>
                                        <Input
                                            id="sku"
                                            name="sku"
                                            data-test="product-sku-input"
                                            placeholder="KBD-00042"
                                            class="uppercase"
                                            :default-value="props.product?.sku"
                                            required
                                        />
                                        <InputError :message="errors.sku" />
                                    </div>

                                    <div class="grid gap-2">
                                        <Label for="slug">URL</Label>
                                        <Input
                                            id="slug"
                                            name="slug"
                                            data-test="product-slug-input"
                                            placeholder="Generated from the name"
                                            :default-value="props.product?.slug"
                                        />
                                        <InputError :message="errors.slug" />
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label for="short_description">
                                        Short description
                                    </Label>
                                    <Textarea
                                        id="short_description"
                                        name="short_description"
                                        data-test="product-short-description-input"
                                        rows="3"
                                        maxlength="500"
                                        :default-value="
                                            props.product?.shortDescription ??
                                            undefined
                                        "
                                    />
                                    <InputError
                                        :message="errors.short_description"
                                    />
                                </div>

                                <div class="flex flex-wrap gap-6">
                                    <div class="flex items-center gap-2">
                                        <Checkbox
                                            id="is_promotion"
                                            name="is_promotion"
                                            data-test="product-is-promotion-input"
                                            :default-value="
                                                props.product?.isPromotion ??
                                                false
                                            "
                                        />
                                        <Label for="is_promotion">
                                            On promotion
                                        </Label>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Checkbox
                                            id="is_featured"
                                            name="is_featured"
                                            data-test="product-is-featured-input"
                                            :default-value="
                                                props.product?.isFeatured ??
                                                false
                                            "
                                        />
                                        <Label for="is_featured">
                                            Show on the home page
                                        </Label>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <Checkbox
                                            id="is_in_slider"
                                            name="is_in_slider"
                                            data-test="product-is-in-slider-input"
                                            :default-value="
                                                props.product?.isInSlider ??
                                                false
                                            "
                                        />
                                        <Label for="is_in_slider">
                                            Show in the slider
                                        </Label>
                                    </div>
                                </div>

                                <div class="grid gap-2">
                                    <Label>Default category</Label>
                                    <div
                                        class="max-h-56 overflow-y-auto rounded-md border p-1"
                                        data-test="product-default-category-tree"
                                    >
                                        <TreeView
                                            v-model="defaultCategoryId"
                                            name="default_category_id"
                                            :nodes="categoryNodes"
                                            empty-message="No categories yet."
                                        />
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        The main category the product is shown
                                        in. Click it again to clear.
                                    </p>
                                    <InputError
                                        :message="errors.default_category_id"
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="grid gap-2">
                            <Label for="description">Description</Label>
                            <Textarea
                                id="description"
                                name="description"
                                data-test="product-description-input"
                                rows="8"
                                :default-value="
                                    props.product?.description ?? undefined
                                "
                            />
                            <InputError :message="errors.description" />
                        </div>
                    </TabsContent>

                    <TabsContent value="prices" class="mt-4 min-w-0">
                        <ProductPrices
                            :taxes="taxes"
                            :currencies="currencies"
                            :product-id="props.product?.id ?? null"
                            :current-prices="props.product?.currentPrices ?? []"
                            :errors="errors"
                        />
                    </TabsContent>

                    <TabsContent value="stock" class="mt-4 min-w-0">
                        <ProductStocks
                            :places="places"
                            :stocks="props.product?.stocks ?? []"
                            :errors="errors"
                        />
                    </TabsContent>
                </Tabs>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary"> Cancel </Button>
                    </DialogClose>

                    <Button
                        type="submit"
                        data-test="product-submit"
                        :disabled="processing"
                    >
                        {{ isEditing ? 'Save' : 'Add product' }}
                    </Button>
                </DialogFooter>
            </Form>
        </DialogContent>
    </Dialog>
</template>
