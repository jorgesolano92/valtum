# Animación de carga Valtum

Abre `index.html` para ver la animación. No necesita instalación ni librerías.

## Incorporación a la web

Copia `valtum-loader.js` en tu web y añade:

```html
<script src="/ruta/valtum-loader.js" defer></script>
<valtum-loader aria-label="Cargando contenido" style="--valtum-loader-size:80px"></valtum-loader>
```

Muestra el elemento mientras dura la operación y ocúltalo o retíralo al terminar. Se puede usar en varias ubicaciones a la vez. El fondo es transparente y el tamaño se configura con `--valtum-loader-size`.

JavaScript nativo (Web Animations API), sin dependencias. La V se ha reproducido en SVG a partir del logo facilitado para mantener la nitidez. Ciclo de 2,4 segundos con pulso y reflejo. Si el visitante tiene activada la preferencia de movimiento reducido, se muestra el logo estático. Las animaciones se cancelan al retirar el elemento.

La entrega es independiente: no se ha sustituido la animación en la web porque no se ha facilitado el código ni la ubicación del componente actual.
