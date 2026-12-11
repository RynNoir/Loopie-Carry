<?php

namespace App\Models;

use App\Enums\CustomRequestStatus;
use App\Exceptions\InvalidStatusTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomRequest extends Model
{
    protected $fillable = [
        'user_id',
        'guest_name',
        'phone',
        'category_id',
        'description',
        'colors',
        'size_note',
        'needed_by',
        'status',
        'offered_price',
        'offered_weight_gram',
        'admin_note',
        'order_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => CustomRequestStatus::class,
            'needed_by' => 'date',
            'offered_price' => 'integer',
            'offered_weight_gram' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(CustomRequestImage::class);
    }

    /** Ubah status; transisi yang tidak diizinkan melempar InvalidStatusTransition. */
    public function transitionTo(CustomRequestStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw InvalidStatusTransition::between($this->status->label(), $next->label());
        }

        $this->update(['status' => $next]);
    }
}
