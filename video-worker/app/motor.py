"""
Motor de video de LegalWeb: voz neural (edge-tts), camara con acercamiento suave sobre capturas,
subtitulos quemados (ASS) con un color por voz, musica suave que baja con la voz y barra de avance.
Formato vertical (1080x1920) u horizontal (1920x1080).

La carpeta del trabajo debe tener las imagenes que citan los tramos y la subcarpeta fonts/ (Poppins).
Salida: video.mp4 y subtitulos.srt en la misma carpeta.
"""
import asyncio
import json
import math
import os
import subprocess
import sys
import wave

import numpy as np
from PIL import Image, ImageDraw

W, H, FPS = 1080, 1920, 30
SR = 44100
ACENTO = (58, 134, 255)
FUNDIDO = 0.35


def cargar_guion(carpeta):
    with open(os.path.join(carpeta, 'guion.json'), encoding='utf-8') as fh:
        return json.load(fh)


# ------------------------------------------------------------------ voz
async def sintetizar(texto, voz, velocidad, destino):
    import edge_tts
    for intento in range(4):
        try:
            com = edge_tts.Communicate(texto, voz, rate=velocidad)
            await asyncio.wait_for(com.save(destino), timeout=40)
            if os.path.getsize(destino) > 2000:
                return
        except Exception as e:  # noqa: BLE001
            print('  reintento voz', intento + 1, e)
        if os.path.exists(destino):
            os.remove(destino)
    raise RuntimeError('No se pudo generar la voz: ' + texto[:60])


def duracion(ruta):
    out = subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', ruta],
                         capture_output=True, text=True, check=True).stdout
    return float(out.strip())


def mp3_a_muestras(ruta):
    raw = subprocess.run(['ffmpeg', '-v', 'error', '-i', ruta, '-f', 's16le', '-ac', '1', '-ar', str(SR), '-'],
                         capture_output=True, check=True).stdout
    return np.frombuffer(raw, dtype=np.int16).astype(np.float32) / 32768.0


def voz_de(guion, tramo):
    voces = guion.get('voces')
    if not voces:
        return guion['voz']
    return voces.get(tramo.get('voz'), next(iter(voces.values())))


def generar_voces(carpeta, guion):
    os.makedirs(os.path.join(carpeta, 'audio'), exist_ok=True)
    for i, t in enumerate(guion['tramos']):
        destino = os.path.join(carpeta, 'audio', f'{i:02d}.mp3')
        texto = t.get('say') or t['texto']
        voz = voz_de(guion, t)
        clave = voz + '|' + guion['velocidad'] + '|' + texto
        marca = destino + '.txt'
        if os.path.exists(destino) and os.path.exists(marca) and open(marca, encoding='utf-8').read() == clave:
            continue
        print('voz', i, voz, texto[:50])
        asyncio.run(sintetizar(texto, voz, guion['velocidad'], destino))
        open(marca, 'w', encoding='utf-8').write(clave)


# ------------------------------------------------------------------ linea de tiempo
def linea_de_tiempo(carpeta, guion):
    t0 = 0.0
    for i, t in enumerate(guion['tramos']):
        d_audio = duracion(os.path.join(carpeta, 'audio', f'{i:02d}.mp3'))
        antes = 0.35 if i == 0 else 0.12
        despues = 0.9 if i == len(guion['tramos']) - 1 else 0.3
        t['inicio'] = t0
        t['voz_inicio'] = t0 + antes
        t['duracion'] = antes + d_audio + despues
        t['voz_duracion'] = d_audio
        t0 += t['duracion']
    return t0


# ------------------------------------------------------------------ subtitulos
def trozos(texto, maximo=24):
    """Corta el texto en subtitulos de hasta 2 lineas de ~30 caracteres, prefiriendo cortar en puntuacion."""
    lineas, actual = [], ''
    for p in texto.split():
        candidato = (actual + ' ' + p).strip()
        if len(candidato) > maximo and actual:
            lineas.append(actual)
            actual = p
        else:
            actual = candidato
    if actual:
        lineas.append(actual)
    eventos, grupo = [], []
    for linea in lineas:
        grupo.append(linea)
        if len(grupo) == 2 or linea.endswith(('.', '?', ':')):
            eventos.append(grupo)
            grupo = []
    if grupo:
        eventos.append(grupo)
    # Una palabra suelta (por ejemplo, el final de una frase) se une al subtitulo anterior.
    unidos = []
    for ev in eventos:
        if unidos and len(ev) == 1 and len(ev[0]) <= 12:
            unidos[-1] = unidos[-1][:-1] + [unidos[-1][-1] + ' ' + ev[0]]
        else:
            unidos.append(ev)
    return unidos


