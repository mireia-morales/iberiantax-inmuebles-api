# Inmuebles API — gastos deducibles de inmuebles

API RESTful para registrar los gastos deducibles de inmuebles en España (IBI, comunidad, seguro, reparaciones, suministros, intereses de hipoteca) y consultar el resumen anual por inmueble.

## Stack

- PHP 8.4 / Laravel 13
- SQLite (fichero `database/database.sqlite`, sin servidor de base de datos)
- PHPUnit para los tests

## Instalación

Requisitos: PHP 8.3+ y Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite  
php artisan migrate
php artisan serve
```

La API queda disponible en `http://localhost:8000/api` (o el puerto que indiques con `--port`, p. ej. `php artisan serve --port=8766`).

## Tests

```bash
php artisan test
```

23 tests Feature que cubren el camino feliz y los errores de los tres endpoints:

| Archivo | Tests | Qué cubre |
|---|---|---|
| `CrearInmuebleTest` | 6 | alta correcta (201 + persistencia) y 422 por referencia duplicada, longitud distinta de 20, caracteres no alfanuméricos y dirección ausente o >255 |
| `RegistrarGastoTest` | 9 | registro correcto, 404 si el inmueble no existe, 422 por categoría inválida, importe ≤0 o con >2 decimales, fecha futura y campos obligatorios ausentes; acepta las 6 categorías y descripción opcional |
| `ResumenAnualTest` | 6 | totales por categoría y total general, filtrado por año, aislamiento entre inmuebles, resumen vacío válido, y 422/404 en `anio` e inmueble |

Los tests usan una base de datos SQLite en memoria (configurada en `phpunit.xml` + `RefreshDatabase`), por lo que cada test arranca con una base limpia y ninguno toca la base de datos de desarrollo. Los datos de prueba se generan con factories (`database/factories/`).

### Mutation testing (opcional)

