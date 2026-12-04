# Guía de Laboratorio N° 06 — Gestión de Categorías, Proveedores, Lotes, Kardex y Libro de Control

## 1. Objetivo
Implementar los módulos logísticos y regulatorios del sistema de control de farmacia:
- Administración de **Categorías** (`RF05`) y **Proveedores** (`RF06`).
- Registro de ingreso de **Lotes** con ordenamiento FEFO (`RF07`), validación de fecha de vencimiento futura (`RN03`) y actualización atómica del **Kardex** (`movimientos_inventario`).
- Registro automático e inmutable en el **Libro de Control Oficial** (`libro_control`) para medicamentos controlados (`RN09`) y flujo de baja definitiva de lotes (`RF08`).

---

## 2. Arquitectura y Componentes Implementados

### 2.1. Modelos Eloquent (`app/Models/`)
- **`Categoria.php` y `Proveedor.php`**: Relaciones `hasMany` hacia `medicamentos` y `lotes` respectivamente, con validación de integridad referencial antes de eliminar.
- **`Lote.php`**: Vinculado a `medicamento`, `proveedor` y `movimientos` (`HasMany` hacia `MovimientoInventario`). Casteo de `fecha_vencimiento` (`date`) y `precio_compra` (`decimal:2`).
- **`MovimientoInventario.php`**: Registra cada operación de inventario (`ingreso`, `dispensacion`, `anulacion`, `baja`, `ajuste`) con usuario responsable y fecha exacta.
- **`LibroControl.php`**: Almacena los asientos oficiales correlativos por medicamento controlado (`correlativo`, `tipo`, `documento_respaldo`, `cantidad`, `saldo_resultante`, `usuario_id`).
- **`Medicamento.php`**: Incorporación del helper `esControlado()` que evalúa si `condicion_venta === 'controlado'` o si posee `lista_control_id`.

### 2.2. Validaciones (`app/Http/Requests/`)
- **`StoreCategoriaRequest` / `UpdateCategoriaRequest`**: Nombre único obligatorio y estado booleano.
- **`StoreProveedorRequest` / `UpdateProveedorRequest`**: RUC único de exactamente 11 dígitos (`digits:11`) y razón social obligatoria.
- **`StoreLoteRequest`**:
  - Unicidad compuesta `(medicamento_id, numero_lote)`.
  - Regla **RN03**: `fecha_vencimiento` con restricción `after:today`.
  - `cantidad_inicial >= 1`, `precio_compra >= 0` y comprobante de proveedor obligatorio.

### 2.3. Controladores y Transacciones Atómicas (`app/Http/Controllers/`)
- **`CategoriaController` y `ProveedorController`**: CRUD completo con búsqueda (`ilike`), paginación y bloqueo de eliminación si tienen registros dependientes.
- **`LoteController`**:
  - `index()`: Listado de lotes ordenado por **FEFO** (`orderBy('fecha_vencimiento', 'asc')`) con filtro por estado y buscador por lote/medicamento.
  - `store()`: Ejecuta `DB::transaction` con bloqueo pesimista (`lockForUpdate()`) para crear el lote vigente, insertar el movimiento `ingreso` en `movimientos_inventario` y, si `$medicamento->esControlado()`, generar automáticamente el asiento correlativo en `libro_control` (**RN09**).
  - `darDeBaja()`: Ejecuta `DB::transaction` para llevar `cantidad_actual` a `0`, cambiar estado a `baja`, registrar la salida en el Kardex y descontar el saldo en `libro_control` si aplica.
- **`LibroControlController`**: Consulta oficial filtrable por medicamento controlado y rango de fechas, ordenada por correlativo ascendente.

### 2.4. Control de Acceso por Roles (`routes/web.php`)
| Módulo / Acción | Administrador | Técnico en Farmacia | Consulta / Otros |
| :--- | :---: | :---: | :---: |
| Categorías y Proveedores (CRUD) | ✅ | ❌ | ❌ |
| Lotes — Ingreso y Baja (`create`, `store`, `baja`) | ✅ | ✅ | ❌ |
| Lotes — Consulta y Kardex (`index`, `show`) | ✅ | ✅ | ✅ |
| Libro de Control Oficial (`index`) | ✅ | ✅ | ✅ |

---

## 3. Casos de Prueba Verificados

| ID | Caso de Prueba | Regla / RF | Resultado Esperado | Estado |
| :--- | :--- | :---: | :--- | :---: |
| **CP-01** | Registro de categoría y proveedor con RUC válido (11 dígitos) | RF05, RF06 | Registro persistido en PostgreSQL y listado con conteo de relaciones. | ✅ Aprobado |
| **CP-02** | Validación de RUC inválido (menos o más de 11 dígitos) | RF06 | Formulario rechazado con mensaje de error de validación. | ✅ Aprobado |
| **CP-03** | Intento de eliminar categoría o proveedor con registros asociados | Integridad | Operación bloqueada con alerta sugiriendo desactivación. | ✅ Aprobado |
| **CP-04** | Ingreso de lote con fecha de vencimiento igual o anterior a hoy | RN03 | Validación `after:today` rechaza el registro antes de abrir transacción. | ✅ Aprobado |
| **CP-05** | Ingreso de lote de medicamento de venta libre / receta | RF07 | Crea lote `vigente` (`cantidad_actual = cantidad_inicial`) y registra `ingreso` en `movimientos_inventario` sin alterar `libro_control`. | ✅ Aprobado |
| **CP-06** | Ingreso de lote de medicamento controlado | RN09 | Crea lote, registra Kardex y genera asiento `#0001` (o siguiente correlativo) en `libro_control` sumando al saldo resultante. | ✅ Aprobado |
| **CP-07** | Baja definitiva de lote con stock disponible | RF08, RN09 | Stock pasa a `0`, estado `baja`, movimiento `baja` en Kardex y asiento de descuento en `libro_control` (si es controlado). | ✅ Aprobado |
| **CP-08** | Restricción de acceso a creación/baja de lotes para rol sin permisos | RBAC | Middleware `rol:administrador,tecnico_farmacia` deniega la acción (`403`). | ✅ Aprobado |

---

## 4. Control de Versiones (Git)
- `feat: agrega CRUD de categorias y proveedores (RF05, RF06)`
- `feat: completa modulo de lotes, kardex y libro de control (Guia 06)`