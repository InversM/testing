# 🎯 GUÍA: Agregar Botón Login/Logout al Menú

## 📋 PASOS SIMPLES:

### 1. Ve a tu Panel de WordPress
```
WordPress Admin → Apariencia → Menús
```

### 2. Busca "Enlaces personalizados" (arriba a la izquierda)

### 3. Llena los campos:
```
URL:           #user-menu
Texto del enlace:  [ug_user_menu]
```

### 4. Click en "Añadir al menú"

### 5. Arrastra el item donde quieras (generalmente al final)

### 6. Guarda el menú

### 7. ¡Listo! 🎉

---

## 📸 EJEMPLO VISUAL:

```
┌──────────────────────────────────────┐
│ Enlaces personalizados              │
├──────────────────────────────────────┤
│ URL: #user-menu                      │
│                                      │
│ Texto del enlace: [ug_user_menu]    │
│                                      │
│ [ Añadir al menú ]                   │
└──────────────────────────────────────┘

Tu menú quedará así:
┌──────────────────────────────────────┐
│ ☰ Inicio                            │
│ ☰ Blog                              │
│ ☰ Contacto                          │
│ ☰ [ug_user_menu]  ← Este es el nuevo│
└──────────────────────────────────────┘
```

---

## ✨ CÓMO SE VERÁ:

### Para usuarios SIN sesión:
```
[ 🔐 Iniciar Sesión ]
```

### Para usuarios CON sesión:
```
[ 🔵 Juan Pérez ✓ ▼ ]
         ↓
┌─────────────────┐
│ 📊 Mi Dashboard │
│ ⚙️ Editar Perfil│
│ ➕ Nueva Publi  │ ← Solo verificados
│ ──────────────  │
│ 🚪 Cerrar Sesión│
└─────────────────┘
```

---

## 💡 TIPS:

✅ **Puedes poner el botón donde quieras** - Al inicio, en medio, al final
✅ **Funciona en cualquier menú** - Header, footer, sidebar
✅ **Puedes tener varios** - En diferentes menús
✅ **Se actualiza solo** - Cuando usuario inicia/cierra sesión

---

## ❓ PREGUNTAS FRECUENTES:

### ¿Puedo cambiar el texto?
No, el texto se reemplaza automáticamente. Pero puedes personalizar los estilos en CSS.

### ¿Funciona en menús de Elementor/Divi?
Sí, funciona en menús nativos de WordPress usados por cualquier constructor.

### ¿Puedo agregar más opciones al dropdown?
Sí, editando el archivo `includes/class-user-menu.php`

### ¿Por qué usar #user-menu en la URL?
Es un marcador especial que el plugin reconoce. También funciona `#ug-login`.

---

## 🎨 PERSONALIZACIÓN:

### Cambiar colores:
Edita `includes/class-user-menu.php` línea ~150:
```css
background: linear-gradient(135deg, #2563EB, #7C3AED);
```

### Cambiar tamaño de avatar:
Línea ~50:
```php
get_avatar($current_user->ID, 32) // Cambia 32 por otro número
```

### Agregar más items al dropdown:
Línea ~70-90, agrega:
```php
$item = clone $item;
$item->title = '🔔 Notificaciones';
$item->url = home_url('/notificaciones/');
$submenu_items[] = $item;
```

---

## 🚨 SOLUCIÓN DE PROBLEMAS:

### El botón no aparece:
1. Verifica que guardaste el menú
2. Limpia caché (Ctrl+F5)
3. Verifica que el plugin esté activado

### Aparece como texto normal:
1. Asegúrate de usar exactamente: `#user-menu`
2. Verifica que el plugin esté actualizado a v3.1.2+

### El dropdown no funciona:
1. Verifica que jQuery esté cargado
2. Revisa la consola del navegador (F12)
3. Prueba desactivando otros plugins temporalmente

---

## ✅ VENTAJAS DE ESTE MÉTODO:

✅ **Control total** - Tú decides dónde va
✅ **Múltiples menús** - Puedes ponerlo en varios
✅ **Fácil de quitar** - Solo elimínalo del menú
✅ **Ordenable** - Arrastra y suelta
✅ **Visual** - Lo ves en el editor de menús

---

**¿Necesitas ayuda?** Deja un comentario o contacta a soporte.
