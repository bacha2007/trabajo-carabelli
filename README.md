# Salón Esencia — sistema de caja para peluquería

Proyecto educativo para registrar en una venta servicios de peluquería y productos de cuidado capilar, calcular descuentos e IVA, y generar un ticket imprimible.

## Archivos

- `index.html`: formulario del cliente, catálogo y carrito.
- `styles.css`: diseño adaptable para escritorio y celular; incluye estilos de impresión.
- `app.js`: catálogo de ejemplo, carrito, validaciones y cálculo previo de importes.
- `procesar_venta.php`: valida los datos recibidos, vuelve a calcular importes en el servidor y presenta el ticket.
- `img/logo.png`: marca visual del salón.

## Cómo probarlo

Se necesita PHP 7.4 o posterior. Desde esta carpeta, ejecutar:

```sh
cd /Users/bachalopez/carabelli/ejercicio_practico
/opt/homebrew/bin/php -S localhost:8000
```

Abrir `http://localhost:8000` en el navegador. No alcanza con abrir `index.html` como archivo local: PHP debe ejecutarse en un servidor. No abras `procesar_venta.php` directamente; se muestra después de confirmar una venta. Para comprobar el recorrido, completar los datos, agregar al menos un servicio o producto y confirmar la venta. Desde el ticket se puede imprimir o guardar como PDF.

## Reglas de cálculo

1. Se suman precio por cantidad para obtener el subtotal.
2. Se acumulan 10% por efectivo, 15% por subtotal estrictamente mayor a $50.000 y 5% por cliente frecuente, con un límite del 20%.
3. El IVA del 21% se calcula sobre el subtotal después del descuento.
4. El total es la base imponible más el IVA.

La pantalla calcula para dar una vista previa; PHP valida los campos, limita artículos y cantidades al catálogo conocido y realiza de nuevo todos los cálculos antes de generar el ticket. Los datos del catálogo, el stock y las ventas son de demostración: no se almacenan ni se actualizan en una base de datos.

## Correspondencia con la consigna

El catálogo contempla servicios (corte, brushing, coloración y nutrición) y productos para venta (shampoo y máscara). Para adaptar el requisito de stock a la peluquería, el campo se presenta como unidades o turnos disponibles. Los formularios tienen validación de navegador y validación independiente en PHP. La interfaz actualiza el carrito y los importes sin recargar la página; la confirmación pasa por PHP.

El código JavaScript usa variables `let` y constantes `const`, operadores aritméticos, relacionales y lógicos, condicionales, `switch`, un ciclo `for`, `forEach`, funciones, objetos y manipulación del DOM. El PHP usa variables, `echo` mediante la plantilla, condicionales, procesamiento y validación del formulario.

## Reflexión personal para completar

- Lo que me resultó más difícil: __________________________________________
- Lo que necesito reforzar: ______________________________________________
- Horas dedicadas al trabajo: ____________________________________________
