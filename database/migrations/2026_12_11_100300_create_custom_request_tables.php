<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_name');
            $table->string('phone', 20);
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->text('description');
            $table->string('colors')->nullable();
            $table->string('size_note')->nullable();
            $table->date('needed_by')->nullable();
            $table->string('status', 30)->default('diajukan')->index();
            $table->unsignedInteger('offered_price')->nullable();
            $table->unsignedInteger('offered_weight_gram')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('custom_request_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_request_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_request_images');
        Schema::dropIfExists('custom_requests');
    }
};
