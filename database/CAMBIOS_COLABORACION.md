# Modo Colaboración — Documentación de Cambios

**Fecha:** 2026-03-18
**Versión:** 1.0
**Propósito:** Permitir que dos personas trabajen en pareja durante la toma de inventario, donde una persona revisa/cuenta y la otra ingresa los datos al sistema, bajo el nombre del usuario responsable.

---

## Problema que resuelve

El proceso de toma de inventario se realiza entre dos personas:
1. **Primera vuelta:** Persona A cuenta, Persona B anota en papel.
2. **Segunda vuelta:** Persona B cuenta (verifica), Persona A ingresa al sistema.

Sin esta funcionalidad, si ambas personas ingresaban datos para el mismo lote, el sistema los trataba como **dos conteos independientes**, generando registros duplicados por usuario. Con el modo colaboración, ambas personas trabajan como una sola unidad: los datos se guardan bajo el nombre del usuario principal, pero queda registro de quién los ingresó físicamente.

---

## Cambios en la base de datos

### Nueva columna: `inventario.ingresado_por`

```sql
ALTER TABLE inventario ADD COLUMN ingresado_por INT DEFAULT NULL AFTER usuario_id;
```

| Campo | Tipo | Descripción |
|---|---|---|
| `usuario_id` | INT | Dueño del inventario (usuario responsable / principal) |
| `ingresado_por` | INT | Quién escribió físicamente los datos (puede ser el colaborador) |

- Cuando no hay colaboración: `ingresado_por = usuario_id`
- Cuando hay colaboración: `usuario_id` = usuario principal, `ingresado_por` = colaborador que tecleó
- Registros anteriores tienen `ingresado_por = NULL` (se muestran sin esta información)

**Script de migración:** `database/update_colaboracion.sql`

---

## Archivos modificados

### 1. `admin/sales/manage_new.php` — Modal "Nuevo Inventario"

**Cambios:**
- Se carga la lista de usuarios del sistema para mostrarla en el dropdown de colaboración.
- Se agregó el selector **"Modo de trabajo"** con dos opciones:
  - `Trabajando solo` (valor `0`) — comportamiento original sin cambios.
  - `Colaborando con [Nombre]` — activa el modo colaboración.
- Al confirmar la zona y redirigir, el valor de `colaborar_con` se incluye en la URL de destino.

**Flujo:**
`Modal → selecciona modo + zona → valida con valid_site_new → redirige a manage_sale`

---

### 2. `admin/sales/manage_edit.php` — Modal "Editar Inventario"

**Cambios idénticos** a `manage_new.php`:
- Lista de usuarios para el dropdown de colaboración.
- Selector "Modo de trabajo".
- `colaborar_con` incluido en la URL de redirección.

---

### 3. `admin/sales/manage_sale.php` — Pantalla principal de ingreso

**Cambios:**

#### PHP (bloque superior)
- Lee `colaborar_con` del parámetro GET (enviado desde los modales).
- Valida que el ID del colaborador exista en la base de datos.
- Si hay colaboración, carga las **notas (detalle) del usuario principal**, no del colaborador.

#### Formulario HTML
- Campo oculto `<input name="colaborar_con">` que se envía junto con los datos al guardar.
- **Banner informativo** azul visible cuando el modo colaboración está activo:
  > *"Modo colaboración: estás ingresando datos para [Nombre]. Los productos se guardarán bajo su nombre."*

#### Tabla de productos (modo edición)
- El query ahora incluye `ingresado_por` y hace JOIN con `users` para obtener el nombre de quien ingresó.
- La lógica `$es_mi_producto` fue actualizada:
  ```
  Antes: producto es mío si usuario_id == mi ID
  Ahora: también si colaborar_con > 0 Y usuario_id == ID del principal
  ```
  Esto permite que el colaborador vea los botones de eliminar en los productos del principal.
- En la columna **Cantidad**, si el producto fue ingresado por alguien diferente al dueño, aparece el nombre del colaborador con ícono de teclado.

#### JavaScript — función `rem()` (eliminar producto)
- Se agrega `colaborar_con` en los datos enviados al AJAX de eliminación, para que el backend aplique la lógica correcta de permisos.

---

### 4. `classes/Master.php` — Lógica de negocio

#### Función `save_inv()`
```
ingresado_por = ID del usuario que está logueado (quien teclea)
colaborar_con = ID del usuario principal (si hay colaboración)
usuario       = colaborar_con ?? ingresado_por
```
- Los registros en `inventario` se guardan con `usuario_id = usuario` (el principal) y `ingresado_por` (el colaborador).
- Si no hay colaboración, ambos campos tienen el mismo valor.

#### Función `valid_site_new()`
- Lee `colaborar_con` del POST.
- Si hay colaboración, verifica disponibilidad de zona para el **usuario principal** (no para el colaborador).
- El mensaje de error indica si es el usuario principal o el usuario actual quien ya tiene inventario activo.

#### Función `delete_prod()`
- Lee `colaborar_con` del POST.
- Lógica de permisos ampliada:
  | Rol | Puede eliminar |
  |---|---|
  | Administrador | Cualquier registro |
  | Colaborador activo | Sus propios registros O los del usuario principal |
  | Usuario regular | Solo sus propios registros |

---

### 5. `admin/sales/view_sales.php` — Vista consolidada

**Cambios:**
- El query principal ahora incluye `ingresado_por` con JOIN a `users` para obtener el nombre del colaborador.
- En la columna **Usuario**, si el producto fue ingresado por alguien diferente al responsable, aparece debajo el nombre del colaborador con ícono de teclado (⌨).

---

## Flujo completo del modo colaboración

```
1. Usuario B (colaborador) abre el modal "Nuevo" o "Editar"
2. Selecciona "Colaborando con [Usuario A]" en "Modo de trabajo"
3. Selecciona la zona y confirma
4. Sistema verifica que Usuario A no tenga ya un inventario activo en esa zona
5. Se redirige a manage_sale con ?colaborar_con=ID_de_A en la URL
6. Se muestra banner azul: "Estás ingresando datos para [Usuario A]"
7. Usuario B agrega productos y guarda
8. Los registros quedan en inventario con:
   - usuario_id    = ID de Usuario A (el responsable)
   - ingresado_por = ID de Usuario B (quien tecleó)
9. En la vista consolidada (view_sales), la columna Usuario muestra:
   [Badge: Usuario A]
   ⌨ Usuario B
```

---

## Consideraciones

- **Sin cambios de sesión:** El colaborador sigue logueado con su propia cuenta. El modo colaboración es por formulario, no por sesión.
- **Compatibilidad hacia atrás:** Registros anteriores tienen `ingresado_por = NULL` y se muestran normalmente sin la información adicional.
- **El colaborador NO puede ver las notas del principal** para otras zonas, solo la zona activa en la sesión de trabajo.
- **Pareja variable por lote:** No existe una relación fija entre usuarios. La colaboración se define en cada sesión de ingreso.
