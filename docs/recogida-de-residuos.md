# Recogida de residuos: qué hacer y cómo

Plantilla `page-residuos.php`, datos de contacto en `inc/waste.php` y días sin depósito en `data/residuos/dias-sin-deposito.json`.

## Resumen

| Qué | Dónde |
|---|---|
| La página | `/recogida-de-residuos/`, con la plantilla «Plantilla Recogida de residuos» |
| Tarjeta «Recogida de residuos» de la portada | `aranda_de_duero_quick_access()` en `inc/services.php`; solo sale si la página está publicada |
| Teléfono de enseres y otros contactos | `aranda_de_duero_waste_info()` en `inc/waste.php` |
| Días en los que no hay que sacar el resto | `data/residuos/dias-sin-deposito.json` |
| Textos de los contenedores, punto limpio y atención | `page-residuos.php` |
| Colores de los contenedores (azul, amarillo, marrón, verde y gris, claros, del folleto) | Variables `--color-bin-*` en el `:root` de `css/aranda-de-duero.css`; excepción pedida por el Ayuntamiento, solo para esta página |
| Búsqueda: «Recogida de residuos» y «Recogida de enseres» | La tarjeta lleva sus palabras clave; la de enseres está en `aranda_de_duero_service_directory()` de `inc/search.php` |

Fuente del contenido: folleto «La separación de residuos empieza desde casa» (Concejalía de Medio Ambiente), publicado en la noticia
`/reciclaje-la-separacion-de-residuos-empieza-en-casa/`. Los horarios, el punto limpio y los teléfonos salen de ese folleto.

## Primera puesta en marcha

1. `npm run release` y subir **el tema completo**.
2. *Páginas → Añadir nueva*: título «Recogida de residuos», dirección `recogida-de-residuos`, plantilla **Plantilla Recogida de residuos**, y publicar. El contenido del editor sale al final de la página.
3. Comprobar la página, la tarjeta de la portada (tercera o cuarta posición de «Accesos frecuentes») y que el buscador encuentra «basura», «contenedores», «muebles» o «enseres».

## «¿Puedo sacar la basura hoy?»: los días en los que no hay que sacar el resto

Los días están en `data/residuos/dias-sin-deposito.json`. Para cambiarlos, editar el fichero y subir el tema completo:

```json
{
  "days": [
    { "date": "2026-12-24", "reason": "Nochebuena" },
    { "date": "2026-12-31" }
  ]
}
```

- `date` (`AAAA-MM-DD`) es obligatorio; `reason` es opcional y solo sale en la página.
- Solo afecta al contenedor de **resto** (tapa verde): es lo único de lo que habla el calendario de Valoriza.
- La tarjeta de la portada y la página responden SÍ (azul, con el horario) o NO (rojo claro), y dicen el próximo día que no.
- La página lleva el calendario por meses, plegado (`#calendario`), desde el mes actual hasta el último con días.
- **Un año sin ningún día en el fichero no tiene calendario:** la tarjeta vuelve a su texto normal y la página no muestra la respuesta, para no decir «SÍ» sin saberlo. Cada diciembre hay que añadir el año siguiente.
- La portada y la página pasan por WP Super Cache (30 minutos): el cambio de día puede tardar ese rato a partir de medianoche.

Fuente: calendarios «Días que no hay que sacar Fracción Resto» de 2026 y 2027 de Valoriza. El PDF lleva el pie «Valoriza internal document»: se
publican las fechas, no el PDF. En 2026 solo tiene días marcados en diciembre.

**Por confirmar con Valoriza:** en 2027 no están marcados los sábados 1 de mayo y 25 de diciembre (los demás sábados sí), ni el 30 de abril y el
31 de diciembre, vísperas de festivo. Se ha publicado tal como viene en el PDF, así que esos días la web dice «SÍ».

## Cambiar textos o teléfonos

- Teléfonos y correo: `aranda_de_duero_waste_info()` en `inc/waste.php` (los usan la página, la tarjeta y la búsqueda).
- Contenedores, horarios, punto limpio y atención: `page-residuos.php`. El teléfono de enseres va en la caja azul de arriba (`#enseres`), justo después de la introducción.
- Sinónimos de la búsqueda: `keywords` de la tarjeta (`inc/services.php`) y de la entrada de enseres (`inc/search.php`), sin acentos.

## Pendiente

- Mapa de contenedores, que se integrará en la propia página (la página ya avisa de que llegará); sección `#mapa` de `page-residuos.php`.
- Confirmar con Valoriza los cuatro días dudosos de 2027 (arriba).
- Cualquier otra información que facilite el Ayuntamiento.
