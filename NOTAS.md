# JML Laravel + Inertia Base

> **Para cualquier Claude que lea esto:** este archivo es el punto de partida.
> 1. Lee este archivo completo y revisa `git log --oneline -10`.
> 2. Trabaja siguiendo las **Convenciones** de abajo.
> 3. Al terminar, cuando el dueño lo pida, entrega el resumen para agregar al **Historial**.
> 4. Se trabaja en una sola rama y un solo chat a la vez: el dueño sube al repo antes de pasar al otro chat.

---

## 1. ¿Qué es este proyecto?

Proyecto **base / plantilla** en Laravel que se usará como punto de partida para futuros sistemas.
Ya trae autenticación, roles y permisos, layout con menú lateral, componentes de formulario, tabla, modal, notificaciones y un módulo de usuarios y otro de roles listos para copiar como patrón.

- Repositorio: https://github.com/Jairml24/JML_Laraverl-inertia-base
- Idioma de la interfaz: **español** (zona horaria `America/Lima`, locale `es`)

### Forma de trabajo y plan

1. **Primero se termina este proyecto base**, con todo lo necesario y lo que se repite en otros proyectos.
2. **Cuando la base esté lista**, el siguiente proyecto (sistema de gestión para restaurantes: salón/POS, delivery, caja, inventario y reportes) se crea como **un repositorio nuevo copiado de esta base**. Esta base queda intacta como plantilla.
3. Se trabaja en local, en una sola rama y un solo chat a la vez. El dueño hace commit y push después de bastante avance, y antes de pasar a otro chat le pide el resumen para el Historial.

---

## 2. Tecnologías

### Backend
| Tecnología | Versión | Uso |
|---|---|---|
| PHP | ^8.3 | Lenguaje |
| Laravel | ^13.17 | Framework |
| Inertia (laravel adapter) | ^2.0 | Puente backend <-> Vue sin API |
| Sanctum | ^4.0 | Autenticación |
| spatie/laravel-permission | última compatible | Roles y permisos |
| Ziggy | ^2.0 | Usar `route('nombre')` en JavaScript |
| Tinker | ^3.0 | Consola interactiva |
| Pint | ^1.27 | Formato de código PHP |
| PHPUnit | ^12.5 | Tests |

### Frontend
| Tecnología | Versión | Uso |
|---|---|---|
| Vue | ^3.4 | UI (Composition API con `<script setup>`) |
| Inertia (vue3) | ^2.0 | Páginas Vue renderizadas desde Laravel |
| Vite | ^8 | Build y servidor de desarrollo |
| Tailwind CSS | ^3.2 | Estilos |
| vee-validate | ^4.15 | Validación de formularios (reglas + mensajes en español) |
| lucide-vue-next | ^1.0 | Íconos |
| ag-grid-vue3 + ag-grid-community | v33 o superior | Tablas de datos (versión Community, gratis) |

### Herramientas
- Gestor de paquetes JS: **npm**
- Base de datos por defecto: **MySQL 9.7** (sesiones y caché en la base de datos)
- Entorno de trabajo del dueño: Docker (el `Dockerfile` y `compose.yml` ya no están en este repo)

---

## 3. Estructura relevante

