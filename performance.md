# Rendimiento de www.arandadeduero.es

Qué se ha hecho para que la web cargue más rápido y con qué resultado. El detalle técnico de cada decisión está en
[MODERNIZATION.md](MODERNIZATION.md); aquí, la evolución y las cifras.

## Cifras de la portada

| Cuándo | LCP laboratorio (móvil) | LCP usuarios reales (CrUX, p75) | Peticiones | Peso total | Origen de la cifra |
|---|---|---|---|---|---|
| Antes de empezar (oct. 2026) | 4,2 s | 3,7 s | 89 | 5,8 MB | medida citada por el usuario |
| 2026-10-18 | ≈ 2,9 s | 2,08 s | 46 | 4,9 MB (96 % imágenes) | medida propia |
| 2026-12-20, antes de WebP | 1077 ms | — | — | ≈ 3,6 MB (imágenes 3123 KB) | medida propia |
| 2026-12-21, final | 836 ms | 1,30 s | 58 | 2,16 MB (imágenes 1701 KB) | medida propia |
| **Mejora desde el principio** | **−80 % (5× más rápido)** | **−65 % (2,8× más rápido)** | **−35 % (1,5× menos)** | **−63 % (2,7× menos)** | |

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

## Medidas paso a paso del 2026-12-21 (portada)

Mismas condiciones que arriba. Cada columna añade un cambio a la anterior.

