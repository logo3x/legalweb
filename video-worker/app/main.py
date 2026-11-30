"""
Servicio de video de LegalWeb (API para n8n).

  POST /videos                 Crea un video a partir de un guion. Responde {id, estado}.
  GET  /videos/{id}            Estado: en_cola | procesando | listo | error, avance (0-1) y enlaces.
  GET  /archivos/{id}/{nombre} Descarga video.mp4, subtitulos.srt, miniatura.jpg o portada.jpg.
  GET  /salud                  Comprueba que el servicio, ffmpeg y la cola funcionan.

Las rutas /videos piden la cabecera Authorization: Bearer <WORKER_TOKEN>.
Los archivos se sirven sin clave porque Instagram, Facebook y Telegram los descargan desde
sus servidores; el id es aleatorio (imposible de adivinar) y se borran a los KEEP_DAYS dias.
"""
import json
import os
import queue
import shutil
import subprocess
import threading
import time
import traceback
import uuid

from fastapi import Depends, FastAPI, Header, HTTPException
from fastapi.responses import FileResponse

from . import miniatura, motor
from .preparar import GuionInvalido, preparar

DATA = os.environ.get('DATA_DIR', '/data')
TOKEN = os.environ.get('WORKER_TOKEN', '')
BASE_URL = os.environ.get('BASE_URL', '').rstrip('/')
HOSTS = [h.strip() for h in os.environ.get('ALLOWED_HOSTS', 'legalweb.com.co').split(',') if h.strip()]
KEEP_DAYS = float(os.environ.get('KEEP_DAYS', '7'))
FUENTES = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'fuentes')
ARCHIVOS = {'video.mp4', 'subtitulos.srt', 'miniatura.jpg', 'portada.jpg'}

app = FastAPI(title='LegalWeb video worker')
cola: 'queue.Queue[str]' = queue.Queue()


def _autorizar(authorization: str = Header(default='')):
    if len(TOKEN) < 20 or authorization != f'Bearer {TOKEN}':
        raise HTTPException(status_code=401, detail='Token invalido')


def _carpeta(trabajo):
    return os.path.join(DATA, trabajo)


def _estado(trabajo):
    ruta = os.path.join(_carpeta(trabajo), 'estado.json')
    if not os.path.exists(ruta):
        return None
    with open(ruta, encoding='utf-8') as fh:
        return json.load(fh)


def _guardar_estado(trabajo, **cambios):
    actual = _estado(trabajo) or {}
    actual.update(cambios)
    actual['actualizado'] = time.time()
    tmp = os.path.join(_carpeta(trabajo), 'estado.json.tmp')
    with open(tmp, 'w', encoding='utf-8') as fh:
        json.dump(actual, fh, ensure_ascii=False)
    os.replace(tmp, os.path.join(_carpeta(trabajo), 'estado.json'))


def _enlace(trabajo, nombre):
    return f'{BASE_URL}/archivos/{trabajo}/{nombre}'


def _limpiar():
    limite = time.time() - KEEP_DAYS * 86400
    for nombre in os.listdir(DATA):
        ruta = os.path.join(DATA, nombre)
        if os.path.isdir(ruta) and os.path.getmtime(ruta) < limite:
            shutil.rmtree(ruta, ignore_errors=True)


def _procesar(trabajo):
    carpeta = _carpeta(trabajo)
    with open(os.path.join(carpeta, 'entrada.json'), encoding='utf-8') as fh:
        entrada = json.load(fh)
    _guardar_estado(trabajo, estado='procesando', avance=0.02, paso='capturas')
    guion, fuente_miniatura = preparar(carpeta, entrada.get('guion') or {}, HOSTS, lambda a: _guardar_estado(trabajo, avance=round(0.02 + a, 3)))
    shutil.copytree(FUENTES, os.path.join(carpeta, 'fonts'), dirs_exist_ok=True)

    _guardar_estado(trabajo, avance=0.2, paso='voces y video')
    duracion = motor.producir(carpeta, guion, lambda a: _guardar_estado(trabajo, avance=round(0.25 + 0.7 * a, 3), paso='video'))

    _guardar_estado(trabajo, avance=0.96, paso='miniatura')
    mini = entrada.get('miniatura') or {}
    captura, arriba = (os.path.join(carpeta, fuente_miniatura[0]), fuente_miniatura[1]) if fuente_miniatura else (None, 0)
    miniatura.crear(os.path.join(carpeta, 'miniatura.jpg'), mini.get('texto') or guion['tramos'][0]['texto'][:60], mini.get('etiqueta') or '', captura, arriba)
    primera = guion['tramos'][0]['imagen']
    if primera.startswith('capturas/u-'):
        shutil.copy(os.path.join(carpeta, primera), os.path.join(carpeta, 'portada.jpg'))

    archivos = {n.split('.')[0]: _enlace(trabajo, n) for n in ARCHIVOS if os.path.exists(os.path.join(carpeta, n))}
    _guardar_estado(trabajo, estado='listo', avance=1, paso='listo', duracion=round(duracion, 1), archivos=archivos)
    # Lo intermedio ya no hace falta (deja solo los archivos finales).
    for sub in ('audio', 'fonts'):
        shutil.rmtree(os.path.join(carpeta, sub), ignore_errors=True)
    for n in ('mezcla.wav',):
        try:
            os.remove(os.path.join(carpeta, n))
        except OSError:
            pass