```
app/
  Http/Controllers/Auth/              Login, registro, contraseña
  Http/Controllers/ProfileController.php
  Http/Controllers/UserController.php   Módulo Usuarios (validación dentro del controlador)
  Http/Controllers/RoleController.php   Módulo Roles (validación dentro del controlador)
  Http/Middleware/HandleInertiaRequests.php  Comparte con Vue: auth.user, auth.roles, auth.permisos, flash
  Http/Middleware/EnsureUserIsActive.php     Saca al usuario desactivado aunque tenga sesión abierta
  Http/Requests/Auth/LoginRequest.php        Login por DNI
  Models/User.php                       Usa el trait HasRoles de Spatie
  Providers/AppServiceProvider.php      Gate::before: el rol Administrador puede todo
bootstrap/app.php                       Middleware web + páginas de error con Inertia
config/permisos.php                     CATÁLOGO de permisos por módulo (fuente de verdad)
database/seeders/
  DatabaseSeeder.php                    Crea el usuario ADMIN con rol Administrador
  RolesPermisosSeeder.php               Crea los permisos del catálogo y el rol Administrador
database/factories/UserFactory.php      Usuarios de prueba (con dni y activo; estado `inactivo()`)
routes/
  web.php                               Rutas protegidas con `can:` por permiso
  auth.php                              Rutas de autenticación
resources/css/app.css                   Paleta de colores (variables --primary-*)
resources/js/
  app.js                                Arranque de Inertia + Ziggy + registro de módulos de AG Grid
  Config/navigation.js                  Menú lateral (con `permiso` por ítem)
  Layouts/                              AppLayout, AppHeader, AppSidebar (filtra el menú por permisos)
  Components/                           VInput, VSelect, VButton, VForm, VAlert, VToast, VModal, VTable, VTableAcciones
  composables/usePermisos.js            `can('modulo.accion')` para usar en cualquier componente
  Pages/Auth/*                          Pantallas de autenticación
  Pages/Inicio.vue, Pages/Profile/Edit.vue
  Pages/Usuarios/Index.vue              Módulo de ejemplo: tabla + modales (patrón a copiar)
  Pages/Roles/Index.vue                 Roles con casillas de permisos agrupadas por módulo
  Pages/Error.vue                       Páginas 403, 404, 500 y 503
  plugins/validation.js                 Reglas de vee-validate en español
lang/es/                                Traducciones de Laravel
tests/TestCase.php                      Base de los tests: `withoutVite()` y seguro que exige una base `_test`
tests/Feature/                          UsuariosTest.php, RolesTest.php (28 tests, todos pasan)
phpunit.xml                             Los tests usan MySQL, base `restaurante_test` (nunca la base real)
```

---

## 4. Cómo funciona lo ya construido

### Autenticación (login por DNI)
- Se inicia sesión con **DNI + contraseña**, no con email.
- Tabla `users`: `name`, `dni`, `email` (opcional), `password`, `activo` (boolean). Un usuario inactivo no puede iniciar sesión, y si lo desactivan con la sesión abierta, `EnsureUserIsActive` lo saca en su siguiente solicitud.
- Seeder: usuario inicial DNI `ADMIN`, contraseña `123456` (solo se asigna al crearlo; volver a sembrar no la restablece). **Cambiar antes de producción.**

### Roles y permisos (Spatie)
- **Permiso** = una acción concreta con nombre `modulo.accion` (`usuarios.crear`). **Rol** = conjunto de permisos (`Cajero`). **Usuario** = tiene **un solo rol** (el sistema de Spatie permite varios, pero la pantalla maneja uno por simplicidad).
- El rol **Administrador** tiene todos los permisos (regla `Gate::before` en `AppServiceProvider`), no se puede editar ni eliminar. La base no trae más roles: **cada app crea los suyos** desde la pantalla de Roles (o en su propio seeder).
- **Los permisos se declaran en `config/permisos.php`**, agrupados por módulo con su etiqueta. La pantalla de Roles lee ese archivo para mostrar las casillas.
- Servidor: cada ruta lleva `->middleware('can:modulo.accion')`; sin permiso responde 403 (página `Error.vue`).
- Pantalla: `HandleInertiaRequests` comparte `auth.permisos`; en Vue se usa `const { can } = usePermisos()` y `can('modulo.accion')`. El menú (`navigation.js`) acepta `permiso` en cada ítem y se oculta solo lo no permitido (un grupo sin hijos visibles se oculta).
- **Ojo:** la pantalla solo conoce los permisos que existen en la tabla `permissions`. Si se agrega un permiso al config y no se corre el seeder, ni la casilla en Roles ni los botones aparecen (aunque el servidor sí deja pasar al Administrador).

### Layout y menú
- `AppLayout.vue` envuelve las páginas: sidebar + header + contenido, y recibe la prop `title`.
- `VToast` está incluido en el layout y muestra los mensajes flash `success` y `error` del backend (`->with('success', '...')`).
- El menú se edita en `resources/js/Config/navigation.js`: `{ label, route, icon, permiso? }` para un link, o `{ label, icon, children: [{ label, route, permiso? }] }` para un grupo. Hoy hay un grupo **Seguridad** (Usuarios y Roles).

### Paleta de colores
- El color de marca se define **una sola vez** en `resources/css/app.css` (variables `--primary-50` a `--primary-900`) y se usa en Tailwind como `bg-primary-600`, `text-primary-700`, etc. (conectado en `tailwind.config.js`). Por defecto es azul; hay un esmeralda comentado.
- Colores con significado fijo: **verde** = crear, guardar, activar; **rojo** = peligro (desactivar, eliminar); **amarillo** = precaución; **gris** = neutro (cancelar, cerrar); **primary (azul)** = editar, menú activo, campos enfocados.

