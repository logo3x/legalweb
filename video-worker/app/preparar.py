"""
Convierte el guion que envia n8n en un guion listo para el motor: descarga las tarjetas,
toma las capturas de las paginas (una por pagina) y calcula hacia donde apunta la camara.

Tramo de entrada:
  {"voz": "Salome", "texto": "...", "say": "(opcional, lo que se lee)", "subtitulos": true,
   "imagen": {"tipo": "url", "url": "https://.../tarjeta.jpg"}}
  {"voz": "Gonzalo", "texto": "...",
   "imagen": {"tipo": "pagina", "url": "https://legalweb.com.co/guias/...", "enfocar": "Alternativa 2", "detalles": false}}
"""
import hashlib
import os
from urllib.parse import urlparse

import requests
from PIL import Image

from .capturas import capturar


class GuionInvalido(ValueError):
    pass


def _host_permitido(url, hosts):
    partes = urlparse(url)
    if partes.scheme not in ('https', 'http'):
        return False
    return any(partes.hostname == h or (partes.hostname or '').endswith('.' + h) for h in hosts)


def _descargar(url, destino):
    r = requests.get(url, timeout=60)
    r.raise_for_status()
    with open(destino, 'wb') as fh:
        fh.write(r.content)
    Image.open(destino).verify()


def _ajustar_proporcion(ruta, w_salida, h_salida):
    """Si la imagen no tiene la proporcion del video, la centra completa sobre fondo azul de marca."""
    img = Image.open(ruta)
    objetivo = w_salida / h_salida
    if abs(img.width / img.height - objetivo) < 0.03 and img.mode == 'RGB':
        return
    if img.width / img.height > objetivo:
        lienzo_w, lienzo_h = img.width, int(img.width / objetivo)
    else:
        lienzo_w, lienzo_h = int(img.height * objetivo), img.height
    escala = max(1, w_salida / lienzo_w)
    lienzo = Image.new('RGB', (int(lienzo_w * escala), int(lienzo_h * escala)), '#1E3A5F')
    img = img.convert('RGBA').resize((int(img.width * escala), int(img.height * escala)), Image.LANCZOS)
    lienzo.paste(img, ((lienzo.width - img.width) // 2, (lienzo.height - img.height) // 2), img)
    lienzo.save(ruta, quality=92) if ruta.endswith('.jpg') else lienzo.save(ruta)


def preparar(carpeta, entrada, hosts, avance=None):
    """Devuelve (guion_para_motor, info_miniatura)."""
    formato = 'horizontal' if entrada.get('formato') == 'horizontal' else 'vertical'
    tramos = entrada.get('tramos') or []
    if not 2 <= len(tramos) <= 40:
        raise GuionInvalido('El guion debe tener entre 2 y 40 tramos.')
    voces = entrada.get('voces') or {'Salome': 'es-CO-SalomeNeural', 'Gonzalo': 'es-CO-GonzaloNeural'}

    os.makedirs(os.path.join(carpeta, 'capturas'), exist_ok=True)

    # 1. Paginas: una captura por (url, detalles) con todos los textos que se quieren enfocar.
    paginas = {}
    for t in tramos:
        img = t.get('imagen') or {}
        if not str(t.get('texto', '')).strip():
            raise GuionInvalido('Hay un tramo sin texto.')
        if img.get('tipo') not in ('url', 'pagina'):
            raise GuionInvalido('Cada tramo necesita imagen.tipo "url" o "pagina".')
        if not _host_permitido(img.get('url', ''), hosts):
            raise GuionInvalido('URL no permitida: ' + str(img.get('url')))
        if img['tipo'] == 'pagina':
            clave = (img['url'], bool(img.get('detalles')))
            paginas.setdefault(clave, set()).add(img.get('enfocar') or '')

    capturas = {}
    for n, ((url, detalles), textos) in enumerate(paginas.items()):
        nombre = 'capturas/p-' + hashlib.sha1(f'{url}|{detalles}'.encode()).hexdigest()[:10] + '.png'
        info = capturar(url, os.path.join(carpeta, nombre), formato, sorted(textos), detalles)
        capturas[(url, detalles)] = (nombre, info)
        if avance:
            avance(0.15 * (n + 1) / max(1, len(paginas)))

    # 2. Tramos para el motor, con su camara.
    salida, miniatura_fuente = [], None
    w_salida, h_salida = (1920, 1080) if formato == 'horizontal' else (1080, 1920)
    for i, t in enumerate(tramos):
        img = t['imagen']
        tramo = {'voz': t.get('voz') if t.get('voz') in voces else next(iter(voces)), 'texto': str(t['texto']).strip()}
        if t.get('say'):
            tramo['say'] = str(t['say']).strip()
        if t.get('subtitulos') is False:
            tramo['subtitulos'] = False

        if img['tipo'] == 'url':
            nombre = 'capturas/u-' + hashlib.sha1(img['url'].encode()).hexdigest()[:10] + '.jpg'
            ruta = os.path.join(carpeta, nombre)
            if not os.path.exists(ruta):
                _descargar(img['url'], ruta)
                _ajustar_proporcion(ruta, w_salida, h_salida)
            ancho, alto = Image.open(ruta).size
            cx, cy = ancho / 2, alto / 2
            # Tarjetas: acercamiento suave (alterna entre acercar y alejar).
            a, b = (ancho, ancho * 0.94) if i % 2 == 0 else (ancho * 0.94, ancho)
            tramo.update({'imagen': nombre, 'camara': [[cx, cy, a], [cx, cy, b]]})
        else:
            nombre, info = capturas[(img['url'], bool(img.get('detalles')))]
            ancho, alto = Image.open(os.path.join(carpeta, nombre)).size
            ventana = ancho * h_salida / w_salida
            pos = info['posiciones'].get(img.get('enfocar') or '')
            arriba = (pos[0] - ventana * 0.12) if pos else 0
            arriba = max(0, min(arriba, alto - ventana))
            recorrido = min(260, max(0, alto - ventana - arriba))
            cx = ancho / 2
            tramo.update({'imagen': nombre, 'camara': [[cx, arriba + ventana / 2, ancho], [cx, arriba + ventana / 2 + recorrido, ancho]]})
            if miniatura_fuente is None:
                miniatura_fuente = (nombre, arriba)
        salida.append(tramo)

    guion = {
        'formato': formato,
        'velocidad': entrada.get('velocidad') or '+8%',
        'voces': voces,
        'tramos': salida,
    }
    return guion, miniatura_fuente
