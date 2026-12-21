{{--
    Aviso de cookies (Ley 1581): Google Analytics y el Pixel de Meta solo se cargan si el visitante acepta.
    Antes de incluir este parcial, la pagina define window.lwLoadTracking() con los scripts de medicion.
    La decision se guarda en localStorage ('lw_cookies' = 'all' | 'necessary') y se puede cambiar con
    cualquier enlace o boton que tenga el atributo data-cookie-settings.
--}}
<script>
    (function () {
        var KEY = 'lw_cookies';
        var loaded = false;

        function read() {
            try { return localStorage.getItem(KEY); } catch (e) { return null; }
        }

        function load() {
            if (loaded || typeof window.lwLoadTracking !== 'function') { return; }
            loaded = true;
            window.lwLoadTracking();
        }

        function close(banner) {
            if (banner && banner.parentNode) { banner.parentNode.removeChild(banner); }
        }

        function save(value, banner) {
            try { localStorage.setItem(KEY, value); } catch (e) {}
            close(banner);
            if (value === 'all') { load(); } else if (loaded) { location.reload(); }
        }

        function show() {
            if (document.getElementById('lw-cookie-banner')) { return; }
            var banner = document.createElement('div');
            banner.id = 'lw-cookie-banner';
            banner.setAttribute('role', 'region');
            banner.setAttribute('aria-label', 'Aviso de cookies');
            banner.style.cssText = 'position:fixed;left:16px;right:16px;bottom:16px;z-index:60;max-width:560px;margin:0 auto;background:#fff;color:#1F2937;border:1px solid #CBD5E1;border-radius:12px;padding:16px 18px;box-shadow:0 6px 8px rgba(15,23,42,.12);font:14px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif;';
            banner.innerHTML =
                '<p style="margin:0 0 12px;">Usamos cookies necesarias para que el sitio funcione. Con su permiso, también usamos Google Analytics y el Pixel de Meta para medir las visitas y los anuncios. <a href="/portal/privacidad" style="color:#1E3A5F;text-decoration:underline;">Más información</a></p>' +
                '<div style="display:flex;flex-wrap:wrap;gap:8px;">' +
                '<button type="button" data-choice="all" style="flex:1 1 140px;min-height:44px;border:0;border-radius:8px;background:#1E3A5F;color:#fff;font:600 14px system-ui,sans-serif;cursor:pointer;">Aceptar</button>' +
                '<button type="button" data-choice="necessary" style="flex:1 1 140px;min-height:44px;border:1px solid #1E3A5F;border-radius:8px;background:#fff;color:#1E3A5F;font:600 14px system-ui,sans-serif;cursor:pointer;">Solo las necesarias</button>' +
                '</div>';
            banner.addEventListener('click', function (event) {
                var choice = event.target.getAttribute && event.target.getAttribute('data-choice');
                if (choice) { save(choice, banner); }
            });
            document.body.appendChild(banner);
        }

        document.addEventListener('click', function (event) {
            var trigger = event.target.closest && event.target.closest('[data-cookie-settings]');
            if (!trigger) { return; }
            event.preventDefault();
            show();
        });

        function init() {
            var choice = read();
            if (choice === 'all') { load(); } else if (choice !== 'necessary') { show(); }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