### Componentes reutilizables (prefijo `V`)
- **VForm:** envuelve el formulario, valida con vee-validate y emite `submit`.
- **VInput:** campo con label, reglas (`rules="required|min:6"`) y `serverError` para errores del backend.
- **VSelect:** lista desplegable con las mismas reglas y errores que VInput. Props: `label`, `name`, `rules`, `options: [{ value, label }]`, `placeholder`, `serverError`, `disabled`.
- **VButton:** variantes `primary`, `success`, `danger`, `warning`, `secondary`.
- **VAlert:** variantes `success`, `error`, `warning`, `info`. **VToast:** notificación flotante con temporizador.
- **VModal:** ventana emergente con slots `title`, cuerpo y `footer`. Tamaños `sm | md | lg | xl`. Cierra con ESC y con la X. Con `closeOnBackdrop` en `false` (por defecto) un clic afuera **no cierra** y el modal hace un pequeño rebote. Bloquea el scroll del fondo, atrapa el foco y soporta varios modales apilados.
- **VTable:** tabla sobre AG Grid. Props: `datos`, `columnas`, `acciones`, `busqueda`, `filtros`, `exportar`, `mostrarTotales` (suma las columnas con `totalizar: true`), `seleccionable`, `cargando`, `tamanoPagina`, `altura`. Eventos: `accion(key, fila)`, `fila-seleccionada`, `seleccion-cambiada`. Slot `#superior` para botones propios (por ejemplo "Nuevo"). Exporta CSV con tildes correctas.
- **VTableAcciones:** celda de iconos por fila (la usa VTable). `acciones` = `[{ key, label, icono: 'editar'|'eliminar'|'ver'|'estado', color: 'primary'|'success'|'danger'|'warning'|'slate', visible? }]`; `label` y `color` pueden ser funciones de la fila.

### Módulo Usuarios (patrón de referencia)
- `/usuarios`: tabla con búsqueda y botón "Nuevo usuario" (verde) en la misma fila que el buscador. Columnas: DNI, nombre, correo, rol, estado.
- Crear y editar en un solo modal (`VForm` + `VInput` + `VSelect` para el rol); al editar, la contraseña vacía no se cambia.
- Activar/desactivar con modal de confirmación. **Eliminar** con modal de confirmación: si el usuario está relacionado con otras tablas (llave foránea), la base rechaza el borrado, se captura el error 23000 y se avisa que lo desactive (el borrado va en transacción para no perder su rol). Los permisos de las acciones se revisan con `can()`.
- Reglas: nadie se desactiva, elimina ni cambia el rol a sí mismo; no se elimina al único administrador.
- Rutas: `usuarios.index`, `.store`, `.update`, `.estado`, `.destroy`. Permisos: `usuarios.ver|crear|editar|estado|eliminar`.

### Módulo Roles
- `/roles`: tabla con nombre, cantidad de permisos y de usuarios. Modal con el nombre y las casillas agrupadas por módulo (con casilla para marcar el módulo completo).
- El rol Administrador no se edita ni elimina; un rol con usuarios asignados no se elimina.
- Rutas: `roles.index`, `.store`, `.update`, `.destroy`. Permisos: `roles.ver|crear|editar|eliminar`.

### Pruebas automáticas (tests)
- Se corren con `php artisan test` (o `php artisan test --filter="UsuariosTest|RolesTest"`). Cada test sigue tres pasos: preparar (factory), actuar (`actingAs`, `get/post/put/delete`) y comprobar (`assert...`).
- **Base de pruebas aparte:** `phpunit.xml` apunta a `<nombre-de-la-base>_test` (aquí `restaurante_test`, en el mismo servidor MySQL 9.7). Hay que crearla a mano una vez: `CREATE DATABASE restaurante_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`. `RefreshDatabase` ejecuta `migrate:fresh`, que **borra todas las tablas** de la base que use: por eso **nunca** debe apuntar a la base real.
- `tests/TestCase.php` tiene un seguro: si la base no termina en `_test` (o no es `:memory:`), los tests se detienen sin borrar nada. También llama `withoutVite()` para que no dependan de `npm run build`.
- Los tests prueban las reglas del servidor (permisos, validaciones, protecciones); **no ven lo visual** (modales, colores, menú): eso se revisa a mano con un recorrido corto.
- Hay que usar el `UserFactory` actualizado: el original de Laravel no genera `dni` y los tests fallan.

