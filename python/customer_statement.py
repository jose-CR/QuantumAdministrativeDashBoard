"""Estados de cuenta en Excel: una hoja por cliente.

Uso:
    python customer_statement.py <datos.json> <salida.xlsx>

El JSON lo arma App\\Services\\Reports\\CustomerStatementService con los datos de la
base; acá solo se dibuja. El libro trae:

  Resumen    — índice de clientes (con enlace a su hoja) y totales
  01 Nombre  — una hoja por cliente con todos sus créditos, cuotas y pagos
"""

import json
import os
import sys

from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter

AZUL = "1F3864"
AZUL_CLARO = "D9E2F3"
GRIS = "F2F2F2"
ROJO = "FCE4E4"
VERDE = "E2EFDA"
AMBAR = "FFF2CC"
DESCONOCIDO = "Desconocido"

BORDE = Side(style="thin", color="BFBFBF")

# Filas vacías al final del bloque de gestiones, para anotar a mano la llamada del día.
GESTIONES_EN_BLANCO = 3

DINERO = '"$"#,##0.00'
PORCENTAJE = '0.00"%"'

ESTADOS = {
    "active": "Activo",
    "completed": "Cancelado",
    "cancelled": "Anulado",
    "refinanced": "Refinanciado",
    "late": "Atrasado",
    "pending": "Pendiente",
}

PERIODICIDADES = {
    "weekly": "Semanal",
    "biweekly": "Quincenal",
    "monthly": "Mensual",
    "yearly": "Anual",
}

METODOS = {
    "cash": "Efectivo",
    "card": "Tarjeta",
    "transfer": "Transferencia",
    "bank_transfer": "Transferencia",
    "cheque": "Cheque",
    "quedan": "Quedan",
}

CUOTA_ESTADOS = {
    "paid": "Pagada",
    "pending": "Pendiente",
    "late": "Vencida",
    "partial": "Parcial",
    "cancelled": "Anulada",
}


# ---------------------------------------------------------------- utilidades


def banda(hoja, fila, texto, columnas, color=AZUL, alto=20):
    hoja.merge_cells(start_row=fila, start_column=1, end_row=fila, end_column=columnas)
    celda = hoja.cell(row=fila, column=1, value=texto)
    celda.fill = PatternFill("solid", fgColor=color)
    celda.font = Font(bold=True, color="FFFFFF", size=11)
    celda.alignment = Alignment(vertical="center")
    hoja.row_dimensions[fila].height = alto
    return fila + 1


def cabecera_tabla(hoja, fila, titulos):
    for columna, titulo in enumerate(titulos, start=1):
        celda = hoja.cell(row=fila, column=columna, value=titulo)
        celda.fill = PatternFill("solid", fgColor=AZUL_CLARO)
        celda.font = Font(bold=True, size=9)
        celda.border = Border(bottom=BORDE)
        celda.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    hoja.row_dimensions[fila].height = 26
    return fila + 1


def par(hoja, fila, izquierda, valor_izq, derecha=None, valor_der=None, formato=None, formato_der=None):
    celda = hoja.cell(row=fila, column=1, value=izquierda)
    celda.font = Font(bold=True, size=9, color="595959")

    celda = hoja.cell(row=fila, column=2, value=valor_izq)
    celda.alignment = Alignment(horizontal="left")
    if formato:
        celda.number_format = formato

    if derecha:
        celda = hoja.cell(row=fila, column=4, value=derecha)
        celda.font = Font(bold=True, size=9, color="595959")

        celda = hoja.cell(row=fila, column=5, value=valor_der)
        celda.alignment = Alignment(horizontal="left")
        if formato_der:
            celda.number_format = formato_der

    return fila + 1


def texto_metodo(metodo):
    if not metodo:
        return "—"
    return METODOS.get(metodo, metodo.replace("_", " ").capitalize())


def lugar(cliente):
    partes = [cliente.get("municipio"), cliente.get("departamento")]
    partes = [p for p in partes if p and not str(p).isdigit()]
    return ", ".join(partes) or "—"


def nombre_hoja(indice, nombre):
    limpio = (nombre or "Cliente").replace("/", "-").replace("\\", "-").replace("*", "-")
    limpio = limpio.replace("[", "(").replace("]", ")").replace(":", "-").replace("?", "")
    return f"{indice:02d} {limpio}"[:31]


