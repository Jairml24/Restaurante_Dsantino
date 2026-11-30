# Restaurante Dsantino (Laravel + Inertia + Vue)

> **Para cualquier Claude que lea esto:** lee este archivo, revisa `git log --oneline -10` y verifica con `git`/`grep`
> antes de dar algo por hecho. Sigue las **Convenciones**. Se trabaja en una sola rama y un solo chat a la vez; al terminar,
> cuando el dueño lo pida, entrega el resumen para el **Historial**. El dueño copia el código a mano: no ejecutar comandos ni
> instalar nada salvo que lo pida, y entregar archivos completos, sin explicaciones largas.

---

## 1. Proyecto

Sistema de gestión para restaurantes, a medida. Se usa en PC (servidor, caja, administración), celulares (mozos, cocina, reparto) y ticketera.
Repositorio: https://github.com/Jairml24/Restaurante_Dsantino. Nació el 2026-11-28 como copia, sin historial, de la plantilla
https://github.com/Jairml24/JML_Laraverl-inertia-base (su `NOTAS.md` guarda el historial de la base).

**Módulos y estado:**
1. **Maestros** — **hechos:** salas, mesas, categorías, productos y medios de pago (CRUD completo). **Faltan:** **comprobantes internos (series y correlativos) → siguiente sesión**, clientes, zonas de reparto, proveedores.
2. **Caja** — **hecho:** turnos por cajero (abrir, ingresos y egresos de efectivo, cerrar con arqueo), historial de turnos para el administrador y ajustes posteriores al cierre. **Faltan:** comprobante interno emitido al cobrar (siguiente sesión) y bloquear el cierre con cuentas por cobrar.
3. **POS de salón** — **hecho:** mapa de mesas (Libre, Ocupada, Por cobrar, con refresco automático), abrir y anular cuenta vacía, pedido (carta por categorías, agotados bloqueados, cantidades, notas), enviar a cocina (solo marca el producto como enviado), pedir la cuenta y volver a abrirla, **cobro con pagos mixtos y vuelto**. **Faltan:** ticket y pre-cuenta imprimibles (siguiente sesión), dividir y unir cuentas, cancelar un producto ya enviado (con permiso y motivo), pantalla de cocina.
4. **Llevar y delivery:** costo de envío, ficha de entrega y 6 estados (Pedido recibido, En preparación, Listo para despacho, En camino, Entregado, Cancelado con motivo). Sin empezar (`cuentas.tipo` y `costo_envio` ya existen).
5. **Inventario y compras:** ingresos y salidas en bruto, stock; aquí vivirán los **gastos con cualquier medio de pago**.
6. **Reportes:** ventas, platos más vendidos y rentabilidad, ocupación de mesas, desempeño por usuario, costos vs utilidad (se agregará `costo` a productos).

**No incluye:** facturación electrónica SUNAT (los comprobantes son **solo de uso interno**), recetas con descuento de insumos, modificadores estructurados.
**Orden:** 0 ajustes y roles → 1 Maestros → 2 Caja → 3 POS de salón → 4 Llevar y delivery → 5 Inventario → 6 Reportes → 7 Pruebas e impresión.

