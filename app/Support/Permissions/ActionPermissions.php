<?php

namespace App\Support\Permissions;

/**
 * Permisos propios de cada botón de acción del panel.
 *
 * Atar un botón a un permiso de recurso (`Update:Customer`) obliga a dar permiso de
 * editar el cliente para dejar subir un comprobante: dos cosas distintas con un solo
 * permiso. Cada acción tiene el suyo y se marca por separado en Shield.
 *
 * Se registran en config/filament-shield.php (custom_permissions), así que aparecen en
 * la pestaña «Permisos personalizados» del rol y `shield:generate` los crea.
 */
final class ActionPermissions
{
    public const CREATE_CREDIT = 'Use:CreateCredit';

    public const REFINANCE_CREDIT = 'Use:RefinanceCredit';

    public const PAY_INSTALLMENT = 'Use:PayInstallment';

    public const RETURN_CREDIT = 'Use:ReturnCredit';

    /** Gestiones de cobranza: crear y ver la historia son dos botones distintos. */
    public const CREATE_GESTION = 'Use:CreateGestion';

    public const GESTION_HISTORY = 'Use:GestionHistory';

    /** Sellar créditos viejos con su huella digital. */
    public const CREATE_FINGERPRINT = 'Use:CreateFingerprint';

    public const CASH_REPORT = 'Use:CashReport';

    public const ACCOUNT_STATEMENT = 'Use:AccountStatement';

    public const OVERDUE_STATEMENT = 'Use:OverdueStatement';

    public const ATTACH_FILE = 'Use:AttachFile';

    public const MANAGE_TAGS = 'Use:ManageTags';

    public const GENERATE_PAYROLL = 'Use:GeneratePayroll';

    public const PAYROLL_SETTINGS = 'Use:PayrollSettings';

    public const PAYSLIPS_EXCEL = 'Use:PayslipsExcel';

    public const EMPLOYEE_SETTINGS = 'Use:EmployeeSettings';

    /** Transferencia de datos: cada salida y la entrada se marcan por separado. */
    public const EXPORT_EXCEL = 'Use:ExportExcel';

    public const EXPORT_CSV = 'Use:ExportCsv';

    public const IMPORT_DATA = 'Use:Import';

    /**
     * Permiso => etiqueta que se ve en la pantalla de roles.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::CREATE_CREDIT => 'Crear crédito desde la ficha',
            self::REFINANCE_CREDIT => 'Refinanciar crédito',
            self::PAY_INSTALLMENT => 'Registrar pago de cuota',
            self::RETURN_CREDIT => 'Registrar devolución del bien',
            self::CREATE_GESTION => 'Registrar gestión de cobranza',
            self::GESTION_HISTORY => 'Ver el historial de gestiones',
            self::CREATE_FINGERPRINT => 'Crear la huella digital de un crédito',
            self::CASH_REPORT => 'Reporte de caja',
            self::ACCOUNT_STATEMENT => 'Estado de cuenta del cliente',
            self::OVERDUE_STATEMENT => 'Créditos vencidos (Excel)',
            self::ATTACH_FILE => 'Adjuntar archivo al cliente',
            self::MANAGE_TAGS => 'Gestionar etiquetas',
            self::GENERATE_PAYROLL => 'Generar planilla',
            self::PAYROLL_SETTINGS => 'Ajustes de planilla',
            self::PAYSLIPS_EXCEL => 'Boletas de pago (Excel)',
            self::EMPLOYEE_SETTINGS => 'Ajustes del empleado',
            self::EXPORT_EXCEL => 'Exportar a Excel',
            self::EXPORT_CSV => 'Exportar a CSV',
            self::IMPORT_DATA => 'Importar datos',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_keys(self::labels());
    }
}
