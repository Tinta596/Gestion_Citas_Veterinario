# Endpoints de la API

Las rutas protegidas usan `Authorization: Bearer <access_token>`. `POST /api/login` responde con `access_token`, `expires_in`, `expires_at` y `usuario`. El token dura 3600 segundos por defecto; configura `JWT_TTL_SECONDS` (60–86400) en `Backend/.env`. Cinco fallos de acceso para el mismo correo e IP bloquean el login por 15 minutos (`429`, encabezado `Retry-After`). Ejecuta una vez `Backend/Database/seguridad.sql` en MySQL.

Las rutas están registradas en `Backend/index.php`. Los ejemplos usan JSON; envía `Content-Type: application/json` en las solicitudes con cuerpo.

Reemplaza `{id}`, `{idConsulta}` y otros parámetros entre llaves por IDs reales.

## Autenticación

| Método y ruta | Acceso | Cuerpo |
|---|---|---|
| `POST /api/login` | Público | `{"email":"admin@clinica.com","password":"Prueba123"}`; devuelve JWT y datos del usuario |
| `POST /api/registro` | Público | `{"nombre":"Ana Pérez","email":"ana@example.com","telefono":"3001234567","password":"Prueba123"}` |
| `GET /api/yo` | JWT válido | Sin cuerpo |
| `POST /api/logout` | JWT válido | Sin cuerpo; el frontend elimina el token |

## Clientes

Todas estas rutas requieren rol `ADMIN`.

| Método y ruta | Cuerpo |
|---|---|
| `GET /api/clientes` | Sin cuerpo |
| `GET /api/clientes/{id}` | Sin cuerpo |
| `POST /api/clientes` | Ver JSON de cliente abajo |
| `PUT /api/clientes/{id}` | Ver JSON de cliente abajo |
| `PATCH /api/clientes/{id}/estado` | `{"IsActivo":true}` |

JSON de cliente:

```json
{
  "Nombre": "Ana Pérez",
  "Email": "ana@example.com",
  "Telefono": "3001234567",
  "Password_Hash": "Prueba123"
}
```

`Password_Hash` debe contener la contraseña sin hashear. El controller valida este campo también al actualizar un cliente.

## Mascotas

Requieren sesión iniciada. Las operaciones usan el ID del usuario autenticado.

| Método y ruta | Cuerpo |
|---|---|
| `GET /api/mascotas` | Sin cuerpo |
| `GET /api/mascotas/{id}` | Sin cuerpo |
| `POST /api/mascotas` | Ver JSON de mascota abajo |
| `PUT /api/mascotas/{id}` | Ver JSON de mascota abajo |

JSON de mascota:

```json
{
  "Nombre_mascota": "Luna",
  "nombre_mascota": "Luna",
  "especie": "Perro",
  "raza": "Criollo",
  "sexo": "Masculino",
  "fechaNacimiento": "2022-05-10",
  "peso": 12.5
}
```

**Pendiente:** el controller convierte `sexo` a mayúsculas antes de compararlo con el enum, cuyos valores son `Masculino` y `Feminino`. Por eso el valor del ejemplo no pasa actualmente la validación. También se envían ambas variantes de `Nombre_mascota` porque el controller comprueba una clave y lee la otra.

## Citas

| Método y ruta | Acceso | Cuerpo |
|---|---|---|
| `POST /api/citas` | `CLIENTE` | JSON de cita |
| `GET /api/citas` | Sesión iniciada; lista propia para cliente/veterinario y todas para ADMIN | Sin cuerpo |
| `GET /api/citas/{id}` | Sesión iniciada; solo dueño, veterinario asignado o ADMIN | Sin cuerpo |
| `PATCH /api/citas/{id}/veterinario` | `ADMIN` | `{"IdVeterinario":2}` |
| `PATCH /api/citas/{id}/estado` | Sesión iniciada; el service valida rol y propiedad | `{"EstadoCita":"CANCELADA"}` |

JSON para crear una cita:

```json
{
  "IdMascota": 1,
  "IdServicio": 1,
  "FechaHora": "2027-01-15T10:30:00",
  "Motivo": "Control general"
}
```

`IdVeterinario` se puede incluir al crear la cita si se desea solicitar un veterinario específico. Los estados válidos son `PENDIENTE`, `CONFIRMADA`, `ATENDIDA` y `CANCELADA`; el servidor asigna `PENDIENTE` al crearla.

## Servicios

El catálogo activo y la consulta individual son públicos. Las demás rutas requieren rol `ADMIN`.

| Método y ruta | Acceso | Cuerpo |
|---|---|---|
| `GET /api/servicios` | Público | Sin cuerpo |
| `GET /api/servicios/{id}` | Público | Sin cuerpo |
| `GET /api/servicios/todos` | `ADMIN` | Sin cuerpo |
| `POST /api/servicios` | `ADMIN` | JSON de servicio |
| `PUT /api/servicios/{id}` | `ADMIN` | JSON de servicio |
| `PATCH /api/servicios/{id}/estado` | `ADMIN` | `{"IsActivo":true}` |
| `PATCH /api/servicios/{id}/precio` | `ADMIN` | `{"Precio":50000}` |

