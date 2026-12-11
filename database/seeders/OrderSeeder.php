<?php

namespace Database\Seeders;

use App\Enums\OrderStatus as S;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\CustomRequest;
use App\Models\Order;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Pesanan & pembayaran contoh di setiap status, supaya F11 dan F14 bisa dikerjakan sebelum checkout jadi. */
class OrderSeeder extends Seeder
{
    private int $number = 0;

    public function run(): void
    {
        $tumbler = 'sarung-tumbler-rajut-jinjing';
        $ganci = 'gantungan-kunci-bunga';

        // Nama pembeli, produk (null = custom), jumlah, status, umur pesanan (hari)
        $this->order('Nadia Putri', $tumbler, 1, S::MenungguDp, 0);
        $this->order('Salsa Amelia', 'mini-crochet-bag', 1, S::MenungguDp, 0, verifying: true);
        $this->order('Rina Kartika', $tumbler, 2, S::DpDibayar, 1);
        $this->order('Dewi Lestari', 'kupluk-rajut-ribbed', 1, S::Diproduksi, 4);
        $this->order('Intan Permata', 'sarung-kipas-rajut', 3, S::FotoHasilDikirim, 6);
        $this->order('Maya Sari', $tumbler, 1, S::MenungguPelunasan, 7);
        $this->order('Putri Ayu', 'peci-rajut-klasik', 2, S::Lunas, 9);
        $this->order('Citra Dewi', 'mini-crochet-bag', 1, S::Dikemas, 14);
        $this->order('Laras Wulan', 'karpet-bunga-meja', 1, S::Dikirim, 22);
        $this->order('Tiara Nur', $tumbler, 1, S::Selesai, 25);
        $this->order('Keisha Mahendra', $tumbler, 1, S::Kedaluwarsa, 3);
        $this->order('Farah Azizah', 'sarung-kipas-rajut', 1, S::Dibatalkan, 5);

        $this->order('Alya Rahma', $ganci, 2, S::MenungguPembayaran, 0);
        $this->order('Bella Safira', $ganci, 5, S::Lunas, 1);
        $this->order('Gita Maharani', 'sarung-kipas-serut', 1, S::Dikirim, 3);
        $this->order('Hana Pertiwi', $ganci, 3, S::Selesai, 12);

        $custom = $this->order('Tania Wijaya', null, 1, S::Diproduksi, 8);

        $this->customRequests($custom);
    }

