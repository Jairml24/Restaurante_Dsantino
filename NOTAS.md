# Restaurante Dsantino (Laravel + Inertia + Vue)

> **Para cualquier Claude que lea esto:** lee este archivo, revisa `git log --oneline -10` y verifica con `git`/`grep`
> antes de dar algo por hecho. Sigue las **Convenciones**. Se trabaja en una sola rama y un solo chat a la vez; al terminar,
> cuando el dueño lo pida, entrega el resumen para el **Historial**.

---

## 1. Proyecto

Sistema de gestión para restaurantes, a medida. Se usa en PC (servidor, caja, administración), celulares (mozos, cocina, reparto) y ticketera.
Repositorio: https://github.com/Jairml24/Restaurante_Dsantino. Nació el 2026-11-28 como copia, sin historial, de la plantilla
https://github.com/Jairml24/JML_Laraverl-inertia-base (su `NOTAS.md` guarda el historial de la base).

**Módulos por construir:**
1. **Maestros:** salas y mesas, carta y productos (categorías, precio, disponibilidad), medios de pago, comprobantes internos con series y correlativos, clientes, zonas de reparto, proveedores. **Hechos (CRUD completo):** salas, mesas, categorías, productos y medios de pago. **Faltan:** comprobantes (series y correlativos), clientes, zonas de reparto y proveedores.
2. **POS de salón:** mapa de mesas (Libre, Ocupada, Por cobrar), cuentas, dividir y unir cuentas, comandas a cocina con observación libre (no hay barra: todas las comandas van a cocina).
3. **Llevar y delivery:** costo de envío, ficha de entrega y 6 estados (Pedido recibido, En preparación, Listo para despacho, En camino, Entregado, Cancelado con motivo).
4. **Caja:** turnos por cajero, **pagos mixtos**, tickets y pre-cuentas, comprobantes internos, arqueo diario.
5. **Inventario y compras:** ingresos y salidas en bruto, stock.
6. **Reportes:** ventas, platos más vendidos y rentabilidad, ocupación de mesas, desempeño por usuario, costos vs utilidad (para esto se agregará `costo` a productos, hoy no existe).

**No incluye:** facturación electrónica SUNAT, recetas con descuento de insumos, modificadores estructurados.
**Orden:** 0 ajustes iniciales y roles → 1 Maestros → 2 Caja → 3 POS de salón → 4 Llevar y delivery → 5 Inventario → 6 Reportes → 7 Pruebas e impresión.
Lo más delicado: dividir y unir cuentas con pagos mixtos; diseñar bien **cuentas, ítems y pagos** desde el inicio.