def tiempo_ass(s):
    h, s = divmod(s, 3600)
    m, s = divmod(s, 60)
    return f'{int(h)}:{int(m):02d}:{s:05.2f}'


def tiempo_srt(s):
    ms = int(round(s * 1000))
    h, ms = divmod(ms, 3600000)
    m, ms = divmod(ms, 60000)
    sec, ms = divmod(ms, 1000)
    return f'{h:02d}:{m:02d}:{sec:02d},{ms:03d}'


# Colores de caja (formato ASS &HAABBGGRR): azul marino, azul de marca y gris pizarra.
CAJAS = ['&H105F3A1E', '&H10D84E1D', '&H10475569']


def estilos(guion):
    if H > W:
        tam, margen_v, margen_h = 78, 470, 70
    else:
        tam, margen_v, margen_h = 50, 44, 160
    nombres = ['Base'] + list((guion.get('voces') or {}).keys())
    salida = []
    for k, nombre in enumerate(nombres):
        caja_color = CAJAS[max(0, k - 1) % len(CAJAS)]
        salida.append(f'Style: {nombre},Poppins,{tam},&H00FFFFFF,&H00FFFFFF,{caja_color},{caja_color},-1,0,0,0,100,100,0,0,4,{int(tam / 3)},0,2,{margen_h},{margen_h},{margen_v},1')
    return salida


def escribir_subtitulos(carpeta, guion):
    eventos = []
    for t in guion['tramos']:
        if t.get('subtitulos') is False:
            continue  # Tarjetas con el texto ya visible en la imagen.
        partes = trozos(t['texto'], 24 if H > W else 48)
        total = sum(len(' '.join(p)) for p in partes)
        ini = t['voz_inicio']
        for p in partes:
            dur = t['voz_duracion'] * len(' '.join(p)) / total
            eventos.append((ini, ini + dur, p, t.get('voz') or 'Base'))
            ini += dur
    ass = ['[Script Info]', 'ScriptType: v4.00+', f'PlayResX: {W}', f'PlayResY: {H}', 'WrapStyle: 0', '',
           '[V4+ Styles]',
           'Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding',
           # Texto blanco sobre recuadro azul oscuro semitransparente, en el tercio inferior (por encima de los botones de Shorts/Reels).
           *estilos(guion),
           '', '[Events]', 'Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text']
    srt = []
    for n, (a, b, lineas, estilo) in enumerate(eventos, 1):
        ass.append(f'Dialogue: 0,{tiempo_ass(a)},{tiempo_ass(b)},{estilo},,0,0,0,,' + '\\N'.join(lineas))
        srt += [str(n), f'{tiempo_srt(a)} --> {tiempo_srt(b)}', *lineas, '']
    open(os.path.join(carpeta, 'subtitulos.ass'), 'w', encoding='utf-8').write('\n'.join(ass) + '\n')
    open(os.path.join(carpeta, 'subtitulos.srt'), 'w', encoding='utf-8').write('\n'.join(srt))


