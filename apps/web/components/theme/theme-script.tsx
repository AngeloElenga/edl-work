/**
 * Applique le thème avant l'affichage de la page (pas de flash blanc en mode sombre).
 * Choix gardé dans localStorage ; à défaut, on suit le réglage de l'appareil.
 */
const script = `(function(){try{var t=localStorage.getItem('theme');var d=t==='dark'||(t!=='light'&&window.matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.classList.toggle('dark',d)}catch(e){}})()`

export function ThemeScript() {
  return <script dangerouslySetInnerHTML={{ __html: script }} />
}