### Rutas actuales
| Ruta | Descripción |
|---|---|
| `/` | Login (invitados) |
| `/inicio` | Página de inicio |
| `/perfil` | Ver y actualizar perfil |
| `/usuarios` | Gestión de usuarios |
| `/roles` | Gestión de roles y permisos |

---

## 5. Convenciones

- **Textos de la interfaz en español**, incluidos los mensajes de validación.
- **Un módulo = una carpeta** en `Pages/` con su `Index.vue` (`Usuarios/Index.vue`, `Platos/Index.vue`). Crear y editar van **en modales dentro del mismo `Index.vue`**; no se usan páginas `Create` ni `Edit`. Si el archivo crece, el formulario pasa a `Pages/<Modulo>/Partials/`.
- **Controlador por módulo** (`UserController`, `PlatoController`) con la **validación dentro del controlador**, en un método privado `validar()` compartido por `store` y `update` (sin clases `FormRequest` aparte).
- **Permisos por módulo:** al crear un módulo nuevo: (1) agregar su bloque en `config/permisos.php`; (2) correr `php artisan db:seed --class=RolesPermisosSeeder`; (3) proteger cada ruta con `->middleware('can:modulo.accion')`; (4) en Vue usar `can('modulo.accion')` en botones y acciones, y `permiso` en `navigation.js`.
- Rutas con nombre `<modulo>.index|store|update|destroy|...`; en JS usar `route('nombre')` (Ziggy).
- Nombres en español para lo propio del negocio (`Plato`, `Mesa`, `Sala`); `User` se queda como lo trae Laravel.
- **Toda tabla de datos usa `VTable`.** Todo formulario emergente usa `VModal` con `VForm`, y en formularios `closeOnBackdrop` queda en `false`. Las listas desplegables usan `VSelect`.
- El botón de enviar del formulario va en el `footer` del modal con `type="submit"` y `form="id-del-form"`.
- Colores: usar los colores con significado (ver Paleta). No poner colores fijos como `blue-600` o `indigo-600`: usar `primary-*`.
- **Eliminar vs. desactivar:** se permite eliminar solo lo que no tiene registros relacionados (la base lo impide por llave foránea). Las tablas que apunten a `users` deben declarar la llave foránea (`foreignId('user_id')->constrained()`) para que esa protección funcione. Para conservar historial se prefiere desactivar.
- Usar `<script setup>` (Composition API) en los componentes Vue.
- Instalar dependencias de JS con **npm**. No instalar paquetes extra (por ejemplo Laravel Boost) sin que el dueño lo pida.
- Base de datos por defecto: **MySQL 9.7**.
- Código PHP con formato de Pint (`./vendor/bin/pint`).
- **Cada módulo nuevo lleva su archivo de tests**: como mínimo uno por cada ruta (que funciona), por cada validación (que rechaza lo malo) y por cada permiso (sin el permiso, 403). Correr `php artisan test` antes de cada commit.
- La base de pruebas se llama igual que la real más `_test`, y los tests nunca se corren contra la base real.

---

## 6. Historial (lo más reciente primero)

> Cada entrada se agrega justo antes de hacer commit, con el resumen que da el chat al terminar la sesión.
> Formato: fecha, lista de lo logrado, decisiones tomadas y el **siguiente paso exacto**.

