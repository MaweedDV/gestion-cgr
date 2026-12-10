<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo','Gestión CGR') - Municipalidad de Puerto Montt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root{
            --pm-azul:#0d47a1;
            --pm-azul-oscuro:#09357a;
            --pm-azul-claro:#eaf2ff;
            --pm-fondo:#f4f7fb;
            --pm-texto:#22324c;
            --pm-borde:#d9e3f1;
        }
        *{box-sizing:border-box}
        body{margin:0;background:var(--pm-fondo);color:var(--pm-texto);font-size:15px}
        .app-shell{display:flex;min-height:100vh}
        .sidebar{width:290px;background:linear-gradient(180deg,var(--pm-azul-oscuro),var(--pm-azul));color:#fff;padding:22px 18px;position:sticky;top:0;height:100vh;overflow-y:auto}
        .sidebar .brand{display:flex;align-items:center;gap:14px;text-decoration:none;color:#fff;margin-bottom:22px}
        .sidebar .brand img{width:54px;height:54px;object-fit:contain;background:#fff;border-radius:14px;padding:6px}
        .sidebar .brand-title{font-size:1.15rem;line-height:1.15;font-weight:700}
        .sidebar .brand-subtitle{font-size:.84rem;opacity:.88}
        .nav-section-title{font-size:.78rem;text-transform:uppercase;letter-spacing:.08em;opacity:.7;margin:24px 10px 8px}
        .menu-link{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none;padding:12px 14px;border-radius:14px;margin-bottom:8px;font-weight:500}
        .menu-link:hover,.menu-link.active{background:rgba(255,255,255,.15);color:#fff}
        .menu-badge{margin-left:auto;background:rgba(255,255,255,.2);padding:2px 8px;border-radius:999px;font-size:.75rem}
        .sidebar-footer{margin-top:auto;padding-top:18px;font-size:.9rem;opacity:.88}
        .content{flex:1;min-width:0}
        .topbar{background:#fff;border-bottom:1px solid var(--pm-borde);padding:16px 28px;display:flex;justify-content:space-between;align-items:center;gap:18px;position:sticky;top:0;z-index:20}
        .topbar h1{margin:0;font-size:1.45rem;font-weight:700}
        .topbar .topbar-sub{display:block;color:#61738f;font-size:.93rem;margin-top:4px}
        .topbar .user-chip{background:var(--pm-azul-claro);color:var(--pm-azul-oscuro);padding:10px 14px;border-radius:999px;font-weight:600}
        .page{padding:26px 28px 32px}
        .panel{background:#fff;border:1px solid var(--pm-borde);border-radius:20px;box-shadow:0 8px 24px rgba(19,52,99,.06)}
        .card-soft{border:1px solid var(--pm-borde);border-radius:18px;background:#fff;box-shadow:0 6px 18px rgba(19,52,99,.05)}
        .metric{padding:20px}
        .metric .label{font-size:.92rem;color:#61738f;margin-bottom:8px}
        .metric .value{font-size:2rem;font-weight:800;line-height:1}
        .metric .hint{font-size:.84rem;color:#7486a0;margin-top:8px}
        .section-title{font-size:1.18rem;font-weight:700;margin-bottom:4px}
        .section-subtitle{color:#61738f;margin-bottom:0}
        .subtitulo{color:#61738f}
        .btn-primary{background:var(--pm-azul);border-color:var(--pm-azul)}
        .btn-primary:hover{background:var(--pm-azul-oscuro);border-color:var(--pm-azul-oscuro)}
        .btn-outline-primary{color:var(--pm-azul);border-color:var(--pm-azul)}
        .btn-outline-primary:hover{background:var(--pm-azul);border-color:var(--pm-azul)}
        .table thead th{font-size:.86rem;text-transform:uppercase;letter-spacing:.04em;color:#60718c;border-bottom-width:1px}
        .table td,.table th{vertical-align:middle}
        .status-pill{display:inline-flex;align-items:center;padding:6px 11px;border-radius:999px;font-size:.8rem;font-weight:700;background:#eef2f7;color:#42536f;text-transform:capitalize}
        .status-recibido,.status-analisis,.status-derivado,.status-en_respuesta,.status-revision,.status-complemento,.status-firma,.status-seguimiento{background:#fff5dc;color:#8b6300}
        .status-respondido{background:#dff3e4;color:#146c2e}
        .status-finalizado{background:#e3efff;color:#0d47a1}
        .status-vencido{background:#fde3e6;color:#b42318}
        .table-hover tbody tr:hover{background:#f8fbff}
        .empty-state{padding:28px;text-align:center;color:#6f8098}
        .info-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .info-item{background:#f9fbff;border:1px solid var(--pm-borde);padding:12px 14px;border-radius:14px}
        .info-item strong{display:block;font-size:.84rem;color:#60718c;margin-bottom:4px}
        @media (max-width: 991px){
            .app-shell{display:block}
            .sidebar{width:100%;height:auto;position:relative}
            .topbar{padding:16px}
            .page{padding:18px}
            .info-list{grid-template-columns:1fr}
        }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar d-flex flex-column">
        <a href="{{ route('dashboard') }}" class="brand">
            <img src="{{ asset('images/logo-puerto-montt.png') }}" alt="Logo Puerto Montt">
            <div>
                <div class="brand-title">Puerto Montt</div>
                <div class="brand-subtitle">Sistema Gestión de Requerimientos CGR</div>
            </div>
        </a>

        <div class="nav-section-title">Navegación</div>
        <a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <span>🏠</span><span>Panel principal</span>
        </a>
        <a class="menu-link {{ request()->routeIs('requerimientos.index') ? 'active' : '' }}" href="{{ route('requerimientos.index') }}">
            <span>📄</span><span>Requerimientos</span>
        </a>
        @if(in_array(auth()->user()->rol ?? '', ['administrador','direccion_control','direccion_juridica','oficina_partes']))
            <a class="menu-link {{ request()->routeIs('requerimientos.create') ? 'active' : '' }}" href="{{ route('requerimientos.create') }}">
                <span>➕</span><span>Nuevo requerimiento</span>
            </a>
        @endif

        <div class="nav-section-title">Apoyo de gestión</div>
        <a class="menu-link {{ request()->routeIs('bandeja.*') ? 'active' : '' }}" href="{{ route('bandeja.index') }}"><span>📥</span><span>Bandeja de trabajo</span></a>
        @if(auth()->user()->rol !== 'oficina_partes')
        <a class="menu-link {{ request()->routeIs('derivaciones.*') ? 'active' : '' }}" href="{{ route('derivaciones.index') }}"><span>📤</span><span>Derivaciones internas</span></a>
        <a class="menu-link {{ request()->routeIs('prorrogas.*') ? 'active' : '' }}" href="{{ route('prorrogas.index') }}"><span>📅</span><span>Gestión de prórrogas</span></a>
        @endif
        @if(in_array(auth()->user()->rol,['administrador','direccion_control','direccion_juridica','oficina_partes'],true))
        <a class="menu-link {{ request()->routeIs('despachos.*') ? 'active' : '' }}" href="{{route('despachos.index')}}"><span>📬</span><span>Despachos oficiales</span></a>
        @endif
        <a class="menu-link {{ request()->routeIs('avisos.*') ? 'active' : '' }}" href="{{ route('avisos.index') }}"><span>🔔</span><span>Mis avisos</span></a>
        <a class="menu-link {{ request()->routeIs('plazos.*') ? 'active' : '' }}" href="{{route('plazos.index')}}"><span>⏱️</span><span>Control de plazos</span></a>
        <a class="menu-link {{ request()->routeIs('reportes.*') ? 'active' : '' }}" href="{{route('reportes.index')}}"><span>📊</span><span>Reportes</span></a>
        @if(auth()->user()?->rol === 'administrador')
            <a class="menu-link {{ request()->routeIs('unidades.*') ? 'active' : '' }}" href="{{route('unidades.index')}}"><span>🏢</span><span>Unidades municipales</span></a>
            <a class="menu-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}" href="{{route('usuarios.index')}}"><span>👥</span><span>Usuarios y perfiles</span></a>
        @endif

        <div class="sidebar-footer mt-auto">
            <form method="post" action="{{ route('logout') }}" class="mb-3">@csrf<button type="submit" class="btn btn-light w-100">Cerrar sesión</button></form>
            <div><strong>Usuario:</strong> {{ auth()->user()->name ?? 'Funcionario' }}</div>
            <div><strong>Perfil:</strong> {{ str_replace('_',' ', auth()->user()->rol ?? 'sin perfil') }}</div>
        </div>
    </aside>

    <div class="content">
        <div class="topbar">
            <div>
                <h1>@yield('cabecera_titulo', 'Gestión de requerimientos')</h1>
                <span class="topbar-sub">@yield('cabecera_subtitulo', 'Plataforma institucional para seguimiento y control de Contraloría')</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a class="btn btn-outline-primary position-relative" href="{{ route('avisos.index') }}" aria-label="Mis avisos sin leer">🔔 <span class="badge bg-primary">{{ \App\Models\AvisoCgr::where('usuario_id',auth()->id())->whereNull('leido_el')->count() }}</span></a>
                <div class="user-chip">{{ auth()->user()->name ?? 'Funcionario' }}</div>
            </div>
        </div>

        <main class="page">
            @if(session('ok'))
                <div class="alert alert-success panel border-0">{{ session('ok') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger panel border-0">
                    <strong>Revise los datos ingresados:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('contenido')
        </main>
    </div>
</div>
</body>
</html>
