# PRD: Sitio Web de Catálogo para Agencia de Autos Semi Nuevos de Lujo


## 1. Introducción / Resumen

Se construirá un sitio web en **WordPress**, basado en una **plantilla adaptada a la identidad de la marca**, para una agencia de autos semi nuevos de lujo en México. El sitio funcionará como un **catálogo de inventario en línea**: el visitante explora los vehículos disponibles, consulta la ficha de cada uno y contacta a la agencia por **WhatsApp**. **No** habrá venta, apartado ni pago en línea. Cada vehículo se publica como un **post de WordPress** con su **propia página y enlace**, para que Google pueda indexarlo por separado.

**Problema que resuelve:** los compradores potenciales necesitan ver qué vehículos hay disponibles antes de visitar la agencia, y la agencia necesita una vitrina digital elegante que refleje la calidad de su inventario.

**Objetivo general:** presentar el inventario de forma clara y elegante y facilitar el contacto directo con la agencia.

### Condiciones del proyecto

- **Hosting y dominio:** se contratan con Hostinger **a nombre del cliente**.
- **Inventario:** se administra con las funciones básicas de WordPress (posts y campos personalizados). **No** se usa WooCommerce ni función de tienda.
- Cualquier función adicional (panel de administración a la medida, páginas extra o integraciones) queda fuera del alcance.

## 2. Objetivos

1. Mostrar el inventario vigente de vehículos semi nuevos en un catálogo fácil de explorar.
2. Mostrar una ficha individual por vehículo, en su propia página y enlace, con fotografías, precio, kilometraje y demás datos acordados.
3. Permitir que el visitante contacte a la agencia por WhatsApp sobre un vehículo específico.
4. Comunicar una imagen de marca minimalista y elegante, acorde con el segmento de lujo.
5. Mostrar los datos de contacto y las redes sociales de la agencia.
6. Permitir que el personal de la agencia actualice el inventario sin conocimientos técnicos.
7. Cumplir con el requisito legal básico en México (aviso de privacidad).

## 3. Historias de usuario

**Comprador de alto poder adquisitivo**
- Como comprador de alto poder adquisitivo, quiero ver fotografías de calidad y las especificaciones de cada vehículo para decidir si visito la agencia.

**Comprador que busca oportunidad de precio**
- Como comprador que busca una oportunidad en un semi nuevo, quiero ver el precio y el kilometraje de cada vehículo para comparar opciones rápidamente.
- Como comprador, quiero escribir por WhatsApp sobre un vehículo específico para preguntar por su disponibilidad.

**Administrador de la agencia**
- Como administrador, quiero agregar, editar y retirar vehículos desde el panel de WordPress para mantener el inventario actualizado sin ayuda de un programador.

## 4. Requerimientos funcionales

### 4.1 Estructura general
1. El sitio debe tener una **página principal** (con el catálogo) y una **página individual por cada vehículo**. No habrá otras páginas como "Nosotros", blog, testimonios o financiamiento.
2. El sitio debe estar en **español**, dirigido al mercado de **México**. Los precios estarán en pesos mexicanos (MXN).
3. El sitio debe ser **responsivo**: verse y funcionar bien en computadora, tablet y celular.
4. El **encabezado** debe incluir el logo de la agencia y un acceso de contacto (botón de WhatsApp o teléfono).
5. El **cuerpo** debe incluir una sección de presentación de la agencia y el catálogo de vehículos.
6. El **pie de página** debe incluir los datos de contacto, los enlaces a redes sociales y el enlace al aviso de privacidad.

### 4.2 Catálogo de vehículos
7. El sistema debe mostrar los vehículos disponibles en una cuadrícula de tarjetas dentro de la página principal. Cada tarjeta debe enlazar a la página de su vehículo.
8. Cada tarjeta debe mostrar como mínimo: fotografía principal, marca, modelo, año, kilometraje y precio.
9. El sistema debe soportar **más de 20 vehículos**. Si hay muchos, debe usar paginación o carga progresiva ("Ver más").
10. El sistema debe mostrar únicamente los vehículos **disponibles**. Los vehículos vendidos **no** deben aparecer en el sitio.
11. El catálogo debe incluir un **filtro simple por marca y año**, que se pueda limpiar con una sola acción.

### 4.3 Ficha individual del vehículo
12. Al seleccionar una tarjeta, el sistema debe abrir la ficha del vehículo en su **propia página, con un enlace único y amigable** (por ejemplo, con marca, modelo y año en la URL). **No** se usará ventana emergente (modal), para favorecer la indexación en Google.
13. La ficha debe mostrar: galería de fotografías, marca, modelo, versión, año, **precio exacto en MXN**, kilometraje y los demás datos acordados con el cliente (por ejemplo: color, transmisión, combustible, equipamiento destacado).
14. La ficha debe incluir una galería con varias fotografías del vehículo. La tarjeta del catálogo muestra la fotografía principal y, al hacer clic, la ficha permite ver las demás fotografías (por ejemplo, con flechas o miniaturas para pasar de una a otra).
15. Cada ficha debe incluir un enlace o botón visible de **"Volver al catálogo"** que lleve a la página principal. El botón "atrás" del navegador también debe regresar al catálogo.

