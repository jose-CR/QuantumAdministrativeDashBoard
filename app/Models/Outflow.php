<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Tags\HasTags;
use Illuminate\Database\Eloquent\Model;

class Outflow extends Model
{
    /** @use HasFactory<\Database\Factories\OutflowFactory> */
    use HasFactory, HasTags;

    protected $table = 'outflows';

    protected $fillable = [
        'invoice_date', 'company', 'invoice_code', 'document_type', 'quantity',
        'amount', 'description', 'source', 'area',
    ];

    protected $attributes = [
        'source' => 'Caja',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'amount' => 'decimal:2',
    ];

    /**
     * Otro egreso con la misma fecha, empresa y número de factura.
     *
     * El taller lo pidió así: una factura repetida se carga dos veces y descuadra la caja,
     * aunque los montos sean distintos (suele ser el mismo comprobante pasado de nuevo).
     *
     * @param  array<string, mixed>  $datos
     */
    public static function duplicateOf(array $datos, ?int $ignorarId = null): ?self
    {
        $fecha = $datos['invoice_date'] ?? null;
        $empresa = trim((string) ($datos['company'] ?? ''));
        $codigo = trim((string) ($datos['invoice_code'] ?? ''));

        if (blank($fecha) || $empresa === '' || $codigo === '') {
            return null;
        }

        return static::query()
            ->whereDate('invoice_date', $fecha)
            ->whereRaw('lower(company) = ?', [mb_strtolower($empresa)])
            ->whereRaw('lower(invoice_code) = ?', [mb_strtolower($codigo)])
            ->when($ignorarId, fn ($query) => $query->whereKeyNot($ignorarId))
            ->first();
    }

    protected static function booted(): void
    {
        static::deleting(function (Outflow $outflow) {
            // Las líneas mueven stock: se borran con eventos para devolverlo.
            $outflow->items()->get()->each(fn (FlowItem $item) => $item->delete());
            $outflow->attachments->each->delete();
        });
    }

    /**
     * Artículos de la compra: son los que suman inventario.
     */
    public function items()
    {
        return $this->morphMany(FlowItem::class, 'flow');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function receipts()
    {
        return $this->attachments()->where('collection', 'receipts');
    }
}
