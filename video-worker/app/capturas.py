"""
Capturas de paginas publicas de LegalWeb con Playwright (Chromium sin ventana).

Toma la pagina completa y devuelve, para cada texto pedido ("enfocar"), la posicion vertical
del elemento que lo contiene, en pixeles de la captura. Con eso el motor apunta la camara.
"""
from playwright.sync_api import sync_playwright

FORMATOS = {
    # vertical: celular (432 px de ancho a 2.5x = 1080 px). horizontal: computador (1280 px a 2x = 2560 px).
    'vertical': {'viewport': {'width': 432, 'height': 768}, 'escala': 2.5},
    'horizontal': {'viewport': {'width': 1280, 'height': 720}, 'escala': 2},
}

# Busca el elemento mas pequeno que contenga el texto; prefiere titulos.
_BUSCAR = """
(textos) => textos.map((texto) => {
  const t = texto.toLowerCase().trim();
  const candidatos = [...document.querySelectorAll('h1,h2,h3,h4,p,li,td,th,dt,dd,label,legend,strong,summary,a,button,span,div')]
    .filter((e) => e.offsetParent !== null && (e.innerText || '').toLowerCase().includes(t));
  if (!candidatos.length) return null;
  const titulos = candidatos.filter((e) => /^H[1-4]$/.test(e.tagName));
  const lista = titulos.length ? titulos : candidatos;
  lista.sort((a, b) => (a.innerText || '').length - (b.innerText || '').length);
  const r = lista[0].getBoundingClientRect();
  return { y: r.top + window.scrollY, alto: r.height };
})
"""


def capturar(url, destino, formato='vertical', enfocar=(), abrir_detalles=False):
    """Guarda la captura en destino y devuelve {'ancho', 'alto', 'posiciones': {texto: (y, alto) | None}}."""
    conf = FORMATOS.get(formato, FORMATOS['vertical'])
    with sync_playwright() as pw:
        navegador = pw.chromium.launch(args=['--no-sandbox'])
        try:
            contexto = navegador.new_context(viewport=conf['viewport'], device_scale_factor=conf['escala'], locale='es-CO')
            pagina = contexto.new_page()
            # Sin analitica: las visitas del servicio no deben contarse como visitas reales.
            pagina.route('**/*', lambda r: r.abort() if any(x in r.request.url for x in ('googletagmanager', 'google-analytics', 'facebook.net')) else r.continue_())
            pagina.goto(url, wait_until='networkidle', timeout=60000)
            if abrir_detalles:
                pagina.evaluate("() => document.querySelectorAll('details').forEach((d) => d.open = true)")
            pagina.wait_for_timeout(600)
            textos = [t for t in enfocar if t]
            encontrados = pagina.evaluate(_BUSCAR, textos) if textos else []
            pagina.screenshot(path=destino, full_page=True)
            alto_css = pagina.evaluate('document.documentElement.scrollHeight')
        finally:
            navegador.close()
    escala = conf['escala']
    posiciones = {}
    for texto, pos in zip(textos, encontrados):
        posiciones[texto] = (pos['y'] * escala, pos['alto'] * escala) if pos else None
    return {'ancho': int(conf['viewport']['width'] * escala), 'alto': int(alto_css * escala), 'posiciones': posiciones}
