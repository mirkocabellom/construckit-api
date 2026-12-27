# Construckit API

API REST para autenticación, equipos de faena, cargas de combustible y mantenciones. Laravel corre en un contenedor PHP 8.3 CLI y persiste datos en MySQL 8.0 mediante Docker Compose. Los endpoints de negocio usan JSON y requieren tokens personales de Laravel Sanctum.

## Arquitectura

- `app`: imagen basada en `php:8.3-cli`, Composer y extensiones PDO MySQL, Intl y Zip. Sirve Laravel en el puerto `8000`.
- `mysql`: `mysql:8.0`, base `construokit`, usuario `construokit` y volumen persistente `mysql_data`.
- `src`: código Laravel montado como `/var/www/html` dentro del contenedor.
- `routes/api.php`: login público; logout, usuario actual, equipos, combustible, mantenciones y resumen protegidos con `auth:sanctum`.

## Inicio rápido

Desde la raíz del repositorio:

```bash
cp src/.env.example src/.env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

La API queda disponible en `http://localhost:8000/api`. Compose configura la conexión MySQL del contenedor `app`. El seeder crea datos de ejemplo y el usuario:

```text
email: operaciones@construckit.test
password: password
```

No uses estas credenciales en producción. `docker compose down` detiene los contenedores; el volumen MySQL permanece. Para borrar también los datos: `docker compose down -v`.

## Autenticación

Inicia sesión en `POST /api/auth/login`. La respuesta contiene un token Bearer; envíalo como `Authorization: Bearer <token>` en las siguientes llamadas. `GET /api/auth/me` consulta el usuario autenticado y `POST /api/auth/logout` revoca el token actual. Las rutas protegidas sin token válido responden `401`.

```bash
API=http://localhost:8000/api

curl -sS "$API/auth/login" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"operaciones@construckit.test","password":"password"}'
```

Respuesta abreviada:

```json
{"data":{"user":{"id":1,"name":"Usuario de Pruebas","email":"operaciones@construckit.test"},"token":"1|...","token_type":"Bearer"}}
```

Guarda el token para los ejemplos siguientes:

```bash
TOKEN='1|pega-aqui-el-token'
AUTH="Authorization: Bearer $TOKEN"
```

## Endpoints principales

Los recursos paginados devuelven `data`, `links` y `meta`. Los errores de validación responden `422` con `message` y `errors` indexado por campo. Los IDs que no existen responden `404`.

### Equipos

`GET /equipos` lista equipos. Admite `estado`, `tipo`, `search` (o `q`) y `per_page` (1 a 100). `GET /equipos/{id}` consulta; `POST /equipos` crea; `PATCH /equipos/{id}` actualiza parcialmente; `DELETE /equipos/{id}` aplica borrado lógico.

```bash
curl -sS "$API/equipos?estado=operativo&per_page=10" -H "Authorization: Bearer $TOKEN"

curl -sS "$API/equipos" -X POST -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"codigo":"EXC-010","nombre":"Excavadora de apoyo","tipo":"excavadora","marca":"CAT","modelo":"320","horometro_actual":1200,"intervalo_mantencion_horas":250,"ultimo_horometro_mantencion":1100,"estado":"operativo"}'
```

El recurso incluye `horas_desde_ultima_mantencion`, `horas_restantes_mantencion` y `alerta_mantencion` (`ok`, `proxima` o `vencida`).

### Cargas de combustible

`POST /equipos/{id}/cargas-combustible` registra una carga y actualiza el horómetro del equipo. `fecha_carga`, `litros` y `horometro_registro` son obligatorios; `costo_total` y `observaciones` son opcionales.

```bash
curl -sS "$API/equipos/1/cargas-combustible" -X POST \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"fecha_carga":"2026-12-24 08:15:00","litros":165,"costo_total":181500,"horometro_registro":1842.5,"observaciones":"Turno mañana"}'
```

El JSON resultante incluye `consumo_litros_hora`; es `null` si no existe una carga anterior con un horómetro menor.

### Mantenciones

`GET /equipos/{id}/mantenciones` lista mantenciones del equipo. `POST /equipos/{id}/mantenciones` crea una mantención (por defecto preventiva y programada). `PATCH /mantenciones/{id}` actualiza su estado y datos de ejecución.

```bash
curl -sS "$API/equipos/1/mantenciones" -X POST \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"tipo":"preventiva","estado":"programada","horometro_programado":2000,"fecha_programada":"2027-01-15 09:00:00","detalle":"Cambio de filtros"}'

curl -sS "$API/mantenciones/1" -X PATCH \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"estado":"completada","horometro_realizado":1850}'
```

Al completar una mantención preventiva se actualiza `ultimo_horometro_mantencion`; si el equipo estaba `en_mantencion`, vuelve a `operativo`.

### Resumen de flota

`GET /flota/resumen` devuelve totales de equipos agrupados por estado, totales de cargas, litros y costo acumulados, y conteo más detalle de equipos con mantención próxima o vencida.

```bash
curl -sS "$API/flota/resumen" -H "Authorization: Bearer $TOKEN"
```

Respuesta de ejemplo:

```json
{
  "data": {
    "total_equipos": 3,
    "equipos_por_estado": {"operativo": 2, "en_mantencion": 1},
    "combustible": {"total_cargas": 4, "litros_acumulados": 660.5, "costo_acumulado": 726550},
    "alertas_mantencion": {
      "proxima": {"total": 1, "equipos": [{"id": 1, "codigo": "EXC-001", "alerta_mantencion": "proxima"}]},
      "vencida": {"total": 0, "equipos": []}
    }
  }
}
```

Los elementos de `equipos` en ambas alertas usan el mismo esquema del recurso de equipos.

## Decisiones técnicas y trade-offs

- **Transacciones y bloqueo:** registrar combustible bloquea la fila del equipo durante la validación del horómetro, el alta de la carga, la actualización del horómetro y la posible generación de mantención. Esto evita que dos registros simultáneos validen contra el mismo horómetro anterior, a costa de mantener el bloqueo de esa fila hasta completar la operación. Completar mantención también se ejecuta en una transacción con bloqueo de las filas relacionadas.
- **Consumo L/h:** se calcula como litros de la carga actual divididos por la diferencia entre su horómetro y el de la carga previa inmediata con horómetro menor. Se redondea a dos decimales; la primera carga no tiene una base de comparación y devuelve `null`. Es una estimación por intervalo, no telemetría de consumo instantáneo.
- **Mantención preventiva automática:** al registrar combustible, el cálculo usa el horómetro actualizado y el último horómetro de mantención. Con 20 horas o menos restantes la alerta es `proxima`; con cero o menos, `vencida`. En esos casos se crea una mantención preventiva programada en el horómetro del siguiente intervalo, siempre que no exista otra preventiva en estado `programada` o `en_proceso`. Esto mantiene un solo pendiente abierto por equipo y no duplica registros en cargas posteriores.

## Pruebas

La configuración PHPUnit usa SQLite en memoria. La clase base de pruebas genera una clave efímera al iniciar cada caso, por lo que el suite no necesita una `APP_KEY` fija en `phpunit.xml` ni una clave de `.env`.

```bash
docker compose exec app php artisan test
```