| Medida | Antes | + WebP (PR #163) | + jQuery al pie (PR #164) | Mejora total (% y ×) |
|---|---|---|---|---|
| LCP móvil | 1077 ms | 954 ms | 836–910 ms | −15 a −22 % (1,2–1,3× más rápido) |
| LCP escritorio | 598 ms | 554 ms | 484 ms | −19 % (1,2× más rápido) |
| Imágenes, móvil | 3123 KB (30) | 1701 KB | 1701 KB | **−46 % (1,8× menos)** |
| Imágenes, escritorio | 1875 KB (30) | 1105 KB | 1105 KB | **−41 % (1,7× menos)** |
| Ahorro de imagen que aún propone Chrome, móvil | 1,1 MB | 567 KB | 567 KB | −49 % (1,9× menos) |
| JS que bloquea el primer pintado | jquery + jquery-migrate | igual | ninguno | −100 % (2 → 0 ficheros) |
| Evento `load`, móvil | 1788 ms | 2709 ms | 1434 ms | −20 % (1,25× más rápido) |
| Transferido en total, móvil | ≈ 3,6 MB (estimado) | — | 2156 KB (58 peticiones) | ≈ −40 % (≈ 1,7× menos) |
| CLS | 0 | 0 | 0 | = |

- Las imágenes más pesadas antes del cambio eran PNG de capturas y banners: `portada-navidad-768x557.png` (502 KB),
  `Screenshot-2026-12-04-142459-1024x719.png` (356 KB) y `Screenshot-2026-12-11-094711.png` (315 KB).
- El `load` de 2709 ms de la segunda columna es de una pasada con la red irregular; no indica empeoramiento.
- El total «antes» no se midió: es lo de después más lo ahorrado en imágenes y jQuery.

Otras páginas, ya con todo (móvil):

| Página | LCP | Lighthouse (accesibilidad / buenas prácticas / SEO) |
|---|---|---|
| Portada | 836 ms | 100 / 100 / 100 |
| Noticia «Ganadores del concurso de postales navideñas 2026» | 794 ms | 96 / 100 / 100 |
| Agenda | 971 ms | 100 / 100 / 100 |

## Caché de página con WP Super Cache (2026-12-21, PR #170)

TTFB con `curl` desde Madrid (media de 3 pasadas por página, la caché ya llena):

| Página | Sin caché | Con WP Super Cache | Mejora |
|---|---|---|---|
| Portada | 337 ms | 167 ms | **−50 % (2,0× más rápido)** |
| Noticia | 295 ms | 166 ms | −44 % (1,8×) |
| Agenda | 496 ms | 167 ms | **−66 % (3,0×)** |
| `/farmacia-de-guardia/` (excluida a propósito) | 302 ms | 301 ms | = |

Portada en Chrome, 5 pasadas (móvil, Fast 4G, CPU 4×, sin caché del navegador):

| Pasada | TTFB | LCP | Retraso de pintado |
|---|---|---|---|
| 1 | 166 ms | 856 ms | 169 ms |
| 2 | 166 ms | 775 ms | 167 ms |
| 3 | 166 ms | 784 ms | 173 ms |
| 4 | 166 ms | 1116 ms | 514 ms |
| 5 | 166 ms | 2344 ms | 1739 ms |
| **Mediana** | **166 ms** (antes 254 ms, −35 %) | **856 ms** (antes 836 ms: igual) | |

- El TTFB sale idéntico en las 5 pasadas: el HTML viene del fichero guardado, sin PHP ni base de datos.
- En laboratorio el LCP no cambia: el servidor ya respondía rápido desde aquí y lo que pesa es descargar la imagen
  (~400 ms) y pintar. Las pasadas 4 y 5 se fueron por el retraso de pintado (CSS que bloquea y CPU), no por el servidor.
- Donde debe notarse es en los **usuarios reales**: su TTFB (CrUX, p75) es de 815 ms, el 63 % de su LCP de 1,30 s.
  Se verá en CrUX a lo largo de enero.
- Lighthouse (móvil): accesibilidad, buenas prácticas y SEO a 100. La cabecera CSP sigue saliendo en las páginas
  cacheadas (comprobado con `curl`).
- Tests del tema: 276, todos en verde (incluido el del filtro `wpsc_known_headers`); phpcs, phpstan, ESLint y stylelint sin
  errores.

## Tras recortar el CSS (2026-12-22, PR #183 a #186)

CSS sobrante fuera, Bootstrap recortado (31 → 13,7 KB gzip), dashicons (35 KB) solo en la agenda y agenda nueva. Mismas
condiciones, en una ventana aislada y sin sesión. «Antes» es del 2026-12-21, ya con WP Super Cache:

| Portada | Antes | Después | Diferencia |
|---|---|---|---|
| LCP móvil, mediana | 856 ms (5 pasadas) | 927 ms (6 pasadas: 873, 917, 921, 933, 978 y 1467) | dentro de la variación |
| LCP escritorio, sin limitar la red | 319 ms (1 pasada) | 308 ms (272, 308 y 320) | igual |
| TTFB móvil | 166 ms | 166 ms | = |
| CLS | 0 | 0 | = |
| Imágenes, móvil | 1701 KB (30) | 1701 KB (30) | = |

- **No hay mejora medible del LCP** con Fast 4G: lo que pesa es descargar la imagen, no el CSS. En las pruebas en local
  con Slow 4G sí bajaba (Bootstrap: 2868 → 2784 ms; dashicons: 2880 → 2632 ms).
- El peso total no se compara: depende de cuántos vídeos del carrusel dé tiempo a cargar durante la medida.
- Usuarios reales (CrUX, p75), sin cambios todavía: LCP 1,30 s, INP 198 ms en móvil y 55 ms en escritorio.

| Página (móvil) | LCP el 2026-12-21, sin caché de página | LCP ahora | Lighthouse (accesibilidad / buenas prácticas / SEO) |
|---|---|---|---|
| Portada | 836 ms | 927 ms | 100 / 100 / 100 |
| Noticia «Ganadores del concurso de postales navideñas 2026» | 794 ms | 615 ms | 100 / 100 / 100 (antes 96 en accesibilidad) |
| Agenda | 971 ms | 714 ms | 100 / 100 / 100 |

- Noticia y agenda son de una sola pasada, y su mejora junta la caché de página y el CSS: no se puede repartir.
- La agenda dio 96 en accesibilidad en la primera pasada: al ocultar los días pasados en móvil quedaban filas vacías.
  Corregido y desplegado el mismo día (PR #188).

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
- **WP Super Cache** (2026-12-21): caché de página en modo Sencillo, 30 min. TTFB medido con `curl` desde Madrid, media de 3:
  portada 337 → 167 ms, noticia 295 → 166 ms, agenda 496 → 167 ms; `/farmacia-de-guardia/` (excluida) sigue en ~300 ms.

### Diciembre de 2026

- **Imágenes en WebP** (PR #163, 2026-12-20):
  - todo lo que se sube genera sus tamaños en WebP;
  - las 484 imágenes de 2026 y las de la portada se regeneraron;
  - las noticias antiguas recuperan el `srcset` sin tocar su texto.
- **jQuery al pie y sin jQuery Migrate** (PR #164): ya no bloquea el primer pintado.
- **CSS recortado** (PR #183 a #185, 2026-12-22): sin reglas sobrantes, Bootstrap solo con lo que se usa y dashicons solo
  en la agenda.
- Resultado de WebP y jQuery: −46 % de peso de imágenes en móvil y −41 % en escritorio; LCP de 1077 a 836 ms en móvil.

## Pendiente

- **Caché de objetos** (Redis o Memcached): la recomienda Salud del sitio; depende de que Viavox la ofrezca.

- **Cabeceras de caché del navegador** para estáticos (`Cache-Control`/`Expires`): van en el `.htaccess`, el tema no puede
  ponerlas.
- **Imágenes de 2025 y anteriores** (~10.500) siguen en JPG/PNG. Funcionan, solo pesan más; regenerarlas son unas
  17 h de servidor y no compensa.
- **Imágenes recortadas en WordPress** (`-e17…` en el nombre) siguen sirviendo su JPG.
- **GIF y carteles de eventos** grandes (hasta 900 KB): dependen de cómo se suban.
