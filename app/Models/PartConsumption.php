<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * Salida de repuesto por uso en servicio: descuenta stock sin ser una venta.
 *
 * La venta (Inflow) y la compra (Outflow) ya mueven stock con sus líneas; este
 * modelo cubre el caso que faltaba: el mecánico toma una pieza para una
 * reparación y no hay dinero de por medio.
 */
class PartConsumption extends Model
{
    /** @use HasFactory<\Database\Factories\PartConsumptionFactory> */
    use HasFactory;

    protected $fillable = [
        'article_id',
        'quantity',
        'date',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PartConsumption $consumption): void {
            $consumption->ensureStockAvailable();
        });

        static::created(fn (PartConsumption $consumption) => $consumption->moveStock(1));

        static::deleted(fn (PartConsumption $consumption) => $consumption->moveStock(-1));

        static::updated(function (PartConsumption $consumption): void {
            if (! $consumption->wasChanged(['article_id', 'quantity'])) {
                return;
            }

            // Revertir lo viejo con el artículo viejo y aplicar lo nuevo.
            $consumption->moveStockFor(
                (int) $consumption->getOriginal('article_id'),
                (int) ($consumption->getOriginal('quantity') ?: 1),
                -1,
            );

            $consumption->moveStock(1);
        });
    }

    protected function ensureStockAvailable(): void
    {
        $article = Article::find($this->article_id);

        if (! $article || ! $article->usesStock()) {
            return;
        }

        // Al editar, el stock ya bajó por la cantidad original: se la devuelve
        // para comparar contra lo que pide la cantidad nueva.
        $reserved = $this->exists
            && (int) $this->getOriginal('article_id') === (int) $this->article_id
            ? (int) ($this->getOriginal('quantity') ?: 1)
            : 0;

        $available = (int) $article->stock + $reserved;

        if ((int) $this->quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => __('ui.validation.stock_not_enough', [
                    'available' => $available,
                    'article' => $article->full_name,
                ]),
            ]);
        }
    }

    protected function moveStock(int $sign): void
    {
        $this->moveStockFor((int) $this->article_id, (int) $this->quantity, $sign);
    }

    protected function moveStockFor(int $articleId, int $quantity, int $sign): void
    {
        if ($quantity <= 0 || $articleId <= 0) {
            return;
        }

        $article = Article::find($articleId);

        if (! $article || ! $article->usesStock()) {
            return;
        }

        Article::query()
            ->whereKey($articleId)
            ->decrement('stock', $sign * $quantity);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
