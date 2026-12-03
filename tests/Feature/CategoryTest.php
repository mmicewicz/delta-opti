<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the categories index page can be rendered with the number of products in each category', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    Product::factory(2)->create(['default_category_id' => $category->id]);

    $response = $this
        ->actingAs($user)
        ->get(route('admin.categories.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/categories/Index')
        ->has('categories', 1)
        ->where('categories.0.id', $category->id)
        ->where('categories.0.productsCount', 2)
    );
});

test('guests cannot access categories', function () {
    $response = $this->get(route('admin.categories.index'));

    $response->assertRedirect(route('login'));
});

test('unverified users cannot access categories', function () {
    $user = User::factory()->unverified()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('admin.categories.index'));

    $response->assertRedirect(route('verification.notice'));
});

test('categories can be created with a slug generated from the name', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Home & Garden',
            'slug' => '',
            'is_active' => 'on',
        ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'name' => 'Home & Garden',
        'slug' => 'home-garden',
        'is_active' => true,
    ]);
});

test('categories default to inactive when the active checkbox is omitted', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Books',
        ]);

    $this->assertDatabaseHas('categories', [
        'name' => 'Books',
        'is_active' => false,
    ]);
});

test('creating a category requires a name', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.categories.store'), []);

    $response->assertSessionHasErrors('name');
});

test('category slugs may only contain letters, numbers, dashes and underscores', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Books',
            'slug' => 'books and more',
        ]);

    $response->assertSessionHasErrors('slug');
});

test('category names and slugs must be unique', function () {
    $user = User::factory()->create();
    Category::factory()->create(['name' => 'Books', 'slug' => 'books']);

    $response = $this
        ->actingAs($user)
        ->post(route('admin.categories.store'), [
            'name' => 'Books',
            'slug' => 'books',
        ]);

    $response->assertSessionHasErrors(['name', 'slug']);
});

test('categories can be updated', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Books', 'slug' => 'books']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'E-books',
            'slug' => 'e-books',
        ]);

    $response->assertRedirect()->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'E-books',
        'slug' => 'e-books',
        'is_active' => false,
    ]);
});

test('the category name and slug unique rules ignore the category itself when updating', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create(['name' => 'Books', 'slug' => 'books']);

    $response = $this
        ->actingAs($user)
        ->patch(route('admin.categories.update', $category), [
            'name' => 'Books',
            'slug' => 'books',
        ]);

    $response->assertSessionHasNoErrors();
});

test('deleting a category keeps its products, left without a default category', function () {
    $user = User::factory()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create(['default_category_id' => $category->id]);

    $response = $this
        ->actingAs($user)
        ->delete(route('admin.categories.destroy', $category));

    $response->assertRedirect();

    $this->assertModelMissing($category);
    expect($product->fresh())->default_category_id->toBeNull();
});