**Decisiones abiertas (preguntar al dueño):** ancho de la ticketera (80 o 58 mm; propuesta: empezar imprimiendo desde el navegador con CSS en una vista de ticket aislada y pasar a ESC/POS si hace falta); si la PC servidor también es caja; comandas en pantalla de cocina, impresas o ambas (tiempo real con polling `usePoll`, sin websockets); logo definitivo (hoy el nombre es **D'Santino** y el logo provisional es el ícono de gorro de chef de `lucide`).

---

## 2. Entorno

- **Nativo en Windows, sin Docker ni WSL.** Desarrollo: Laragon (solo Apache + PHP 8.5.13), MySQL 9.7.4 LTS como servicio, Navicat. Bases `restaurante` (usuario propio, no `root`) y `restaurante_test`.
- **Producción** (PC de escritorio del cliente): MySQL y Apache + PHP (Thread Safe x64) como servicios en inicio automático; el resto entra por `http://IP-del-servidor` (puerto 80, solo red privada); MySQL nunca expuesto (`bind-address=127.0.0.1`); IP fija, sin suspensión, **respaldos diarios** con `mysqldump` fuera de la PC, UPS, OPcache, `APP_DEBUG=false`. El frontend se compila en desarrollo y se copia; el servidor no lleva Node.
- Stack: Laravel 13, Inertia 2, Vue 3 (`<script setup>`), Vite, Tailwind 3, spatie/laravel-permission, vee-validate, AG Grid Community. Gestor JS: **npm**.

---

## 3. Heredado de la base (lo que no se ve a simple vista)

- Login por **DNI**, no email (`users`: `dni`, `email` opcional, `activo`). Seeder `ADMIN` / `123456`: **cambiar antes de producción**.
- Permiso = `modulo.accion`, declarado en `config/permisos.php`. Un usuario tiene **un solo rol**; Administrador puede todo y no se edita. Un permiso nuevo no aparece hasta correr `php artisan db:seed --class=RolesPermisosSeeder`.
- - Patrón a copiar para cada módulo: `Seguridad/Usuarios/Index.vue` + `UserController` (tabla, modal crear/editar, confirmaciones). Para un maestro simple, copiar `Maestros/Categorias/Index.vue` + `CategoriaController`; con lista desplegable de otra tabla, `Maestros/Mesas/Index.vue` + `MesaController`.
- `VConfirm` no se cierra solo: el padre lo cierra en `onSuccess`, así, si el servidor rechaza la acción, queda abierto.
- Los tests (`php artisan test`) corren contra `restaurante_test` y se detienen si la base no termina en `_test`; solo prueban el servidor, lo visual se revisa a mano.

---

## 4. Convenciones

- Interfaz y mensajes **en español**; nombres de negocio en español (`Plato`, `Mesa`, `Sala`).
- **Un módulo = una carpeta** con su `Index.vue`; crear y editar en **modales** dentro del mismo archivo (sin páginas `Create`/`Edit`). Los maestros van en `Pages/Maestros/<Modulo>/Index.vue` y los de seguridad en `Pages/Seguridad/` (el controlador renderiza `Maestros/<Modulo>/Index`); los demás módulos (Caja, POS, Reportes) tendrán su propia carpeta en `Pages/`. Los controladores van planos en `app/Http/Controllers/`.
- **Maestros con relación** (mesa → sala, producto → categoría): en el formulario solo se ofrecen registros **activos**; al editar se conserva el actual aunque esté inactivo (se muestra con "(inactiva)"). El nombre es único **dentro del padre** (`Rule::unique(...)->where(...)`), igual que el índice de la migración.
- **Orden:** si el campo `orden` llega vacío, al crear va al final (`max + 1`) y al editar se conserva el actual (`??=` en el controlador).
- **Decimales:** el precio usa `VInput type="text" inputmode="decimal"` (acepta coma o punto, `form.transform` la cambia a punto) y el servidor valida `numeric|decimal:0,2`. La regla `numeric` de vee-validate solo acepta enteros: no usarla para decimales.
- **Tests y factories de maestros:** por decisión del dueño se difieren; hoy solo Salas tiene `SalasTest` (ver Pendientes).
- **Controlador por módulo** con la validación dentro, en un método privado `validar()` compartido por `store` y `update` (sin `FormRequest`).
- **Permisos por módulo:** bloque en `config/permisos.php` → correr el seeder → `can:` en cada ruta → `can()` en Vue y `permiso` en `navigation.js`.
- **Toda tabla usa `VTable`; todo formulario emergente usa `VModal` + `VForm`** (botón de enviar en el `footer` con `form="id"`); **toda confirmación usa `VConfirm`**; las listas usan `VSelect`.
- **Colores:** seguir la sección 5 (Diseño y colores). Resumen: marca **naranja** con `primary-*`; tablas y campos en grises neutros; colores con significado fijo (verde crea o guarda, rojo peligro, amarillo precaución, teal editar en tablas, gris neutro); **sin `blue-*` ni `indigo-*`** en ningún componente.
- **Base de datos (migraciones):** tablas en español y plural; dinero en `decimal(10,2)`; llaves foráneas con `foreignId(...)->constrained('tabla')->restrictOnDelete()`; **sin `softDeletes`**: para conservar historial se usa la columna `activo` (boolean, por defecto `true`). Si Laravel pluraliza mal el nombre de la tabla (por ejemplo `MedioPago` buscaría `medio_pagos`), declarar `protected $table` en el modelo.
- **Eliminar solo lo que no tiene registros relacionados** (llave foránea: `foreignId('user_id')->constrained()`); para conservar historial, desactivar.
- **Cada módulo lleva su archivo de tests:** por ruta, por validación y por permiso (sin permiso, 403). `php artisan test` y Pint antes de cada commit.
- No instalar paquetes extra (por ejemplo Laravel Boost) sin que el dueño lo pida.

---

## 5. Diseño y colores

**Idea general:** la marca es **naranja cálido** (alegre, de restaurante). El naranja se reserva para la identidad (login, menú lateral, avatar) y las acciones principales; las superficies donde se leen datos (tablas, campos) son **grises neutros** para que se lean claro y no cansen. El azul de la base ya no se usa.

### Paleta del sistema (`resources/css/app.css`)
- Las variables `--primary-50` a `--primary-900` (formato `R G B`) están en **naranja** (escala `orange` de Tailwind: 600 = `234 88 12`, 700 = `194 65 12`). Azul y esmeralda quedan comentados como alternativas.
- Todo lo que usa `primary-*` (`VButton` primary, `VModal`, etc.) sigue esa paleta. Para cambiar la marca del sistema se editan solo esas variables.

### Pantallas de acceso (`Pages/Auth/`)
- Diseño de pantalla dividida: panel de marca con degradado `from-orange-700 via-orange-600 to-amber-400`, círculos e íconos de comida decorativos (`lucide`), nombre **D'Santino** y lema "Salón, cocina y caja, todo en un solo lugar."; a la derecha, fondo `orange-50` con puntos y tarjeta blanca redondeada. En móvil el panel va arriba.
- `Login.vue` usa los partials `Partials/AuthBrandPanel.vue` (panel de marca, prop `subtitle`) y `Partials/AuthFormPanel.vue` (fondo con puntos + tarjeta, contenido en el slot). `ForgotPassword.vue` y `ResetPassword.vue` se entregaron **autónomos** (el mismo panel dentro del archivo): verificar con `grep` cuál es el estado real en el repo.
- Estas pantallas usan **colores fijos `orange-*`**, no `primary-*`. El botón de enviar es un `<button>` propio en `orange-700` (hover `orange-800`), no `VButton`.
- La lógica de login **no se toca al restilizar**: `route('login.try')`, error de credenciales en `form.errors.credentials`, `status`, `canResetPassword`. (Una vez se rompió el login por usar `route('login')`, que es el GET.)

### Layout (`Layouts/`)
- **`AppSidebar.vue`:** degradado vertical `from-orange-700 via-orange-600 to-orange-500`, texto blanco, logo de gorro de chef en círculo blanco junto al nombre (`VITE_APP_NAME`). Ítem activo: fondo blanco con texto `orange-700`. Hover: `bg-white/15`. Submenús con borde izquierdo `white/25`. Círculos decorativos suaves.
- **`AppHeader.vue`:** blanco, borde inferior `orange-100`, avatar con degradado `orange-500` → `orange-700`, hover `orange-50`.
- **`AppLayout.vue`:** el fondo del contenido se queda en **`bg-gray-50`** (neutro, que las tarjetas blancas resalten); no se pinta de naranja.

### Campos (`VInput.vue`, `VSelect.vue`)
- `VInput` tiene `inheritAttrs: false`: `placeholder`, `inputmode`, `step`, `autocomplete`, etc. llegan al `<input>`; `class` y `style` se quedan en el contenedor.

### Tabla (`VTable.vue`, `VTableAcciones.vue`)
- Tema AG Grid (`themeQuartz.withParams`) en **grises neutros** (`neutral`): datos con fondo `#ffffff` y texto `#262626`; **sin filas alternas** (así el hover se nota); cabecera `#f0f0f0` con texto `#171717` en negrita (si se confunde con la selección, oscurecerla a `#ebebeb`); bordes `#e5e5e5`.
- Hover de fila `#fafafa` (más claro que la cabecera). Fila seleccionada `#fff8f1` (durazno muy tenue; más fuerte: `#fff4e8`).
- **Acento apagado** para el borde de celda enfocada y casillas: `accentColor: '#e8a574'`, `focusShadow: { spread: 2, color: '#fde8d6' }`, `rangeSelectionBorderColor: '#e8a574'`. Se probó `primary-600` y salía demasiado fuerte. Casillas marcadas más firmes (opcional): `checkboxCheckedBackgroundColor: '#ea580c'`.
- Buscador y botón "Exportar CSV": `stone-*`, mismo foco que los campos.
- **Acciones por fila (`VTableAcciones`):** colores fijos. La clave `primary` (editar) es **`teal-600`** (se conserva el nombre para no tocar las pantallas); `success` emerald, `danger` red, `warning` amber, `slate` `stone-500`. Iconos por clave: `editar` lápiz, `eliminar` papelera, `ver` ojo, `estado` Power, `agotar` Ban, `disponible` CheckCircle2. Cada acción acepta `visible(fila)`, y `label` y `color` pueden ser funciones de la fila.

### Colores con significado (se mantienen)
| Color | Uso |
| --- | --- |
| Verde | Crear, guardar, activar (botón "Nuevo …") |
| Rojo | Peligro: eliminar, desactivar |
| Amarillo | Precaución |
| Teal | Editar en las tablas |
| Naranja (`primary`) | Marca y acciones principales |
| Gris | Neutro: cancelar, cerrar |

---

## 6. Base de datos: tablas maestras (primera tanda)

Migraciones en `database/migrations/2026_11_28_100001` a `100005` (el prefijo mantiene el orden de las llaves foráneas). **Ya migradas, con modelos, permisos, rutas, menú "Maestros" y pantallas CRUD** (crear, editar, activar/desactivar, eliminar; el borrado lo bloquea la llave foránea y avisa que se desactive). Productos además tiene la acción **Marcar agotado / disponible** (permiso aparte `productos.disponibilidad`).

| Tabla | Columnas (además de `id` y `timestamps`) | Notas |
| --- | --- | --- |
| `salas` | `nombre` (único, 60), `orden`, `activo` | Salón, terraza, barra… |
| `mesas` | `sala_id` (FK), `nombre` (30), `capacidad` (por defecto 4), `orden`, `activo` | Único `(sala_id, nombre)` |
| `categorias` | `nombre` (único, 80), `orden`, `activo` | Entradas, platos de fondo, bebidas… |
| `productos` | `categoria_id` (FK), `nombre` (150), `descripcion` (opcional), `precio`, `disponible`, `activo` | Único `(categoria_id, nombre)` |
| `medios_pago` | `nombre` (único, 60), `activo` | Solo nombre: al cobrar solo se elige el medio |

**Decisiones tomadas (no reabrir sin hablar con el dueño):**
- **`orden`** es el número que decide la posición en pantalla (sin él saldría alfabético). Se mantiene en `salas`, `mesas` y `categorias`: en categorías para que la carta salga Entradas → Fondos → Postres → Bebidas, y en mesas porque por nombre "Mesa 10" saldría antes que "Mesa 2". En `salas` es opcional y se puede quitar.
- **La mesa no guarda su estado.** Libre, Ocupada y Por cobrar se calculan a partir de la cuenta abierta de esa mesa, para que nunca queden desincronizados.
- **Productos tiene dos banderas:** `activo` = sigue o no en la carta; `disponible` = hoy hay o no hay (lo cambia el mozo o cocina rápido).
- **Precio en la cuenta:** cuando se diseñen las cuentas, cada ítem guardará **el precio del momento**, no apuntará al precio actual del producto, para que cambiar un precio no altere ventas pasadas.
- **`medios_pago` solo con nombre y `activo`** (sin `tipo` ni `orden`; salen por orden de creación). Habrá un registro **"Efectivo"**, creado en un seeder como el primero y **bloqueado en la pantalla** (no se renombra ni se borra), porque el arqueo de caja identificará el efectivo por ese registro.
- **Sin `destino` en categorías:** no hay barra, todas las comandas van a cocina (si algún día hace falta, se agrega con una migración).
- **Sin `costo` en productos por ahora:** se agregará con una migración cuando se construyan los reportes de rentabilidad (sería un número escrito a mano por producto, sin recetas).
- El modelo `MedioPago` necesita `protected $table = 'medios_pago';`. Los demás (`Sala`, `Mesa`, `Categoria`, `Producto`) no.

**Tablas maestras que faltan:** comprobantes internos (series y correlativos, la más delicada), clientes, zonas de reparto y proveedores.

---

## 7. Pendientes heredados

- Para las tablas maestras: modelos, permisos en `config/permisos.php` (`salas`, `mesas`, `categorias`, `productos`, `medios_pago`), seeder de permisos y del medio de pago "Efectivo", y las pantallas con su archivo de tests. **Empezar por Salas y Mesas.**
- Revisar con `grep` que no queden `blue-*` ni `indigo-*` en otros componentes y pantallas (`VModal`, `VConfirm`, `VAlert`, `VToast`, `Perfil`, `Inicio`, botones) y que el modal se vea bien con la paleta naranja.
- Unificar las pantallas de acceso: `ForgotPassword.vue` y `ResetPassword.vue` repiten el panel; deberían usar `AuthBrandPanel` y `AuthFormPanel` como `Login.vue`.
- `Layouts/` y `Auth/` usan `orange-*` fijo; si algún día cambia la marca hay que editar también esos archivos (o migrarlos a `primary-*`).
- Poner `VITE_APP_NAME="D'Santino"` en el `.env` (el menú lo lee de ahí; el panel de acceso lo tiene escrito fijo).
- `VInput` no pasa atributos como `autocomplete` al `<input>` (van al `div` exterior): usar `inheritAttrs: false` y `v-bind="$attrs"` en el input.
- `ResetPassword.vue`: los campos de contraseña tienen `type="text"`; cambiarlos a `password` salvo que sea a propósito.
- Cambio obligatorio de contraseña en el primer ingreso.
- Reescribir los tests de login, logout, contraseña y perfil.
- `README.md` con la instalación nativa y la creación de `restaurante_test`.
- "¿Olvidaste tu contraseña?" sin SMTP no envía correos: decidir si se oculta.
- `VTextarea`, `VCheckbox`, `VDatePicker` y `VMoney`: crearlos cuando el primer módulo los pida (`VMoney` se necesitará pronto para precios).

---

## 8. Historial (lo más reciente primero)

### 2026-11-28 (CRUD de maestros: salas, mesas, categorías, productos y medios de pago)
- Se construyeron los cinco maestros con el patrón de Usuarios: modelo, controlador con `validar()`, permisos `modulo.accion`, rutas, grupo "Maestros" en el menú y `Index.vue` con `VTable`, `VModal`/`VForm` y `VConfirm`. Los usuarios y roles se movieron a `Pages/Seguridad/` y los maestros a `Pages/Maestros/`.
- Reglas: solo se crea bajo un padre activo (mesa en sala activa, producto en categoría activa); nombre único dentro del padre; `orden` automático; eliminar protegido por FK con aviso de desactivar. Productos: precio con 2 decimales (texto con coma o punto) y acción separada "agotado / disponible" con su permiso.
- Componentes: `VInput` ahora pasa los atributos extra al `<input>` (`inheritAttrs: false`); `VTableAcciones` suma los iconos `agotar` y `disponible`.
- Decisión del dueño: los tests y factories de los maestros se hacen después (solo Salas tiene tests).
- **Siguiente paso:** probar las cinco pantallas a mano; seeder y bloqueo del medio "Efectivo"; correr el seeder de permisos y crear los roles del restaurante; luego tests de maestros o seguir con **Caja** (turnos y arqueo), que necesita los medios de pago, y responder las decisiones abiertas (ancho de la ticketera).

### 2026-11-28 (primeras migraciones de las tablas maestras)
- Se diseñaron y entregaron las migraciones de `salas`, `mesas`, `categorias`, `productos` y `medios_pago` (detalle y decisiones en la sección 6). Se agregó a las Convenciones la regla de migraciones (español plural, `restrictOnDelete`, sin `softDeletes`, `activo`).
- Decisiones del dueño durante el diseño: `medios_pago` solo con nombre (el efectivo será un registro fijo); se quitó `destino` de categorías (todo va a cocina) y `costo` de productos (se agrega con los reportes); se mantiene `orden`.
- **Siguiente paso:** correr `php artisan migrate` y revisar las tablas en Navicat; crear los modelos (con `$table` en `MedioPago`), definir los permisos y construir la pantalla **Salas y Mesas** (`Pages/Salas/Index.vue` + controlador + tests) copiando el patrón de Usuarios. Pendiente del módulo 0 si aún no está hecho: roles Cajero, Mozo, Cocina y Repartidor y las decisiones abiertas (al menos el ancho de la ticketera).

### 2026-11-28 (rediseño visual: colores y pantallas de acceso)
- La paleta `primary-*` de `app.css` pasó de azul a **naranja**; el azul y el esmeralda quedan comentados.
- **Pantallas de acceso** rediseñadas (login, recuperar y restablecer contraseña) con panel de marca naranja y tarjeta sobre fondo crema con puntos; se crearon `AuthBrandPanel` y `AuthFormPanel`. Se corrigió un error propio: el login enviaba a `route('login')` en vez de `login.try` y no mostraba `credentials`; ya conserva la lógica original.
- **Layout:** sidebar con degradado naranja y logo, header blanco con acentos naranja; el fondo del contenido se queda en `gray-50` (se probó crema y se descartó).
- **Campos y tabla** con grises neutros y foco discreto; hover de fila casi blanco, selección en durazno tenue y acento de celda en naranja apagado `#e8a574` (el naranja fuerte se descartó). Botón de editar de las tablas en teal.
- Decisión: el naranja es solo para marca y acciones principales; lo que se lee (tablas, campos) va en neutros.
- **Siguiente paso:** terminar la revisión de colores pendiente (sección 7) y seguir con el módulo 0: `.env` con `DB_DATABASE=restaurante`, crear `restaurante_test`, `composer install`, `npm install`, `php artisan key:generate`, `php artisan migrate --seed`; definir los permisos del restaurante y los roles Cajero, Mozo, Cocina y Repartidor; responder las decisiones abiertas (al menos el ancho de la ticketera); empezar el módulo 1 con **Salas y Mesas**.

### 2026-11-28 (inicio del proyecto)
- Repositorio creado a partir de la base, definidos el alcance, el entorno nativo en Windows y el orden de módulos.
- **Siguiente paso:** módulo 0: `.env` con `DB_DATABASE=restaurante`, crear `restaurante_test`, `composer install`, `npm install`, `php artisan key:generate`, `php artisan migrate --seed`; definir los permisos del restaurante y los roles Cajero, Mozo, Cocina y Repartidor; responder las decisiones abiertas (al menos el ancho de la ticketera); empezar el módulo 1 con **Salas y Mesas**.