Capa extra de calidad con [Infection](https://infection.github.io/) (dependencia `--dev`). La idea: la herramienta **rompe el código a propósito** con pequeños cambios — por ejemplo cambia `gt:0` por `gte:0` (¿los tests detectan que ahora se aceptaría un importe de 0?) o quita un campo del JSON de respuesta — y ejecuta el conjunto de tests contra cada cambio:

- Si algún test falla → el "bug" fue detectado: los tests hacen su trabajo.
- Si todos pasan → hueco en los tests: ese cambio roto pasaría desapercibido.

El porcentaje de "bugs" detectados es el **MSI** (*Mutation Score Indicator*). Resultado: **MSI 100%**. El análisis encontró dos huecos reales — los campos `id` y `created_at` no se comprobaban en el JSON de salida — corregidos añadiendo `assertJsonStructure` a los tests del camino feliz.

```bash
vendor/bin/infection --threads=4        # requiere Xdebug o PCOV activo
```

## Arquitectura

Cada capa tiene una sola responsabilidad; una petición las recorre en orden:

```
POST /api/inmuebles/{ref}/gastos {json}
   │
   ├─ routes/api.php          ¿existe ruta + método?         → 404/405
   ├─ Route model binding     ¿existe el inmueble {ref}?     → 404
   ├─ Form Request            ¿body válido según rules()?    → 422
   ├─ Controller              ejecuta la acción de negocio
   ├─ Modelo Eloquent         traduce PHP ↔ SQL              → INSERT/SELECT
   └─ API Resource            formatea el JSON de salida     → 201 {"data":{...}}
```

Dónde vive cada cosa:

```
routes/api.php                    definición de las 3 rutas

app/
├── Enums/CategoriaGasto.php      lista cerrada de categorías (única fuente de verdad)
├── Http/
│   ├── Controllers/              InmuebleController, GastoController
│   ├── Requests/                 StoreInmuebleRequest, StoreGastoRequest
│   └── Resources/                InmuebleResource, GastoResource
└── Models/                       Inmueble, Gasto

database/
├── migrations/                   creación de tablas inmuebles + gastos (con FK e índices)
├── factories/                    generadores de datos falsos para tests
└── database.sqlite               base de datos de desarrollo (no se sube a git)

tests/Feature/                    los 23 tests de los 3 endpoints

.env                              credenciales y config de ESTE entorno (nunca se sube a git)
composer.json                     dependencias: "require" (lo que la app necesita para
                                  funcionar) vs "require-dev" (herramientas de desarrollo:
                                  PHPUnit, Infection, Faker — no se instalan en producción)
phpunit.xml                       config de tests (BD SQLite en memoria)
infection.json5                   config del mutation testing (opcional, --dev)
```

## Modelo de datos y validación

Relación: **1 inmueble → N gastos** (`gastos.inmueble_id` es clave foránea con borrado en cascada).

### Tabla `inmuebles`

| Campo | Tipo BD | Reglas de validación |
|---|---|---|
| `referencia_catastral` | VARCHAR(20), UNIQUE | obligatoria, exactamente 20 caracteres alfanuméricos, única |
| `direccion` | VARCHAR(255) | obligatoria, máximo 255 caracteres |

### Tabla `gastos`

| Campo | Tipo BD | Reglas de validación |
|---|---|---|
| `inmueble_id` | BIGINT, FK → `inmuebles.id` | viene del inmueble de la URL, no del body |
| `categoria` | VARCHAR(30) | obligatoria, uno de: `IBI`, `comunidad`, `seguro`, `reparaciones`, `suministros`, `intereses_hipoteca` |
| `importe` | DECIMAL(10,2) | obligatorio, numérico, mayor que 0, máximo 2 decimales |
| `fecha` | DATE | obligatoria, fecha válida, no futura |
| `descripcion` | VARCHAR(255), nullable | opcional, máximo 255 caracteres |

## Endpoints

> El repo incluye `inmuebles-api.postman_collection.json`, una colección de Postman importable con los tres endpoints y los casos de error más relevantes (duplicados, categorías inválidas, 404...).

### 1. Dar de alta un inmueble

```
POST /api/inmuebles
Content-Type: application/json

{
    "referencia_catastral": "7304028NH7303S0001WX",
    "direccion": "Calle Mayor 12, 3B, Palma de Mallorca"
}
```

Respuesta `201 Created`:

```json
{
    "data": {
        "id": 1,
        "referencia_catastral": "7304028NH7303S0001WX",
        "direccion": "Calle Mayor 12, 3B, Palma de Mallorca",
        "created_at": "2026-11-28T17:11:07.000000Z"
    }
}
```

Errores: `422` con el detalle de cada campo si la validación falla (referencia duplicada, longitud distinta de 20, caracteres no alfanuméricos, dirección vacía o de más de 255 caracteres).

### 2. Registrar un gasto en un inmueble

```
POST /api/inmuebles/{referencia_catastral}/gastos
Content-Type: application/json

{
    "categoria": "IBI",
    "importe": 450.75,
    "fecha": "2025-03-15",
    "descripcion": "IBI ejercicio 2025"
}
```

`categoria` admite: `IBI`, `comunidad`, `seguro`, `reparaciones`, `suministros`, `intereses_hipoteca`.
`descripcion` es opcional.

Respuesta `201 Created` con el gasto creado. Errores: `422` (categoría no válida, importe ≤ 0 o con más de 2 decimales, fecha futura) y `404` si el inmueble no existe.

### 3. Resumen anual de gastos de un inmueble

```
GET /api/inmuebles/{referencia_catastral}/gastos/resumen?anio=2025
```

Respuesta `200 OK`:

```json
{
    "inmueble": "7304028NH7303S0001WX",
    "anio": 2025,
    "total": 1266.05,
    "totales_por_categoria": {
        "IBI": 450.75,
        "comunidad": 600,
        "seguro": 215.3
    },
    "gastos": [ /* lista de gastos de ese año, ordenados por fecha */ ]
}
```

Errores: `422` si falta `anio` o no es un año válido, `404` si el inmueble no existe.

## Decisiones de diseño

- **Gastos como sub-recurso del inmueble** (`/inmuebles/{ref}/gastos`): un gasto no existe sin su inmueble; anidar la ruta refleja esa relación y hace la API autoexplicativa.
- **La referencia catastral como identificador en la URL** (en vez del `id` interno): es el identificador de negocio que un usuario real conocería. Se implementa con `getRouteKeyName()` en el modelo.
- **`referencia_catastral` única a dos niveles**: validación `unique` en el Form Request (respuesta 422 amigable) *y* restricción `UNIQUE` en la base de datos (garantía real ante condiciones de carrera).
- **Categorías como `enum` de PHP** (`App\Enums\CategoriaGasto`): la lista es cerrada *a propósito* — las categorías deducibles las define el negocio, no el usuario (si cada usuario pudiera inventar valores, los totales por categoría se fragmentarían: "IBI" ≠ "ibi" ≠ "impuestos"). Además el enum es una única fuente de verdad compartida por validación (`Rule::enum`), casts de Eloquent y factories/tests. En la base de datos se guarda como string por portabilidad.
- **`importe` como `DECIMAL(10,2)`**, nunca float: el dinero no admite errores de redondeo binario.
- **Validación en Form Requests** (`StoreInmuebleRequest`, `StoreGastoRequest`): el controlador recibe solo datos ya validados (`$request->validated()`), y Laravel devuelve `422` con los errores por campo automáticamente.
- **API Resources** para las respuestas: controlan exactamente qué campos se exponen y con qué formato, evitando filtrar campos internos en el futuro.
- **El resumen agrega en memoria** a partir de la colección de gastos ya recuperada (necesaria para la respuesta): una sola query, sin agregación extra en BD.
- **Índice compuesto `(inmueble_id, fecha)`**: el resumen filtra siempre por inmueble y año, así que la query usa índice en vez de escaneo completo.
- **Parámetro `anio` obligatorio** en el resumen: preferimos que el cliente pida el año explícitamente a asumir el año actual silenciosamente.
- **SQLite como base de datos**: minimiza la fricción de instalación (un fichero, sin servidor) y permite tests con BD en memoria. Cambiar a MySQL/MariaDB sería solo ajustar `.env` — el código no depende del motor.
- **Mutation testing con Infection** (dependencia `--dev`): la cobertura mide qué líneas *ejecutan* los tests, no qué *comprueban* — un test puede recorrer una función entera sin afirmar nada relevante y pasar en verde con el código roto. Infection responde la pregunta que la cobertura no puede: "si este código se rompiera, ¿algún test lo detectaría?". Y demostró su valor: encontró dos huecos reales en los tests (detalle en [Tests](#tests)).

## Qué haría con más tiempo

### 1. CRUD completo de inmuebles y gastos

Ahora cubro los 3 casos de uso pedidos; una API real necesitaría el ciclo completo (Create/Read/Update/Delete):

```
GET    /api/inmuebles                          → listar inmuebles (paginado)
GET    /api/inmuebles/{ref}                    → ver un inmueble
PUT    /api/inmuebles/{ref}                    → editar (UpdateInmuebleRequest)
DELETE /api/inmuebles/{ref}                    → borrar (los gastos caen por cascadeOnDelete)
GET    /api/inmuebles/{ref}/gastos             → listar gastos del inmueble
GET    /api/inmuebles/{ref}/gastos/{id}        → ver un gasto
PUT    /api/inmuebles/{ref}/gastos/{id}        → editar un gasto (importe, categoría, fecha, descripción)
DELETE /api/inmuebles/{ref}/gastos/{id}        → borrar un gasto
```

El PUT del gasto pasaría por las mismas reglas de validación que el alta (un `UpdateGastoRequest` propio).

### 2. Paginación del resumen

Con el volumen actual (gastos de un inmueble/año) agregar en memoria es correcto; si creciera:

```php
// hoy:      ->get()            → TODOS los gastos en una respuesta
// escalado: ->paginate(20)     → de 20 en 20
// y los totales pasarían a SQL: ->selectRaw('categoria, SUM(importe)')
//              ->groupBy('categoria')
```

Los totales seguirían calculándose sobre todos los gastos del año; solo la **lista** se trocea. La respuesta pasaría a incluir la información de paginación y el cliente pediría `?page=2` para la siguiente tanda:

```json
"gastos": {
    "data": [ /* solo 20 gastos, no los 5000 */ ],
    "meta": {
        "current_page": 1,
        "per_page": 20,
        "last_page": 250,
        "total": 5000
    }
}
```

### 3. Mensajes de error en español

Laravel trae los mensajes de validación en inglés. Para una API española habría que publicar las traducciones en `lang/es/` (o instalar `laravel-lang/common`) y fijar `APP_LOCALE=es`, para responder `"La referencia catastral ya está registrada"` en vez de `"The referencia catastral field has already been taken"`.

### 4. Documentación OpenAPI/Swagger

El README documenta a mano; con OpenAPI la spec se genera desde el propio código (anotaciones o paquetes como `darkaonline/l5-swagger`) y queda una web interactiva donde probar los endpoints sin Postman:

```yaml
/api/inmuebles:
  post:
    summary: Dar de alta un inmueble
    requestBody:
      content:
        application/json:
          schema:
            type: object
            properties:
              referencia_catastral: { type: string, minLength: 20, maxLength: 20 }
              direccion:            { type: string, maxLength: 255 }
    responses:
      '201': { description: Inmueble creado }
      '422': { description: Error de validación }
```

La ventaja: la documentación nunca se desincroniza del código.

### 5. Autenticación con Sanctum

Hoy la API es abierta (el enunciado no pedía auth). Si varios usuarios gestionaran inmuebles distintos, añadiría Laravel Sanctum:

```
1. POST /api/login → devuelve un token al usuario
2. cada petición lleva header: Authorization: Bearer <token>
3. authorize() del Form Request dejaría de ser "return true":
   pasaría a comprobar que el inmueble de la URL pertenece
   al usuario autenticado → los permisos viven donde debe
   vivir la capa de "¿puedes hacer esto?"
```

Además la tabla `users` ya vendría de serie en las migraciones base de Laravel, así que el modelo de datos quedaría `User → N Inmuebles → N Gastos`.
