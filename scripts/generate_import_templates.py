#!/usr/bin/env python3
"""Genera plantillas XLSX para carga masiva en admin Valtum."""
from datetime import date, datetime, time
from pathlib import Path

from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill, Border, Side
from openpyxl.utils import get_column_letter
from openpyxl.comments import Comment

OUT = Path(r"h:\Users\Jorge\proyectos\oportunalia\platform-backend\docs\plantillas-carga-masiva")
OUT.mkdir(parents=True, exist_ok=True)
# Si algún XLSX está abierto en Excel, escribir también a Descargas.
OUT_DOWNLOADS = Path.home() / "Downloads"

HEADER_FILL = PatternFill("solid", fgColor="1D2532")
HEADER_FONT = Font(color="FFFFFF", bold=True, name="Calibri", size=11)
EXAMPLE_FILL = PatternFill("solid", fgColor="F6F1E9")
NOTE_FILL = PatternFill("solid", fgColor="EEF2FF")
THIN = Border(
    left=Side(style="thin", color="D9DCE3"),
    right=Side(style="thin", color="D9DCE3"),
    top=Side(style="thin", color="D9DCE3"),
    bottom=Side(style="thin", color="D9DCE3"),
)

# Headers exactos (WithHeadingRow → slug → snake_case)
# Orden: referencia al inicio; referencia_activo al final (opcional, solo para reutilizar activo existente).
COMMON_HEADERS = [
    ("referencia", "Referencia interna de la inversión (puede llevar letras, p.ej. CESION0000001). Obligatorio recomendado."),
    ("referencia_cliente", "Referencia cliente / juzgado (opcional, puede llevar letras)."),
    ("nombre", "Título de la inversión (único). Obligatorio."),
    ("activo", "Nombre del activo. Si no existe, se crea con los datos de esta fila."),
    ("categoria", "Viviendas, Locales, Solares, Naves Industriales, Garajes, Trasteros, Oficinas, Rústica, etc."),
    ("provincia", "Nombre de provincia, p.ej. Madrid, Valencia, Málaga."),
    ("direccion", "Dirección del inmueble."),
    ("ciudad", "Ciudad / municipio."),
    ("area", "Superficie en m² (número)."),
    ("referencia_catastral", "Referencia catastral (opcional)."),
    ("lat", "Latitud (opcional)."),
    ("lng", "Longitud (opcional)."),
    ("fecha_inicio", "Fecha de inicio (celda fecha Excel)."),
    ("hora_inicio", "Hora de inicio (celda hora Excel)."),
    ("fecha_fin", "Fecha fin (no necesaria en NPL's)."),
    ("hora_fin", "Hora fin (no necesaria en NPL's)."),
    ("valor_tasacion", "Valor de tasación (€)."),
    ("precio_venta", "Precio de venta / salida (€)."),
    ("oferta_minima", "Oferta mínima (€)."),
    ("deposito", "Depósito / fianza (€)."),
    ("comision", "Comisión (% o importe según uso)."),
    ("descripcion", "Descripción comercial."),
    ("especificaciones_tecnicas", "Especificaciones técnicas."),
    ("documentacion", "Documentación / registro."),
    ("condiciones_especificas", "Condiciones específicas."),
]

NPL_EXTRA = [
    ("monto_deuda", "Monto de la deuda (€). Obligatorio en NPL's. Los descuentos se calculan solos."),
]

# Siempre al final: opcional, varias inversiones pueden compartir el mismo activo.
REF_ACTIVO_HEADER = (
    "referencia_activo",
    "OPCIONAL. Solo para reutilizar un activo ya existente por ID numérico. "
    "Varias inversiones pueden compartir el mismo activo. Déjelo vacío salvo ese caso.",
)

ACTIVES_HEADERS = [
    ("referencia", "ID numérico del activo (obligatorio)."),
    ("nombre", "Nombre del activo (obligatorio)."),
    ("categoria", "Viviendas, Locales, Solares, etc. (obligatorio)."),
    ("provincia", "Provincia (obligatorio)."),
    ("direccion", "Dirección."),
    ("ciudad", "Ciudad."),
    ("area", "m²."),
    ("referencia_catastral", "Catastro (opcional)."),
    ("lat", "Latitud (opcional)."),
    ("lng", "Longitud (opcional)."),
]


def style_header(ws, headers):
    for col, (name, tip) in enumerate(headers, 1):
        cell = ws.cell(1, col, name)
        cell.fill = HEADER_FILL
        cell.font = HEADER_FONT
        cell.alignment = Alignment(horizontal="center", wrap_text=True, vertical="center")
        cell.border = THIN
        cell.comment = Comment(tip, "Valtum")
        ws.column_dimensions[get_column_letter(col)].width = max(14, min(28, len(name) + 4))
    ws.row_dimensions[1].height = 28
    ws.freeze_panes = "A2"
    ws.auto_filter.ref = f"A1:{get_column_letter(len(headers))}1"