**Decisiones abiertas (preguntar al dueño):** ancho de la ticketera (80 o 58 mm; propuesta: empezar con 80 mm); tipos de comprobante (¿solo "Nota de venta" o también formatos internos de boleta y factura con datos del cliente?); datos del local para el ticket (nombre, dirección, teléfono, RUC, mensaje al pie); impresión desde el navegador (propuesta, funciona hoy) o directa sin diálogo (ESC/POS, más adelante); si la PC servidor también es caja; comandas en pantalla de cocina, impresas o ambas; quién cobra (`salon.cobrar` es un permiso aparte, se decide al armar los roles); logo definitivo (nombre **D'Santino**, logo provisional de gorro de chef de `lucide`).

---

## 2. Entorno

- **Nativo en Windows, sin Docker ni WSL.** Desarrollo: Laragon (solo Apache + PHP 8.5.13), MySQL 9.7.4 LTS como servicio, Navicat. Bases `restaurante` (usuario propio, no `root`) y `restaurante_test`.
- **Producción** (PC de escritorio del cliente): MySQL y Apache + PHP (Thread Safe x64) como servicios en inicio automático; el resto entra por `http://IP-del-servidor` (puerto 80, solo red privada); MySQL nunca expuesto (`bind-address=127.0.0.1`); IP fija, sin suspensión, **respaldos diarios** con `mysqldump` fuera de la PC, UPS, OPcache, `APP_DEBUG=false`. El frontend se compila en desarrollo y se copia; el servidor no lleva Node.
- Stack: Laravel 13, Inertia 2, Vue 3 (`<script setup>`), Vite, Tailwind 3, spatie/laravel-permission, vee-validate, AG Grid Community. Gestor JS: **npm**.
- **Tiempo real = polling** de Inertia (`usePoll(5000, { only: [...] })`), sin websockets. Hoy en el mapa de mesas y en la cuenta; cocina y delivery usarán lo mismo.

---

## 3. Heredado de la base (lo que no se ve a simple vista)

- Login por **DNI**, no email (`users`: `dni`, `email` opcional, `activo`). Seeder `ADMIN` / `123456`: **cambiar antes de producción**.
- Permiso = `modulo.accion`, declarado en `config/permisos.php`. Un usuario tiene **un solo rol**; Administrador puede todo y no se edita. Un permiso nuevo no aparece hasta correr `php artisan db:seed --class=RolesPermisosSeeder`.
- Patrón a copiar: `Seguridad/Usuarios/Index.vue` + `UserController` (tabla, modal crear/editar, confirmaciones). Para un maestro simple, `Maestros/Categorias/Index.vue` + `CategoriaController`; con lista desplegable de otra tabla, `Maestros/Mesas/Index.vue` + `MesaController`.
- `VConfirm` no se cierra solo: el padre lo cierra en `onSuccess`, así, si el servidor rechaza la acción, queda abierto.
- Los tests (`php artisan test`) corren contra `restaurante_test`; solo prueban el servidor, lo visual se revisa a mano. La guardia que los detiene si la base no termina en `_test` **no está implementada** (ver Pendientes): verificar que `phpunit.xml` apunte a `restaurante_test` antes de correrlos.

---

## 4. Convenciones

- Interfaz y mensajes **en español**; nombres de negocio en español (`Mesa`, `Sala`, `Cuenta`).
- **Un módulo = una carpeta** con su `Index.vue`; crear y editar en **modales** dentro del mismo archivo (sin páginas `Create`/`Edit`). Carpetas de `Pages/`: `Maestros/<Modulo>/`, `Seguridad/`, `Caja/`, `Salon/`. Los controladores van planos en `app/Http/Controllers/` (el controlador renderiza, por ejemplo, `Maestros/Mesas/Index`).
- **Controlador por módulo** con la validación dentro, en un método privado `validar()` compartido por `store` y `update` (sin `FormRequest`).
- **Permisos por módulo:** bloque en `config/permisos.php` → correr el seeder → `can:` en cada ruta → `can()` en Vue y `permiso` en `navigation.js`.
- **Toda tabla usa `VTable`; todo formulario emergente usa `VModal` + `VForm`** (botón de enviar en el `footer` con `form="id"`); **toda confirmación usa `VConfirm`**; las listas usan `VSelect`.
- **Maestros con relación** (mesa → sala, producto → categoría): solo se ofrecen registros **activos**; al editar se conserva el actual aunque esté inactivo ("(inactiva)"). El nombre es único **dentro del padre** (`Rule::unique(...)->where(...)`).
- **Orden:** si `orden` llega vacío, al crear va al final (`max + 1`) y al editar se conserva (`??=`).
- **Eliminar solo lo que no tiene registros relacionados** (FK `restrictOnDelete`; se captura SQLSTATE 23000 y se avisa que se desactive). Para conservar historial se usa `activo`; **sin `softDeletes`**.
- **Dinero:** `decimal(10,2)`. Campos con decimales: `VInput type="text" inputmode="decimal"` (acepta coma o punto; `form.transform` la cambia a punto) y el servidor valida `numeric|decimal:0,2`. La regla `numeric` de vee-validate solo acepta enteros: no usarla para decimales. Las **comparaciones y sumas de dinero se hacen en céntimos enteros** (nunca con floats).
- **Concurrencia:** toda operación que modifica una cuenta o registra pagos va en `DB::transaction` con `lockForUpdate()` sobre la cuenta. En pantalla, los toques seguidos se juntan en una cola y se envían de uno en uno. **Los correlativos de los comprobantes se asignan igual:** dentro de la transacción del cobro, bloqueando la serie.
- **Estados como texto**, no `enum` de MySQL (cuenta: `abierta`, `por_cobrar`, `pagada`, `anulada`; ítem: `pendiente`, `enviado`, `listo`, `servido`, `anulado`).
- **Migraciones:** tablas en español y plural; `foreignId(...)->constrained('tabla')->restrictOnDelete()`. Si Laravel pluraliza mal, declarar `protected $table` en el modelo (`MedioPago`, `TurnoCaja`, `MovimientoCaja`).
- **Lo registrado no se edita ni se borra:** los cierres de turno, los pagos y los comprobantes se corrigen con **ajustes o anulaciones** que dejan rastro, no modificando el original.
- **Colores:** ver sección 5. **Sin `blue-*` ni `indigo-*`** en ningún componente.
- **Tests:** cada módulo debería llevar los suyos (ruta, validación, permiso/403), pero el dueño difirió los de maestros y ventas (ver Pendientes). `php artisan test` y Pint antes de cada commit.
- No instalar paquetes extra (por ejemplo Laravel Boost) sin que el dueño lo pida.

---

## 5. Diseño y colores

**Idea general:** la marca es **naranja cálido** (alegre, de restaurante). El naranja se reserva para la identidad (login, menú lateral, avatar) y las acciones principales; lo que se lee (tablas, campos) va en **grises neutros**. El azul de la base ya no se usa.

- **Paleta** (`resources/css/app.css`): `--primary-50` a `--primary-900` en naranja (600 = `234 88 12`). Todo lo que usa `primary-*` sigue esa paleta.
- **Pantallas de acceso** (`Pages/Auth/`): pantalla dividida con panel de marca (`AuthBrandPanel`) y tarjeta sobre fondo crema con puntos (`AuthFormPanel`), colores fijos `orange-*`. `ForgotPassword` y `ResetPassword` repiten el panel (verificar con `grep`). **No tocar la lógica del login** (`route('login.try')`, `form.errors.credentials`).
- **Layout:** sidebar con degradado naranja y logo de gorro de chef; header blanco con acentos naranja; fondo del contenido `bg-gray-50`.
- **Campos:** borde `gray-300`, foco neutro `stone-500` con anillo `stone-200`, error en rojo suave. `VInput` tiene `inheritAttrs: false`: `placeholder`, `inputmode`, `step`, etc. llegan al `<input>`; `class` y `style` se quedan en el contenedor.
- **Tabla** (`VTable`, tema AG Grid en grises, hover casi blanco, selección durazno tenue, acento `#e8a574`). **Acciones por fila** (`VTableAcciones`): colores fijos (`primary` = editar en `teal-600`, `success` emerald, `danger` red, `warning` amber, `slate` stone); iconos por clave: `editar`, `eliminar`, `ver`, `estado`, `agotar`, `disponible`. Cada acción acepta `visible(fila)`; `label` y `color` pueden ser funciones de la fila.
- **Mapa de mesas** (`Salon/Index.vue`): compacto y táctil. Cada sala es una tarjeta plegable (todas desplegadas por defecto; el estado plegado se recuerda en `localStorage` de cada dispositivo) con los contadores libres/ocupadas/por cobrar a la derecha del nombre; filtros por estado arriba; mesas con fondo de color completo (verde libre, rojo ocupada, ámbar por cobrar).
- **Cuenta** (`Salon/Cuenta.vue`): en celular, pestañas Carta / Pedido; en pantalla grande, las dos columnas juntas. Botones táctiles de 36 px o más. El cobro vive en `Salon/Partials/CobroModal.vue`.

| Color | Uso |
| --- | --- |
| Verde | Crear, guardar, activar, libre, ingresos |
| Rojo | Peligro: eliminar, desactivar; mesa ocupada; egresos |
| Ámbar | Precaución; por cobrar; agotado; "después del cierre" |
| Teal | Editar en las tablas |
| Naranja (`primary`) | Marca y acciones principales |
| Gris | Neutro: cancelar, cerrar |

---

## 6. Base de datos

### Maestros (`2026_11_28_100001` a `100005`)

| Tabla | Columnas (además de `id` y `timestamps`) | Notas |
| --- | --- | --- |
| `salas` | `nombre` (único), `orden`, `activo` | |
| `mesas` | `sala_id`, `nombre`, `capacidad` (4), `orden`, `activo` | Único `(sala_id, nombre)` |
| `categorias` | `nombre` (único), `orden`, `activo` | |
| `productos` | `categoria_id`, `nombre`, `descripcion`, `precio`, `disponible`, `activo` | Único `(categoria_id, nombre)`; `activo` = en la carta, `disponible` = hay hoy |
| `medios_pago` | `nombre` (único), `activo` | **"Efectivo"** lo crea `MediosPagoSeeder`; es fijo (no se edita, desactiva ni elimina); `MedioPago::EFECTIVO` |

### Ventas (`2026_11_29_100001` a `100006`)

| Tabla | Columnas clave | Notas |
| --- | --- | --- |
| `turnos_caja` | `user_id`, `monto_apertura`, `abierto_at`, `cerrado_at` (null = abierto), `efectivo_esperado`, `efectivo_contado`, `diferencia`, `diferencia_original`, `observacion` | Un solo turno abierto por usuario (lo valida la app); varios cajeros a la vez |
| `movimientos_caja` | `turno_id`, `user_id`, `tipo` (ingreso/egreso), `monto`, `concepto`, `posterior_cierre` | Solo **efectivo** |
| `cuentas` | `tipo` (salon/llevar/delivery), `estado`, `mesa_id`, `user_id`, `comensales`, `dividida_de_id`, `unida_a_id`, `costo_envio`, `total`, `abierta_at`, `pagada_at`, `motivo_anulacion` | Una mesa puede tener varias cuentas a la vez; `total` se guarda al cobrar |
| `cuenta_items` | `cuenta_id`, `producto_id`, `nombre`, `precio_unitario`, `cantidad`, `observacion`, `estado`, `enviado_at` | Guarda **nombre y precio del momento** |
| `pagos` | `cuenta_id`, `turno_id`, `medio_pago_id`, `user_id`, `monto`, `monto_recibido`, `vuelto` | Pago mixto = varias filas; `monto` es lo aplicado a la cuenta |

**Decisiones tomadas (no reabrir sin hablar con el dueño):**
- **La mesa no guarda su estado:** Libre, Ocupada y Por cobrar se calculan de sus cuentas `abierta` / `por_cobrar`.
- **Efectivo fijo** porque el arqueo lo identifica por ese registro. Los demás medios (Yape, tarjeta, etc.) son solo etiquetas, sin lógica propia.
- **Arqueo:** `esperado = apertura + cobros en efectivo (pagos.monto) + ingresos − egresos`. Los medios que no son efectivo **no pasan por el cajón** y no entran al esperado; el "total vendido" suma todos los medios.
- **Vuelto:** solo el efectivo puede recibir de más. Los pagos de una cuenta deben sumar **exactamente** su total (se recalcula en el servidor al cobrar). Cobrar exige turno abierto del que cobra.
- **Ingresos y egresos de caja = solo efectivo.** Gastos pagados con Yape, transferencia u otro medio van al módulo de Inventario y compras, no a Caja.
- **Turno cerrado = inmutable.** Una omisión se corrige con un **ajuste** (permiso `caja.ajustar`): agrega un movimiento marcado `posterior_cierre`, recalcula esperado y diferencia, y `diferencia_original` conserva cómo cerró el cajero.
- **Anular una cuenta** solo si no tiene productos (queda con estado `anulada`, no se borra). Cancelar productos ya enviados será una función aparte con permiso y motivo.
- Sin `destino` en categorías (todo va a cocina) y sin `costo` en productos por ahora (se agrega con los reportes).

### Comprobantes internos (diseño previsto, **por construir en la próxima sesión**)
- **Maestro de series** (por tipo de comprobante, por ejemplo "Nota de venta" serie `N001`): guarda el siguiente correlativo. El número lo asigna el sistema, nadie lo escribe.
- **Tabla de comprobantes:** uno por cuenta cobrada, con tipo, serie, número (único por serie), total, estado (emitido o anulado, con motivo), quién lo emitió, turno y fecha; datos del cliente (documento y nombre) solo si el tipo los pide.
- **Emisión al cobrar:** dentro de la misma transacción del cobro, con la serie bloqueada (`lockForUpdate`), para que dos cajeros a la vez no reciban el mismo número ni se salten uno.
- **Ticket:** vista aislada con CSS para la ticketera (propuesta: 80 mm, impresión desde el navegador), que se abre al terminar el cobro y permite reimprimir. La **pre-cuenta** usa la misma vista, sin número.
- **Anulación:** los comprobantes nunca se borran; se anulan con motivo y permiso, y el número queda registrado como anulado.

---

## 7. Flujos y permisos de lo construido

- **Turno:** Caja → Turno actual: abrir con el efectivo inicial, registrar ingresos y egresos, cerrar contando el efectivo (el sistema compara y guarda sobra o falta). Historial de turnos (todos los cajeros, con detalle y ajustes) para quien tenga `caja.historial`.
- **Salón:** el mozo toca una mesa libre (abre la cuenta) → agrega productos → **Enviar a cocina** → **Pedir la cuenta** (mesa por cobrar; el pedido ya no admite cambios, se puede volver a abrir) → **Cobrar** (modal de pagos). Un producto igual sin enviar y sin nota se suma a su línea; con nota va aparte.
- **Permisos:** `caja.` ver, abrir, movimientos, cerrar, historial, ajustar; `salon.` ver, abrir, anular, pedido, cobrar; más los `ver/crear/editar/estado/eliminar` de cada maestro y `productos.disponibilidad`. Falta decidir qué rol tiene qué.

---

## 8. Pendientes

**Próxima sesión (ya acordado):**
1. **Maestro de comprobantes** (series y correlativos): migraciones, modelo, CRUD en Maestros, permisos y menú.
2. **Conectar el cobro con el comprobante:** emitirlo dentro de la transacción de `SalonController::cobrar`, mostrar el ticket al terminar y permitir reimprimir (y la pre-cuenta con la misma vista).
3. Antes de empezar, el dueño responde las decisiones abiertas de la sección 1: ancho de la ticketera (propuesta: 80 mm), tipos de comprobante (propuesta: solo "Nota de venta" para arrancar), datos del local para el ticket e impresión desde el navegador.

**Después:**
- **Roles del restaurante:** Cajero, Mozo, Cocina y Repartidor en el seeder con sus permisos (ejemplo: el mozo con `salon.ver`, `salon.abrir`, `salon.pedido` y `productos.disponibilidad`). Necesita el `RolesPermisosSeeder` actual.
- **Tests** (solo Salas tiene): maestros, Caja y cobro (el dinero es lo más importante), más `MesaFactory` para que pasen los dos tests de `SalasTest` que usan mesas; verificar que `SalasTest` use `->component('Maestros/Salas/Index')`.
- Guardia `_test` en `tests/TestCase.php` (la base de tests no debe poder borrar la base real).
- **Dividir y unir cuentas** (ya hay `dividida_de_id` y `unida_a_id`); si una mesa tiene varias cuentas, tocarla debe ofrecer cuál abrir (hoy entra a la primera).
- **Cancelar productos enviados** con permiso y motivo; **pantalla de cocina** (decidir si pantalla, impresa o ambas) y estados `listo` y `servido` de los ítems.
- **Bloquear el cierre del turno** si el cajero tiene cuentas por cobrar.
- Maestros que faltan: clientes, zonas de reparto, proveedores. Delivery: datos del cliente y de la entrega en la cuenta (migración nueva). `costo` en productos para los reportes. `VMoney` y `VTextarea`/`VCheckbox`/`VDatePicker` si algún módulo los pide.
- Revisar con `grep` que no queden `blue-*` ni `indigo-*`; unificar `ForgotPassword` y `ResetPassword` con `AuthBrandPanel` y `AuthFormPanel`; en `ResetPassword` los campos de contraseña tienen `type="text"`.
- `Layouts/` y `Auth/` usan `orange-*` fijo (si cambia la marca, editarlos). Poner `VITE_APP_NAME="D'Santino"` en el `.env`.
- Cambio obligatorio de contraseña en el primer ingreso (`ADMIN` / `123456` no puede llegar a producción).
- Reescribir los tests de login, logout, contraseña y perfil. `README.md` con la instalación nativa y la creación de `restaurante_test`. "¿Olvidaste tu contraseña?" sin SMTP no envía correos: decidir si se oculta.
- Dejar **privado** el repo de la base (su historial tiene una contraseña de SQL Server).

---

## 9. Historial (lo más reciente primero)

### 2026-11-29 (Caja, salón y cobro)
- **Caja:** turnos, ingresos y egresos de efectivo, cierre con arqueo, historial de turnos con detalle y **ajustes posteriores al cierre** (con `diferencia_original`). Medio "Efectivo" fijo con seeder.
- **Ventas:** migraciones de `turnos_caja`, `movimientos_caja`, `cuentas`, `cuenta_items` y `pagos` (ver sección 6).
- **Salón:** mapa de mesas con refresco automático, rediseñado compacto y táctil (salas plegables, filtros); abrir y anular cuenta; pedido con carta por categorías, cantidades, notas y envío a cocina; pedir la cuenta y reabrirla; **cobro con pagos mixtos y vuelto** contra el turno abierto.
- Se corrigió un error 500 al tocar productos muchas veces seguidas: bloqueo de la cuenta en el servidor (`lockForUpdate`) y cola de toques en pantalla.
- Decisiones: gastos con otros medios van a Compras; el polling se usa en mapa y cuenta; mozo y cajero pueden separarse por permiso (`salon.cobrar`); los comprobantes son internos, con correlativo asignado por el sistema al cobrar.
- **Siguiente paso (mañana):** maestro de comprobantes (series y correlativos) y conectarlo al cobro con el ticket imprimible (ver Pendientes, "Próxima sesión"). Antes, el dueño responde: ancho de la ticketera, tipos de comprobante, datos del local e impresión. Después: roles del restaurante, dividir y unir cuentas y pantalla de cocina.

### 2026-11-28 (maestros, migraciones y rediseño visual)
- Se crearon y migraron `salas`, `mesas`, `categorias`, `productos` y `medios_pago`, con su CRUD (patrón de Usuarios), permisos, rutas y grupo "Maestros". Usuarios y roles pasaron a `Pages/Seguridad/` y los maestros a `Pages/Maestros/`. `VInput` pasa atributos al `<input>`; `VTableAcciones` suma los iconos `agotar` y `disponible`.
- Rediseño visual: paleta `primary-*` en naranja, pantallas de acceso con panel de marca, layout con sidebar naranja; campos y tablas en grises neutros.
- Decisión del dueño: los tests y factories de los maestros se hacen después.

### 2026-11-28 (inicio del proyecto)
- Repositorio creado a partir de la base; definidos el alcance, el entorno nativo en Windows y el orden de módulos.