JSON de servicio:

```json
{
  "Nombre": "Consulta general",
  "Descripcion": "Revisión veterinaria",
  "DuracionServicio": "00:30",
  "Precio": 45000,
  "IsActivo": true
}
```

## Recetas

Requieren rol `VETERINARIO` o `ADMIN`.

| Método y ruta | Cuerpo |
|---|---|
| `POST /api/recetas` | JSON de receta |
| `GET /api/recetas/{id}` | Sin cuerpo |
| `GET /api/recetas/mascota/{idMascota}` | Sin cuerpo |
| `PUT /api/recetas/{id}` | `{"Indicaciones":"Administrar después de comer"}` |
| `PATCH /api/recetas/{id}/cancelar` | `{"MotivoCancelacion":"El tratamiento ya no es necesario"}` |

JSON de receta:

```json
{
  "ConsultaId": 1,
  "Indicaciones": "Administrar después de comer",
  "Detalles": [
    {
      "Medicamento": "Medicamento de prueba",
      "DosisCantidad": 1,
      "DosisUnidad": "TABLETA",
      "FrecuenciaHoras": 12,
      "DuracionDias": 5
    }
  ]
}
```

## Detalles de receta

La consulta de detalles requiere sesión y comprueba acceso a la receta. Las operaciones de escritura requieren `VETERINARIO` o `ADMIN`.

| Método y ruta | Cuerpo |
|---|---|
| `GET /api/recetas/{idReceta}/detalles` | Sin cuerpo |
| `POST /api/recetas/detalles` | JSON de detalle de receta |
| `PUT /api/recetas/detalles/{id}` | JSON de detalle; `RecetaId` se puede omitir |
| `PATCH /api/recetas/detalles/{id}/suspender` | `{"MotivoSuspension":"Presentó una reacción al medicamento"}` |

JSON de detalle de receta:

```json
{
  "RecetaId": 1,
  "Medicamento": "Medicamento de prueba",
  "DosisCantidad": 1,
  "DosisUnidad": "TABLETA",
  "FrecuenciaHoras": 12,
  "DuracionDias": 5
}
```

Unidades válidas: `ML`, `MG`, `TABLETA`.

## Facturas

Crear, pagar y anular requieren `ADMIN`. Consultar y listar requieren sesión; el service restringe la lectura de clientes a sus propias facturas. Descargar PDF requiere rol `CLIENTE`.

| Método y ruta | Cuerpo |
|---|---|
| `POST /api/facturas` | JSON de factura |
| `GET /api/facturas` | Sin cuerpo |
| `GET /api/facturas/{id}` | Sin cuerpo |
| `GET /api/facturas/{id}/pdf` | Sin cuerpo |
| `POST /api/facturas/{id}/pago` | `{"MetodoPago":"EFECTIVO"}` |
| `PATCH /api/facturas/{id}/anular` | `{}` |

JSON de factura:

```json
{
  "IdCliente": 1,
  "IdCita": 1,
  "Detalles": [
    {"IdServicio": 1, "Cantidad": 1},
    {"Descripcion": "Medicamento", "Cantidad": 2, "PrecioUnitario": 12000}
  ]
}
```

`IdCita` también puede ser `null`. Métodos de pago válidos: `EFECTIVO`, `TARJETA`, `TRANSFERENCIA`.

## Detalles de factura

| Método y ruta | Acceso | Cuerpo |
|---|---|---|
| `GET /api/facturas/{idFactura}/detalles` | Sesión; administrador o dueño de la factura | Sin cuerpo |
| `POST /api/detalles-factura` | `ADMIN` | JSON de detalle |
| `PUT /api/detalles-factura/{id}` | `ADMIN` | JSON de detalle |
| `DELETE /api/detalles-factura/{id}` | `ADMIN` | Sin cuerpo |

Detalle basado en servicio:

```json
{
  "IdFactura": 1,
  "IdServicio": 1,
  "Cantidad": 1
}
```

Detalle libre:

```json
{
  "IdFactura": 1,
  "Descripcion": "Medicamento",
  "Cantidad": 2,
  "PrecioUnitario": 12000
}
```

## Historia clínica

| Método y ruta | Acceso | Cuerpo |
|---|---|---|
| `PUT /api/consultas/{idConsulta}/corregir` | `VETERINARIO` | JSON de corrección |
| `GET /api/consultas/{idConsulta}/cambios` | `VETERINARIO` o `ADMIN` | Sin cuerpo |
| `GET /api/mascotas/{idMascota}/historia/pdf` | `CLIENTE` dueño de la mascota | Sin cuerpo |

JSON de corrección:

```json
{
  "Diagnostico": "Diagnóstico de prueba",
  "Tratamiento": "Tratamiento de prueba",
  "Motivo": "Corrección de un dato registrado incorrectamente"
}
```
