# VATI Verificación de Noticias

Plugin de WordPress para sistema de verificación de noticias basado en votos y comentarios de la comunidad.

## Características

- ✅ Sistema de votación (upvote/downvote) para cada noticia
- ✅ Algoritmo de verificación basado en votos y comentarios
- ✅ Estados de verificación: Verificada, Pendiente, En Disputa
- ✅ Score de verificación (0-100%)
- ✅ Interfaz visual atractiva y responsive
- ✅ AJAX para votar sin recargar la página
- ✅ Badges de verificación en listados de posts
- ✅ Recalculo automático al votar o comentar

## Instalación

1. Sube la carpeta `vati-verificacion` a `/wp-content/plugins/`
2. Activa el plugin desde el panel de administración de WordPress
3. Las tablas de base de datos se crearán automáticamente

## Estructura del Plugin

```
vati-verificacion/
├── vati-verificacion.php    # Archivo principal
├── includes/
│   ├── database.php          # Creación de tablas
│   ├── voting.php           # Sistema de votación
│   ├── verification.php      # Algoritmo de verificación
│   ├── frontend.php          # Interfaz de usuario
│   └── ajax.php              # Endpoints AJAX
├── assets/
│   ├── style.css            # Estilos CSS
│   └── script.js            # JavaScript/AJAX
└── README.md
```

## Cómo Funciona

### Sistema de Votación
- Los usuarios registrados pueden votar "Confiable" (👍) o "No Confiable" (👎)
- Cada usuario solo puede votar una vez por noticia
- Pueden cambiar su voto o eliminarlo

### Algoritmo de Verificación

El score se calcula basándose en:

1. **Ratio de votos positivos** (70% del peso)
   - Porcentaje de upvotes vs total de votos

2. **Bonus por comentarios** (30% del peso)
   - Hasta 10 puntos adicionales por comentarios
   - Más comentarios = más discusión = más confiabilidad

3. **Penalización por downvotes**
   - Reduce el score si hay muchos votos negativos

### Estados de Verificación

- **Verificada** (✓): Score ≥70% y mayoría de upvotes (2:1)
- **Pendiente** (⏳): Menos de 5 votos o score entre 40-70%
- **En Disputa** (⚠): Score <40% o mayoría de downvotes (2:1)

## Uso

El sistema se muestra automáticamente en todos los posts individuales (`single.php`). 

### Shortcodes (Opcional)

Puedes usar estos shortcodes en cualquier parte:

```php
// Mostrar solo el sistema de votación
[vati_voting]

// Mostrar solo el score de verificación
[vati_score]

// Mostrar badge de estado
[vati_badge]
```

## Personalización

### Cambiar umbrales de verificación

Edita `includes/verification.php`:

```php
// Cambiar score mínimo para verificación
if ($score >= 80) { // Cambiar de 70 a 80
    return 'verified';
}
```

### Cambiar colores

Edita `assets/style.css`:

```css
.vati-status-badge.status-verified {
    background: #tu-color; /* Cambiar color */
}
```

## Base de Datos

El plugin crea dos tablas:

1. `wp_vati_votes`: Almacena los votos de los usuarios
2. `wp_vati_verification`: Cache de resultados de verificación

## Requisitos

- WordPress 5.0+
- PHP 7.0+
- MySQL 5.6+

## Soporte

Para reportar bugs o sugerencias, contacta al equipo de VATI.

## Licencia

GPL v2 o posterior


