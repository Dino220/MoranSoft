# Guía de diseño — MORANSOFT

Paleta A «Técnico confiable», elegida por el cliente. Esta guía es la fuente de verdad para toda pantalla nueva.

## Color
Paleta «Azul cielo» (variante 4), elegida por el cliente, generada con ui-ux-pro-max y con grises plomo de apoyo.

| Rol | Valor | Uso |
|---|---|---|
| Marca | `#0C4A6E` (oscuro `#082F49`) | Titulares, bloques de contraste, botón «Ver órdenes» del panel |
| Botón | `#0369A1` | Acción principal y enlaces |
| Cielo | `#0EA5E9` / `#38BDF8` | Detalles llamativos: bordes, número de pasos, botón sobre fondo oscuro |
| Fondo | `#F0F9FF` | Fondo de página |
| Plomo | `#F1F5F9` · `#CBD5E1` · `#475569` · `#334155` · `#1E293B` | Fondos de apoyo, bordes, texto secundario y secciones oscuras |
| Texto | `#0F172A` | Texto principal |
| Éxito / alerta / error | `#2E7D32` / `#F2A900` / `#C62828` | Solo estados, nunca como marca |

Contraste: blanco sobre botón `#0369A1` 5.9:1, texto plomo `#475569` sobre blanco 7.6:1, `#082F49` sobre cielo `#0EA5E9` 6.5:1. El cielo `#0EA5E9` no se usa como color de texto sobre blanco. El texto de alerta usa `#8a5a00`.

## Tipografía
Pareja «Dashboard Data» de ui-ux-pro-max.
- Titulares, códigos y cifras: Fira Code, 600.
- Texto e interfaz: Fira Sans, 400–600.
- Texto mínimo 14 px; líneas de lectura de máximo 65 caracteres.

## Componentes (en `resources/css/app.css`)
`btn-primario`, `btn-marca`, `btn-cielo`, `btn-secundario`, `btn-peligro`, `campo`, `etiqueta`, `panel`, `tabla`, `insignia-{ESTADO}`, `barras-prueba`.

## Reglas
1. Objetivos táctiles de al menos 44 × 44 px.
2. El color de un estado siempre va con su texto.
3. Foco visible en todo elemento interactivo; enlace «Saltar al contenido» en cada página.
4. Sin animaciones decorativas; se respeta `prefers-reduced-motion`.
5. Las páginas privadas llevan `noindex`; solo la landing se indexa.
6. Textos en español, en voz activa: «Guardar estado», no «Enviar».

## Lista de revisión antes de entregar
- [ ] Se ve bien a 375 px sin scroll horizontal de página.
- [ ] Todo se puede usar con teclado.
- [ ] Contraste de texto 4.5:1 o más.
- [ ] Vacíos y errores explican qué hacer.

## Revisión con ui-ux-pro-max
El sistema de diseño que genera la skill para un taller de reparación recomienda azul marino con un CTA azul sobre fondo claro (patrón «Trust & Authority»), que coincide con la paleta A. Se adoptó su tipografía Fira en todo el sistema, incluida la página pública de seguimiento. Cambios aplicados a partir de su lista de revisión: botones con cursor de mano y 44 px, foco visible, `scope="col"` en tablas, botones que se desactivan al enviar un formulario, `prefers-reduced-motion` y escala de z-index (menú 30/40, enlace de salto 50).

## Revisión: más vida, menos celeste

- Base de color: azul marino profundo (`marca` / `marca-oscuro`) y plomos. El celeste (`cielo`) queda solo como acento: anillos, estado activo, botón destacado y detalles.
- Fondo de página `#F1F5F9` (plomo claro), no celeste.
- Fondos animados (solo CSS, sin librerías): `.fondo-rejilla`, `.anillo` (ondas), `.flota` (elementos flotando), `.barrido` (banda de escaneo sobre la pantalla del TV), `.barras-vivas`, `.latido` (paso actual), `.entra` (entrada escalonada).
- Ilustraciones en SVG propio (televisor con barras de calibración, celular con seguimiento, patrón QR decorativo). No hay fotos reales todavía: dejar espacio en `public/img` para fotos del taller.
- Accesibilidad: toda decoración lleva `aria-hidden="true"`; con `prefers-reduced-motion` las animaciones se reducen a una sola pasada; el color nunca es el único indicador de estado.
