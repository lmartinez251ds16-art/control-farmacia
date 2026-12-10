# Guía de Laboratorio N° 07 — Módulo de Dispensaciones, Asignación FEFO y Anulaciones

## 1. Objetivo
Implementar el flujo transaccional completo de dispensación de medicamentos en farmacia:
- Registro de dispensaciones multi-ítem (`dispensaciones`, `dispensacion_detalle`, `dispensacion_lote`).
- Validación condicional de **Receta Médica** (`receta`) y **Receta Especial** (`controlado`) con datos del prescriptor y del paciente.
- Descuento automático de stock aplicando estrictamente la política **FEFO** (First-Expired-First-Out) sobre lotes vigentes no vencidos, actualizando en cascada el **Kardex** (`movimientos_inventario`) y el **Libro de Control Oficial** (`libro_control`).
- Flujo de **anulación** autorizado con restitución exacta de stock por lote, registro en Kardex y generación de **contra-asiento** correlativo en el Libro de Control.

---

## 2. Arquitectura y Componentes Implementados

### 2.1. Modelos Eloquent (`app/Models/`)
- **`Dispensacion.php`**: Cabecera de atención vinculada a `cliente`, `usuario` (quien atiende), `autorizador` (quien autoriza anulación) y `detalles` (`HasMany` hacia `DispensacionDetalle`).
- **`DispensacionDetalle.php`**: Líneas de medicamentos dispensados con `cantidad`, `precio_unitario`, propiedad calculada `subtotal` y relación `lotesAsignados` (`HasMany` hacia `DispensacionLote`).
- **`DispensacionLote.php`**: Tabla puente de trazabilidad exacta que vincula cada detalle con los lotes específicos descontados (`detalle_id`, `lote_id`, `cantidad`).

### 2.2. Validación de Reglas de Negocio (`app/Http/Requests/StoreDispensacionRequest.php`)
- **Ítems únicos y positivos**: Al menos 1 medicamento sin duplicados (`distinct`) y `cantidad >= 1`.
- **Receta Médica (`receta` / `controlado`)**: Si al menos un medicamento requiere receta, exige `numero_receta`, `fecha_receta` (`before_or_equal:today`), `medico_nombre` y `medico_cmp`.
- **Receta Especial (`controlado`)**: Si incluye estupefacientes o psicotrópicos (`esControlado()`), exige además `receta_especial_numero`, `paciente_dni` (`digits:8`) y `paciente_nombres`.

### 2.3. Controlador Transaccional (`app/Http/Controllers/DispensacionController.php`)
- **`store()`**: Ejecuta `DB::transaction` con bloqueo pesimista (`lockForUpdate()`):
  1. Consulta lotes vigentes (`estado = 'vigente'`, `cantidad_actual > 0`, `fecha_vencimiento > today`) ordenados por `fecha_vencimiento ASC, id ASC`.
  2. Valida stock agregado suficiente; si no alcanza, revierte con `ValidationException`.
  3. Descuenta lote por lote en orden FEFO, registra `dispensacion_lote` y crea un movimiento `dispensacion` por cada lote afectado en `movimientos_inventario`.
  4. Para medicamentos controlados, inserta el asiento correlativo de `salida` en `libro_control` actualizando `saldo_resultante`.
- **`anular()`**: Restringe la acción al rol `administrador`, restituye las cantidades exactas a cada lote original (`increment`), registra el movimiento `anulacion` en el Kardex y genera un asiento `contra-asiento` en `libro_control` enlazado mediante `asiento_referencia_id`.

### 2.4. Control de Acceso por Roles (`routes/web.php`)
| Acción / Ruta | Administrador | Técnico en Farmacia | Consulta / Otros |
| :--- | :---: | :---: | :---: |
| Registrar dispensación (`create`, `store`) | ✅ | ✅ | ❌ |
| Consultar historial y detalle (`index`, `show`) | ✅ | ✅ | ✅ |
| Anular dispensación (`dispensaciones.anular`) | ✅ | ❌ | ❌ |

---

## 3. Casos de Prueba Verificados

| ID | Caso de Prueba | Regla / RF | Resultado Esperado | Estado |
| :--- | :--- | :---: | :--- | :---: |
| **CP-01** | Dispensación de medicamento de venta libre sin receta | RF09 | Registro exitoso con cálculo automático de `total`, descuento de lote y movimiento `dispensacion` en Kardex. | ✅ Aprobado |
| **CP-02** | Intento de dispensar medicamento con receta omitiendo datos del médico | RN04 | Formulario rechazado indicando obligatoriedad de N° receta, fecha, médico y CMP. | ✅ Aprobado |
| **CP-03** | Intento de dispensar medicamento controlado sin receta especial o DNI válido | RN05 | Formulario rechazado exigiendo N° receta especial, DNI (8 dígitos) y nombres del paciente. | ✅ Aprobado |
| **CP-04** | Dispensación cuya cantidad supera el stock del primer lote disponible | FEFO | Sistema toma el saldo completo del lote más próximo a vencer y completa el resto con el siguiente lote vigente, registrando ambos en `dispensacion_lote` y Kardex. | ✅ Aprobado |
| **CP-05** | Intento de dispensar cantidad mayor al stock vigente total | Stock | Transacción abortada con mensaje de stock insuficiente sin alterar saldos. | ✅ Aprobado |
| **CP-06** | Dispensación de medicamento controlado | RN09 | Genera asiento correlativo de `salida` en `libro_control` descontando `saldo_resultante`. | ✅ Aprobado |
| **CP-07** | Anulación de dispensación registrada por Administrador | RF10, RN09 | Estado cambia a `anulada`, stock regresa a los lotes exactos, Kardex registra `anulacion` y `libro_control` genera `contra-asiento` referenciando el asiento de salida. | ✅ Aprobado |
| **CP-08** | Intento de anulación por usuario sin rol Administrador | RBAC | Acceso denegado (`403 Forbidden`). | ✅ Aprobado |

---

## 4. Control de Versiones (Git)
- `feat: implementa modulo de dispensaciones FEFO, recetas y anulacion con contra-asiento (Guia 07)`