### 4.4 Contacto por WhatsApp
16. Cada ficha debe incluir un botón **"Contactar por WhatsApp"** que abra una conversación con el número de la agencia.
17. El mensaje debe llegar precargado con el nombre del vehículo (marca, modelo y año), por ejemplo: "Hola, me interesa el [marca] [modelo] [año] que vi en su sitio."
18. El sitio debe mostrar un botón general de WhatsApp en el encabezado o como botón flotante, con un mensaje genérico de contacto.

### 4.5 Ubicación y redes sociales
19. El pie de página debe mostrar la dirección, el teléfono y el horario de atención de la agencia.
20. El sitio debe mostrar enlaces a las redes sociales de la agencia (Instagram, Facebook, TikTok, YouTube), solo las que estén activas.
21. Mapa de Google Maps con la ubicación de la agencia (básico).

### 4.6 Aviso de privacidad
22. El sitio debe incluir un enlace visible en el pie de página al **Aviso de Privacidad**, requerido en México. El texto lo proporcionará la agencia o su asesor legal.

### 4.7 Administración del inventario (WordPress)
23. El administrador debe poder **agregar, editar, ocultar y eliminar** vehículos desde el panel de WordPress. Cada vehículo es un **post** de WordPress. **No** se usa WooCommerce ni función de tienda.
24. Las características de cada vehículo se capturan en **campos personalizados creados manualmente**: nombre, fotografías, precio, kilometraje, año, marca, modelo y los demás datos acordados. La lista final de campos se define con el cliente.
25. La disponibilidad se maneja con los estados de WordPress: **Publicado** (disponible, visible en el sitio), **Pendiente** (vendido u oculto: no se muestra en el sitio, pero se conserva en el panel) y **Papelera** (eliminado, recuperable mientras WordPress no lo borre definitivamente).
26. Las imágenes deben optimizarse (tamaño y peso) para que el sitio cargue rápido.
27. La administración usará las funciones básicas de WordPress (posts, campos personalizados y sus estados). Un **panel de administración a la medida** no está incluido.

### 4.8 Hosting y dominio
28. El hosting y el dominio se contratarán con **Hostinger** a nombre del cliente y se configurarán como parte del proyecto.
29. El cliente debe conocer que el costo (aprox. $1,000 – $1,500 MXN el primer año) se renueva cada año para mantener el sitio en línea.

### 4.9 Rendimiento y SEO básico
30. El sitio debe cargar de forma rápida, incluso con más de 20 vehículos y sus fotografías.
31. Cada página de vehículo debe tener su propio título, descripción para buscadores y enlace amigable. El sitio debe generar un mapa del sitio (sitemap) para facilitar la indexación en Google.

## 5. No objetivos (Fuera de alcance)

- **No** habrá venta, apartado, depósito ni pago en línea.
- **No** se usará WooCommerce ni función de tienda; el inventario se administra con posts de WordPress.
- **No** se usarán ventanas emergentes (modales) para las fichas de vehículos.
- **No** se mostrarán vehículos vendidos.
- **No** habrá páginas adicionales: "Nosotros", blog, testimonios, financiamiento, seguros o "vende tu auto".
- **No** habrá calculadora de financiamiento, cotizador de toma de auto (trade-in), comparador de vehículos ni lista de favoritos.
- **No** habrá formulario de contacto; el contacto es por WhatsApp.
- **No** habrá agenda de citas ni pruebas de manejo desde el sitio.
- **No** habrá integración con CRM ni importación automática de inventario. La carga es manual.
- **No** se integrará Google Analytics, Meta Pixel ni Search Console por ahora.
- **No** habrá versión en inglés ni soporte para otros países o monedas.
- **No** se incluye un panel de administración a la medida.
- **No** se incluyen filtros avanzados (modelo, color, tipo de carrocería o precio). Podrán evaluarse con el cliente en una entrega posterior. *(El filtro por kilometraje se agregó el 06-oct-2026, task-022.)*
- **No** se incluye video de los vehículos; solo fotografías.

## 6. Consideraciones de diseño

- **Estilo visual:** minimalista y elegante. Mucho espacio en blanco, tipografía limpia y sobria, fotografías grandes de alta calidad como protagonistas.
- **Base:** plantilla WordPress adaptada con el logo, los colores y el nombre del negocio.
- **Marca:** el logo, la paleta de colores y los lineamientos **serán proporcionados por el cliente**. Mientras tanto, usar una paleta neutra (blanco, negro, grises) fácil de reemplazar.
- **Fotografías:** el diseño debe funcionar con fotografías horizontales de vehículos.
- **Experiencia móvil:** el catálogo y el botón de WhatsApp deben ser cómodos de usar en pantallas pequeñas.
- **Accesibilidad:** contraste adecuado, textos legibles y texto alternativo en las imágenes.
- No hay maquetas ni sitios de referencia por ahora.

## 7. Métricas de éxito

Las metas numéricas aún no están definidas. Métricas sugeridas para acordar con el cliente:

- El 100% del inventario disponible aparece en el sitio y se actualiza sin ayuda técnica.
- Cada vehículo publicado tiene su propia página, que Google puede indexar.
- Tiempo de carga de la página principal menor a 3 segundos en conexión móvil estándar.
- Tiempo para publicar un vehículo nuevo menor a 10 minutos.
- Cantidad de conversaciones de WhatsApp iniciadas desde el sitio (medición manual, ya que no habrá analítica).

## 8. Preguntas abiertas

1. **Cantidad de vehículos:** serán más de 20, pero falta una cifra estimada máxima.
2. **Función de tienda:** descartada; se usan posts de WordPress con campos personalizados, sin WooCommerce.