# Construckit API

API REST para autenticación, equipos de faena, cargas de combustible, mantenciones, reportes y resumen de flota. Laravel corre en un contenedor PHP 8.3 CLI y persiste datos en MySQL 8.0 mediante Docker Compose. Los endpoints de negocio usan JSON y requieren tokens personales de Laravel Sanctum.

## Arquitectura

- `app`: imagen basada en `php:8.3-cli`, Composer y extensiones PDO MySQL, Intl y Zip. Sirve Laravel en el puerto `8000`.
- `mysql`: `mysql:8.0`, base `construokit`, usuario `construokit` y volumen persistente `mysql_data`.
- `src`: código Laravel montado como `/var/www/html` dentro del contenedor.
- `routes/api.php`: login público; logout, usuario actual, equipos, combustible, mantenciones, reportes y resumen protegidos con `auth:sanctum`.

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

La colección lista para importar está en [`docs/construokit.postman_collection.json`](docs/construokit.postman_collection.json). Incluye `baseUrl`, credenciales de prueba (`loginEmail`/`loginPassword`) y scripts que encadenan `token`, `equipoId`, `mantencionId` y horómetros para ejecutar el Runner completo; para repetir corridas desde cero puedes usar `php artisan migrate:fresh --seed`.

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

`GET /equipos` lista equipos. Admite `estado`, `tipo`, `search` (o `q`) y `per_page` (1 a 100). `GET /equipos/{id}` consulta; `POST /equipos` crea; `PATCH /equipos/{id}` actualiza parcialmente; `DELETE /equipos/{id}` aplica borrado lógico. `patente` es opcional y nullable.

```bash
curl -sS "$API/equipos?estado=operativo&per_page=10" -H "Authorization: Bearer $TOKEN"

curl -sS "$API/equipos" -X POST -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"codigo":"EXC-010","patente":"AB-CD-12","nombre":"Excavadora de apoyo","tipo":"excavadora","marca":"CAT","modelo":"320","horometro_actual":1200,"intervalo_mantencion_horas":250,"ultimo_horometro_mantencion":1100,"estado":"operativo"}'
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

`GET /equipos/{id}/mantenciones` lista mantenciones del equipo. `POST /equipos/{id}/mantenciones` crea una mantención (por defecto preventiva y programada). `PATCH /mantenciones/{id}` actualiza su estado y datos de ejecución. Al crear, `horometro_realizado` es opcional: si es menor que el horómetro actual se responde `422`; si es mayor, se guarda y actualiza el horómetro del equipo dentro de la transacción.

```bash
curl -sS "$API/equipos/1/mantenciones" -X POST \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"tipo":"preventiva","estado":"en_proceso","horometro_programado":2000,"horometro_realizado":1850,"fecha_programada":"2027-01-15 09:00:00","detalle":"Cambio de filtros"}'

curl -sS "$API/mantenciones/1" -X PATCH \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"estado":"completada","horometro_realizado":1850}'
```

Al completar una mantención preventiva se actualiza `ultimo_horometro_mantencion`; si el equipo estaba `en_mantencion`, vuelve a `operativo`.

### Mantención preventiva requerida

`GET /equipos/mantencion-preventiva` lista los equipos cuyo horómetro actual supera en más de 250 horas el último horómetro de mantención preventiva. Cuando no hay una preventiva completada, el punto de comparación es cero. La respuesta está paginada y protegida con Sanctum.

```bash
curl -sS "$API/equipos/mantencion-preventiva" -H "Authorization: Bearer $TOKEN"
```

### Reporte de equipo

`GET /equipos/{id}/reporte?desde=2026-12-01&hasta=2026-12-31` requiere fechas inclusivas `desde` y `hasta`. Devuelve `litros_totales`, `gasto_combustible_clp`, `gasto_mantenciones_clp` y `rendimiento_promedio_l_h`. Las mantenciones se imputan por fecha realizada; si no existe, fecha programada; si tampoco existe, fecha de creación.

```bash
curl -sS "$API/equipos/1/reporte?desde=2026-12-01&hasta=2026-12-31" \
  -H "Authorization: Bearer $TOKEN"
```

El rendimiento es litros de cargas con intervalo observable divididos por las horas entre sus horómetros y el registro previo. Devuelve `null` cuando el rango no tiene un intervalo comparable.

### Vista opcional de reportes

Con la aplicación levantada, abre `http://localhost:8000/reportes`. Es una vista web mínima, opcional y de solo lectura que consume los endpoints existentes; usa Bootstrap 5 y jQuery desde CDN.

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
- **Reporte por rango:** el combustible se filtra por `fecha_carga`; mantenciones se imputan por fecha realizada, programada o creación. El rendimiento pondera los litros por las horas observables entre cargas consecutivas; así las cargas iniciales sin horómetro previo no inventan consumo.
- **Preventiva requerida:** el endpoint usa el umbral estricto `horometro_actual - ultimo_horometro_mantencion > 250`; exactamente 250 horas todavía no aparece en esa lista.

