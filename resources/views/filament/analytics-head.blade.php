{{--
    Analytics del panel sin datos de clientes: solo la ruta (con los numeros de registro ocultos)
    y un titulo generico, porque el titulo de un caso lleva el nombre del cliente.
    Justo despues de crear la cuenta con Google se registra la conversion sign_up (una vez).
    Solo se carga si el usuario acepto las cookies (ver marketing.partials.cookie-consent).
--}}
@php
    $gaId = config('services.marketing.ga_id');
    $pixelId = config('services.marketing.meta_pixel_id');
    $justSignedUp = session('lw_signup') === true;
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
            var lwPage = function () { return { page_location: location.origin + location.pathname.replace(/\/\d+(?=\/|$)/g, '/:id'), page_title: 'LegalWeb panel' }; };
            gtag('config', @json($gaId), Object.assign({ send_page_view: false }, lwPage()));
            gtag('event', 'page_view', lwPage());
            document.addEventListener('livewire:navigated', function () { var p = lwPage(); gtag('set', p); gtag('event', 'page_view', p); });
            @if($justSignedUp)
                gtag('event', 'sign_up', { method: 'google' });
            @endif
        @endif
        @if($pixelId && $justSignedUp)
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json((string) $pixelId));
            fbq('track', 'CompleteRegistration');
        @endif
    };
</script>
@include('marketing.partials.cookie-consent')
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
