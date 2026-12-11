/*
 * galeria.js — Galería de la ficha y enlace "Volver al catálogo".
 * Solo en /autos/*, con defer.
 *
 * La galería es una tira con scroll-snap que funciona sin JavaScript (scroll nativo y
 * deslizamiento táctil del navegador). Este script agrega flechas, miniaturas, contador
 * y teclado, y sincroniza el estado con el evento scroll. Sin ciclo: "Anterior" se
 * deshabilita en la primera foto y "Siguiente" en la última.
 */
(() => {
  'use strict';

  // "← Volver al catálogo": si se llegó desde el catálogo de este sitio, regresa a esa
  // URL con sus filtros; si no, se queda en "/". Se valida el origen, nunca se confía
  // en el referrer sin comprobarlo (Tech Spec 10.8).
  const volver = document.querySelector('[data-dlr-volver]');
  if (volver && document.referrer) {
    try {
      const origen = new URL(document.referrer);
      const catalogo = new URL(volver.href);
      if (origen.origin === catalogo.origin && origen.pathname === catalogo.pathname) {
        volver.href = origen.href;
      }
    } catch {
      // Referrer inválido: se conserva "/".
    }
  }

  const galeria = document.querySelector('[data-dlr-galeria]');
  if (!galeria) {
    return;
  }

  const pista = galeria.querySelector('.dlr-galeria__pista');
  const anterior = galeria.querySelector('[data-dlr-anterior]');
  const siguiente = galeria.querySelector('[data-dlr-siguiente]');
  const contador = galeria.querySelector('[data-dlr-contador]');
  const actual = galeria.querySelector('[data-dlr-actual]');
  const tira = galeria.querySelector('[data-dlr-miniaturas]');
  const miniaturas = [...galeria.querySelectorAll('[data-dlr-indice]')];
  const total = miniaturas.length;
  const suave = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let indice = 0;

  // Foto visible según el scroll de la tira (cada foto mide lo mismo que la pista).
  const indiceVisible = () => Math.min(total - 1, Math.max(0, Math.round(pista.scrollLeft / pista.clientWidth)));

  const pintar = (nuevo) => {
    indice = nuevo;
    actual.textContent = String(indice + 1);
    anterior.disabled = indice === 0;
    siguiente.disabled = indice === total - 1;

    miniaturas.forEach((boton, i) => {
      const activa = i === indice;
      boton.classList.toggle('dlr-galeria__miniatura--activa', activa);
      if (activa) {
        boton.setAttribute('aria-current', 'true');
        // Centra la miniatura activa dentro de su tira sin mover la página.
        tira.scrollTo({
          left: boton.offsetLeft - (tira.clientWidth - boton.offsetWidth) / 2,
          behavior: suave ? 'smooth' : 'auto',
        });
      } else {
        boton.removeAttribute('aria-current');
      }
    });
  };

  const ir = (nuevo) => {
    const destino = Math.min(total - 1, Math.max(0, nuevo));
    pista.scrollTo({ left: destino * pista.clientWidth, behavior: suave ? 'smooth' : 'auto' });
    // El scroll suave dispara "scroll" varias veces; el estado final lo fija ese evento.
    if (destino !== indice) {
      pintar(destino);
    }
  };

  // Scroll (dedo, rueda, barra o scrollTo): sincroniza el estado una vez por cuadro.
  let pendiente = false;
  pista.addEventListener(
    'scroll',
    () => {
      if (pendiente) {
        return;
      }
      pendiente = true;
      requestAnimationFrame(() => {
        pendiente = false;
        const visible = indiceVisible();
        if (visible !== indice) {
          pintar(visible);
        }
      });
    },
    { passive: true },
  );

  anterior.addEventListener('click', () => ir(indice - 1));
  siguiente.addEventListener('click', () => ir(indice + 1));
  miniaturas.forEach((boton, i) => boton.addEventListener('click', () => ir(i)));

  // Teclado: ← y → cuando el foco está dentro de la galería.
  galeria.addEventListener('keydown', (evento) => {
    if (evento.key === 'ArrowLeft' || evento.key === 'ArrowRight') {
      evento.preventDefault();
      ir(indice + (evento.key === 'ArrowRight' ? 1 : -1));
    }
  });

  // Al cambiar el ancho (girar el celular) la foto actual debe seguir alineada.
  window.addEventListener('resize', () => {
    pista.scrollTo({ left: indice * pista.clientWidth });
  });

  // Controles activos: solo ahora que funcionan.
  [anterior, siguiente, contador, tira].forEach((elemento) => {
    elemento.hidden = false;
  });
  galeria.classList.add('dlr-galeria--js');
  pintar(indiceVisible());
})();
