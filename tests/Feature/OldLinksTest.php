<?php

use App\Models\Batch;
use App\Models\OldLink;
use App\Models\Product;
use App\Models\Store;

beforeEach(function () {
    $this->store = Store::factory()->create(['slug' => 'jastip-nara']);
    $this->batch = Batch::factory()->for($this->store)->open()->create(['title' => 'PO Snack', 'slug' => 'po-snack']);
    $this->product = Product::factory()->for($this->batch)->create(['price' => 45000]);
});

/**
 * @return array<string, mixed>
 */
function batchFormWithSlug(Batch $batch, string $slug): array
{
    return [
        'title' => $batch->title,
        'slug' => $slug,
        'opens_at' => $batch->opens_at->format('Y-m-d\TH:i'),
        'closes_at' => $batch->closes_at->format('Y-m-d\TH:i'),
        'dp_type' => 'none',
    ];
}

test('a batch link that was shared before still opens the batch', function () {
    $this->actingAs($this->store->user)->put(route('batches.update', $this->batch), batchFormWithSlug($this->batch, 'snack-jepang'))->assertSessionHasNoErrors();

    $this->get('/po/po-snack?utm_source=ig')->assertRedirect('/po/snack-jepang?utm_source=ig');
    $this->get('/po/po-snack?batch=something-else')->assertRedirect('/po/snack-jepang');
    $this->get('/po/po-snack/checkout')->assertRedirect('/po/snack-jepang/checkout');
    $this->get('/po/snack-jepang')->assertOk()->assertSee('PO Snack');
    $this->get('/po/something-else')->assertNotFound();
});

test('a store link that was shared before still opens the store', function () {
    $this->actingAs($this->store->user)->put(route('store.update'), ['name' => 'Jastip Nara', 'slug' => 'nara'])->assertSessionHasNoErrors();

    $this->get('/stores/jastip-nara')->assertRedirect('/stores/nara');
    $this->get('/stores/nara')->assertOk();
});

test('an order from a page opened before the link changed is still taken', function () {
    $this->batch->update(['slug' => 'snack-jepang']);

    $this->post('/po/po-snack/checkout', [
        'items' => [['product_id' => $this->product->id, 'variant_id' => null, 'qty' => 1]],
        'customer_name' => 'Siti Aminah',
        'customer_whatsapp' => '081234567890',
        'shipping_address' => 'Jl. Mawar No. 5, Bandung 40115',
    ])->assertSessionHasNoErrors();

    expect($this->batch->orders()->count())->toBe(1);
});

test('changing a link back makes it the current one again', function () {
    $this->batch->update(['slug' => 'snack-jepang']);
    $this->batch->update(['slug' => 'po-snack']);

    $this->get('/po/po-snack')->assertOk();
    $this->get('/po/snack-jepang')->assertRedirect('/po/po-snack');
    expect(OldLink::query()->pluck('slug')->all())->toBe(['snack-jepang']);
});

test('another seller cannot take over a link that still leads to someone else', function () {
    $this->batch->update(['slug' => 'snack-jepang']);
    $this->store->update(['slug' => 'nara']);
    $other = Store::factory()->create();
    $otherBatch = Batch::factory()->for($other)->create();

    $this->actingAs($other->user)->put(route('batches.update', $otherBatch), batchFormWithSlug($otherBatch, 'po-snack'))->assertSessionHasErrors('slug');
    $this->actingAs($other->user)->put(route('store.update'), ['name' => 'Toko Lain', 'slug' => 'jastip-nara'])->assertSessionHasErrors('slug');

    // The same words are free as the other kind of link.
    $this->actingAs($other->user)->put(route('store.update'), ['name' => 'Toko Lain', 'slug' => 'po-snack'])->assertSessionHasNoErrors();
});

test('an old link to a draft stays hidden from others', function () {
    $draft = Batch::factory()->for($this->store)->create(['slug' => 'draft-lama']);
    $draft->update(['slug' => 'draft-baru']);

    $this->followingRedirects()->get('/po/draft-lama')->assertNotFound();
});

test('a seller can share the batch on WhatsApp and copy a link to one product', function () {
    $this->actingAs($this->store->user)->get(route('batches.show', $this->batch))
        ->assertSee('https://wa.me/?text=', false)
        ->assertSee(route('batches.public', $this->batch).'#product-'.$this->product->id, false);

    $this->get(route('batches.public', $this->batch))->assertSee('id="product-'.$this->product->id.'"', false);
});
