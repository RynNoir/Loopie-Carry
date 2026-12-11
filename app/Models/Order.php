<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Exceptions\InvalidStatusTransition;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'user_id',
        'guest_name',
        'guest_phone',
        'guest_email',
        'shipping_address',
        'destination_id',
        'type',
        'courier',
        'courier_service',
        'etd',
        'shipping_cost',
        'actual_weight_gram',
        'subtotal',
        'total',
        'dp_amount',
        'remaining_amount',
        'status',
        'result_photo_path',
        'tracking_number',
        'notes',
        'paid_dp_at',
        'paid_full_at',
        'shipped_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'status' => OrderStatus::class,
            'shipping_address' => 'array',
            'shipping_cost' => 'integer',
            'actual_weight_gram' => 'integer',
            'subtotal' => 'integer',
            'total' => 'integer',
            'dp_amount' => 'integer',
            'remaining_amount' => 'integer',
            'paid_dp_at' => 'datetime',
            'paid_full_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function customRequest(): HasOne
    {
        return $this->hasOne(CustomRequest::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Ubah status; transisi yang tidak diizinkan melempar InvalidStatusTransition. */
    public function transitionTo(OrderStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw InvalidStatusTransition::between($this->status->label(), $next->label());
        }

        $this->update(['status' => $next]);
    }
}
