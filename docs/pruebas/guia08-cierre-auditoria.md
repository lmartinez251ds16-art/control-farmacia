# Guía de Laboratorio N° 08 — Balances Trimestrales, Configuración, Auditoría y Panel de Alertas

## 1. Objetivo
Completar el cierre regulatorio y operativo del sistema de control de farmacia implementando:
- Consolidación automática de **Balances Trimestrales** (`balances_trimestrales`) para estupefacientes y psicotrópicos a partir de los asientos del Libro de Control (`libro_control`).
- Gestión de **Configuración del Establecimiento** (`configuraciones` con clave primaria textual) para parámetros institucionales y umbral de alertas de vencimiento.
- **Bitácora de Auditoría** (`auditoria`) con almacenamiento estructurado en columna `jsonb` de PostgreSQL para trazabilidad de acciones críticas.
- **Panel de Control y Alertas en Inicio** (`/`), mostrando indicadores diarios, alertas de vencimiento próximo y medicamentos bajo stock mínimo.

---

## 2. Arquitectura y Componentes Implementados

### 2.1. Modelos Eloquent (`app/Models/`)
- **`BalanceTrimestral.php`**: Consolida `saldo_inicial`, `ingresos`, `salidas`, `ajustes` y `saldo_final` por `(medicamento_id, anio, trimestre)` con relación al medicamento controlado y al usuario generador.
- **`Configuracion.php`**: Modelo clave-valor (`clave` string PK sin autoincremento) con métodos auxiliares `Configuracion::obtener()` y `Configuracion::guardar()`.
- **`Auditoria.php`**: Registra `user_id`, `accion`, `entidad`, `entidad_id`, `detalle` (cast `array` sobre `jsonb`) y `fecha`, exponiendo el método estático `Auditoria::registrar()`.

### 2.2. Controladores (`app/Http/Controllers/`)
- **`BalanceTrimestralController.php`**:
  - `index()`: Consulta los balances consolidados filtrados por año y trimestre (T1 a T4).
  - `generar()`: Ejecuta dentro de `DB::transaction` el cálculo por medicamento controlado a partir de `libro_control` (`saldo_inicial` previo al trimestre + `ingresos` - `salidas` + `ajustes` netos de contra-asientos y bajas), persistiendo con `updateOrCreate` y dejando huella en `auditoria`.
- **`ConfiguracionController.php`**: Valida y actualiza los 6 parámetros institucionales (`nombre_farmacia`, `ruc_farmacia`, `direccion_farmacia`, `quimico_regente`, `cqfp_regente`, `dias_alerta_vencimiento`) y registra el evento en `auditoria`.
- **`AuditoriaController.php`**: Lista de forma paginada los eventos de auditoría con filtros por `accion` y `entidad`.

### 2.3. Control de Acceso por Roles (`routes/web.php`)
| Acción / Ruta | Administrador | Técnico en Farmacia | Almacenero |
| :--- | :---: | :---: | :---: |
| Panel de Inicio y Alertas (`/`) | ✅ | ✅ | ✅ |
| Consultar Balances Trimestrales (`balances.index`) | ✅ | ✅ | ✅ |
| Generar / Recalcular Balance (`balances.generar`) | ✅ | ❌ | ❌ |
| Configuración del Establecimiento (`configuracion.*`) | ✅ | ❌ | ❌ |
| Bitácora de Auditoría (`auditoria.index`) | ✅ | ❌ | ❌ |

---

## 3. Casos de Prueba Verificados

| ID | Caso de Prueba | Módulo / RF | Resultado Esperado | Estado |
| :--- | :--- | :---: | :--- | :---: |
| **CP-01** | Actualización de datos del establecimiento en `/configuracion` | Configuración | Parámetros guardados en tabla `configuraciones`, reflejo inmediato del nombre y umbral de días en `/` y evento `actualizar_configuracion` en `/auditoria`. | ✅ Aprobado |
| **CP-02** | Validación de RUC distinto de 11 dígitos en `/configuracion` | Validación | Formulario rechazado con mensaje de error de longitud exacta (`digits:11`). | ✅ Aprobado |
| **CP-03** | Generación de Balance Trimestral (T4 - 2026) en `/balances` | Balances | Cálculo exacto de `saldo_inicial + ingresos - salidas + ajustes = saldo_final` para cada medicamento controlado y registro `generar_balance` en `/auditoria`. | ✅ Aprobado |
| **CP-04** | Recálculo idempotente del mismo trimestre (`T4 - 2026`) | Integridad BD | Actualiza los registros existentes sin duplicar filas gracias a la restricción única `(medicamento_id, anio, trimestre)`. | ✅ Aprobado |
| **CP-05** | Visualización de alertas en Panel de Inicio (`/`) | Alertas | Muestra conteo de dispensaciones del día, lotes vigentes con vencimiento `<= dias_alerta_vencimiento` y medicamentos activos con `stock_vigente <= stock_minimo`. | ✅ Aprobado |
| **CP-06** | Intento de acceso a `/configuracion`, `/auditoria` o `POST /balances/generar` por Técnico/Almacenero | RBAC | Acceso denegado (`403 Forbidden`). | ✅ Aprobado |

---

## 4. Control de Versiones (Git)
- `feat: implementa balances trimestrales, configuracion, auditoria y alertas de inicio (Guia 08)`