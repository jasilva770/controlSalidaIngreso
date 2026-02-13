# 📋 Documentación de Requisitos  
## Sistema de Registro de Ingreso y Salida para Empresas  

**Versión:** 1.0  
**Fecha:** 13 de febrero de 2026  
**Arquitectura:** MVC (Modelo-Vista-Controlador)  
**Tecnologías:** HTML, CSS, JavaScript, PHP, MySQL  

---

## 🔍 Visión General

El sistema permite registrar de forma automática y segura los **ingresos y salidas** del personal de una empresa mediante la digitación de su **número de cédula** en una interfaz pública. Los **administradores** acceden a un **panel privado** para gestionar empleados, generar reportes detallados en PDF con gráficos y configurar parámetros del sistema. Toda la lógica de negocio reside en la **base de datos MySQL**, implementada mediante **procedimientos almacenados (SP)** y **disparadores (triggers)**.

---

## ✅ Requisitos Funcionales

### 1. **Registro Público de Asistencia**
- El empleado ingresa únicamente su **número de cédula** en una pantalla táctil o kiosco.
- El sistema **automáticamente determina** si se trata de un **ingreso** o una **salida**:
  - Si no hay registro de ingreso ese día → registra **ingreso**.
  - Si ya existe un ingreso sin salida ese día → registra **salida**.
- Soporta **jornadas que cruzan medianoche** (ej: 22:00–06:00).
- Maneja excepciones:
  - Olvido de salida → cierra jornada a medianoche al día siguiente.
  - Doble registro → evita duplicados mediante bloqueo por cédula + fecha.
  - Cédula no registrada → muestra mensaje de error.
- Feedback visual inmediato con colores:
  - ✅ Verde: registro exitoso
  - 🔴 Rojo: error
  - ⏱️ Amarillo: acción completada

### 2. **Autenticación de Administradores**
- Solo los administradores acceden al **portal de login** (usuario/contraseña).
- Roles de usuario admin:
  - `superadmin`: acceso total
  - `editor`: gestión de empleados y reportes
  - `lector`: solo visualización de reportes
- Contraseñas almacenadas con `password_hash()` en PHP.

### 3. **Gestión de Empleados**
Cada empleado debe tener:
- Cédula (ID único)
- Nombre completo
- Teléfono
- Cargo
- Horario laboral semanal **estructurado por día** (formato JSON o tabla relacional)

#### Operaciones:
- Crear, editar, desactivar (no eliminar físicamente)
- Carga masiva mediante **archivo Excel (.xlsx)**
- Descarga de **plantilla Excel estándar** desde el panel admin
- Validación automática de duplicados y campos obligatorios

### 4. **Procedimientos Almacenados (SP) – Lógica Central**
Todo el procesamiento crítico se ejecuta en la base de datos:

| Procedimiento | Descripción |
|--------------|-------------|
| `sp_registrar_asistencia(cedula)` | Registra ingreso/salida según estado actual |
| `sp_crear_empleado(...)` | Inserta nuevo empleado con validación |
| `sp_actualizar_empleado(...)` | Modifica datos del empleado |
| `sp_desactivar_empleado(cedula)` | Marca como inactivo |
| `sp_importar_empleado(...)` | Procesa fila de Excel con manejo de errores |
| `sp_crear_usuario_admin(...)` | Crea cuenta de administrador |
| `sp_generar_reporte_asistencia(fecha_ini, fecha_fin, cedula?)` | Devuelve datos listos para reporte |
| `sp_generar_plantilla_excel()` | Retorna estructura de plantilla |

### 5. **Disparadores (Triggers) – Automatización**
Se activan tras operaciones en tablas clave:

| Trigger | Acción |
|--------|--------|
| `trg_after_registro_insert_update` | Calcula horas trabajadas, retraso y actualiza `reporte_diario_empleado` |
| `trg_after_registro_insert_update` | Registra entrada en `log_auditoria` (acción, cédula, IP, fecha/hora) |
| `trg_after_usuario_admin_update` | Audita cambios en cuentas de administrador |

### 6. **Generación de Reportes**
Los administradores filtran por:
- Rango de fechas (obligatorio)
- Empleado específico (opcional)

