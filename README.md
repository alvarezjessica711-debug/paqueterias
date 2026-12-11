# Valle de San Remo

Sistema web para la gestión de paquetería del conjunto residencial Valle de San Remo.

## Descripción del proyecto

El proyecto corresponde a una aplicación Laravel para la gestión de paquetes del conjunto residencial. La documentación del repositorio conserva la estructura académica y la correspondencia original del documento del proyecto, sin reemplazar ni reinterpretar los nombres, roles ni funcionalidad de la tabla oficial del PDF.

La solución implementada utiliza Laravel y SQLite en el entorno local. La documentación académica se presenta por separado de la implementación verificada del código actual, sin modificar el código fuente ni la base de datos.

## 1. Documentación académica original

### 1.1 Requisitos funcionales originales

| Código | Nombre original | Funcionalidad original |
|---|---|---|
| RF-01 | Registrar paquetes | Registro de paquetes |
| RF-02 | Consultar y visualizar paquetes | Consulta y visualización de paquetes |
| RF-03 | Actualizar información y consultar historial | Actualización de información y revisión del historial |
| RF-04 | Registrar la entrega mediante código único | Confirmación de entrega por código único |
| RF-05 | Visualizar el listado de paquetes | Consulta del listado de paquetes |
| RF-06 | Administrar usuarios y roles | Administración de usuarios y roles |

### 1.2 Historias de usuario originales

| Código | Rol | Historia de usuario original |
|---|---|---|
| HU-01 | Vigilante | Registrar paquetes |
| HU-02 | Vigilante | Consultar listado de paquetes |
| HU-03 | Vigilante | Confirmar entrega mediante código único |
| HU-04 | Superadministrador | Modificar información de paquetes |
| HU-05 | Usuario autorizado | Consultar historial de modificaciones |
| HU-06 | Superadministrador | Crear y administrar usuarios y roles |
| HU-07 | Administrador | Consultar paquetes e información autorizada |
| HU-08 | Residente | Consultar sus paquetes |
| HU-09 | Residente | Registrar autorización para retirar paquetes |
| HU-10 | Vigilante | Consultar datos de la persona autorizada |

### 1.3 Casos de uso originales

Se conservan exactamente los seis casos de uso del documento académico original:

| Código | Nombre original | Descripción funcional original |
|---|---|---|
| CU-GP-001 | Registrar paquetes | Registrar paquetes |
| CU-GP-002 | Consultar y visualizar paquetes | Consultar y visualizar paquetes |
| CU-GP-003 | Actualizar información y consultar historial de modificaciones | Actualizar información y consultar historial de modificaciones |
| CU-GP-004 | Registrar la entrega mediante código único | Registrar la entrega mediante código único |
| CU-GP-005 | Visualizar el listado de paquetes | Visualizar el listado de paquetes |
| CU-GP-006 | Administrar usuarios y roles | Administrar usuarios y roles |

## 2. Implementación verificada en Laravel

Esta sección describe solo lo que puede verificarse directamente en el código actual del repositorio y no reemplaza la documentación académica original.

- En `routes/web.php` se definen grupos por rol mediante `Route::middleware('role:...')`.
- En `app/Http/Middleware/EnsureUserHasRole.php` se valida que el usuario autenticado esté dentro de los roles permitidos antes de continuar.
- En `app/Http/Controllers/PaqueteController.php` existen las operaciones de registro, edición, consulta, historial y entrega con código único.
- En `app/Http/Controllers/ConfiguracionController.php` se bloquea el acceso de administrador a la actualización de perfil y contraseña, y solo el superadministrador puede actualizar mensajes automáticos.
- En `app/Http/Controllers/PaqueteController.php` se registra auditoría de cambios con `registrarAuditoria()` y se almacenan valores anteriores y nuevos.

## 3. Observaciones para revisión

- La correspondencia académica se conserva exactamente con los códigos y nombres indicados por la tabla original entregada por el docente.
- Si el PDF presenta contradicciones entre actores, permisos o descripciones, se mantienen como observación para revisión y no se resuelven inventando una nueva versión de la documentación.
- Esta documentación no modifica código fuente, rutas, controladores, modelos, migraciones ni base de datos.