    private function order(string $name, ?string $slug, int $qty, S $status, int $daysAgo, bool $verifying = false): Order
    {
        $pricing = app(PricingService::class);
        $product = $slug ? Product::with('options.values')->where('slug', $slug)->firstOrFail() : null;
        $type = $product->type ?? ProductType::Custom;

        $selected = $product ? $product->options->mapWithKeys(fn ($o) => [$o->id => $o->values->last()->id])->all() : [];
        $unit = $product ? $pricing->price($product, $selected) : 180000;

        $subtotal = $unit * $qty;
        $shipping = 16000;
        $dp = $type->usesDownPayment() ? $pricing->downPayment($subtotal) : 0;

        $created = now()->subDays($daysAgo)->subHours(2);
        $fullPaid = in_array($status, [S::Lunas, S::Dikemas, S::Dikirim, S::Selesai], true);
        $dpPaid = $dp > 0 && ($fullPaid || in_array($status, [S::DpDibayar, S::Diproduksi, S::FotoHasilDikirim, S::MenungguPelunasan], true));
        $shipped = in_array($status, [S::Dikirim, S::Selesai], true);

        $order = (new Order)->forceFill([
            'code' => sprintf('LC-%s-%04d', $created->format('ymd'), ++$this->number),
            'guest_name' => $name,
            'guest_phone' => sprintf('0812000000%02d', $this->number),
            'shipping_address' => [
                'recipient' => $name,
                'address' => "Jl. Contoh No. {$this->number}",
                'destination_label' => 'Depok, Sleman, DI Yogyakarta',
                'postal_code' => '55281',
            ],
            'type' => $type,
            'courier' => 'jne',
            'courier_service' => 'REG',
            'etd' => '2-3 hari',
            'shipping_cost' => $shipping,
            'subtotal' => $subtotal,
            'total' => $subtotal + $shipping,
            'dp_amount' => $dp,
            'remaining_amount' => $dp ? $subtotal - $dp + $shipping : 0,
            'status' => $status,
            'tracking_number' => $shipped ? sprintf('CONTOH%06d', $this->number) : null,
            'paid_dp_at' => $dpPaid ? $created->copy()->addHour() : null,
            'paid_full_at' => $fullPaid ? $created->copy()->addHours(2) : null,
            'shipped_at' => $shipped ? now()->subDay() : null,
            'completed_at' => $status === S::Selesai ? now()->subHours(3) : null,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
        $order->save();

        $order->items()->create([
            'product_id' => $product?->id,
            'product_name' => $product->name ?? 'Tas Bahu Custom Motif Bunga',
            'selected_options' => $product ? $pricing->snapshot($product, $selected) : [],
            'qty' => $qty,
            'unit_price' => $unit,
            'line_total' => $subtotal,
        ]);

        // Pembayaran pertama: DP atau lunas.
        $first = match (true) {
            $verifying => PaymentStatus::MenungguVerifikasi,
            $status === S::Kedaluwarsa => PaymentStatus::Expired,
            $status === S::Dibatalkan => PaymentStatus::Rejected,
            $dpPaid || $fullPaid => PaymentStatus::Paid,
            default => PaymentStatus::Pending,
        };
        $this->payment($order, $dp ? PaymentKind::Dp : PaymentKind::Full, $dp ?: $order->total, $first, $created, $created->copy()->addHours(24));

        // Pembayaran kedua: pelunasan, muncul setelah foto hasil.
        if ($dp && ($fullPaid || in_array($status, [S::FotoHasilDikirim, S::MenungguPelunasan], true))) {
            $this->payment($order, PaymentKind::Remaining, $order->remaining_amount, $fullPaid ? PaymentStatus::Paid : PaymentStatus::Pending, $created, now()->addDays(3));
        }

        return $order;
    }

    private function payment(Order $order, PaymentKind $kind, int $amount, PaymentStatus $status, Carbon $created, Carbon $expires): void
    {
        $order->payments()->create([
            'kind' => $kind,
            'amount' => $amount,
            'method' => 'manual',
            'status' => $status,
            'reject_reason' => $status === PaymentStatus::Rejected ? 'Nominal transfer tidak sesuai.' : null,
            'paid_at' => $status === PaymentStatus::Paid ? $created->copy()->addHours($kind === PaymentKind::Remaining ? 2 : 1) : null,
            'expires_at' => $expires,
        ]);
    }

    private function customRequests(Order $order): void
    {
        $tas = Category::where('slug', 'tas')->value('id');
        $karpet = Category::where('slug', 'karpet-bunga')->value('id');

        $requests = [
            ['Wulan Ningsih', $tas, 'diajukan', null, null],
            ['Vina Oktavia', $karpet, 'ditinjau', null, null],
            ['Siska Amalia', $tas, 'penawaran_dikirim', 220000, null],
            [$order->guest_name, $tas, 'disetujui', 180000, $order->id],
            ['Yuni Astuti', $karpet, 'ditolak', null, null],
        ];

        foreach ($requests as $i => [$name, $category, $status, $price, $orderId]) {
            CustomRequest::create([
                'guest_name' => $name,
                'phone' => $orderId ? $order->guest_phone : '08130000000'.$i,
                'category_id' => $category,
                'description' => 'Ingin motif bunga dengan warna lembut untuk hadiah.',
                'colors' => 'Pink dan cream',
                'size_note' => 'Ukuran sedang',
                'needed_by' => now()->addDays(30),
                'status' => $status,
                'offered_price' => $price,
                'offered_weight_gram' => $price ? 450 : null,
                'admin_note' => $status === 'ditolak' ? 'Jadwal produksi sudah penuh.' : null,
                'order_id' => $orderId,
            ]);
        }
    }
}
