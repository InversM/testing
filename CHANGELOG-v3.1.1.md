# 📝 CHANGELOG v3.1.1

## 🆕 Nuevo: Menú de Usuario Dinámico

### ✨ Características:

1. **Botón Login/Logout Automático**
   - Se agrega automáticamente al menú principal
   - Cambia dinámicamente según estado de sesión
   - No requiere configuración manual

2. **Para Usuarios con Sesión:**
   - Avatar circular con borde blanco
   - Nombre del usuario
   - Insignia verificada (si aplica)
   - Dropdown con opciones al hover
   - Opciones incluidas:
     - 📊 Mi Dashboard
     - ⚙️ Editar Perfil
     - ➕ Nueva Publicación (solo creadores verificados)
     - 🚪 Cerrar Sesión

3. **Para Usuarios sin Sesión:**
   - Botón "Iniciar Sesión"
   - Gradiente azul-morado
   - Icono de usuario

### 🎨 Diseño:
- Gradiente azul-morado (#2563EB → #7C3AED)
- Bordes redondeados (25px)
- Animación hover (elevación + sombra)
- Dropdown con animación fadeInDown
- Responsive mobile

### 🔧 Compatibilidad:
- Funciona con cualquier tema de WordPress
- Compatible con: Elementor, Divi, Beaver Builder
- Se adapta a diferentes ubicaciones de menú:
  - `primary`
  - `main-menu`
  - `header-menu`

### 📱 Responsive:
- Desktop: Dropdown al hover
- Mobile: Dropdown al click
- Avatar reducido en móvil (28px)
- Texto adaptado

---

## 🔄 Mejoras desde v3.1.0:

- ✅ Menú de usuario integrado en el plugin
- ✅ No requiere código adicional en functions.php
- ✅ Activación automática al activar el plugin
- ✅ Insignia verificada en el menú
- ✅ Items del menú según tipo de usuario

---

## 📦 Archivos Nuevos:

- `includes/class-user-menu.php` → Clase del menú de usuario

---

## 📥 Instalación:

1. Desactiva versión anterior
2. Elimina plugin anterior
3. Sube e instala v3.1.1
4. Activa el plugin
5. Refresca el sitio (Ctrl+F5)
6. **¡El botón aparecerá automáticamente en tu menú!**

---

## ⚙️ Configuración:

El menú se agrega automáticamente a:
- `primary`
- `main-menu`
- `header-menu`

Si tu menú tiene otro nombre, edita:
```php
includes/class-user-menu.php
Línea 23
```

---

## 🎯 Ubicación Visual:

```
[Logo]  Inicio  Blog  Contacto  [ 🔵 Usuario ▼ ]
                                      ↓
                           ┌──────────────────┐
                           │ 📊 Mi Dashboard  │
                           │ ⚙️ Editar Perfil │
                           │ ➕ Nueva Publi   │
                           │ ────────────────│
                           │ 🚪 Cerrar Sesión│
                           └──────────────────┘
```

---

**Versión:** 3.1.1  
**Fecha:** 5 de febrero de 2026  
**Estado:** ✅ COMPLETO CON MENÚ INTEGRADO
