<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SIAP = 'siap';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu Konfirmasi',
        self::STATUS_DIPROSES => 'Sedang Dimasak',
        self::STATUS_SIAP => 'Siap Disajikan',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DIBATALKAN => 'Dibatalkan',
    ];

    protected $fillable = [
        'order_code',
        'customer_name',
        'customer_phone',
        'order_type',
        'table_number',
        'source',
        'status',
        'payment_method',
        'payment_status',
        'cash_received',
        'change_amount',
        'subtotal',
        'takeaway_fee',
        'total_amount',
        'notes',
        'cashier_id',
        'accepted_at',
        'ready_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'cash_received' => 'integer',
            'change_amount' => 'integer',
            'subtotal' => 'integer',
            'takeaway_fee' => 'integer',
            'total_amount' => 'integer',
            'accepted_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function toRealtimePayload(): array
    {
        $this->loadMissing('items', 'cashier:id,name');

        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'order_type' => $this->order_type,
            'table_number' => $this->table_number,
            'source' => $this->source,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'cash_received' => $this->cash_received,
            'change_amount' => $this->change_amount,
            'subtotal' => $this->subtotal,
            'takeaway_fee' => $this->takeaway_fee,
            'total_amount' => $this->total_amount,
            'notes' => $this->notes,
            'cashier_name' => $this->cashier?->name,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_time' => $this->created_at?->format('H:i'),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'items' => $this->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'menu_item_id' => $item->menu_item_id,
                'item_name' => $item->item_name,
                'variant_name' => $item->variant_name,
                'addons' => $item->addons ?? [],
                'spice_level' => $item->spice_level,
                'unit_price' => $item->unit_price,
                'takeaway_fee_per_unit' => $item->takeaway_fee_per_unit,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
                'notes' => $item->notes,
            ])->values()->all(),
        ];
    }
}
