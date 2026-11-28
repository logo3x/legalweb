{{-- Se muestra en el acceso cuando el usuario quedo en pausa porque el plan de su firma tiene menos usuarios. --}}
@if (session('lw_access_paused'))
    <div role="alert" style="margin-bottom: 20px; padding: 14px 16px; border-radius: 10px; background: #FFFBEB; border: 1px solid #FDE68A; color: #92400E; font-size: 14px; line-height: 1.55;">
        <strong>Su acceso está en pausa.</strong>
        El plan actual de su firma incluye menos usuarios. Sus datos y casos se conservan; pídale al administrador que mejore el plan en «Mi plan» para volver a entrar.
    </div>
@endif
