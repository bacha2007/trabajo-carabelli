"use strict";

// Catálogo de ejemplo. En un sistema real, estos datos se guardarían en una base.
const catalogo = [
  { id: "corte", nombre: "Corte y peinado", categoria: "Servicio", precio: 12000, stock: 12, detalle: "Lavado, corte y acabado" },
  { id: "brushing", nombre: "Brushing", categoria: "Servicio", precio: 8500, stock: 10, detalle: "Secado y modelado" },
  { id: "color", nombre: "Coloración", categoria: "Servicio", precio: 32000, stock: 6, detalle: "Aplicación de color" },
  { id: "nutricion", nombre: "Nutrición capilar", categoria: "Servicio", precio: 18000, stock: 8, detalle: "Tratamiento hidratante" },
  { id: "shampoo", nombre: "Shampoo nutritivo", categoria: "Producto", precio: 9500, stock: 15, detalle: "Presentación 400 ml" },
  { id: "mascara", nombre: "Máscara capilar", categoria: "Producto", precio: 14500, stock: 9, detalle: "Tratamiento para el hogar" }
];

const tasaIva = 0.21;
const descuentoContado = 0.10;
const descuentoCompra = 0.15;
const descuentoFrecuente = 0.05;
const limiteDescuento = 0.20;
const limiteCompraDescuento = 50000;

const catalogElement = document.querySelector("#catalog");
const cartElement = document.querySelector("#cart");
const formElement = document.querySelector("#sale-form");
const cartDataElement = document.querySelector("#cart-data");
const messageElement = document.querySelector("#form-message");
let carrito = [];
let subtotalActual = 0;
let descuentoActual = 0;
let ivaActual = 0;
let totalActual = 0;
let porcentajeDescuentoActual = 0;
let mensajeValidacion = "";

const formatoMoneda = new Intl.NumberFormat("es-AR", {
  style: "currency",
  currency: "ARS",
  minimumFractionDigits: 2
});

function mostrarCatalogo() {
  catalogElement.innerHTML = "";
  catalogo.forEach((articulo) => {
    const tarjeta = document.createElement("article");
    tarjeta.className = "catalog-card";
    tarjeta.innerHTML = `
      <span class="category-tag">${articulo.categoria} · ${articulo.stock} disponibles</span>
      <h3>${articulo.nombre}</h3>
      <p>${articulo.detalle}</p>
      <div class="card-bottom">
        <span class="price">${formatoMoneda.format(articulo.precio)}</span>
        <button class="add-button" type="button" data-id="${articulo.id}">Agregar</button>
      </div>`;
    catalogElement.appendChild(tarjeta);
  });
}

function buscarArticulo(id) {
  for (let indice = 0; indice < catalogo.length; indice += 1) {
    if (catalogo[indice].id === id) {
      return catalogo[indice];
    }
  }
  return null;
}

function agregarAlCarrito(id) {
  const articulo = buscarArticulo(id);
  if (!articulo) {
    messageElement.textContent = "No se encontró el artículo seleccionado.";
    return;
  }

  const renglon = carrito.find((item) => item.id === id);
  if (renglon) {
    if (renglon.cantidad >= articulo.stock) {
      messageElement.textContent = `No hay más disponibilidad para ${articulo.nombre}.`;
      return;
    }
    renglon.cantidad += 1;
  } else {
    carrito.push({ id: articulo.id, cantidad: 1 });
  }
  messageElement.textContent = "";
  actualizarPantalla();
}

function cambiarCantidad(id, cambio) {
  const articulo = buscarArticulo(id);
  const renglon = carrito.find((item) => item.id === id);
  if (!articulo || !renglon) return;

  const nuevaCantidad = renglon.cantidad + cambio;
  if (nuevaCantidad <= 0) {
    eliminarDelCarrito(id);
  } else if (nuevaCantidad <= articulo.stock) {
    renglon.cantidad = nuevaCantidad;
    actualizarPantalla();
  } else {
    messageElement.textContent = `La disponibilidad máxima de ${articulo.nombre} es ${articulo.stock}.`;
  }
}

function eliminarDelCarrito(id) {
  carrito = carrito.filter((item) => item.id !== id);
  messageElement.textContent = "";
  actualizarPantalla();
}

function calcularVenta() {
  subtotalActual = 0;
  carrito.forEach((renglon) => {
    const articulo = buscarArticulo(renglon.id);
    if (articulo) subtotalActual += articulo.precio * renglon.cantidad;
  });

  let descuentoAcumulado = 0;
  const medioPago = formElement.elements.medio_pago.value;
  const esFrecuente = formElement.elements.cliente_frecuente.checked;
  if (medioPago === "efectivo") descuentoAcumulado += descuentoContado;
  if (subtotalActual > limiteCompraDescuento) descuentoAcumulado += descuentoCompra;
  if (esFrecuente) descuentoAcumulado += descuentoFrecuente;

  porcentajeDescuentoActual = Math.min(descuentoAcumulado, limiteDescuento);
  descuentoActual = subtotalActual * porcentajeDescuentoActual;
  const baseImponible = subtotalActual - descuentoActual;
  ivaActual = baseImponible * tasaIva;
  totalActual = baseImponible + ivaActual;

  let motivo = "";
  if (porcentajeDescuentoActual > 0) {
    if (medioPago === "efectivo") motivo += "10% contado";
    if (subtotalActual > limiteCompraDescuento) {
      motivo += `${motivo ? " + " : ""}15% compra`;
    }
    if (esFrecuente) motivo += `${motivo ? " + " : ""}5% frecuente`;
    if (descuentoAcumulado > limiteDescuento) motivo += " (tope 20%)";
  }
  return motivo || "Sin descuentos";
}