# ------------------------------------------------------------------ audio
def media_movil(x, n):
    c = np.cumsum(np.insert(x, 0, 0.0))
    y = (c[n:] - c[:-n]) / n
    return np.concatenate([np.full(n // 2, y[0]), y, np.full(len(x) - len(y) - n // 2, y[-1])])


def musica(total, n):
    t = np.arange(n) / SR
    acordes = [[174.61, 220.0, 261.63, 329.63], [130.81, 164.81, 196.0, 246.94], [110.0, 130.81, 164.81, 196.0], [98.0, 123.47, 146.83, 196.0]]
    pad = np.zeros(n, dtype=np.float32)
    dur_acorde = 3.2
    for k in range(int(math.ceil(total / dur_acorde)) + 1):
        a = int(k * dur_acorde * SR)
        b = min(n, int((k + 1) * dur_acorde * SR) + SR // 2)
        if a >= n:
            break
        seg = t[a:b] - t[a]
        env = np.minimum(1, seg / 0.8) * np.exp(-seg / 6)
        for f in acordes[k % 4]:
            pad[a:b] += (np.sin(2 * np.pi * f * seg) * 0.25 + np.sin(2 * np.pi * f * 2 * seg) * 0.05) * env
        # Arpegio suave.
        for j, f in enumerate(acordes[k % 4]):
            a2 = a + int(j * 0.4 * SR)
            b2 = min(n, a2 + int(0.9 * SR))
            if a2 < n:
                s2 = t[a2:b2] - t[a2]
                pad[a2:b2] += np.sin(2 * np.pi * f * 2 * s2) * np.exp(-s2 * 4) * 0.12
    return pad / (np.max(np.abs(pad)) + 1e-9)


def mezclar(carpeta, guion, total):
    n = int((total + 0.5) * SR)
    voz = np.zeros(n, dtype=np.float32)
    for i, t in enumerate(guion['tramos']):
        s = mp3_a_muestras(os.path.join(carpeta, 'audio', f'{i:02d}.mp3'))
        a = int(t['voz_inicio'] * SR)
        voz[a:a + len(s)] += s[:max(0, n - a)]
    energia = media_movil(np.abs(voz), int(0.25 * SR))
    duck = 1 - 0.75 * np.clip(energia / 0.04, 0, 1)
    mus = musica(total, n) * 0.16 * duck
    fade = np.ones(n)
    fade[:SR] = np.linspace(0, 1, SR)
    fade[-2 * SR:] = np.linspace(1, 0, 2 * SR)
    mezcla = np.clip((voz * 0.95 + mus) * fade, -1, 1)
    ruta = os.path.join(carpeta, 'mezcla.wav')
    with wave.open(ruta, 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(SR)
        w.writeframes((mezcla * 32767).astype(np.int16).tobytes())
    return ruta


# ------------------------------------------------------------------ imagen
def suave(p):
    return p * p * (3 - 2 * p)


def caja(img, cx, cy, w):
    """Ventana de camara con proporcion 9:16 centrada en (cx, cy), sin salirse de la imagen."""
    w = min(w, img.width)
    h = w * H / W
    if h > img.height:
        h = img.height
        w = h * W / H
    x0 = min(max(cx - w / 2, 0), img.width - w)
    y0 = min(max(cy - h / 2, 0), img.height - h)
    return (x0, y0, x0 + w, y0 + h)


def cuadro_de(img, cam_a, cam_b, p):
    e = suave(min(1, max(0, p)))
    cx, cy, w = [a + (b - a) * e for a, b in zip(cam_a, cam_b)]
    return img.resize((W, H), Image.BILINEAR, box=caja(img, cx, cy, w))


def render(carpeta, guion, total, audio, avance=None):
    imgs = {}
    for t in guion['tramos']:
        if t['imagen'] not in imgs:
            imgs[t['imagen']] = Image.open(os.path.join(carpeta, t['imagen'])).convert('RGB')
    salida = os.path.join(carpeta, 'video.mp4')
    cmd = ['ffmpeg', '-y', '-v', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(FPS), '-i', '-',
           '-i', audio, '-vf', 'ass=subtitulos.ass:fontsdir=fonts', '-c:v', 'libx264', '-preset', 'medium', '-crf', '20',
           '-pix_fmt', 'yuv420p', '-af', 'loudnorm=I=-14:TP=-1.5:LRA=11', '-ar', '48000', '-ac', '2', '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart', '-shortest', 'video.mp4']
    proc = subprocess.Popen(cmd, stdin=subprocess.PIPE, cwd=carpeta)
    tramos = guion['tramos']
    frames = int(total * FPS)
    for f in range(frames):
        ts = f / FPS
        i = max(k for k, t in enumerate(tramos) if t['inicio'] <= ts + 1e-9)
        t = tramos[i]
        p = (ts - t['inicio']) / t['duracion']
        frame = cuadro_de(imgs[t['imagen']], t['camara'][0], t['camara'][1], p)
        # Fundido con el tramo anterior al comienzo.
        dentro = ts - t['inicio']
        if i > 0 and dentro < FUNDIDO:
            prev = tramos[i - 1]
            anterior = cuadro_de(imgs[prev['imagen']], prev['camara'][0], prev['camara'][1], 1.0)
            frame = Image.blend(anterior, frame, suave(dentro / FUNDIDO))
        d = ImageDraw.Draw(frame)
        d.rectangle([0, 0, int(W * ts / total), 9], fill=ACENTO)
        proc.stdin.write(frame.tobytes())
        if f % 150 == 0 and avance:
            avance(f / frames)
    proc.stdin.close()
    proc.wait()
    if proc.returncode != 0:
        raise RuntimeError('ffmpeg fallo')
    return salida


def producir(carpeta, guion, avance=None):
    """Arma el video completo. avance(fraccion) recibe el progreso del armado de cuadros."""
    global W, H
    W, H = (1920, 1080) if guion.get('formato') == 'horizontal' else (1080, 1920)
    generar_voces(carpeta, guion)
    total = linea_de_tiempo(carpeta, guion)
    escribir_subtitulos(carpeta, guion)
    audio = mezclar(carpeta, guion, total)
    render(carpeta, guion, total, audio, avance)
    return total
