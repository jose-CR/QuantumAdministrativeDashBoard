DB::beginTransaction();

try {
    $cliente = App\Models\Customer::factory()->create(['full_name' => 'Spike Multi-Credito']);

    $c1 = App\Models\Credit::factory()->create([
        'customer_id' => $cliente->id,
        'status' => 'active',
        'pending_balance' => 1200.00,
    ]);
    $c2 = App\Models\Credit::factory()->create([
        'customer_id' => $cliente->id,
        'status' => 'active',
        'pending_balance' => 800.00,
    ]);

    echo "CLIENTE: {$cliente->id} ({$cliente->full_name})\n";
    echo "Creditos activos en la BD: " . $cliente->credits()->where('status', 'active')->count() . "\n";
    echo "  -> id={$c1->id} saldo={$c1->pending_balance}\n";
    echo "  -> id={$c2->id} saldo={$c2->pending_balance}\n";

    $solo = $cliente->activeCredit;
    echo "\n[1] Ficha - seccion 'Credito activo' (activeCredit hasOne):\n";
    echo $solo ? "     muestra SOLO id={$solo->id} (saldo={$solo->pending_balance})\n"
              : "     no muestra ninguno\n";

    $pagar = new ReflectionMethod(App\Filament\Admin\Actions\PayInstallmentAction::class, 'resolveCredit');
    $accionPagar = App\Filament\Admin\Actions\PayInstallmentAction::make();
    $resPagar = $pagar->invoke($accionPagar, $cliente);
    echo "\n[2] Pagar cuota (PayInstallmentAction::resolveCredit sobre Customer):\n";
    echo $resPagar ? "     paga SOLO id={$resPagar->id}\n" : "     sin credito resuelto\n";

    $refi = new ReflectionMethod(App\Filament\Admin\Actions\RefinanceCreditAction::class, 'resolveCredit');
    $accionRefi = App\Filament\Admin\Actions\RefinanceCreditAction::make();
    $resRefi = $refi->invoke($accionRefi, $cliente);
    echo "\n[3] Refinanciar (RefinanceCreditAction::resolveCredit sobre Customer):\n";
    echo $resRefi ? "     refina id={$resRefi->id}\n"
                  : "     ACCION OCULTA (null con 2 activos)\n";

    echo "\n=== VEREDICTO RAPIDO ===\n";
    echo "Base y alta ya soportan 2 creditos activos. Cabecera y lista de creditos usan\n";
    echo "credits()->where(status=active) y SI ven los dos. Los 3 puntos de arriba asumen UNO solo.\n";
} finally {
    DB::rollBack();
}