def ultima_gestion(cuenta):
    """Fecha y persona de la gestión más reciente, para la hoja Resumen."""
    gestiones = cuenta.get("gestiones") or []

    if not gestiones:
        return "—"

    primera = gestiones[0]
    fecha = (primera.get("fecha") or "").split(" ")[0]
    persona = primera.get("persona") or ""

    return " · ".join(parte for parte in (fecha, persona) if parte) or "—"


def bloque_gestiones(hoja, fila, gestiones):
    """Gestiones de cobro al final de la hoja del cliente.

    Lo registrado en el panel (qué dijo el cliente) y, debajo, filas en blanco
    para anotar a mano la llamada del día. El comentario se estira sobre D:G,
    que es lo que le da ancho en la hoja.
    """
    fila = banda(hoja, fila, "GESTIONES DE COBRO", 7)

    hoja.cell(row=fila, column=1, value=(
        "Lo que dijo el cliente en cada llamada o visita. "
        "Las filas en blanco son para anotar a mano la gestión de hoy."
    )).font = Font(size=9, italic=True, color="7F7F7F")
    fila += 1

    for columna, titulo in enumerate(["Fecha", "Persona", "Teléfono", "Comentario"], start=1):
        celda = hoja.cell(row=fila, column=columna, value=titulo)
        celda.fill = PatternFill("solid", fgColor=AZUL_CLARO)
        celda.font = Font(bold=True, size=9)
        celda.border = Border(bottom=BORDE)
        celda.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)

    for columna in range(4, 8):
        celda = hoja.cell(row=fila, column=columna)
        celda.fill = PatternFill("solid", fgColor=AZUL_CLARO)
        celda.border = Border(bottom=BORDE)

    hoja.merge_cells(start_row=fila, start_column=4, end_row=fila, end_column=7)
    hoja.row_dimensions[fila].height = 26
    fila += 1

    filas = [
        (
            gestion.get("fecha") or "", gestion.get("persona") or "",
            gestion.get("telefono") or "", gestion.get("comentario") or "",
        )
        for gestion in gestiones
    ]
    filas += [("", "", "", "")] * GESTIONES_EN_BLANCO

    for fecha, persona, telefono, comentario in filas:
        for columna, valor in enumerate([fecha, persona, telefono, comentario], start=1):
            celda = hoja.cell(row=fila, column=columna, value=valor or None)
            celda.border = Border(bottom=BORDE)
            celda.alignment = Alignment(vertical="top", wrap_text=True, horizontal="left")

        for columna in range(4, 8):
            hoja.cell(row=fila, column=columna).border = Border(bottom=BORDE)

        hoja.merge_cells(start_row=fila, start_column=4, end_row=fila, end_column=7)
        hoja.row_dimensions[fila].height = 30 if comentario else 22
        fila += 1

    return fila + 1


# ---------------------------------------------------------------- hojas


