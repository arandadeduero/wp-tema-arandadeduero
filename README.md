# Aranda de Duero — tema de WordPress

Tema del sitio web del [Ayuntamiento de Aranda de Duero](https://www.arandadeduero.es/).
Tema clásico (PHP) basado en [Underscores](https://underscores.me/), con el CSS de Bootstrap 5 autoalojado (sin su
JavaScript), JavaScript propio sin jQuery, fuente Outfit local e iconos SVG mediante la API de iconos de WordPress 7.1.
Sin recursos de terceros en el navegador del visitante (RGPD).

**¿Quieres cambiar algo en la web?** Empieza por [Cómo actualizar la web](#cómo-actualizar-la-web). ¿Vas a programar? Ve a
[Desarrollo](#desarrollo).

## Cómo actualizar la web

Hay dos clases de cambios:

- **Contenido:** se edita en WordPress (`/wp-admin/`) y se publica al momento. No hace falta tocar el código.
- **Datos y textos del tema:** están en ficheros de este repositorio. Hay que [subir el tema](#subir-un-cambio-del-tema).

Los visitantes pueden tardar hasta 30 minutos en ver un cambio, por la caché. Para verlo ya, añade `?sin-cache=1` a la dirección.
Para que lo vea todo el mundo, *Ajustes → WP Super Cache → Eliminar caché*.

### Lo que se cambia en WordPress

| Quiero cambiar… | Dónde |
| --- | --- |
| Una noticia, un bando, una nota de prensa o una subvención | *Entradas*, con la categoría `bandos`, `notas-de-prensa` o `subvenciones` cuando corresponda. El listado se actualiza solo |
| El texto de una página | *Páginas* → la página. Si el texto no aparece en el editor, está en su plantilla (tabla siguiente) |
| Un evento de la agenda | My Calendar |
| Las diapositivas de la portada | *Portada → Diapositivas*. La imagen destacada es obligatoria: sin ella no sale. [Más](docs/portada-diapositivas-con-video.md) |
| Las tarjetas «Especiales» de la portada | Tipo de contenido *Especiales*: imagen, título y enlace. Se retiran a mano cuando caducan |
| La ficha de un servicio municipal | *Servicios*, con su concejalía. Sale sola en la página de esa concejalía. [Más](docs/servicios.md) |
| Un trámite | En la sede electrónica; si necesita explicación en la web, como servicio en *Servicios* |
| Concejal, teléfono o correo de una concejalía | *Entradas → Concejalías*. [Más](docs/concejalias-vigentes-y-terminos.md) |
| Un proyecto con fondos europeos | *Proyectos europeos*. [Más](docs/fondos-europeos.md) |
| El menú principal | *Apariencia → Menús* |
| El aviso de pleno en directo | *Apariencia → Personalizar → Aranda de Duero* |

Al escribir contenido:

- **Turismo manda.** En historia, patrimonio, naturaleza y gastronomía, la fuente es la
  [web oficial de Turismo](https://turismo.arandadeduero.es/): aquí, un resumen corto y el enlace a su página concreta.
- Pon texto alternativo a las fotos y, si la licencia lo pide, el autor.
- No pegues estilos ni tablas para maquetar: usa los bloques del editor.

### Lo que se cambia en el tema

| Quiero cambiar… | Fichero | Guía |
| --- | --- | --- |
| Los plazos de impuestos | `data/fiscal/plazos.json` | [Calendario fiscal](docs/calendario-fiscal.md) |
| El calendario de farmacias de guardia | `data/farmacias/<año>.json` | [Farmacias](docs/farmacias-de-guardia.md) |
| Los datos de una farmacia | `data/farmacias/catalogo.json` | [Farmacias](docs/farmacias-de-guardia.md) |
| Los días en que no se saca la basura | `data/residuos/dias-sin-deposito.json` | [Residuos](docs/recogida-de-residuos.md) |
| Los contenedores, el punto limpio o sus teléfonos | `page-residuos.php`, `inc/waste.php` | [Residuos](docs/recogida-de-residuos.md) |
| Los trámites de la sede que encuentra el buscador | `data/sede/tramites.json`, con `node scripts/update-sede-catalog.js` | [Buscador](docs/pagos-y-recibos.md) |
| El teléfono, el horario o los accesos de la cabecera | `aranda_de_duero_contact_info()` en `inc/template-functions.php` | |
| El pie de página | `footer.php` | |
| Las tarjetas «Accesos frecuentes» y «Pagos y recibos» | `inc/services.php` | [Pagos y recibos](docs/pagos-y-recibos.md) |
| Las tarjetas «Servicios cotidianos» y objetos perdidos | `inc/everyday-services.php` | [Servicios cotidianos](docs/servicios-cotidianos.md) |
| «Para ti» y «Trámites por situaciones» | `inc/audiences.php`, `inc/situations.php` | [Para ti](docs/para-ti.md) |
| La página de enlaces para redes sociales | `page-enlaces.php` | [Enlaces](docs/pagina-enlaces.md) |
| Las fichas de «Barrios, propuestas y respuestas» | `page-barrios-propuestas-respuestas.php` | |
| El aviso de las Fiestas en la portada | `page-home.php` (fechas y enlace) | |

La lista completa está en
[«Dónde tocar para cambiar X»](docs/tipos-de-contenido-y-elementos-propios.md#dónde-tocar-para-cambiar-x).

### Qué toca cada año

| Cuándo | Tarea |
| --- | --- |
| Día 1 de cada mes | Refrescar el catálogo de trámites: `node scripts/update-sede-catalog.js` |
| 1 de enero y 1 de julio | Revisar concejalías, teléfonos y horario de atención |
| Febrero o marzo | Actualizar el censo de `/inspeccion-tecnica-de-edificios/` |
| Antes de septiembre | Cambiar las fechas del aviso de Fiestas en `page-home.php` |
| Finales de octubre | Cargar el calendario fiscal del año siguiente, desde el BOP de Burgos |
| Diciembre | Cargar las farmacias de guardia, los días sin depósito de basura y los festivos del autobús del año siguiente |
| Cuando caduquen | Retirar los «Especiales» y las diapositivas de actos ya pasados |

El tema está preparado para avisar por correo de los trámites, las concejalías y los calendarios que falten del año siguiente (`inc/reminders.php`). No está
comprobado que esos correos lleguen, así que no hay que depender de ellos.

### Subir un cambio del tema

No hay despliegue automático ni entorno de pruebas: lo que se sube, se publica.

1. Crea una rama desde `main` y haz el cambio.
2. Pasa las comprobaciones: `composer run test`, `composer run phpstan`, `composer run lint:wpcs` y `npm run lint`.
3. Abre un *pull request*.
4. Ejecuta `npm run release`. Crea `dist/aranda-de-duero-2.0.0.zip` con **el tema completo**. La rama tiene que llevar todo lo
   que ya está en producción; si no, lo que falte desaparecerá de la web.
5. En WordPress, *Apariencia → Temas → Añadir tema → Subir tema*, elige el zip y pulsa «Reemplazar el instalado con el subido».
6. Vacía la caché y comprueba la página en la web real, en escritorio y en móvil.
7. Mergea el *pull request* cuando esté comprobado.

**Si algo sale mal,** sube el zip anterior y vacía la caché. `npm run release` vacía `dist/`: guarda antes el último zip que
funcionó. El detalle está en [RELEASE.md](RELEASE.md).

## Código público

Este tema es software libre (GPL v2 o posterior, y EUPL-1.2 para el código propio del Ayuntamiento) y su código es público. Responde a una política del equipo de gobierno: toda
inversión en programas propios del Ayuntamiento se publica para que pueda ser reutilizada por otras administraciones, en la línea
de la campaña europea [«Dinero público, código público»](https://publiccode.eu/) de la Free Software Foundation Europe. Se puede
consultar, usar y adaptar; las propuestas de mejora son bienvenidas como incidencias o *pull requests*.

## Requisitos

- WordPress 7.1 o superior (los iconos usan `wp_get_icon()`; en versiones anteriores no se muestran)
- PHP 8.3 o superior
- Plugins que usan las plantillas: Advanced Custom Fields y My Calendar
- Ya **no hacen falta** (el tema los sustituye y se pueden desactivar): Elementor, Smart Slider, Ajax Load More,
  Mobile Menu y el plugin de Font Awesome

## Qué incluye

- **SEO y redes sociales:** Open Graph, Twitter Card, canonical en taxonomías y JSON-LD
  (`GovernmentOrganization`, `WebSite`, `NewsArticle`, `Event`, `BreadcrumbList`).
  Se desactivan si hay Yoast, Rank Math, AIOSEO o SEOPress. Ver `inc/social-meta.php` y `inc/structured-data.php`.
- **Rendimiento:** versión de assets por `filemtime()`, scripts con `defer`, precarga de la fuente,
  Speculation Rules en modo `prerender` (`inc/speculation-rules.php`).
- **Consultas:** la agenda de eventos se cachea en un transient y se invalida al editar eventos (`inc/events.php`).
- **Accesibilidad:** el Customizer rechaza combinaciones de color por debajo de 4,5:1 (`inc/color-contrast.php`).
- **Seguridad:** el JavaScript personalizado del Customizer exige `unfiltered_html`;
  todos los ajustes del Customizer tienen `sanitize_callback`.
- **Portada propia:** carrusel (`inc/home-carousel.php`, tipo de contenido `portada_slide`), «Especiales»
  (`inc/especiales.php`), agenda y noticias, sin plugins ni peticiones AJAX.
- **Cabecera y menú propios:** barra superior con teléfono, horario y accesos (cita previa, transparencia, sede) y menú
  móvil del tema (`js/navigation.js`).
- **Páginas con plantilla propia:** Agenda, Ayuntamiento, Bandos, Subvenciones y Notas de prensa comparten la cajita de
  presentación (`template-parts/page-intro.php`); `page-enlaces.php` es la página de enlaces «link en la bio»
  (ver [docs/pagina-enlaces.md](docs/pagina-enlaces.md)).
- **Patrones de bloques** en `inc/block-patterns.php` y paleta/tipografía en `theme.json`.

## Desarrollo

```sh
composer install   # herramientas PHP
npm install        # herramientas JS/CSS
```

| Comando | Qué hace |
| --- | --- |
| `composer run lint:wpcs` | Estándares de código de WordPress (phpcs) |
| `composer run lint:php` | Errores de sintaxis PHP |
| `composer run phpstan` | Análisis estático |
| `composer run test` | Tests unitarios (PHPUnit + WP_Mock, sin necesidad de WordPress) |
| `npm run lint` | ESLint, Stylelint y sintaxis PHP |
| `npm run release` | Lint y paquete del tema: `dist/aranda-de-duero-2.0.0.zip` |

La CI (`.github/workflows/tests.yml`) ejecuta los linters y los tests en cada push. **No hay despliegue automático**:
el tema se sube a mano (ver [RELEASE.md](RELEASE.md)). Dependabot abre cada lunes un PR con las actualizaciones minor y
patch y otro con las major; CodeQL, el análisis de secretos y las alertas de seguridad están activados en GitHub.

## Documentación

- [DEVELOPMENT.md](DEVELOPMENT.md): herramientas, comprobaciones, reglas del código y flujo de PR
- [RELEASE.md](RELEASE.md): cómo generar y desplegar una versión
- [MODERNIZATION.md](MODERNIZATION.md): decisiones técnicas y estado de la modernización
- [MEJORAS-OTROS-AYUNTAMIENTOS.md](MEJORAS-OTROS-AYUNTAMIENTOS.md): lista viva de mejoras, con su estado, PR y fuente
- [docs/](docs/): una guía por página o función. Las de uso diario están enlazadas en [Cómo actualizar la web](#cómo-actualizar-la-web); además:
  - [Tipos de contenido y elementos propios](docs/tipos-de-contenido-y-elementos-propios.md) y [taxonomías y concejalías](docs/taxonomias-y-concejalias.md)
  - [Estado de los contenidos](docs/estado-actual-de-los-contenidos.md) y [propuesta de reorganización](docs/propuesta-reorganizacion-contenidos.md)
  - [Informe de cumplimiento](docs/cumplimiento-bloque-a.md), [asistente virtual](docs/asistente-virtual.md) e [ideas para las concejalías](docs/ideas-enlaces-concejalias.md)
- [CLAUDE.md](CLAUDE.md): reglas del proyecto para trabajar con Claude Code

## Licencia

**Licencia dual:**

- El tema completo se distribuye bajo la **GPL v2 o posterior** ([LICENSE](LICENSE)). Es obligatorio: un tema de WordPress es obra derivada de WordPress (GPL) y además parte de Underscores, © Automattic, Inc. (GPL).
- El código escrito por el Ayuntamiento de Aranda de Duero se ofrece además, a elección de quien lo reutilice, bajo la **Licencia Pública de la Unión Europea (EUPL) v1.2** ([LICENSE-EUPL](LICENSE-EUPL)), la licencia común del software del Ayuntamiento: ver [arandadeduero/licencia](https://github.com/arandadeduero/licencia). Así se puede llevar a proyectos EUPL. El código de Underscores y de otros terceros es solo GPL.