#### Contenido del Reporte PDF:
- **Portada**: nombre empresa, título, fecha generación
- **Resumen general**: 
  - Total empleados evaluados
  - Promedio horas/día
  - % puntualidad global
  - Total retrasos acumulados
- **Tabla por empleado**:
  | Nombre | Días Trab. | Horas Tot. | Retraso Tot. | Ausencias |
- **Gráficos**:
  1. Barras horizontales: horas trabajadas por empleado
  2. Líneas: evolución diaria de retrasos (últimos 15 días)
  3. Circular: distribución de estados (Puntual / Retraso / Ausente)

### 7. **Dashboard de Administración**
Interfaz completa con:

#### a) **Resumen Ejecutivo (KPIs)**
- Total empleados registrados
- Empleados presentes hoy
- Empleados con retraso hoy
- Jornadas incompletas (ingreso sin salida)

#### b) **Monitor en Vivo**
- Últimos 20 registros con actualización automática (cada 10s)
- Columnas: Nombre, Cédula, Hora, Tipo, Estado

#### c) **Módulos**
- Gestión de empleados (CRUD + Excel)
- Gestión de usuarios admin (roles, historial)
- Generador de reportes (vista previa interactiva + exportar)
- Configuración del sistema

#### d) **Configuración del Sistema**
Parámetros editables:
- `tolerancia_minutos` (ej: 15)
- `hora_salida_forzada` (ej: 23:59)
- Activar/desactivar registro fuera de horario

---

## 🛡️ Requisitos No Funcionales

### 1. **Arquitectura y Tecnologías**
- **Frontend**: HTML5, CSS3, JavaScript (Chart.js vía CDN)
- **Backend**: PHP 8+ nativo (sin frameworks), arquitectura MVC estricta
- **Base de datos**: MySQL 8.0+
- **PDF**: TCPDF
- **Excel**: PhpSpreadsheet (solo para plantilla y errores)

### 2. **Seguridad**
- Usuarios PHP conectan a MySQL con permisos **solo para ejecutar SP** (sin acceso directo a tablas)
- Validación y saneamiento de entradas en PHP
- Protección contra XSS e inyección SQL
- Auditoría completa en `log_auditoria` con IP de origen

### 3. **Rendimiento**
- Registro de asistencia: < 1 segundo
- Reportes (hasta 100 empleados, 30 días): < 5 segundos
- Índices en: `registros(cedula, fecha)`, `registros(fecha)`
- Tablas de reporte precalculadas por triggers

### 4. **Usabilidad**
- Interfaz pública: teclado numérico virtual, fuente grande, retroalimentación clara
- Dashboard admin: diseño responsive, menú lateral, tarjetas visuales con colores (verde/rojo/amarillo)
- Plantilla Excel intuitiva con ejemplo

### 5. **Mantenibilidad**
- Código PHP organizado en: `models/`, `views/`, `controllers/`, `libs/`
- SP y triggers documentados con comentarios SQL
- Archivo `README.md` con instrucciones de instalación y estructura

### 6. **Escalabilidad y Preparación Futura**
- Campo `justificacion` en tabla `registros` (NULL por defecto) para futuras justificaciones
- Soporte para particionamiento mensual en `registros` (>100k registros/año)
- Horarios definidos por día (no como texto libre)

### 7. **Confiabilidad**
- Transacciones en SP críticos (`START TRANSACTION`, `COMMIT`, `ROLLBACK`)
- Validación de integridad referencial en triggers
- Pruebas unitarias para escenarios clave:
  - Jornada nocturna
  - Olvido de salida
  - Doble registro
  - Empleado inexistente

---

## 🗃️ Estructura de la Base de Datos (Resumen)

### Tablas Principales
- `empleados`: cedula (PK), nombre, telefono, cargo, horario_semanal (JSON), activo
- `registros`: id (PK), cedula (FK), fecha, hora_ingreso, hora_salida, justificacion
- `reporte_diario_empleado`: cedula, fecha, horas_trabajadas, minutos_retraso, estado
- `usuarios_admin`: id (PK), usuario, contrasena_hash, rol
- `log_auditoria`: id, accion, cedula_afectada, ip_origen, fecha_hora, tipo
- `configuracion_sistema`: parametro, valor (ej: "tolerancia_minutos", "15")
- `errores_importacion`: id, cedula, error, fecha