## Alcance pendiente

- **Interfaz web/móvil completa:** implementé la vista opcional y de solo lectura `/reportes` para consultar reportes y preventivas. Quedó fuera una aplicación completa de administración de equipos, combustible y mantenciones porque la prueba prioriza la API y no exige flujos de escritura en la interfaz.
- **Notificaciones por correo o push:** quedaron fuera porque no se especificaron reglas de aviso, destinatarios ni canal; sumarían colas e integración externa sin ser necesarias para consultar las alertas.
- **Permisos por rol y separación por empresa:** quedaron fuera porque la prueba solo pide autenticación simple y no define roles, usuarios operativos ni aislamiento multiempresa.
- **Exportación CSV/PDF y gráficos:** quedaron fuera porque el contrato solicitado es un reporte JSON agregado; esos formatos requieren decisiones de presentación y descarga adicionales.
- **Despliegue automatizado en nube:** quedó fuera porque el entregable pide cómo desplegar, no infraestructura productiva; faltan una cuenta, red y política de operación de Loki Labs para hacerlo con seguridad.
- **Detalle descargable del reporte:** quedó fuera porque los cuatro agregados solicitados cubren el caso de uso de esta prueba y mantienen la respuesta acotada.

## Parte 2: respuestas

### 1. Despliegue en Google Cloud

- Empaquetaría Laravel y PHP 8.3 en una imagen Docker y la ejecutaría en Cloud Run.
- Usaría Cloud SQL for MySQL 8.0 en red privada, con cuenta de servicio de mínimo privilegio.
- Guardaría `APP_KEY`, credenciales SQL y otros secretos en Secret Manager; Cloud Run los recibe por identidad, no en la imagen.
- Activaría backups automáticos y recuperación a un punto en el tiempo en Cloud SQL, con retención definida y pruebas periódicas de restauración.

### 2. Incidente: no cargan los equipos

- Confirmo alcance, hora de inicio, usuarios afectados y si login u otros endpoints también fallan; aviso que estoy investigando y doy hora de próxima actualización.
- Reviso alertas y disponibilidad, luego logs y errores recientes de Cloud Run/API.
- Pruebo login y `GET /api/equipos` con token; separo error de app, autenticación o conectividad.
- Reviso estado, conexiones y carga de Cloud SQL; comparo con el último despliegue o cambio de configuración.
- Si coincide con un release, revierto a la revisión estable; si no, aplico corrección o mitigación comprobable.
- Verifico el endpoint desde fuera y con un supervisor, comunico causa, impacto y siguiente paso.

### 3. Reporte tarda 15 segundos

- Reproduzco con el mismo equipo y rango; mido consultas, tiempo de app y volumen de filas, y reviso `EXPLAIN`.
- Compruebo índices compuestos por `equipo_id` y fecha en cargas y mantenciones.
- Cambio la agregación para sumar litros y costos en SQL y calcular el intervalo con una consulta acotada al registro previo al rango.
- Evito hidratar dos años de modelos en PHP; cacheo agregados por equipo/rango si el uso y frescura lo permiten.
- Vuelvo a medir con datos representativos y agrego una prueba de rendimiento para el caso lento.

### 4. Soporte TI en una mañana con tres solicitudes

- Pregunto impacto y urgencia, doy acuse a las tres personas y estimo tiempos antes de empezar.
- Primero restauro el correo, porque bloquea comunicación: reviso servicio, cuenta y acceso; uso recuperación segura o webmail alternativo.
- En paralelo descarto alimentación del notebook y ofrezco equipo de reemplazo si bloquea trabajo crítico.
- Protejo un bloque de tiempo para el desarrollo con entrega comprometida y aviso cualquier cambio de fecha temprano.
- A cada persona le comunico responsable, siguiente actualización y alternativa temporal; cierro confirmando solución.

## Pruebas

La aplicación y el flujo de Docker Compose usan MySQL 8.0. Ejecuta la suite desde la raíz del repositorio:

```bash
docker compose exec app php artisan test
```

Si corres la suite fuera de Docker, puede apoyarse en el `DB_CONNECTION` configurado en `src/phpunit.xml`. La clase base de pruebas genera una `APP_KEY` efímera para cada caso.