def add_example(ws, headers, values, row=2):
    for col, (name, _) in enumerate(headers, 1):
        cell = ws.cell(row, col, values.get(name))
        cell.fill = EXAMPLE_FILL
        cell.border = THIN
        cell.alignment = Alignment(wrap_text=True, vertical="top")
        if name.startswith("fecha"):
            cell.number_format = "DD/MM/YYYY"
        elif name.startswith("hora"):
            cell.number_format = "HH:MM:SS"


def add_instructions(wb, title, admin_path, type_label, notes):
    ws = wb.create_sheet("INSTRUCCIONES", 0)
    ws["A1"] = title
    ws["A1"].font = Font(bold=True, size=14, color="1D2532")
    ws.merge_cells("A1:B1")
    rows = [
        ("Dónde importar", f"Admin Valtum → {admin_path} → botón Importar (.xlsx)"),
        ("Tipo enviado", type_label),
        ("Estado al crear", "Borrador (revisar y publicar después)"),
        ("Fila 1", "Cabeceras: no renombrar. El importador usa estos nombres exactos."),
        ("Fila 2", "Ejemplo de muestra (borrar o sustituir por datos reales)."),
        ("Fechas/horas", "Usar celdas con formato fecha/hora de Excel (no texto)."),
        ("Activo", "Si el activo no existe, se crea con categoria/provincia/direccion de la misma fila."),
        ("referencia", "Primera columna: código interno (puede llevar letras). No confundir con referencia_activo."),
        ("referencia_activo", "Última columna: opcional. Solo ID numérico de activo existente para reutilizarlo."),
        ("Categorías", "Viviendas | Locales | Solares | Naves Industriales | Garajes | Trasteros | Oficinas | Rústica | …"),
        ("Duplicados", "Si ya existe una inversión con el mismo «nombre», esa fila se omite."),
    ] + [(f"Nota {i+1}", n) for i, n in enumerate(notes)]
    for i, (k, v) in enumerate(rows, 3):
        ws.cell(i, 1, k).font = Font(bold=True)
        ws.cell(i, 1).fill = NOTE_FILL
        ws.cell(i, 2, v)
        ws.cell(i, 2).alignment = Alignment(wrap_text=True)
    ws.column_dimensions["A"].width = 18
    ws.column_dimensions["B"].width = 90


def example_common(**extra):
    base = {
        "nombre": "Ejemplo piso en Chamberí",
        "activo": "Piso Chamberí ejemplo",
        "referencia_activo": None,
        "categoria": "Viviendas",
        "provincia": "Madrid",
        "direccion": "Calle Ejemplo 1",
        "ciudad": "Madrid",
        "area": 85,
        "referencia_catastral": "1234567VK47100A0001AA",
        "lat": 40.434,
        "lng": -3.704,
        "fecha_inicio": date(2026, 12, 1),
        "hora_inicio": time(10, 0, 0),
        "fecha_fin": date(2026, 12, 31),
        "hora_fin": time(18, 0, 0),
        "valor_tasacion": 250000,
        "precio_venta": 180000,
        "oferta_minima": 160000,
        "deposito": 5000,
        "comision": 5,
        "descripcion": "Descripción de ejemplo. Sustituir por el texto real.",
        "especificaciones_tecnicas": "85 m², 2 dormitorios, 1 baño.",
        "documentacion": "Nota simple disponible.",
        "condiciones_especificas": "Condiciones de ejemplo.",
        "referencia": "VAL-EJ-0001",
        "referencia_cliente": "REF-CLI-001",
    }
    base.update(extra)
    return base


def build_sale(filename, sheet_name, admin_path, type_label, notes, include_npl=False, example_extra=None):
    headers = list(COMMON_HEADERS)
    if include_npl:
        headers = headers + NPL_EXTRA
    headers = headers + [REF_ACTIVO_HEADER]
    wb = Workbook()
    ws = wb.active
    ws.title = sheet_name
    style_header(ws, headers)
    values = example_common(**(example_extra or {}))
    if include_npl:
        values.setdefault("monto_deuda", 120000)
        values["fecha_fin"] = None
        values["hora_fin"] = None
        values["nombre"] = "Ejemplo NPL con garantía vivienda"
        values["activo"] = "Garantía vivienda Alicante ejemplo"
        values["categoria"] = "Derechos de cobro y créditos"
        values["provincia"] = "Alicante"
        values["ciudad"] = "Alicante"
    add_example(ws, headers, values)
    add_instructions(wb, f"Plantilla carga masiva — {sheet_name}", admin_path, type_label, notes)
    for folder in (OUT, OUT_DOWNLOADS):
        path = folder / filename
        try:
            wb.save(path)
            print("wrote", path)
        except PermissionError:
            alt = folder / filename.replace(".xlsx", "_v2.xlsx")
            wb.save(alt)
            print("wrote", alt, "(original locked)")


