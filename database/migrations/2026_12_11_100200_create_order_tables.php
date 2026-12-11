<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name');
            $table->string('guest_phone', 20);
            $table->string('guest_email')->nullable();
            $table->json('shipping_address')->nullable();
            $table->string('destination_id')->nullable();
            $table->string('type', 20);
            $table->string('courier')->nullable();
            $table->string('courier_service')->nullable();
            $table->string('etd')->nullable();
            $table->unsignedInteger('shipping_cost')->nullable()->comment('null = ongkir belum dihitung');
            $table->unsignedInteger('actual_weight_gram')->nullable();
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('total');
            $table->unsignedInteger('dp_amount')->default(0);
            $table->unsignedInteger('remaining_amount')->default(0);
            $table->string('status', 30)->index();
            $table->string('result_photo_path')->nullable();
            $table->string('tracking_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('paid_dp_at')->nullable();
            $table->timestamp('paid_full_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->json('selected_options')->nullable();
            $table->unsignedInteger('qty');
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('line_total');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->unsignedInteger('amount');
            $table->string('method', 20)->default('manual');
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('proof_path')->nullable();
            $table->string('reject_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->json('raw_response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
