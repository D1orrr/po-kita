<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\DpType;
use App\Enums\FulfillmentStatus;
use App\Enums\LoginType;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentChannel;
use App\Enums\PaymentMethodType;
use App\Enums\PaymentType;
use App\Enums\ReportStatus;
use App\Models\Batch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Report;
use App\Models\Store;
use App\Models\User;
use App\Notifications\NewOrder;
use App\Notifications\ProofUploaded;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const ADDRESSES = [
        'Jl. Dago No. 112, RT 03/RW 05, Coblong, Bandung 40135',
        'Jl. Kaliurang Km 5 No. 23, Sleman, Yogyakarta 55281',
        'Jl. Margonda Raya No. 45, Beji, Depok 16424',
        'Jl. Raya Darmo No. 8, Wonokromo, Surabaya 60241',
        'Jl. Gatot Subroto No. 17, Denpasar, Bali 80236',
        'Perum Griya Asri Blok C2 No. 9, Tambun Selatan, Bekasi 17510',
        'Jl. Pandanaran No. 61, Semarang Tengah, Semarang 50241',
        'Kos Melati Lt. 2, Jl. Veteran Gg. 4 No. 12, Lowokwaru, Malang 65145',
        'Jl. Setiabudi No. 88, Medan Selayang, Medan 20132',
        'Apartemen Kalibata City Tower Damar 12-BF, Pancoran, Jakarta Selatan 12750',
    ];

    private const BUYERS = [
        'Rani Oktaviani', 'Bagas Prakoso', 'Salsabila Nur', 'Yoga Aditya', 'Tiara Kusuma', 'Reza Maulana', 'Dinda Safitri',
        'Kevin Hartono', 'Wulan Sari', 'Arif Budiman', 'Melati Puspita', 'Galih Saputra', 'Anisa Rahma', 'Bayu Firmansyah',
        'Felicia Tan', 'Hana Pertiwi', 'Ilham Kurniawan', 'Jessica Halim', 'Laras Ayuningtyas', 'Made Wirawan', 'Nabila Zahra',
        'Putu Ariani', 'Rio Simanjuntak', 'Syifa Aulia', 'Teguh Prasetyo', 'Vania Lestari', 'Wahyu Nugraha', 'Zaki Alfarisi',
    ];

    private const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private User $seller;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        if (app()->isProduction() && config('app.demo_password') === 'password') {
            throw new RuntimeException('Set DEMO_PASSWORD before seeding a live server, so the demo accounts do not use "password".');
        }

        // The demo orders go through the order methods, which email buyers; seeding sends nothing.
        Notification::fake();

        // The clock moves while seeding, so orders and payments carry the dates they would really have.
        $clock = Date::getTestNow();

        try {
            $this->seedEverything(now()->toImmutable());
        } finally {
            Date::setTestNow($clock);
        }
    }

    private function seedEverything(CarbonImmutable $now): void
    {
        $this->at($now->subMonths(4));

        $admin = User::factory()->admin()->create([
            'name' => 'Tim PO-Kita',
            'email' => 'admin@pokita.test',
            'password' => config('app.demo_password'),
        ]);

        $this->seller = $this->sellerAccount('Nara Kusumawardani', 'seller@pokita.test');

        $store = $this->seedStore();
        $this->seedOpenBatch($store, $now);
        $this->seedClosingSoonBatch($store, $now);
        $fulfilling = $this->seedFulfillingBatch($store, $now);
        $this->seedSkincareBatch($store, $now);
        $this->seedOtherBatches($store, $now);
        $this->seedReports($store, $fulfilling, $now);
        $this->seedOtherSellers($now);
        $this->seedLogins($admin, $now);
        $this->seedSellerAlerts($now);
    }

    private function seedStore(): Store
    {
        $store = Store::factory()->verified()->for($this->seller)->create([
            'name' => 'Jastip Nara',
            'slug' => 'jastip-nara',
            'logo_path' => $this->copyImage('jastip-nara-logo.png', 'logos/jastip-nara.png'),
        ]);

        // Each number has the wrong length for its provider, so nobody can send real money to it.
        $store->paymentMethods()->createMany([
            ['type' => PaymentMethodType::Bank, 'provider' => 'BCA', 'account_name' => 'Nara Kusumawardani', 'account_number' => '87204519360'],
            ['type' => PaymentMethodType::Ewallet, 'provider' => 'GoPay', 'account_name' => 'Nara Kusumawardani', 'account_number' => '08129074418365'],
            ['type' => PaymentMethodType::Qris, 'provider' => 'QRIS', 'account_name' => 'Jastip Nara', 'qris_image_path' => $this->copyImage('qris-contoh.png', 'qris/jastip-nara.png')],
        ]);

        return $store;
    }

    private function seedOpenBatch(Store $store, CarbonImmutable $now): void
    {
        $batch = $this->batch($store, 'PO Snack Jepang', $now->addDays(20), BatchStatus::Open, $now->subDays(2), $now->addDays(14), DpType::Percent, 50);

        $banana = $this->product($batch, 'Tokyo Banana (isi 8)', 185000, 20, 'tokyo-banana.jpg');
        $kitkat = $this->product($batch, 'Kit Kat Jepang', 95000, 30, 'kitkat-jepang.jpg');
        $royce = $this->product($batch, 'Royce Nama Chocolate', 250000, null, 'royce-nama-chocolate.jpg');

        $matcha = $kitkat->variants()->create(['name' => 'Matcha']);
        $kitkat->variants()->create(['name' => 'Stroberi']);
        $sake = $kitkat->variants()->create(['name' => 'Sake', 'extra_price' => 10000]);

        $this->at($now->subHours(41));
        $budi = $this->placeOrder($batch, 'Budi Santoso', [
            ['product' => $kitkat, 'variant' => $matcha, 'qty' => 3],
            ['product' => $royce, 'qty' => 1],
        ]);
        $this->at($now->subHours(40));
        $this->pay($budi, PaymentType::Dp, PaymentChannel::Midtrans);

        $this->at($now->subHours(20));
        $citra = $this->placeOrder($batch, 'Citra Dewi', [['product' => $kitkat, 'variant' => $sake, 'qty' => 2]]);
        $this->at($now->subHours(17));
        $this->pay($citra, PaymentType::Dp, PaymentChannel::Manual);

        $this->at($now->subHours(3));
        $ayu = $this->placeOrder($batch, 'Ayu Lestari', [['product' => $banana, 'qty' => 2]]);
        $this->at($now->subHours(2));
        $this->attempt($ayu, PaymentType::Dp, PaymentChannel::Manual, PaymentAttemptStatus::Pending, withProof: true);
    }

    /**
     * Closes ten minutes after seeding, to show automatic closing.
     */
    private function seedClosingSoonBatch(Store $store, CarbonImmutable $now): void
    {
        $batch = $this->batch($store, 'PO Kaos Angkatan 2026', null, BatchStatus::Open, $now->subDays(3), $now->addMinutes(10));

        $shirt = $this->product($batch, 'Kaos Angkatan', 85000, 50, 'kaos-angkatan.jpg');
        $sizes = [];
        foreach (['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 5000, 'XXL' => 10000] as $size => $extra) {
            $sizes[$size] = $shirt->variants()->create(['name' => $size, 'extra_price' => $extra]);
        }

        $this->at($now->subHours(52));
        $dimas = $this->placeOrder($batch, 'Dimas Pratama', [['product' => $shirt, 'variant' => $sizes['M'], 'qty' => 2]]);
        $this->pay($dimas, PaymentType::Full, PaymentChannel::Midtrans);

        $this->at($now->subHours(5));
        $eka = $this->placeOrder($batch, 'Eka Putri', [['product' => $shirt, 'variant' => $sizes['XL'], 'qty' => 1]]);
        $this->attempt($eka, PaymentType::Full, PaymentChannel::Manual, PaymentAttemptStatus::Pending, withProof: true);
    }

    /**
     * Its orders cover every fulfilment status and every payment status except Expired.
     */
    private function seedFulfillingBatch(Store $store, CarbonImmutable $now): Batch
    {
        $batch = $this->batch($store, 'PO Totebag Kanvas', $now->subDays(10), BatchStatus::Fulfilling, $now->subDays(20), $now->subDays(5), DpType::Fixed, 25000);

        $plain = $this->product($batch, 'Totebag Kanvas Polos', 65000, 40, 'totebag-polos.jpg');
        $black = $plain->variants()->create(['name' => 'Hitam']);
        $cream = $plain->variants()->create(['name' => 'Krem']);
        $printed = $this->product($batch, 'Totebag Kanvas Sablon', 80000, 30, 'totebag-sablon.jpg');

        // The oldest orders have come the furthest.
        $this->at($now->subDays(19));
        $order = $this->placeOrder($batch, 'Lukman Hakim', [['product' => $printed, 'qty' => 2]]);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Manual);
        $this->at($now->subDays(4));
        $this->advance($order, FulfillmentStatus::Processing, FulfillmentStatus::Ready);
        $this->pay($order, PaymentType::Final, PaymentChannel::Manual);
        $order->update(['tracking_number' => 'JP4820917365']);
        $this->at($now->subDay());
        $this->advance($order, FulfillmentStatus::Shipped, FulfillmentStatus::Completed);

        $this->at($now->subDays(17));
        $order = $this->placeOrder($batch, 'Kirana Ayu', [['product' => $printed, 'qty' => 1], ['product' => $plain, 'variant' => $cream, 'qty' => 1]]);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Midtrans);
        $this->at($now->subDays(3));
        $this->advance($order, FulfillmentStatus::Processing, FulfillmentStatus::Ready);
        $this->pay($order, PaymentType::Final, PaymentChannel::Manual);
        $order->update(['tracking_number' => 'JP4820931148']);
        $this->advance($order, FulfillmentStatus::Shipped);

        $this->at($now->subDays(15));
        $order = $this->placeOrder($batch, 'Joko Susilo', [['product' => $plain, 'variant' => $black, 'qty' => 3]]);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Manual);
        $this->at($now->subDays(2));
        $this->advance($order, FulfillmentStatus::Processing, FulfillmentStatus::Ready);
        $this->pay($order, PaymentType::Final, PaymentChannel::Midtrans);

        $this->at($now->subDays(14));
        $order = $this->placeOrder($batch, 'Maya Sari', [['product' => $plain, 'variant' => $black, 'qty' => 1]]);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Manual);
        $this->at($now->subDays(13));
        $this->advance($order, FulfillmentStatus::Cancelled);
        $order->markRefunded();

        $this->at($now->subDays(12));
        $order = $this->placeOrder($batch, 'Intan Permata', [['product' => $printed, 'qty' => 1]]);
        $this->attempt($order, PaymentType::Dp, PaymentChannel::Midtrans, PaymentAttemptStatus::Failed);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Midtrans);
        $this->at($now->subDays(2));
        $this->advance($order, FulfillmentStatus::Processing, FulfillmentStatus::Ready);

        $this->at($now->subDays(9));
        $order = $this->placeOrder($batch, 'Hendra Wijaya', [['product' => $plain, 'variant' => $cream, 'qty' => 2]]);
        $this->pay($order, PaymentType::Dp, PaymentChannel::Manual);
        $this->at($now->subDays(4));
        $this->advance($order, FulfillmentStatus::Processing);

        $this->at($now->subDays(8));
        $order = $this->placeOrder($batch, 'Nanda Putra', [['product' => $printed, 'qty' => 1]]);
        $this->advance($order, FulfillmentStatus::Cancelled);

        $this->at($now->subDays(6));
        $order = $this->placeOrder($batch, 'Gita Maharani', [['product' => $printed, 'qty' => 2]]);
        $this->attempt($order, PaymentType::Dp, PaymentChannel::Manual, PaymentAttemptStatus::Rejected, withProof: true);

        $order = $this->placeOrder($batch, 'Fajar Nugroho', [['product' => $plain, 'variant' => $black, 'qty' => 1]]);
        $this->at($now->subHours(8));
        $this->attempt($order, PaymentType::Dp, PaymentChannel::Manual, PaymentAttemptStatus::Pending, withProof: true);

        return $batch;
    }

    /**
     * A busy batch, so lists, filters, the recap, and the revenue chart have something to show.
     */
    private function seedSkincareBatch(Store $store, CarbonImmutable $now): void
    {
        $batch = $this->batch($store, 'PO Skincare Korea', $now->subDays(8), BatchStatus::Closed, $now->subDays(27), $now->subDay(), DpType::Percent, 30);

        $sunscreen = $this->product($batch, 'Sunscreen SPF 50+ (50 ml)', 145000, 60, 'skincare-korea.jpg');
        $toner = $this->product($batch, 'Toner Centella (150 ml)', 198000, 40, 'skincare-korea.jpg');

        foreach (self::BUYERS as $index => $buyer) {
            $this->at($now->subDays(26 - intdiv($index * 24, count(self::BUYERS)))->setTime(8 + ($index * 5) % 14, ($index * 17) % 60));

            $lines = [['product' => $index % 3 === 0 ? $toner : $sunscreen, 'qty' => 1 + $index % 3]];
            if ($index % 4 === 1) {
                $lines[] = ['product' => $toner, 'qty' => 1];
            }

            $order = $this->placeOrder($batch, $buyer, $lines);

            if ($index % 7 !== 6) {
                $this->at(now()->toImmutable()->addMinutes(25 + $index * 3));
                $this->pay($order, PaymentType::Dp, $index % 2 === 0 ? PaymentChannel::Manual : PaymentChannel::Midtrans);
            }
        }
    }

    /**
     * The unverified store gives the sample reports and the admin's verify action a target.
     */
    private function seedReports(Store $store, Batch $batch, CarbonImmutable $now): void
    {
        $this->at($now->subDays(3));

        $suspicious = Store::factory()
            ->for($this->sellerAccount('Rina Wulandari', 'newseller@pokita.test'))
            ->create(['name' => 'Sepatu Murah Banget', 'slug' => 'sepatu-murah-banget']);

        $shoes = $this->batch($suspicious, 'PO Sepatu Lari Diskon 90%', null, BatchStatus::Open, $now->subDay(), $now->addDays(3));
        $this->product($shoes, 'Sepatu Lari', 99000, 100, 'sepatu-lari.jpg');

        $this->at($now->subHours(6));
        Report::factory()->for($suspicious)->for($shoes)->create([
            'reporter_contact' => 'ayu.lestari@example.com',
            'reason' => 'Harga terlalu murah untuk sepatu bermerek, curiga penipuan.',
        ]);

        $this->at($now->subHours(19));
        Report::factory()->for($suspicious)->create([
            'reporter_contact' => 'bagas.p@example.com',
            'reason' => 'Penjual minta transfer ke rekening pribadi lewat chat.',
            'status' => ReportStatus::Reviewed,
        ]);

        $this->at($now->subDays(5));
        Report::factory()->for($store)->for($batch)->create([
            'reporter_contact' => 'budi.santoso@example.com',
            'reason' => 'Pesanan sudah lunas tapi belum ada kabar pengiriman.',
            'status' => ReportStatus::ActedOn,
        ]);
    }

    /**
     * One batch in each status the batches above do not cover.
     */
    private function seedOtherBatches(Store $store, CarbonImmutable $now): void
    {
        $draft = $this->batch($store, 'PO Cokelat Valentine', null, BatchStatus::Draft, $now->addDays(7), $now->addDays(21));
        $this->product($draft, 'Royce Nama Chocolate', 250000, 40, 'royce-nama-chocolate.jpg');

        $closed = $this->batch($store, 'PO Kit Kat', $now->subDays(6), BatchStatus::Closed, $now->subDays(10), $now->subDay());
        $kitkat = $this->product($closed, 'Kit Kat Jepang', 95000, 20, 'kitkat-jepang.jpg');
        foreach (['Nur Aisyah' => 2, 'Oki Setiawan' => 1, 'Farah Diba' => 4, 'Christian Gunawan' => 2] as $name => $qty) {
            $this->at($now->subDays(1 + $qty)->subHours($qty * 2));
            $this->pay($this->placeOrder($closed, $name, [['product' => $kitkat, 'qty' => $qty]]), PaymentType::Full, $qty % 2 === 0 ? PaymentChannel::Manual : PaymentChannel::Midtrans);
        }

        $completed = $this->batch($store, 'PO Tokyo Banana', $now->subDays(45), BatchStatus::Completed, $now->subDays(50), $now->subDays(40));
        $banana = $this->product($completed, 'Tokyo Banana (isi 8)', 185000, 15, 'tokyo-banana.jpg');
        foreach (['Putri Anggraini' => 1, 'Rizky Ramadhan' => 2, 'Stefani Wijaya' => 3, 'Taufik Hidayat' => 1] as $name => $qty) {
            $this->at($now->subDays(40 + $qty * 2));
            $order = $this->placeOrder($completed, $name, [['product' => $banana, 'qty' => $qty]]);
            $this->pay($order, PaymentType::Full, PaymentChannel::Manual);
            $this->at($now->subDays(28));
            $order->update(['tracking_number' => 'JP47'.fake()->unique()->numerify('########')]);
            $this->advance($order, FulfillmentStatus::Processing, FulfillmentStatus::Ready, FulfillmentStatus::Shipped, FulfillmentStatus::Completed);
        }

        $cancelled = $this->batch($store, 'PO Kaos Lengan Panjang', null, BatchStatus::Cancelled, $now->subDays(6), $now->addDays(8));
        $this->product($cancelled, 'Kaos Lengan Panjang', 120000, 30, 'kaos-lengan-panjang.jpg');
    }

    /**
     * More sellers, so the admin pages look like a platform and not like one shop.
     */
    private function seedOtherSellers(CarbonImmutable $now): void
    {
        $sellers = [
            ['Clarissa Wijaya', 'clarissa@pokita.test', 'Seoul Titip', true, 'PO Skincare Seoul', 'Toner Centella (150 ml)', 189000, 'skincare-korea.jpg'],
            ['Andre Setiadi', 'andre@pokita.test', 'Kaos Komunitas', true, 'PO Kaos Lari Pagi', 'Kaos Lengan Panjang', 115000, 'kaos-lengan-panjang.jpg'],
            ['Mega Puspitasari', 'mega@pokita.test', 'Tas Kanvas Mega', false, 'PO Totebag Wisuda', 'Totebag Kanvas Sablon', 78000, 'totebag-sablon.jpg'],
        ];

        foreach ($sellers as $index => [$name, $email, $storeName, $verified, $title, $product, $price, $image]) {
            $this->at($now->subDays(60 - $index * 18));

            $store = Store::factory()
                ->for($this->sellerAccount($name, $email))
                ->create(['name' => $storeName, 'slug' => Str::slug($storeName), 'verified_at' => $verified ? now() : null]);
            $store->paymentMethods()->create(['type' => PaymentMethodType::Bank, 'provider' => 'Mandiri', 'account_name' => $name, 'account_number' => '13700'.$index.'48215']);

            $batch = $this->batch($store, $title, null, BatchStatus::Open, $now->subDays(4), $now->addDays(6 + $index));
            $item = $this->product($batch, $product, $price, 50, $image);

            foreach (array_slice(self::BUYERS, $index * 5, 4) as $position => $buyer) {
                $this->at($now->subDays(3)->addHours($position * 13));
                $order = $this->placeOrder($batch, $buyer, [['product' => $item, 'qty' => 1 + $position % 2]]);

                if ($position !== 3) {
                    $this->pay($order, PaymentType::Full, PaymentChannel::Midtrans);
                }
            }
        }
    }

    /**
     * The IP addresses come from the ranges reserved for documentation, so they belong to nobody.
     */
    private function seedLogins(User $admin, CarbonImmutable $now): void
    {
        $browsers = [
            'Mozilla/5.0 (Linux; Android 15; SM-A556E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Mobile Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.6 Mobile/15E148 Safari/604.1',
        ];

        foreach (User::query()->oldest('id')->get() as $index => $user) {
            $ip = '203.0.113.'.(20 + $index * 7);

            if (! $user->is($admin)) {
                $this->at($user->created_at?->toImmutable() ?? $now);
                $user->loginRecords()->create(['type' => LoginType::SignUp, 'ip_address' => $ip, 'user_agent' => $browsers[$index % 3]]);
            }

            foreach ([2, 1] as $daysAgo) {
                $this->at($now->subDays($daysAgo)->setTime(8 + $index, 12 + $index * 6));
                $user->loginRecords()->create(['type' => LoginType::LogIn, 'ip_address' => $ip, 'user_agent' => $browsers[($index + $daysAgo) % 3]]);
            }
        }
    }

    /**
     * The seller's bell for the orders and proofs of the last day. Seeding fakes notifications, so these are saved by hand.
     */
    private function seedSellerAlerts(CarbonImmutable $now): void
    {
        $orders = Order::query()->whereRelation('batch.store', 'user_id', $this->seller->id)->where('created_at', '>=', $now->subDay())->with('batch')->oldest()->get();
        $proofs = Payment::query()
            ->where('method', PaymentChannel::Manual)
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereRelation('order.batch.store', 'user_id', $this->seller->id)
            ->with('order')
            ->oldest()
            ->get();

        $orders->map(fn (Order $order) => [$order->created_at, new NewOrder($order)])
            ->concat($proofs->map(fn (Payment $payment) => [$payment->created_at, new ProofUploaded($payment)]))
            ->each(function (array $alert) use ($now) {
                [$sentAt, $notification] = $alert;
                $this->at($sentAt?->toImmutable() ?? $now);

                $this->seller->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => $notification::class,
                    'data' => $notification->toArray($this->seller),
                    'read_at' => now()->isBefore($now->subHours(12)) ? now()->addHour() : null,
                ]);
            });
    }

    private function at(CarbonImmutable $time): void
    {
        Date::setTestNow($time);
    }

    private function sellerAccount(string $name, string $email): User
    {
        return User::factory()->create(['name' => $name, 'email' => $email, 'password' => config('app.demo_password')]);
    }

    /**
     * The title gets the month, so the demo never looks out of date. The link leaves it out, so it stays the same.
     */
    private function batch(Store $store, string $title, ?CarbonImmutable $month, BatchStatus $status, CarbonImmutable $opensAt, CarbonImmutable $closesAt, DpType $dpType = DpType::None, int $dpValue = 0): Batch
    {
        $this->at($opensAt->isAfter(now()) || $status === BatchStatus::Draft ? now()->toImmutable() : $opensAt->subHours(4));

        return Batch::factory()->for($store)->create([
            'title' => $month === null ? $title : $title.' '.self::MONTHS[$month->month - 1],
            'slug' => Str::slug($title),
            'status' => $status,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'dp_type' => $dpType,
            'dp_value' => $dpValue,
        ]);
    }

    private function product(Batch $batch, string $name, int $price, ?int $quota, string $image): Product
    {
        return Product::factory()->for($batch)->create([
            'name' => $name,
            'price' => $price,
            'quota' => $quota,
            'image_path' => $this->copyImage($image, "products/{$batch->slug}-{$image}"),
        ]);
    }

    /**
     * Copies item names and prices the way checkout does.
     *
     * @param  list<array{product: Product, qty: int, variant?: ProductVariant}>  $lines
     */
    private function placeOrder(Batch $batch, string $customerName, array $lines): Order
    {
        $items = collect($lines)->map(function (array $line) {
            $variant = $line['variant'] ?? null;

            return [
                'product_id' => $line['product']->id,
                'variant_id' => $variant?->id,
                'item_name' => $variant ? "{$line['product']->name} ({$variant->name})" : $line['product']->name,
                'unit_price' => $line['product']->price + ($variant->extra_price ?? 0),
                'qty' => $line['qty'],
            ];
        });

        $subtotal = $items->sum(fn (array $item) => $item['unit_price'] * $item['qty']);

        $order = Order::factory()->for($batch)->create([
            'customer_name' => $customerName,
            'customer_whatsapp' => fake()->unique()->numerify('62812########'),
            'customer_email' => Str::slug($customerName, '.').'@example.com',
            'shipping_address' => fake()->randomElement(self::ADDRESSES),
            'subtotal' => $subtotal,
            'dp_amount' => $batch->dpAmountFor($subtotal),
        ]);

        $order->items()->forceCreateMany($items->all());

        return $order;
    }

    /**
     * An attempt that is not paid: pending, failed, or rejected.
     */
    private function attempt(Order $order, PaymentType $type, PaymentChannel $method, PaymentAttemptStatus $status, bool $withProof = false): Payment
    {
        $number = $order->payments()->where('type', $type)->count() + 1;
        $amount = $type === PaymentType::Dp ? $order->dp_amount : $order->amountDue();

        return Payment::factory()->for($order)->create([
            'type' => $type,
            'method' => $method,
            'amount' => $amount,
            'status' => $status,
            'gateway_order_id' => $method === PaymentChannel::Midtrans
                ? 'POK-'.$order->code.'-'.Str::upper($type->value).'-'.$number
                : null,
            'proof_path' => $withProof
                ? $this->copyImage('transfer-proof.jpg', 'proofs/demo-'.Str::slug($order->customer_name)."-{$type->value}-{$number}.jpg", 'private')
                : null,
            'rejection_reason' => $status === PaymentAttemptStatus::Rejected
                ? 'Bukti transfer buram, mohon unggah ulang.'
                : null,
            'verified_by' => $status === PaymentAttemptStatus::Rejected ? $this->seller->id : null,
        ]);
    }

    private function pay(Order $order, PaymentType $type, PaymentChannel $method): void
    {
        $payment = $this->attempt($order, $type, $method, PaymentAttemptStatus::Pending, withProof: $method === PaymentChannel::Manual);

        $payment->verified_by = $method === PaymentChannel::Manual ? $this->seller->id : null;

        $order->recordPayment($payment);
    }

    private function advance(Order $order, FulfillmentStatus ...$statuses): void
    {
        foreach ($statuses as $status) {
            $order->updateFulfillmentStatus($status);
        }
    }

    private function copyImage(string $file, string $path, string $disk = 'public'): string
    {
        Storage::disk($disk)->put($path, File::get(database_path("seeders/images/{$file}")));

        return $path;
    }
}
