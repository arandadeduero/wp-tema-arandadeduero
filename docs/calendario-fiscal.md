# Calendario fiscal

Página `/calendario-fiscal/` (ID 35537), plantilla «Plantilla Calendario fiscal» (`page-calendario-fiscal.php`).

| Qué | Dónde |
|---|---|
| Plazos, domiciliados e IBI en tres plazos, por año | `data/fiscal/plazos.json` |
| Qué plazo está abierto hoy, o cuál es el próximo | `aranda_de_duero_fiscal_current()` en `inc/fiscal.php` |
| PDF, enlace al BOP y años anteriores | Contenido de la página, en el editor |

## Cada año (finales de octubre)

1. Copiar en `data/fiscal/plazos.json` el año nuevo desde el anexo del BOP de Burgos, con fechas `AAAA-MM-DD`.
2. Pasar `composer run test`: `tests/FiscalTest.php` comprueba que cada año tiene ocho plazos, tres vencimientos y fechas coherentes.
3. Subir el tema completo y cambiar en el editor el PDF y el enlace al BOP.

No hay que retirar el año acabado: al día siguiente de su último plazo pasa solo a un desplegable. La caché tarda 30 minutos como mucho en reflejarlo.