function mostrarCarrito() {
  cartElement.innerHTML = "";
  if (carrito.length === 0) {
    cartElement.innerHTML = '<p class="empty-cart">Todavía no agregaste servicios o productos.</p>';
    return;
  }

  carrito.forEach((renglon) => {
    const articulo = buscarArticulo(renglon.id);
    if (!articulo) return;
    const fila = document.createElement("div");
    fila.className = "cart-row";
    fila.innerHTML = `
      <div>
        <span class="cart-item-name">${articulo.nombre}</span>
        <span class="cart-item-detail">${formatoMoneda.format(articulo.precio)} c/u</span>
      </div>
      <div class="quantity-control" aria-label="Cantidad de ${articulo.nombre}">
        <button type="button" data-action="menos" data-id="${articulo.id}" aria-label="Restar una unidad">−</button>
        <span>${renglon.cantidad}</span>
        <button type="button" data-action="mas" data-id="${articulo.id}" aria-label="Sumar una unidad">+</button>
      </div>
      <span class="line-total">${formatoMoneda.format(articulo.precio * renglon.cantidad)}</span>
      <button class="remove-button" type="button" data-action="eliminar" data-id="${articulo.id}" aria-label="Eliminar ${articulo.nombre}">×</button>`;
    cartElement.appendChild(fila);
  });
}

function actualizarPantalla() {
  const motivoDescuento = calcularVenta();
  mostrarCarrito();
  document.querySelector("#subtotal").textContent = formatoMoneda.format(subtotalActual);
  document.querySelector("#discount").textContent = `−${formatoMoneda.format(descuentoActual)}`;
  document.querySelector("#discount-reasons").textContent = motivoDescuento;
  document.querySelector("#tax").textContent = formatoMoneda.format(ivaActual);
  document.querySelector("#total").textContent = formatoMoneda.format(totalActual);
  cartDataElement.value = JSON.stringify(carrito);
}

function validarFormulario() {
  mensajeValidacion = "";
  const cliente = formElement.elements.cliente.value.trim();
  const telefono = formElement.elements.telefono.value.trim();
  const email = formElement.elements.email.value.trim();
  const medioPago = formElement.elements.medio_pago.value;
  const fechaTurno = formElement.elements.fecha_turno.value;
  let fechaValida = true;

  if (fechaTurno) {
    const fechaElegida = new Date(`${fechaTurno}T00:00:00`);
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);
    fechaValida = !Number.isNaN(fechaElegida.getTime()) && fechaElegida >= hoy;
  }

  switch (medioPago) {
    case "efectivo":
    case "debito":
    case "credito":
    case "transferencia":
      break;
    default:
      mensajeValidacion = "Seleccioná un medio de pago válido.";
  }

  if (!cliente || !telefono || !email) {
    mensajeValidacion = "Completá nombre, teléfono y correo electrónico.";
  } else if (!formElement.elements.email.validity.valid) {
    mensajeValidacion = "Ingresá un correo electrónico válido.";
  } else if (!fechaValida) {
    mensajeValidacion = "La fecha del turno no puede ser anterior a hoy.";
  } else if (carrito.length === 0) {
    mensajeValidacion = "Agregá al menos un servicio o producto a la venta.";
  }
  return mensajeValidacion === "";
}

catalogElement.addEventListener("click", (evento) => {
  const boton = evento.target.closest("[data-id]");
  if (boton) agregarAlCarrito(boton.dataset.id);
});

cartElement.addEventListener("click", (evento) => {
  const boton = evento.target.closest("[data-action]");
  if (!boton) return;
  if (boton.dataset.action === "eliminar") eliminarDelCarrito(boton.dataset.id);
  if (boton.dataset.action === "mas") cambiarCantidad(boton.dataset.id, 1);
  if (boton.dataset.action === "menos") cambiarCantidad(boton.dataset.id, -1);
});

document.querySelector("#clear-cart").addEventListener("click", () => {
  carrito = [];
  messageElement.textContent = "";
  actualizarPantalla();
});

formElement.addEventListener("input", actualizarPantalla);
formElement.addEventListener("change", actualizarPantalla);
formElement.addEventListener("submit", (evento) => {
  if (!validarFormulario()) {
    evento.preventDefault();
    messageElement.textContent = mensajeValidacion;
    formElement.reportValidity();
    return;
  }
  cartDataElement.value = JSON.stringify(carrito);
});

mostrarCatalogo();
actualizarPantalla();