def hoja_resumen(libro, datos):
    """Índice de clientes, agrupado por vendedor.

    El número de cada fila es el de la hoja del cliente (el orden del payload), así los
    enlaces siguen funcionando aunque la fila se muestre en otro grupo. Cada vendedor
    lleva su subtotal y al final va el total general.
    """
    hoja = libro.create_sheet("Resumen", 0)
    hoja.sheet_properties.tabColor = "C00000"

    for columna, ancho in {
        "A": 5, "B": 30, "C": 20, "D": 14, "E": 10, "F": 14, "G": 14, "H": 14, "I": 9, "J": 9, "K": 26,
    }.items():
        hoja.column_dimensions[columna].width = ancho

    total_vencido = sum(c["resumen"]["saldo_vencido"] for c in datos["clientes"])

    banda(hoja, 1, "QUANTUM · Estados de cuenta por cliente", 11)
    hoja.cell(row=2, column=1, value=(
        f"Generado el {datos['generado']} · {len(datos['clientes'])} cliente(s) · "
        f"saldo vencido ${total_vencido:,.2f}"
    )).font = Font(size=9, italic=True, color="7F7F7F")

    fila = 4
    fila = cabecera_tabla(hoja, fila, [
        "#", "Cliente", "Documento", "Teléfono", "Créditos", "Total", "Pagado",
        "Saldo", "Cuotas", "Vencidas", "Última gestión",
    ])

    # Se conserva el índice original de cada cuenta: es el número de su hoja.
    grupos = {}
    for indice, cuenta in enumerate(datos["clientes"], start=1):
        clave = cuenta.get("vendedor") or DESCONOCIDO
        grupos.setdefault(clave, []).append((indice, cuenta))

    # Vendedor con más vencido primero; «Desconocido» siempre al final.
    orden = sorted(
        grupos.items(),
        key=lambda par: (
            par[0] == DESCONOCIDO,
            -sum(c["resumen"]["saldo_vencido"] for _, c in par[1]),
        ),
    )

    claves = ("total", "pagado", "saldo", "cuotas", "vencidas", "saldo_vencido")
    totales = {clave: 0 for clave in claves}

    def escribir_monto(fila_actual, etiqueta, valores, color_fondo, color_texto="000000"):
        hoja.cell(row=fila_actual, column=2, value=etiqueta).font = Font(bold=True, color=color_texto)
        for columna in (1, 3, 4, 5, 9, 10, 11):
            celda = hoja.cell(row=fila_actual, column=columna)
            celda.fill = PatternFill("solid", fgColor=color_fondo)
        for columna, clave in ((6, "total"), (7, "pagado"), (8, "saldo")):
            celda = hoja.cell(row=fila_actual, column=columna, value=round(valores[clave], 2))
            celda.font = Font(bold=True, color=color_texto)
            celda.number_format = DINERO
            celda.fill = PatternFill("solid", fgColor=color_fondo)
        for columna, clave in ((9, "cuotas"), (10, "vencidas")):
            celda = hoja.cell(row=fila_actual, column=columna, value=valores[clave])
            celda.font = Font(bold=True, color="C00000" if clave == "vencidas" and valores[clave] else color_texto)
            celda.alignment = Alignment(horizontal="center")
            celda.fill = PatternFill("solid", fgColor=color_fondo)

    for vendedor, filas in orden:
        vencido_grupo = sum(c["resumen"]["saldo_vencido"] for _, c in filas)
        fila = banda(
            hoja, fila,
            f"VENDEDOR · {vendedor}   —   {len(filas)} cliente(s) · vencido ${vencido_grupo:,.2f}",
            10, color="4472C4", alto=18,
        )

        subtotal = {clave: 0 for clave in claves}

        for indice, cuenta in filas:
            cliente = cuenta["cliente"]
            resumen = cuenta["resumen"]

            valores = [
                indice, cliente["nombre"], cliente["documento"], cliente["telefono"],
                resumen["creditos"], resumen["total"], resumen["pagado"], resumen["saldo"],
                resumen["cuotas"], resumen["vencidas"], ultima_gestion(cuenta),
            ]

            for columna, valor in enumerate(valores, start=1):
                celda = hoja.cell(row=fila, column=columna, value=valor)
                celda.border = Border(bottom=BORDE)
                if columna in (6, 7, 8):
                    celda.number_format = DINERO
                if columna in (1, 5, 9, 10):
                    celda.alignment = Alignment(horizontal="center")

            enlace = hoja.cell(row=fila, column=2)
            enlace.hyperlink = f"#'{nombre_hoja(indice, cliente['nombre'])}'!A1"
            enlace.font = Font(color="0563C1", underline="single", bold=True)

            if resumen["vencidas"]:
                hoja.cell(row=fila, column=10).font = Font(bold=True, color="C00000")

            for clave in claves:
                subtotal[clave] += resumen[clave]
                totales[clave] += resumen[clave]

            fila += 1

        escribir_monto(fila, f"Subtotal {vendedor}", subtotal, AZUL_CLARO)
        fila += 1

    escribir_monto(fila, "TOTAL GENERAL", totales, "D9D9D9")

    hoja.freeze_panes = "A5"

    return hoja


