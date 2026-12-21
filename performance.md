# Rendimiento de www.arandadeduero.es

Qué se ha hecho para que la web cargue más rápido y con qué resultado. El detalle técnico de cada decisión está en
[MODERNIZATION.md](MODERNIZATION.md); aquí, la evolución y las cifras.

## Cifras de la portada

| Cuándo | LCP laboratorio (móvil) | LCP usuarios reales (CrUX, p75) | Peticiones | Peso total | Origen de la cifra |
|---|---|---|---|---|---|
| Antes de empezar (oct. 2026) | 4,2 s | 3,7 s | 89 | 5,8 MB | medida citada por el usuario |
| 2026-10-18 | ≈ 2,9 s | 2,08 s | 46 | 4,9 MB (96 % imágenes) | medida propia |
| 2026-12-20, antes de WebP | 1077 ms | — | — | ≈ 3,6 MB (imágenes 3123 KB) | medida propia |
| 2026-12-21, final | 836 ms | 1,30 s | — | 2,16 MB (imágenes 1701 KB) | medida propia |

Condiciones: Chrome DevTools, móvil emulado (412 × 915), red Fast 4G, CPU 4× más lenta, sin caché y sin sesión
iniciada. En escritorio (1350 × 940) el LCP pasó de 598 a 484 ms y las imágenes de 1875 a 1105 KB el 2026-12-21.

Cómo leerlas:

- El **peso** es fiable: siempre se descargan los mismos ficheros.
- El **LCP de laboratorio** varía de una pasada a otra (el 2026-12-21 salió entre 836 y 1134 ms). Las cifras de octubre y
  diciembre no se midieron en las mismas condiciones exactas: sirven para ver la tendencia, no para restar.
- Entre el 18 de octubre y el 20 de diciembre no hay medidas intermedias, así que no se puede repartir la mejora entre
  los cambios de esas semanas (carrusel propio, PHP 8.3, diapositivas nuevas…).
- **CrUX** es la media de 28 días de los usuarios reales de Chrome: los cambios se notan semanas después.
- Lighthouse (2026-12-21, móvil): accesibilidad, buenas prácticas y SEO a 100 en la portada y en la agenda.
  En las noticias, accesibilidad 96 por el color de enlaces del Personalizador (`#1e73be` sobre `#f2f2f2`, 4,41:1).

## Qué se ha hecho

### Octubre de 2026

- **Imágenes de contenido** con `loading="lazy"` y `decoding="async"` (2026-10-01).
- **Iconos**: Font Awesome sustituido por la SVG Icon API de WordPress; luego se borraron sus fuentes y su CSS
  (2026-10-01 a 2026-10-18).
- **Versionado de ficheros** por `filemtime()`: el navegador puede guardar los ficheros sin riesgo de servir uno viejo.
- **Portada** (2026-10-17):
  - las imágenes del carrusel se difieren salvo la primera;
  - la agenda se guarda 10 minutos en caché y hace una sola consulta SQL en vez de una por evento;
  - se quitaron los emojis de WordPress y la petición a Google Fonts del menú móvil;
  - Speculation Rules en modo `prerender` / `moderate`: el navegador prepara la página de un enlace al pasar el
    ratón por encima, y se abre al instante.
- **JavaScript de Bootstrap fuera** (81 KB, 24 KB gzip): nadie lo usaba (2026-10-18).
- **Carrusel propio** en lugar de Smart Slider (2026-10-18):
  - hecho con CSS (scroll-snap) y poco JavaScript;
  - la primera diapositiva lleva `fetchpriority="high"`;
  - el resto se carga cuando la página ha terminado.
- **Diapositivas con vídeo MP4** como alternativa ligera a los GIF, con carga escalonada y la imagen como respaldo
  (2026-10-20).
- **Elementor fuera** de la única página que lo usaba (`/enlaces-de-interes/`).
- **PHP 7.4 → 8.3** en el servidor (2026-10-25, Viavox). TTFB medido después: 0,28-0,36 s; no hay medida anterior.
- **Cache Enabler desactivado** (2026-10-25). No hay caché de página.

### Diciembre de 2026

- **Imágenes en WebP** (PR #163, 2026-12-20):
  - todo lo que se sube genera sus tamaños en WebP;
  - las 484 imágenes de 2026 y las de la portada se regeneraron;
  - las noticias antiguas recuperan el `srcset` sin tocar su texto.
- **jQuery al pie y sin jQuery Migrate** (PR #164): ya no bloquea el primer pintado.
- Resultado: −46 % de peso de imágenes en móvil y −41 % en escritorio; LCP de 1077 a 836 ms en móvil.

## Pendiente

- **CSS de Bootstrap** (≈ 233 KB, 31 KB gzip): solo se usa ~12 % de las reglas. Es lo que más retrasa el primer pintado.
- **Cabeceras de caché del navegador** para estáticos (`Cache-Control`/`Expires`): van en el `.htaccess`, el tema no puede
  ponerlas.
- **Imágenes de 2025 y anteriores** (~10.500) siguen en JPG/PNG. Funcionan, solo pesan más; regenerarlas son unas
  17 h de servidor y no compensa.
- **Imágenes recortadas en WordPress** (`-e17…` en el nombre) siguen sirviendo su JPG.
- **GIF y carteles de eventos** grandes (hasta 900 KB): dependen de cómo se suban.
- **Color de enlaces del Personalizador** (`#1e73be`): cambiarlo a `#0073ad` devuelve el 100 de accesibilidad en las
  noticias.
