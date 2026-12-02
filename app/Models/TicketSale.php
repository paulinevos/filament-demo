<?php

namespace App\Models;

use Database\Factories\TicketSaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int|string $id
 * @property int|string $ticket_type_id
 * @property string $customer_name
 * @property string|null $customer_email
 * @property Carbon|null $visit_date
 * @property int $quantity
 * @property bool $is_refunded
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['ticket_type_id', 'customer_name', 'customer_email', 'visit_date', 'quantity', 'is_refunded'])]
class TicketSale extends Model
{
    /** @use HasFactory<TicketSaleFactory> */
    use HasFactory;

    /**
     * The ticket type is needed to compute the sale total, so always load it.
     */
    protected $with = ['ticketType'];

    /**
     * @return BelongsTo<TicketType, $this>
     */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    public function total(): float
    {
        return round($this->quantity * (float) $this->ticketType->price, 2);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'is_refunded' => 'boolean',
        ];
    }
}