def hoja_cliente(libro, indice, cuenta):
    cliente = cuenta["cliente"]
    resumen = cuenta["resumen"]

    hoja = libro.create_sheet(nombre_hoja(indice, cliente["nombre"]))
    hoja.sheet_properties.tabColor = AZUL

    for columna, ancho in {"A": 18, "B": 16, "C": 13, "D": 16, "E": 14, "F": 12, "G": 12}.items():
        hoja.column_dimensions[columna].width = ancho

    fila = banda(hoja, 1, f"QUANTUM · Estado de cuenta — {cliente['nombre']}", 7)
    hoja.cell(row=2, column=1, value=f"Generado el {libro.generado}").font = Font(
        size=9, italic=True, color="7F7F7F"
    )
    fila = 4

    # ---- Datos del cliente
    fila = banda(hoja, fila, "DATOS DEL CLIENTE", 7)
    fila = par(hoja, fila, "Nombre", cliente["nombre"], "Documento", cliente["documento"])
    telefono = cliente["telefono"]
    if cliente.get("telefono_alt"):
        telefono = f"{telefono} / {cliente['telefono_alt']}"
    fila = par(hoja, fila, "Teléfono", telefono, "Correo", cliente["correo"])
    fila = par(hoja, fila, "Dirección", cliente["direccion"], "Ubicación", lugar(cliente))
    fila = par(hoja, fila, "Etiquetas", ", ".join(cliente["etiquetas"]) or "Sin etiqueta",
               "Vendedor", cuenta.get("vendedor") or DESCONOCIDO)
    fila += 1

    # ---- Resumen de la persona (todos sus créditos)
    fila = banda(hoja, fila, f"RESUMEN DEL CLIENTE · {resumen['creditos']} crédito(s)", 7)
    fila = par(hoja, fila, "Total a pagar", resumen["total"], "Total pagado", resumen["pagado"],
               formato=DINERO, formato_der=DINERO)
    fila = par(hoja, fila, "Saldo pendiente", resumen["saldo"], "Cuotas pagadas",
               f"{resumen['cuotas_pagadas']} de {resumen['cuotas']}", formato=DINERO)
    fila = par(hoja, fila, "Cuotas vencidas", resumen["vencidas"], "Saldo vencido", resumen["saldo_vencido"],
               formato_der=DINERO)
    fila += 1

    # ---- Un bloque por crédito
    for numero, bloque in enumerate(cuenta["creditos"], start=1):
        credito = bloque["credito"]
        resumen_credito = bloque["resumen"]

        fila = banda(hoja, fila, f"CRÉDITO #{credito['id']}", 7)
        fila = par(hoja, fila, "Estado", ESTADOS.get(credito["estado"], credito["estado"] or "—"),
                   "Fecha de inicio", credito["inicio"] or "—")
        fila = par(hoja, fila, "Monto inicial", credito["monto_inicial"], "Prima", credito["prima"],
                   formato=DINERO, formato_der=DINERO)
        fila = par(hoja, fila, "Monto financiado", credito["financiado"], "Total a pagar", credito["total"],
                   formato=DINERO, formato_der=DINERO)
        fila = par(hoja, fila, "Cuotas", credito["cuotas"], "Monto por cuota", credito["cuota_monto"],
                   formato_der=DINERO)
        fila = par(hoja, fila, "Tasa de interés", credito["tasa"], "Interés total", credito["interes"],
                   formato=PORCENTAJE, formato_der=DINERO)
        fila = par(hoja, fila, "Periodicidad",
                   PERIODICIDADES.get(credito["periodicidad"], credito["periodicidad"] or "—"),
                   "Día de pago", credito["dia_pago"] or "—")
        fila = par(hoja, fila, "Saldo pendiente", credito["saldo"], "Cuotas vencidas", resumen_credito["vencidas"],
                   formato=DINERO)

        if bloque["articulos"]:
            for articulo in bloque["articulos"]:
                hoja.cell(row=fila, column=1, value=f"{articulo['cantidad']} ×").font = Font(bold=True, size=9)
                hoja.cell(row=fila, column=2, value=articulo["descripcion"]).alignment = Alignment(horizontal="left")
                celda = hoja.cell(row=fila, column=5, value=articulo["precio"])
                celda.number_format = DINERO
                fila += 1

        fila += 1

        # Cuotas
        fila = cabecera_tabla(hoja, fila, [
            "Cuota N°", "Vence", "Monto", "Pagado", "Saldo", "Estado", "Días de atraso",
        ])

        for cuota in bloque["cuotas"]:
            valores = [
                cuota["numero"], cuota["vence"], cuota["monto"], cuota["pagado"],
                cuota["saldo"], CUOTA_ESTADOS.get(cuota["estado"], cuota["estado"]),
                cuota["dias_atraso"] or "—",
            ]
            relleno = None
            if cuota["dias_atraso"] > 0:
                relleno = ROJO
            elif cuota["estado"] == "paid":
                relleno = VERDE
            elif cuota["estado"] == "partial":
                relleno = AMBAR

            for columna, valor in enumerate(valores, start=1):
                celda = hoja.cell(row=fila, column=columna, value=valor)
                celda.border = Border(bottom=BORDE)
                if columna in (3, 4, 5):
                    celda.number_format = DINERO
                if columna in (1, 6, 7):
                    celda.alignment = Alignment(horizontal="center")
                if relleno:
                    celda.fill = PatternFill("solid", fgColor=relleno)
            fila += 1

        hoja.cell(row=fila, column=1, value="TOTAL").font = Font(bold=True, size=9)
        for columna, valor in ((3, sum(c["monto"] for c in bloque["cuotas"])),
                               (4, sum(c["pagado"] for c in bloque["cuotas"])),
                               (5, sum(c["saldo"] for c in bloque["cuotas"]))):
            celda = hoja.cell(row=fila, column=columna, value=valor)
            celda.font = Font(bold=True, size=9)
            celda.number_format = DINERO
        fila += 2

        # Pagos
        if bloque["pagos"]:
            fila = cabecera_tabla(hoja, fila, [
                "Fecha", "Monto", "Método", "Banco / nota", "Comprobante", "Registró", "",
            ])
            for pago in bloque["pagos"]:
                detalle = pago["banco"] or ""
                if pago["nota"]:
                    detalle = (detalle + " · " if detalle else "") + pago["nota"]

                valores = [
                    pago["fecha"], pago["monto"], texto_metodo(pago["metodo"]),
                    detalle[:60], pago["comprobante"] or "—", pago["usuario"] or "—",
                ]
                for columna, valor in enumerate(valores, start=1):
                    celda = hoja.cell(row=fila, column=columna, value=valor)
                    celda.border = Border(bottom=BORDE)
                    if columna == 2:
                        celda.number_format = DINERO
                fila += 1

            hoja.cell(row=fila, column=1, value="TOTAL").font = Font(bold=True, size=9)
            celda = hoja.cell(row=fila, column=2, value=sum(p["monto"] for p in bloque["pagos"]))
            celda.font = Font(bold=True, size=9)
            celda.number_format = DINERO
            hoja.cell(row=fila, column=3, value=f"{len(bloque['pagos'])} pago(s)").font = Font(
                size=9, italic=True
            )
            fila += 1
        else:
            hoja.cell(row=fila, column=1, value="Este crédito no tiene pagos registrados.").font = Font(
                size=9, italic=True, color="7F7F7F"
            )
            fila += 1

        fila += 1

    # Gestiones al final: es lo que el vendedor mira antes de llamar y anota después.
    bloque_gestiones(hoja, fila + 1, cuenta.get("gestiones") or [])

    hoja.freeze_panes = "A3"
    hoja.page_setup.orientation = "portrait"
    hoja.page_setup.fitToWidth = 1
    hoja.sheet_properties.pageSetUpPr.fitToPage = True

    return hoja


def main():
    if len(sys.argv) < 3:
        print("uso: customer_statement.py <datos.json> <salida.xlsx>", file=sys.stderr)
        return 1

    origen, destino = sys.argv[1], sys.argv[2]

    with open(origen, encoding="utf-8") as archivo:
        datos = json.load(archivo)

    libro = Workbook()
    libro.remove(libro.active)
    libro.generado = datos.get("generado", "")

    # El resumen va primero: es el índice del libro.
    hoja_resumen(libro, datos)

    for indice, cuenta in enumerate(datos["clientes"], start=1):
        hoja_cliente(libro, indice, cuenta)

    os.makedirs(os.path.dirname(destino) or ".", exist_ok=True)
    libro.save(destino)

    print(destino)
    return 0


if __name__ == "__main__":
    sys.exit(main())
