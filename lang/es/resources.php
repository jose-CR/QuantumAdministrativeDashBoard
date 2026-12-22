<?php

return [
    'payroll' => [
        'title' => 'Planilla :label',
        'subheading' => 'Del :start al :end · Total a pagar: $:total',

        'sections' => [
            'period' => 'Quincena',
            'period_help' => 'Elegí el mes y la quincena: las fechas se calculan solas (1 al 15, y 16 al último día del mes).',
        ],

        'fields' => [
            'year' => 'Año',
            'month' => 'Mes',
            'half' => 'Quincena',
            'half_first' => 'Primera (1 al 15)',
            'half_second' => 'Segunda (16 al último día)',
            'label' => 'Período',
            'start_date' => 'Desde',
            'end_date' => 'Hasta',
            'payment_date' => 'Fecha de pago',
            'payment_date_help' => 'El día en que se entrega la boleta. Va impreso en el papel.',
            'notes' => 'Notas',
            'employee' => 'Empleado',
            'salary' => 'Salario',
            'isss' => 'ISSS',
            'afp' => 'AFP',
            'penalty' => 'Multa',
            'penalty_reason' => 'Motivo de la multa',
            'loan' => 'Préstamo',
            'bonus' => 'Bono',
            'net' => 'Sueldo neto',
            'total_to_receive' => 'Total a recibir',
            'employees' => 'Empleados',
            'total' => 'Total a pagar',
            'status' => 'Estado',
        ],

        'statuses' => [
            'open' => 'Abierta',
            'paid' => 'Pagada',
        ],

        'actions' => [
            'generate' => 'Generar boletas',
            'generate_help' => 'Se crea una boleta por cada empleado activo con su salario y los descuentos de ley. Después se editan el bono, la multa y el préstamo.',
            'generated' => ':count boleta(s) generada(s)',
            'generated_skipped' => ':count ya existían y se dejaron como estaban.',
            'generated_no_salary' => 'Sin salario cargado (no se generó boleta): :names.',
            'excel' => 'Boletas en Excel',
            'excel_ready' => 'Boletas listas',
            'download' => 'Descargar',
            'mark_paid' => 'Marcar como pagada',
            'mark_paid_help' => 'Se sella la fecha de pago en todas las boletas y la quincena queda cerrada.',
            'marked_paid' => 'Quincena marcada como pagada',
        ],

        'settings' => [
            'isss_rate' => 'ISSS (%)',
            'isss_cap' => 'Tope mensual del ISSS',
            'isss_cap_help' => 'Es mensual: la boleta aplica la mitad, porque se paga por quincena.',
            'afp_rate' => 'AFP (%)',
            'example_title' => 'Ejemplo con un salario quincenal de $204.40: ISSS 3 % = $6.13 · AFP 7.25 % = $14.82 · descuentos $20.95 · sueldo neto $183.45.',
        ],
    ],

    'employees' => [
        'sections' => [
            'identity' => 'Datos de la persona',
            'contact' => 'Contacto',
            'employment' => 'Puesto y estado',
        ],

        'fields' => [
            'code' => 'Código',
            'code_help' => 'Código interno o de nómina. Se puede dejar vacío.',
            'name' => 'Nombre completo',
            'document_type' => 'Tipo de documento',
            'document_number' => 'Número de documento',
            'job_title' => 'Puesto',
            'phone' => 'Teléfono',
            'email' => 'Correo electrónico',
            'address' => 'Dirección',
            'salary_amount' => 'Salario por quincena',
            'salary_amount_help' => 'Lo que gana en una quincena. Las boletas de pago lo toman de acá.',
            'hire_date' => 'Fecha de alta',
            'termination_date' => 'Fecha de baja',
            'status' => 'Estado',
            'user' => 'Usuario del panel',
            'user_help' => 'Solo si esta persona entra al panel. No es obligatorio.',
            'no_user' => 'Sin usuario',
            'notes' => 'Notas',
        ],

        'job_titles' => [
            'vendedor' => 'Vendedor',
            'tecnico' => 'Técnico',
            'bodega' => 'Bodega',
            'administracion' => 'Administración',
            'otro' => 'Otro',
        ],

        'statuses' => [
            'active' => 'Activo',
            'inactive' => 'De baja',
        ],

        'document_types' => [
            'dui' => 'DUI',
            'nit' => 'NIT',
            'passport' => 'Pasaporte',
            'res_carnet' => 'Carné de residente',
            'otro' => 'Otro',
        ],

        'actions' => [
            'deactivate' => 'Dar de baja',
            'reactivate' => 'Reactivar',
            'cannot_delete' => 'No se puede borrar: tiene ventas registradas',
            'delete' => 'Borrar empleado',
            'has_payslips' => 'Tiene boletas de pago: borrá esas boletas primero o dalo de baja.',
        ],
    ],


    'users' => [

        'user' => 'Usuario',
        'name' => 'Nombre',
        'email' => 'Correo electrónico',
        'password' => 'Contraseña',
        'last_seen' => 'Última conexión',
    ],

    'statuses' => [
        'credit' => [
            'active' => 'Activo',
            'completed' => 'Completado',
            'refinanced' => 'Refinanciado',
            'cancelled' => 'Cancelado',
            'pending' => 'Pendiente',
            'paid' => 'Pagado',
            'defaulted' => 'En mora',
            'returned' => 'Devuelto',
        ],
    ],

    'clients' => [

        'sections' => [

            'client' => 'Cliente',
            'financed_article' => 'Artículo financiado',
            'credit_summary' => 'Resumen del crédito',
            'credit_status' => 'Estado del crédito',
            'latest_payments' => 'Últimos pagos',
            'latest_payments_description' => 'Historial reciente de pagos del crédito.',
            'account_receivable' => 'Cuentas por cobrar',
            'account_receivable_description' => 'Lo que este cliente debe hoy.',
            'active_credit' => 'Crédito activo',
            'customer_data' => 'Datos del cliente',
            'personal_information' => 'Información personal',
            'contact' => 'Contacto',
            'references' => 'Referencias',
            'credit' => 'Crédito',
        ],

        'fields' => [

            'full_name' => 'Nombre completo',
            'phones' => 'Teléfono',
            'identity_document' => 'Documento de identidad',

            'document_type' => [

                'document_type' => 'Tipo de documento',
                'DUI' => 'DUI',
                'NIT' => 'NIT',
                'PASSPORT' => 'Pasaporte',
                'RES_CARNET' => 'Carné de residencia',
                'Otro' => 'Otro',
                'otro' => 'Otro',
            
                'otro' => 'Otro',
],

            'document_number' => 'Número de documento',
            'identity_document_placeholder' => 'Ingrese el documento de identidad',
            'birth_date' => 'Fecha de nacimiento',
            'gender' => 'Género',
            'nationality' => 'Nacionalidad',
            'phone_primary' => 'Teléfono principal',
            'phone_secondary' => 'Teléfono secundario',
            'email' => 'Correo electrónico',
            'address' => 'Dirección',
            'vehicle' => 'Vehículo',
            'article' => 'Artículo',
            'initial_amount' => 'Monto inicial',
            'down_payment' => 'Prima',
            'installments' => 'Cuotas',
            'installment_amount' => 'Monto de la cuota',
            'total_amount' => 'Monto total',
            'pending_balance' => 'Saldo pendiente',
            'start_date' => 'Fecha de inicio',
            'payment_day' => 'Día de pago',
            'salesperson' => 'Vendedor',
            'periodicity' => 'Frecuencia de pago',

            'status' => [

                'status' => 'Estado',
                'active' => 'Activo',
                'refinanced' => 'Refinanciado',
                'closed' => 'Cerrado',
            ],

            'refinanced_from' => 'Refinanciado de',
            'reference_type' => 'Tipo de referencia',
            'relationship' => 'Parentesco',
            'phone' => 'Teléfono',
            'occupation' => 'Ocupación',
            'remaining_installments' => 'Cuotas restantes',
            'credit_progress' => 'Progreso',
            'total_receivable' => 'Total por cobrar',
            'overdue_amount' => 'Vencido',
            'next_due_date' => 'Próximo vencimiento',
            'installments_paid' => 'Cuotas pagadas',
            'active_credits' => 'Créditos activos',
            'nothing_pending' => 'Sin saldo pendiente',
            'nothing_pending_description' => 'Este cliente no tiene créditos activos.',
            'recent_payments' => 'Pagos recientes',
            'payment_date' => 'Fecha de pago',
            'amount' => 'Monto',
            'payment_method' => 'Método de pago',
            'receipt_number' => 'Número de comprobante',
            'marital_status' => 'Estado civil',
            'type' => 'Tipo',
            'bank' => 'Banco',
            'price' => 'Precio',

            'tags' => [

                'tags' => 'Etiquetas',
            ],

            'enterprise' => [

                'nrc' => 'NRC',
                'economic_activity' => 'Actividad económica',
                'location' => 'Ubicación',
                'departament' => 'Departamento',
                'municipality' => 'Municipio',
                'distric' => 'Distrito',
                'created_at' => 'Creado el',
                'updated_at' => 'Actualizado el',
            ],
        ],

        'genders' => [

            'male' => 'Masculino',
            'female' => 'Femenino',
        ],

        'marital_statuses' => [

            'single' => 'Soltero',
            'married' => 'Casado',
            'divorced' => 'Divorciado',
            'widowed' => 'Viudo',
        ],

        'reference_types' => [

            'family' => 'Familiar',
            'friend' => 'Amigo',
        ],

        'periodicities' => [

            'weekly' => 'Semanal',
            'biweekly' => 'Quincenal',
            'monthly' => 'Mensual',
        ],

        'statuses' => [

            'pending' => 'Pendiente',
            'partial' => 'Parcial',
            'active' => 'Activo',
            'paid' => 'Pagado',
            'cancelled' => 'Cancelado',
            'completed' => 'Completado',
        ],

        'messages' => [

            'no_credits' => 'No hay créditos registrados',
            'progress_empty' => '0%',
            'remaining_installments_format' => ':remaining de :total',
            'new_reference' => 'Nueva referencia',
        ],

        'actions' => [

            'add_reference' => 'Agregar referencia',
        ],
    ],

    'inventory' => [

        'category' => [

            'id' => 'ID',
            'name' => 'Categoría',
            'description' => 'Descripción',
        ],

        'article_units' => [

            'id' => 'ID',
            'article' => 'Artículo',
            'article_help' => 'Solo aparecen los artículos serializados; los que se controlan por cantidad usan el stock.',
            'brand' => 'Marca',
            'model' => 'Modelo',
            'vin' => 'VIN / N.º de serie',
            'vin_help' => 'Identifica la pieza. En un vehículo es el VIN; en otro equipo serializado, su número de serie.',
            'engine_number' => 'Número de motor',
            'cash_price' => 'Precio al contado',
            'plate' => 'Placa',
            'color' => 'Color',
            'status' => 'Estado',
            'created_at' => 'Creado el',
            'updated_at' => 'Actualizado el',
        ],

        'article' => [

            'id' => 'ID',
            'category' => 'Categoría',
            'article' => 'Artículo',
            'name' => 'Nombre',
            'name_placeholder' => 'Se arma con marca, modelo y año',
            'name_help' => 'Si lo dejas vacío, se compone con la marca y el modelo. Dos artículos con el mismo nombre en una categoría se consideran el mismo producto.',
            'sku' => 'Código (SKU)',
            'sku_help' => 'Referencia interna del taller. Opcional, pero no se puede repetir.',
            'tracking' => 'Almacenamiento',
            'tracking_serial' => 'Serializado: una unidad por VIN o número de serie',
            'tracking_none' => 'Por cantidad: se controla con stock, sin VIN',
            'tracking_serial_short' => 'Serializado',
            'tracking_none_short' => 'Por cantidad',
            'tracking_help' => 'Vehículos y equipos con VIN van serializados. Cascos, repuestos y consumibles se controlan por stock.',
            'brand' => 'Marca',
            'model' => 'Modelo',
            'year' => 'Año',
            'color' => 'Color',
            'cash_price' => 'Precio de lista',
            'cash_price_help' => 'Precio al contado. En artículos serializados cada unidad puede tener el suyo.',
            'stock' => 'Stock',
            'stock_help' => 'Cuántas piezas hay disponibles. Se descuenta al vender.',
            'location_letter' => 'Letra',
            'location_letter_help' => 'Pasillo o sector de bodega (A, B, C…).',
            'location' => 'Ubicación',
            'location_help' => 'Estante, caja o posición exacta dentro de la letra.',
            'min_stock' => 'Stock mínimo',
            'min_stock_help' => 'Por debajo de esta cantidad el artículo se marca en rojo para reponer.',
            'units' => 'Unidades',
            'description' => 'Descripción',
            'created_at' => 'Creado el',
            'updated_at' => 'Actualizado el',
        ],

        'part_consumption' => [
            'article' => 'Repuesto',
            'quantity' => 'Cantidad',
            'date' => 'Fecha',
            'note' => 'Motivo',
            'created_at' => 'Creado el',
            'updated_at' => 'Actualizado el',
        ],
    ],

    'credits' => [
        'periodicities' => [
            'weekly' => 'Semanal',
            'monthly' => 'Mensual',
            'yearly' => 'Anual',
        ],


        'clients' => [

            'client' => 'Cliente',
            'identity_document' => 'DUI',
            'phone_primary' => 'Teléfono principal',
            'address' => 'Dirección',
            'vehicle' => 'Vehículo',
            'refinanced' => 'Refinanciar crédito',
            'status' => 'Estado',

            'pay_installment' => [

                'installment' => 'Cuota',
                'installment_to_pay' => 'Cuota a pagar',
                'amount' => 'Monto a pagar',
                'payment_method' => 'Método de pago',

                'payment_methods' => [

                    'cash' => 'Efectivo',
                    'card' => 'Tarjeta',
                    'cheque' => 'Cheque',
                    'transfer' => 'Transferencia',
                    'quedan' => 'Quedan',
                    'bank_transfer' => 'Transferencia bancaria',
                ],

                'bank' => 'Banco',
                'receipt_number' => 'Número de comprobante',
                'payment_date' => 'Fecha de pago',
                'installment_format' => 'Cuota #:number - Saldo: $:balance',
                'installment_format_credit' => 'Crédito #:credit · Cuota #:number - Saldo: $:balance',
            ],

            'refinance' => [

                'current_credit_section' => 'Crédito actual',
                'current_credit_description' => 'Información del crédito que será refinanciado.',
                'new_credit_section' => 'Nuevo crédito',
                'new_credit_description' => 'Ingrese la información del nuevo crédito.',

                'current_credit' => 'Crédito actual',
                'pending_balance' => 'Saldo pendiente',
                'remaining_installments' => 'Cuotas restantes',

                'initial_amount' => 'Monto financiado',
                'down_payment' => 'Prima',
                'installments' => 'Cuotas',
                'installment_amount' => 'Monto de la cuota',
                'periodicity' => 'Frecuencia de pago',
                'start_date' => 'Fecha de inicio',
                'payment_day' => 'Día de pago',

                'helper_initial_amount' => 'Puede ser diferente al saldo pendiente.',
                'credit_format' => 'Crédito #:credit • :article • (:installments cuotas)',

                'weekly' => 'Semanal',
                'biweekly' => 'Quincenal',
                'monthly' => 'Mensual',
            ],
        ],

        'payment_histories' => [

            'amount' => 'Monto',
            'payment_method' => 'Método de pago',
            'bank' => 'Banco',
            'payment_date' => 'Fecha de pago',
            'receipt_number' => 'Número de comprobante',
            'previous_balance' => 'Saldo anterior',
            'new_balance' => 'Nuevo saldo',
        
            'credit' => 'Crédito',
            'id' => '#',
            'notes' => 'Notas',
            'user' => 'Usuario',
],

        'credits' => [

            'vehicle' => 'Vehículo',
            'down_payment' => 'Prima',
            'financed_amount' => 'Monto financiado',
            'installments' => 'Cuotas',
            'installment_amount' => 'Monto de la cuota',
            'pending_balance' => 'Saldo pendiente',
            'status' => 'Estado',
            'initial_amount' => 'Monto inicial',
            'interest_rate' => 'Tasa de interés',
            'interest_type' => 'Interés',
            'interest_type_auto' => 'Calculado',
            'interest_type_fixed' => 'Fijo',
            'total_interest' => 'Interés total',
            'total_amount' => 'Monto total',
            'periodicity' => 'Frecuencia de pago',
            'start_date' => 'Fecha de inicio',
            'payment_day' => 'Día de pago',
            'payment_month' => 'Mes de pago',
            'salesperson' => 'Vendedor',
            'originalCredit' => 'Crédito original',
        ],

        'installment' => [

            'credit' => 'Crédito',
            'vehicle' => 'Vehículo',
            'number' => 'Cuota',
            'amount' => 'Monto',
            'remaining_balance' => 'Saldo restante',
            'paid_amount' => 'Monto pagado',
            'due_date' => 'Fecha de vencimiento',
            'paid_at' => 'Fecha de pago',
            'status' => 'Estado',
        ],
    
            'fields' => [
            'no_item' => 'Sin bien registrado: agregalo editando el crédito',
                'id' => '#',
                'client' => 'Cliente',
                'article_unit' => 'Unidad',
                'down_payment' => 'Prima',
                'financed_amount' => 'Monto financiado',
                'initial_amount' => 'Monto inicial',
                'installment_amount' => 'Monto de la cuota',
                'installments' => 'Cuotas',
                'interest_rate' => 'Tasa de interés',
                'payment_day' => 'Día de pago',
                'payment_month' => 'Mes de pago',
                'pending_balance' => 'Saldo pendiente',
                'periodicity' => 'Frecuencia de pago',
                'refinanced_from' => 'Refinanciado de',
                'salesperson' => 'Vendedor',
                'start_date' => 'Fecha de inicio',
                'status' => 'Estado',
                'total_amount' => 'Monto total',
                'total_interest' => 'Interés total',
            ],

            'references' => [
                'id' => '#',
                'client' => 'Cliente',
                'reference_type' => 'Tipo de referencia',
                'full_name' => 'Nombre completo',
                'relationship' => 'Parentesco',
                'phone' => 'Teléfono',
                'address' => 'Dirección',
                'occupation' => 'Ocupación',
            ],
],

    'alert' => [

        'label' => 'Alerta',
        'assigned_user' => 'Usuario asignado',
        'installment' => 'Cuota',
        'type' => 'Tipo de alerta',
        'title' => 'Título',
        'alert_at' => 'Fecha y hora de la alerta',
        'message' => 'Mensaje',
        'upcoming_message' => '%s debe pagar la cuota #%d el %s.',
        'upcoming_payment' => 'Próximo pago',
        'overdue_message' => '%s tiene la cuota #%d vencida desde el %s por $%s.',
        'overdue_payment' => 'Cuota vencida',
        'title_placeholder' => 'Ej.: Recordar llamar al cliente',
        'message_placeholder' => 'Escriba el mensaje de la alerta...',
        'installment_format' => 'Cuota #%d • Vence: %s • Saldo: $%s',
    ],

    'payment_history' => [

        'cash' => 'Efectivo',
        'card' => 'Tarjeta',
        'bank_transfer' => 'Transferencia bancaria',
    ],

    'flow' => [

        'attachment' => 'Adjunto',
        'delete' => 'Eliminar esta factura',
        'see_attachment' => 'Ver adjunto',
        'close' => 'Cerrar',

        'outflow' => [

            'date' => 'Fecha',
            'company' => 'Empresa',
            'cod_invoice' => 'Número de factura',
            'quantity' => 'Cantidad',
            'amount' => 'Monto',
            'source' => 'Caja',
            'area' => 'Área',
            'description' => 'Descripción',
        ],

        'inflow' => [

            'date' => 'Fecha',
            'client' => 'Cliente',
            'cod_invoice' => 'Número de factura',
            'amount' => 'Monto',
            'amount_paid' => 'Cobrado',
            'receivable' => 'Por cobrar',
            'description' => 'Descripción',
            'payment_method' => 'Método de pago',
            'transfer_number' => 'Número de transferencia',
            'transfer_date' => 'Fecha de transferencia',
            'payment_status' => 'Estado del pago',
            'salesperson' => 'Vendedor',
            'notes' => 'Notas',
        ],
    ],
];