def build_actives():
    wb = Workbook()
    ws = wb.active
    ws.title = "Activos"
    style_header(ws, ACTIVES_HEADERS)
    add_example(
        ws,
        ACTIVES_HEADERS,
        {
            "referencia": 10001,
            "nombre": "Piso Chamberí ejemplo",
            "categoria": "Viviendas",
            "provincia": "Madrid",
            "direccion": "Calle Ejemplo 1",
            "ciudad": "Madrid",
            "area": 85,
            "referencia_catastral": "1234567VK47100A0001AA",
            "lat": 40.434,
            "lng": -3.704,
        },
    )
    add_instructions(
        wb,
        "Plantilla carga masiva — Activos",
        "Categorías de Activos / import de activos (API activesImport)",
        "activesImport (sin type)",
        [
            "En el flujo actual de Ventas suele bastar el Excel de inversión (crea activo + venta).",
            "Use esta plantilla solo si necesita precargar activos por separado.",
            "«referencia» es el ID del activo; si ya existe, se actualiza.",
        ],
    )
    for folder in (OUT, OUT_DOWNLOADS):
        path = folder / "VALTUM_plantilla_activos.xlsx"
        try:
            wb.save(path)
            print("wrote", path)
        except PermissionError:
            alt = folder / "VALTUM_plantilla_activos_v2.xlsx"
            wb.save(alt)
            print("wrote", alt, "(original locked)")


def main():
    notes_common = [
        "Importar desde la pantalla correspondiente: el admin envía el «type» automáticamente.",
        "Puede dejar vacías columnas opcionales (lat, lng, referencia_activo, catastro…).",
        "Tras importar, revise en listado en estado Borrador antes de publicar.",
    ]
    build_sale(
        "VALTUM_plantilla_subastas.xlsx",
        "Subastas",
        "Gestión de inversiones → Subastas concursales",
        "subasta",
        notes_common,
    )
    build_sale(
        "VALTUM_plantilla_cesion_remate.xlsx",
        "Cesion remate",
        "Gestión de inversiones → Cesiones de remate",
        "cesion",
        notes_common,
    )
    build_sale(
        "VALTUM_plantilla_reos.xlsx",
        "REOs",
        "Gestión de inversiones → Reos Okupados",
        "reos okupados",
        notes_common,
    )
    build_sale(
        "VALTUM_plantilla_npls.xlsx",
        "NPLs",
        "Gestión de inversiones → NPL's",
        "npls",
        notes_common
        + [
            "Incluya monto_deuda. fecha_fin/hora_fin no son necesarias (el sistema pone fin lejano).",
            "Los % de descuento sobre tasación y deuda se calculan automáticamente.",
        ],
        include_npl=True,
    )
    build_actives()

    readme = OUT / "README.txt"
    readme.write_text(
        """Plantillas de carga masiva — Valtum Activos
========================================

Archivos:
- VALTUM_plantilla_subastas.xlsx       → Subastas concursales
- VALTUM_plantilla_cesion_remate.xlsx  → Cesión de remate
- VALTUM_plantilla_reos.xlsx           → REOs ocupados
- VALTUM_plantilla_npls.xlsx           → NPL's (incluye monto_deuda)
- VALTUM_plantilla_activos.xlsx        → Solo activos (uso avanzado)

Cómo usar:
1. Abra la plantilla del producto que corresponda.
2. Lea la hoja INSTRUCCIONES.
3. En la hoja de datos, sustituya la fila de ejemplo por sus filas reales.
4. No cambie los nombres de las columnas de la fila 1.
5. En el admin (https://valtumactivos.com/admin/) entre en el listado del producto
   y use Importar (.xlsx).

Notas:
- Un solo Excel crea/actualiza el activo y la inversión.
- «referencia» va al inicio (código interno, puede llevar letras).
- «referencia_activo» va al final y es opcional (ID numérico para reutilizar un activo;
  varias inversiones pueden compartir el mismo activo). Déjela vacía salvo ese caso.
- Las nuevas inversiones quedan en Borrador.
- Fechas y horas deben ir como celdas fecha/hora de Excel.
""",
        encoding="utf-8",
    )
    print("wrote", readme)
    print("OUT_DIR", OUT)


if __name__ == "__main__":
    main()
