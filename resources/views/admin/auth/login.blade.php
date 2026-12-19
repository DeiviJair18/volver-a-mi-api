@extends('admin.layouts.app')

@section('title', 'Iniciar sesión Admin')

@section('content')
    <div style="max-width: 440px; margin: 56px auto;">
        <div class="card" style="padding: 32px;">
            <div style="text-align: center; margin-bottom: 24px;">
                <span class="badge badge-featured" style="margin-bottom: 10px;">Volver a Mí · Admin</span>
                <h1 style="margin: 8px 0 6px; font-size: 1.65rem;">Panel de Contenidos</h1>
                <p style="margin: 0; color: var(--muted); font-size: 0.92rem;">
                    Publica y gestiona relatos, videos y canales recomendados para la app móvil.
                </p>
            </div>

            <form id="admin-login-form" data-testid="admin-login-form" method="POST" action="{{ route('admin.login.store') }}" style="display:flex; flex-direction:column; gap:16px;">
                @csrf
                <div class="form-group">
                    <label for="email">Correo administrador</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        placeholder="admin@volverami.local"
                        required
                        autofocus
                        data-testid="input-admin-email"
                    >
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="••••••••"
                        required
                        data-testid="input-admin-password"
                    >
                </div>

                <label class="checkbox-row" style="cursor:pointer;">
                    <input id="remember" name="remember" type="checkbox" value="1" data-testid="checkbox-remember">
                    <span style="font-size: 0.88rem; color: var(--muted);">Mantener sesión abierta</span>
                </label>

                <button type="submit" id="btn-admin-login" data-testid="btn-admin-login" class="btn btn-primary" style="width:100%; padding:13px;">
                    Ingresar al Panel
                </button>
            </form>
        </div>
    </div>
@endsection
