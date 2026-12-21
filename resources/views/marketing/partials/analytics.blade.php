{{--
    Medicion de las paginas publicas: Google Analytics 4 y, si hay META_PIXEL_ID, el Pixel de Meta.
    Solo se cargan si el visitante acepta las cookies (ver cookie-consent).
    Cada clic en "Comenzar gratis" (enlaces a /auth/google) se registra como begin_sign_up
    con la pagina de origen, para saber que pagina trae registros.
--}}
@php
    $gaId = config('services.marketing.ga_id');
    $pixelId = config('services.marketing.meta_pixel_id');
@endphp
<script>
    window.lwLoadTracking = function () {
        @if($gaId)
            var ga = document.createElement('script');
            ga.async = true;
            ga.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(@json($gaId));
            document.head.appendChild(ga);
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { dataLayer.push(arguments); };
            gtag('js', new Date());
            gtag('config', @json($gaId));
        @endif
        @if($pixelId)
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json((string) $pixelId));
            fbq('track', 'PageView');
        @endif
    };
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('a[href*="/auth/google"]');
        if (!link) { return; }
        var origin = location.pathname;
        if (window.gtag) { gtag('event', 'begin_sign_up', { method: 'google', page_path: origin }); }
        if (window.fbq) { fbq('track', 'Lead', { content_name: origin }); }
    });
</script>
@include('marketing.partials.cookie-consent')
