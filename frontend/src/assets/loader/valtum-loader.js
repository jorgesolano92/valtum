/* Valtum loader · JavaScript sin dependencias */
(() => {
  if (customElements.get('valtum-loader')) return;
  class ValtumLoader extends HTMLElement {
    constructor() {
      super();
      this.attachShadow({ mode: 'open' });
      this.shadowRoot.innerHTML = `
        <style>
          :host { display:inline-flex; width:var(--valtum-loader-size,80px); vertical-align:middle; }
          svg { display:block; width:100%; height:auto; overflow:visible; }
          .mark { transform-origin:center; transform-box:fill-box; }
        </style>
        <svg viewBox="175 225 910 810" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <defs>
            <linearGradient id="navy" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#273d54"/><stop offset="1" stop-color="#192c40"/></linearGradient>
            <linearGradient id="gold" x1="0" y1="1" x2="1" y2="0"><stop stop-color="#b89750"/><stop offset=".5" stop-color="#d2b777"/><stop offset="1" stop-color="#bd9d57"/></linearGradient>
            <linearGradient id="shine"><stop stop-color="white" stop-opacity="0"/><stop offset=".5" stop-color="white" stop-opacity=".5"/><stop offset="1" stop-color="white" stop-opacity="0"/></linearGradient>
            <clipPath id="shape"><path d="M198 262H435L786 803 645 1008Z M817 262H1059L783 686 668 493Z"/></clipPath>
          </defs>
          <g class="mark">
            <path class="navy" fill="url(#navy)" d="M198 262H435L786 803 645 1008Z"/>
            <path class="gold" fill="url(#gold)" d="M817 262H1059L783 686 668 493Z"/>
            <g clip-path="url(#shape)"><rect class="shine" x="-350" y="200" width="250" height="850" fill="url(#shine)" transform="skewX(-18)"/></g>
          </g>
        </svg>`;
      this.motion = matchMedia('(prefers-reduced-motion: reduce)');
      this.refresh = () => this.start();
      this.animations = [];
    }
    connectedCallback() {
      this.setAttribute('role', 'status');
      if (!this.hasAttribute('aria-label')) this.setAttribute('aria-label', 'Cargando');
      this.motion.addEventListener('change', this.refresh);
      this.start();
    }
    disconnectedCallback() {
      this.motion.removeEventListener('change', this.refresh);
      this.stop();
    }
    stop() { this.animations.forEach(animation => animation.cancel()); this.animations = []; }
    start() {
      this.stop();
      if (this.motion.matches || !this.isConnected) return;
      const animate = (selector, frames, options) => this.animations.push(this.shadowRoot.querySelector(selector).animate(frames, options));
      const timing = { duration:2400, iterations:Infinity, easing:'ease-in-out' };
      animate('.mark', [{transform:'scale(.96)',opacity:.8},{transform:'scale(1)',opacity:1},{transform:'scale(.96)',opacity:.8}], timing);
      animate('.gold', [{opacity:.65},{opacity:1,offset:.4},{opacity:1,offset:.7},{opacity:.65}], timing);
      animate('.shine', [{transform:'translateX(0px) skewX(-18deg)',opacity:0},{opacity:1,offset:.15},{transform:'translateX(1700px) skewX(-18deg)',opacity:0,offset:.7},{transform:'translateX(1700px) skewX(-18deg)',opacity:0}], {...timing,easing:'linear'});
    }
  }
  customElements.define('valtum-loader', ValtumLoader);
})();
