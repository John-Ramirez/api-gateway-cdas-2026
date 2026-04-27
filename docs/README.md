# Documentación API CDAS

## 👥 ¿A quién está dirigida esta documentación?

Puedes elegir según tu perfil:

| Perfil | Descripción | Acceso |
|--------|-------------|--------|
| **Proveedores de software** | Empresas o desarrolladores que integran sus sistemas con la API CDAS para enviar datos de vehículos y emisiones. | [Ver documentación técnica ↓](#-documentación-para-proveedores-de-software) |
| **Sedes de Centros de Diagnóstico Automotor (CDA)** | Sedes de CDAs que necesitan registrar o actualizar acceso en SIIFMO y consultar información en la plataforma. | [Guía para sedes CDA →](./sedes-cda-siifmo.md) |

---

## 📚 Documentación para proveedores de software

Esta sección contiene la documentación técnica del proyecto API CDAS (Control de Emisiones y Calidad del Aire) para integradores y proveedores de software.

### Documentación Principal

- **[Stack Tecnológico](./stack-tecnologico.md)** - Tecnologías, frameworks y herramientas utilizadas
- **[Funcionamiento de la API](./funcionamiento-api.md)** - Arquitectura y funcionamiento general
- **[Endpoints](./endpoints.md)** - Documentación completa de todos los endpoints disponibles
- **[Autenticación](./autenticacion.md)** - Sistema de autenticación OAuth 2.0 y gestión de tokens
- **[Estructura del Proyecto](./estructura-proyecto.md)** - Organización de archivos y directorios
- **[Instalación y Configuración](./instalacion-configuracion.md)** - Guía de instalación y configuración

### Reportes

- **[Estado del Servidor](./reportes/estado-servidor.md)** - Reporte de estado actual del servidor y servicios
- **[Resumen Ejecutivo](./reportes/resumen-ejecutivo.md)** - Resumen del proyecto y estadísticas
- **[Reporte de Actividades](./reportes/reporte-actividades.md)** - Historial de desarrollo y commits

---

## 🚀 Inicio Rápido

### Obtener Token de Acceso

```bash
POST https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials&client_id=TU_CLIENT_ID&client_secret=TU_CLIENT_SECRET
```

### Ejemplo de Uso

```bash
# Obtener token
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/oauth/token" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "grant_type=client_credentials&client_id=12&client_secret=TU_SECRET"

# Usar token para gestionar vehículo
curl -X POST "https://dev-api-gateway.ambientebogota.gov.co/api-cdas/public/api/gestionarVehiculo" \
  -H "Authorization: Bearer TU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"data": {...}}'
```

---

## 📖 Información General

**Proyecto:** API CDAS (Control de Emisiones y Calidad del Aire)  
**Framework:** Laravel 12.37.0  
**PHP:** 8.4.14  
**Base de Datos:** PostgreSQL  
**Autenticación:** OAuth 2.0 (Laravel Passport)

---

## 🔗 Enlaces Útiles

- [Documentación de Laravel](https://laravel.com/docs)
- [Laravel Passport](https://laravel.com/docs/passport)
- [OAuth 2.0 Specification](https://oauth.net/2/)

---

**Última actualización:** Febrero 2026