def _trabajador():
    while True:
        trabajo = cola.get()
        try:
            _procesar(trabajo)
        except GuionInvalido as e:
            _guardar_estado(trabajo, estado='error', error=str(e))
        except Exception as e:  # noqa: BLE001
            traceback.print_exc()
            _guardar_estado(trabajo, estado='error', error=f'{type(e).__name__}: {e}'[:500])
        finally:
            cola.task_done()
            try:
                _limpiar()
            except OSError:
                pass


@app.on_event('startup')
def _iniciar():
    os.makedirs(DATA, exist_ok=True)
    # Trabajos que quedaron a medias por un reinicio vuelven a la cola.
    for nombre in sorted(os.listdir(DATA)):
        est = _estado(nombre) if os.path.isdir(_carpeta(nombre)) else None
        if est and est.get('estado') in ('en_cola', 'procesando'):
            _guardar_estado(nombre, estado='en_cola', avance=0)
            cola.put(nombre)
    threading.Thread(target=_trabajador, daemon=True).start()


@app.get('/salud')
def salud():
    ffmpeg = shutil.which('ffmpeg') is not None
    return {'ok': ffmpeg and len(TOKEN) >= 20, 'ffmpeg': ffmpeg, 'token_configurado': len(TOKEN) >= 20, 'en_cola': cola.qsize()}


@app.post('/videos', dependencies=[Depends(_autorizar)])
def crear(datos: dict):
    if not isinstance(datos.get('guion'), dict):
        raise HTTPException(status_code=422, detail='Falta "guion".')
    trabajo = uuid.uuid4().hex
    os.makedirs(_carpeta(trabajo))
    with open(os.path.join(_carpeta(trabajo), 'entrada.json'), 'w', encoding='utf-8') as fh:
        json.dump(datos, fh, ensure_ascii=False)
    _guardar_estado(trabajo, id=trabajo, estado='en_cola', avance=0, creado=time.time())
    cola.put(trabajo)
    return {'id': trabajo, 'estado': 'en_cola', 'en_cola': cola.qsize()}


@app.get('/videos/{trabajo}', dependencies=[Depends(_autorizar)])
def consultar(trabajo: str):
    if not trabajo.isalnum():
        raise HTTPException(status_code=404)
    est = _estado(trabajo)
    if not est:
        raise HTTPException(status_code=404, detail='No existe')
    return est


@app.get('/archivos/{trabajo}/{nombre}')
def archivo(trabajo: str, nombre: str):
    if not trabajo.isalnum() or nombre not in ARCHIVOS:
        raise HTTPException(status_code=404)
    ruta = os.path.join(_carpeta(trabajo), nombre)
    if not os.path.exists(ruta):
        raise HTTPException(status_code=404)
    tipos = {'mp4': 'video/mp4', 'srt': 'application/x-subrip', 'jpg': 'image/jpeg'}
    return FileResponse(ruta, media_type=tipos[nombre.rsplit('.', 1)[1]], filename=f'legalweb-{trabajo[:8]}-{nombre}')


@app.get('/')
def inicio():
    return {'servicio': 'LegalWeb video worker', 'salud': '/salud'}


def _version_ffmpeg():
    try:
        return subprocess.run(['ffmpeg', '-version'], capture_output=True, text=True).stdout.split('\n')[0]
    except OSError:
        return None
