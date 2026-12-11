/*
 * catalogo.js — Filtro autoenviable de la portada. Solo en la portada, con defer.
 * Sin JavaScript el filtro funciona con su botón "Filtrar" (Tech Spec 10.8). La
 * paginación son enlaces reales y no necesita JavaScript.
 */
(() => {
  'use strict';

  // Filtro: con JavaScript se envía al cambiar un <select> y el botón "Filtrar" se oculta.
  const filtro = document.querySelector('.dlr-filtro');
  if (filtro) {
    filtro.classList.add('dlr-filtro--js');
    filtro.addEventListener('change', (evento) => {
      if (!evento.target.matches('.dlr-filtro__select')) {
        return;
      }
      // Sin parámetros vacíos en la URL: "/?marca=bmw" en lugar de "/?marca=bmw&anio=".
      filtro.querySelectorAll('.dlr-filtro__select').forEach((select) => {
        select.disabled = select.value === '';
      });
      filtro.submit();
    });

    // Al volver con "atrás", el navegador puede restaurar la página con los <select> deshabilitados.
    window.addEventListener('pageshow', () => {
      filtro.querySelectorAll('.dlr-filtro__select').forEach((select) => {
        select.disabled = false;
      });
    });
  }
})();
