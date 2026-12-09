"""
Miniatura para YouTube (1280x720): texto grande a la izquierda (una palabra resaltada entre
*asteriscos*) y un pantallazo real a la derecha, con la marca de LegalWeb.
"""
import os

from PIL import Image, ImageDraw, ImageFilter, ImageFont

FUENTES = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'fuentes')
W, H = 1280, 720
NAVY, AZUL, AMARILLO = '#1E3A5F', '#3A86FF', '#FFD166'


def _fuente(peso, tam):
    return ImageFont.truetype(os.path.join(FUENTES, f'Poppins-{peso}.ttf'), tam)


def _palabras(texto):
    salida, dentro = [], False
    for p in texto.split():
        empieza = p.startswith('*')
        resaltada = dentro or empieza
        limpio = p.replace('*', '')
        if empieza:
            dentro = True
        if p.rstrip('?!.,:;').endswith('*'):
            dentro = False
        salida.append((limpio, resaltada))
    return salida


def _lineas(d, palabras, f, ancho):
    lineas, actual = [], []
    for w, r in palabras:
        prueba = ' '.join(x for x, _ in actual + [(w, r)])
        if d.textlength(prueba, font=f) > ancho and actual:
            lineas.append(actual)
            actual = [(w, r)]
        else:
            actual.append((w, r))
    lineas.append(actual)
    return lineas


def _tarjeta(img, ancho):
    alto = int(img.height * ancho / img.width)
    img = img.resize((ancho, alto), Image.LANCZOS)
    borde = 10
    lienzo = Image.new('RGBA', (ancho + borde * 2, alto + borde * 2), (0, 0, 0, 0))
    m = Image.new('L', lienzo.size, 0)
    ImageDraw.Draw(m).rounded_rectangle([0, 0, lienzo.width - 1, lienzo.height - 1], radius=24, fill=255)
    lienzo.paste(Image.new('RGBA', lienzo.size, 'white'), (0, 0), m)
    m2 = Image.new('L', img.size, 0)
    ImageDraw.Draw(m2).rounded_rectangle([0, 0, img.width - 1, img.height - 1], radius=16, fill=255)
    lienzo.paste(img, (borde, borde), m2)
    return lienzo.rotate(-3, resample=Image.BICUBIC, expand=True)


def crear(destino, texto, etiqueta, captura=None, arriba=0):
    img = Image.new('RGB', (W, H), NAVY)
    brillo = Image.new('RGBA', (W, H), (0, 0, 0, 0))
    ImageDraw.Draw(brillo).ellipse([700, -120, 1500, 680], fill=(58, 134, 255, 90))
    brillo = brillo.filter(ImageFilter.GaussianBlur(90))
    img.paste(brillo, (0, 0), brillo)

    x_texto_fin = W - 60
    if captura and os.path.exists(captura):
        fuente_img = Image.open(captura).convert('RGB')
        horizontal = fuente_img.width > 1500
        alto_recorte = int(fuente_img.width * (0.56 if horizontal else 0.87))
        y0 = max(0, min(int(arriba), fuente_img.height - alto_recorte))
        recorte = fuente_img.crop((0, y0, fuente_img.width, y0 + alto_recorte))
        tarjeta = _tarjeta(recorte, 620 if horizontal else 470)
        if tarjeta.height > 640:
            esc = 640 / tarjeta.height
            tarjeta = tarjeta.resize((int(tarjeta.width * esc), 640), Image.LANCZOS)
        x, y = W - tarjeta.width - 40, (H - tarjeta.height) // 2 + 10
        sombra = Image.new('RGBA', (W, H), (0, 0, 0, 0))
        sombra.paste((0, 0, 0, 120), (x + 16, y + 22, x + tarjeta.width + 16, y + tarjeta.height + 22), tarjeta.split()[3])
        sombra = sombra.filter(ImageFilter.GaussianBlur(18))
        img.paste(sombra, (0, 0), sombra)
        img.paste(tarjeta, (x, y), tarjeta)
        x_texto_fin = x - 50

    d = ImageDraw.Draw(img)
    d.ellipse([60, 50, 130, 120], fill='white')
    icono = Image.open(os.path.join(FUENTES, 'icono.png')).convert('RGBA').resize((54, 54))
    img.paste(icono, (68, 58), icono)
    d.text((146, 58), 'LegalWeb', font=_fuente('Bold', 40), fill='white')

    palabras = _palabras(texto)
    for tam in (96, 88, 80, 72, 64, 56):
        f = _fuente('Bold', tam)
        lineas = _lineas(d, palabras, f, x_texto_fin - 60)
        if len(lineas) <= 4:
            break
    alto_linea = int(tam * 1.12)
    y_t = (H - len(lineas) * alto_linea) // 2 - 10
    for linea in lineas:
        cx = 60
        for palabra, resaltada in linea:
            d.text((cx, y_t), palabra, font=f, fill=AMARILLO if resaltada else 'white')
            cx += d.textlength(palabra + ' ', font=f)
        y_t += alto_linea

    if etiqueta:
        f_et = _fuente('Bold', 30)
        ancho_et = d.textlength(etiqueta, font=f_et) + 48
        d.rounded_rectangle([60, H - 118, 60 + ancho_et, H - 64], radius=27, fill=AZUL)
        d.text((84, H - 112), etiqueta, font=f_et, fill='white')

    img.save(destino, quality=92)
    return destino
