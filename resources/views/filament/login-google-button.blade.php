{{--
    Acceso con Google (opcion principal). El formulario de correo y contrasena solo aparece con
    ?con-clave=1: lo usa el superadmin o sirve de respaldo si Google falla.
--}}
@php
    $withPassword = $withPassword ?? false;
    $googleError = session('error');
@endphp
<div style="{{ $withPassword ? 'margin-top: 24px; padding-top: 20px; border-top: 1px solid #e5e7eb;' : '' }}">
    @if($googleError)
        <div role="alert" style="margin-bottom: 16px; padding: 12px 14px; border-radius: 10px; background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; font-size: 14px; line-height: 1.5;">{{ $googleError }}</div>
    @endif

    @unless($withPassword)
        <p style="margin: 0 0 18px; text-align: center; font-size: 15px; line-height: 1.55; color: #475569;">
            Use su cuenta de Google. Si es su primera vez, su cuenta se crea en ese momento.
        </p>
    @endunless

    <a href="{{ route('auth.google') }}"
       style="display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; height: 48px; font-size: 15px; font-weight: 600; color: #1f2937; background: #fff; border: 1px solid #c4c9d0; border-radius: 8px; text-decoration: none; cursor: pointer; font-family: Inter, Roboto, Arial, sans-serif; transition: background 0.15s, box-shadow 0.15s;"
       onmouseover="this.style.background='#f8f9fa'; this.style.boxShadow='0 1px 3px rgba(0,0,0,0.12)';"
       onmouseout="this.style.background='#fff'; this.style.boxShadow='none';">
        <svg width="20" height="20" viewBox="0 0 24 24" style="flex-shrink: 0;" aria-hidden="true">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
        </svg>
        Continuar con Google
    </a>

    <p style="margin-top: 16px; text-align: center; font-size: 13px; color: #64748B;">
        Al continuar, acepta los <a href="{{ route('portal.terms') }}" target="_blank" style="color: #1D4ED8; text-decoration: underline;">términos</a> y la <a href="{{ route('portal.privacy') }}" target="_blank" style="color: #1D4ED8; text-decoration: underline;">política de privacidad</a>
    </p>

    <p style="margin-top: 20px; text-align: center; font-size: 13px;">
        @if($withPassword)
            <a href="{{ url('/admin/login') }}" style="color: #475569; text-decoration: underline;">Volver a entrar solo con Google</a>
        @else
            <a href="{{ url('/admin/login?con-clave=1') }}" style="color: #475569; text-decoration: underline;">Entrar con correo y contraseña</a>
        @endif
    </p>
</div>