### 2026-11-28 (roles, permisos y eliminar usuarios)
- **Roles y permisos con Spatie** funcionando: catálogo en `config/permisos.php`, `RolesPermisosSeeder`, rol Administrador con todos los permisos (`Gate::before`), rutas con `can:`, permisos compartidos con Vue (`auth.permisos`) y `usePermisos.js`.
- **Pantalla Roles** (`Roles/Index.vue` + `RoleController`) con casillas agrupadas por módulo. Nuevo componente **`VSelect`**.
- **Usuarios:** ahora llevan rol (selector en el modal, columna en la tabla), y se pueden **eliminar** (permiso `usuarios.eliminar`, modal de confirmación, protección por llave foránea, no se elimina a uno mismo ni al único administrador).
- **Menú** filtrado por permisos, con grupo **Seguridad**. **`EnsureUserIsActive`** saca al usuario desactivado con sesión abierta. **`Error.vue`** para 403/404/500/503 vía `bootstrap/app.php`.
- `DatabaseSeeder`: la contraseña de ADMIN solo se asigna al crear el usuario. `.env.example` actualizado a MySQL y locale `es` (entregado al dueño para copiar).
- Se vio que un permiso nuevo no aparece (botón ni casilla) hasta correr `php artisan db:seed --class=RolesPermisosSeeder`: está documentado en Convenciones.
- Decisiones: un solo rol por usuario; el rol Administrador es el único que trae la base; cada app crea los suyos.
- **Tests:** `UsuariosTest` y `RolesTest` corren y pasan (**28 tests, 83 comprobaciones**) sobre MySQL en la base `restaurante_test`. Para lograrlo hizo falta: crear esa base, apuntar `phpunit.xml` a ella, reemplazar `tests/TestCase.php` (con `withoutVite()` y el seguro de base `_test`) y usar el `UserFactory` actualizado.
- **Incidentes de la sesión:** (1) en `/` apareció dos veces el error 405 ("GET no soportado, solo HEAD"); se resolvió con `php artisan optimize:clear` (caché vieja). (2) Se perdieron usuarios de la base real; el dueño cree que fue antes de configurar la base de pruebas (no confirmado); se recuperó con `php artisan db:seed`. Por eso se agregó el seguro en `TestCase.php`.
- El dueño copió los archivos y reportó que el módulo funciona. **Sin confirmar:** el estado de la limpieza (quitar `laravel/breeze`, borrar `pnpm-lock.yaml`, cambiar `blue`/`indigo` a `primary` en `VInput.vue` y `AppHeader.vue`): verificar con `grep` antes de dar algo por hecho.
- **Decisión pendiente (opcional):** hacer que `HandleInertiaRequests` envíe al Administrador todos los permisos del `config/permisos.php` (3 líneas), para que vea botones nuevos sin correr el seeder.
- **Tests viejos de Breeze pendientes:** `tests/Feature/Auth/*` y `ProfileTest.php` están escritos para el login con email y las rutas `/login` y `/profile`, y fallan con la app actual (login por DNI en `/`, perfil en `/perfil`). Hay que reescribir los que apliquen (login, logout, cambio de contraseña, perfil) y borrar los que no (registro, verificación de correo). `tests/Unit/ExampleTest.php` se puede borrar; `tests/Feature/ExampleTest.php` es una prueba básica útil.
- **Siguiente paso:** (1) reescribir/borrar los tests viejos de Breeze; (2) `VConfirm` para sacar los modales de confirmación repetidos en Usuarios y Roles; (3) `README.md` propio (con el recorrido manual corto de lo visual y la creación de `restaurante_test`); (4) Docker (`Dockerfile` y `compose.yml` con MySQL 9.7); (5) `tailwindcss ^3` mezclado con `@tailwindcss/vite ^4`. Después, crear el repo del restaurante a partir de la base.

### 2026-11-27 (sesión de componentes y usuarios)
- **Ya estaba en el repo:** login por DNI, layout con header/sidebar/menú, componentes `VInput/VButton/VForm/VAlert/VToast`, página de perfil.
- Se creó este `NOTAS.md` y se definió el plan: terminar la base y luego crear el repo del restaurante copiándola.
- **Paleta única** en `app.css` + `tailwind.config.js` (clase `primary-*`), con colores semánticos.
- Se mejoraron `VButton` (variantes `success` y `warning`), `VModal` (con footer, foco, pila de modales y rebote al hacer clic afuera), `VTable` (con acciones, búsqueda, totales por columna, selección, slot `#superior`) y `VTableAcciones`.
- **Módulo Usuarios** completo: `UserController`, `Pages/Usuarios/Index.vue`, rutas, `UserFactory` corregido (incluye `dni` y `activo`) y tests.
- Decisiones: validación dentro del controlador (sin `FormRequest`), CRUD en modales, AG Grid para tablas, npm y MySQL 9.7.

---

## 7. Comandos útiles

```bash
npm install           # dependencias JS
npm run dev           # Vite en modo desarrollo (puerto 5173)
npm run build         # build de producción
composer install      # dependencias PHP
php artisan migrate --seed
php artisan db:seed --class=RolesPermisosSeeder   # tras agregar permisos a config/permisos.php
php artisan optimize:clear                        # si las rutas o la configuración parecen "viejas"
php artisan test                                   # todos los tests (usa la base restaurante_test)
php artisan test --filter="UsuariosTest|RolesTest" # solo los de la base
./vendor/bin/pint     # formatear PHP
```