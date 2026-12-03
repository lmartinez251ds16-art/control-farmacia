# Pruebas de Autenticación, Roles y Usuarios — Guía N° 05

**Sistema:** Sistema Web de Control de Farmacia  
**Módulo:** Autenticación, Control de Acceso (RF04) y Gestión de Usuarios (RF03)  

## Matriz de Casos de Prueba

| ID | Caso de Prueba | Entrada / Acción | Resultado Esperado | Estado |
| :--- | :--- | :--- | :--- | :--- |
| **CP-01** | Bloqueo de rutas sin sesión | Acceder a `/medicamentos` o `/usuarios` sin iniciar sesión. | Redirección automática a `/login`. | Aprobado |
| **CP-02** | Inicio de sesión exitoso y redirección `intended` | Ingresar credenciales válidas (`regente@farmacia.test`) tras intentar abrir una ruta protegida. | Acceso concedido y redirección a la URL solicitada originalmente. | Aprobado |
| **CP-03** | Protección contra fuerza bruta (`throttle:5,1`) | Realizar 6 intentos fallidos consecutivos en `/login`. | Bloqueo temporal con pantalla HTTP **429 · Too Many Requests**. | Aprobado |
| **CP-04** | Acceso de cuenta inactiva | Intentar iniciar sesión con un usuario cuyo campo `activo` es `false`. | Inicio de sesión rechazado con mensaje de cuenta desactivada. | Aprobado |
| **CP-05** | Control de acceso por rol (RF04) | Iniciar sesión como `tecnico@farmacia.test` e intentar abrir `/medicamentos/create` o `/usuarios`. | Botones ocultos en la vista y respuesta HTTP **403 · Acceso denegado** en el servidor. | Aprobado |
| **CP-06** | Validación de DNI de 8 dígitos (RN01) | Registrar un usuario nuevo ingresando un DNI de 7 dígitos o duplicado. | Formulario rechazado con error de validación específico en el campo `dni`. | Aprobado |
| **CP-07** | Restricción de Permiso de Regente (RN08) | Asignar `permiso_regente` a un usuario con rol `almacenero` o `tecnico_farmacia`. | El sistema ignora el check y guarda `permiso_regente = false`. | Aprobado |
| **CP-08** | Autoprotección de cuenta del administrador | Editar o intentar eliminar la sesión activa (`Q.F. Carlos Mendoza`). | Selector de rol bloqueado, cuenta activa forzada y botón Eliminar oculto. | Aprobado |