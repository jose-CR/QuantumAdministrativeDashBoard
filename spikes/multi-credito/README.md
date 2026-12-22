# Spike: varios créditos activos por cliente

**Pregunta:** ¿el panel funciona si un cliente tiene más de un crédito activo, o se rompe?

**Cómo se probó:** rama `spike/multi-credito`, con Docker (`php artisan tinker --execute`),
creando un cliente con **2 créditos activos** y llamando los mismos métodos que usa la UI.
Todo envuelto en `DB::beginTransaction()` … `rollBack()`, sin dejar datos.

## Resultado real (Docker, 2026-12-21)

```
CLIENTE: 220 (Spike Multi-Credito)
Creditos activos en la BD: 2
  -> id=208 saldo=1200.00
  -> id=209 saldo=800.00

[1] Ficha - seccion 'Credito activo' (activeCredit hasOne):
     muestra SOLO id=209 (saldo=800.00)

[2] Pagar cuota (PayInstallmentAction::resolveCredit sobre Customer):
     paga SOLO id=209

[3] Refinanciar (RefinanceCreditAction::resolveCredit sobre Customer):
     ACCION OCULTA (null con 2 activos)
```

## Verdict: PARTIAL

**Lo que ya funciona con varios créditos activos:**
- La base y el alta: no hay índice único en `credits.customer_id` ni validación.
- La cabecera de la ficha (saldo por cobrar, vencido, próximo vencimiento, «Créditos activos: N»): usa `credits()->where('status','active')` y **sí** ve los dos.
- La lista de créditos del cliente, los reportes y el estado de cuenta.

**Lo que NO funciona (asume un solo activo):**
1. `Customer::activeCredit()` es `hasOne(…)->where('status','active')` → devuelve **uno** y además **sin `ORDER BY`**: cuál es arbitrario (aquí salió el 209, el más reciente). La sección «Crédito activo» de la ficha muestra solo ese.
2. `PayInstallmentAction::resolveCredit(Customer)` usa `activeCredit` → «Pagar cuota» solo lista las cuotas de **uno** de los créditos.
3. `RefinanceCreditAction::resolveCredit(Customer)` devuelve el crédito solo si hay **exactamente uno** activo con saldo → con dos, la acción se **esconde** (a propósito; hay que refinar desde el crédito concreto).

## Recomendación para el build real

- `Customer::activeCredits()` (`hasMany` con `orderBy('id')` o `start_date`) para las secciones repetibles.
- `PayInstallmentAction`: listar cuotas impagas de **todos** los activos, agrupadas por crédito.
- `RefinanceCreditAction`: selector de crédito cuando hay más de uno, en vez de esconderse.
- Sin migración; ~3 archivos de app + pruebas.
