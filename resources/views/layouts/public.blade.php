@php
    $siteConfig = \App\Models\Configuracion::pluck('valor', 'clave')->toArray();
    $siteNombre = $siteConfig['site_nombre'] ?? 'Artesanos y Emprendedores en Movimiento';
    $siteNombreCorto = $siteConfig['site_nombre_corto'] ?? 'Artesanos y Emprendedores';
    $siteLogo = !empty($siteConfig['site_logo']) ? asset('storage/' . $siteConfig['site_logo']) : asset('images/logo.png');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $siteNombre }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root {
            --huasteca-verde: #067A58;      /* Verde profundo (Identidad, Navbar) */
            --huasteca-magenta: #D6145A;    /* Magenta intenso (Botones principales) */
            --huasteca-amarillo: #FFB000;   /* Amarillo dorado (Acentos y destacados) */
            --huasteca-rojo: #E53935;       /* Rojo vibrante (Alertas y avisos) */
            --huasteca-crema: #FFF8ED;      /* Fondo suave crema */
            --huasteca-blanco: #FFFFFF;     /* Blanco puro */
            --huasteca-texto: #252525;      /* Texto oscuro principal */
        }
        body {
            background-color: var(--huasteca-crema);
            color: var(--huasteca-texto);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-public {
            background-color: var(--huasteca-blanco);
            border-bottom: 2px solid var(--huasteca-verde);
        }
        .navbar-public .nav-link {
            color: var(--huasteca-texto);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 1px;
            transition: color 0.2s;
        }
        .navbar-public .nav-link:hover {
            color: var(--huasteca-magenta);
        }
        .text-brand { color: var(--huasteca-verde) !important; }
        .text-accent { color: var(--huasteca-magenta) !important; }
        .bg-brand { background-color: var(--huasteca-verde) !important; }
        
        /* Botones generales adaptados a la paleta */
        .btn-primary, .btn-brand {
            background-color: var(--huasteca-magenta) !important;
            border-color: var(--huasteca-magenta) !important;
            color: #fff !important;
        }
        .btn-primary:hover, .btn-brand:hover {
            background-color: #b8104c !important;
            border-color: #b8104c !important;
        }
    </style>
    @include('layouts.accessibility')
</head>
<body class="d-flex flex-column min-vh-100">

    <a href="#contenido-principal" class="visually-hidden-focusable bg-white text-dark p-3 position-absolute">Saltar al contenido</a>

    <!-- Navegación Pública -->
    <nav class="navbar navbar-expand-lg navbar-public py-3 sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 text-brand text-decoration-none fw-bold fs-5" href="{{ route('home') }}" aria-label="{{ $siteNombre }}: inicio">
                <img src="{{ $siteLogo }}" alt="Logo de {{ $siteNombre }}" style="width: 40px; height: 40px; object-fit: cover;" class="rounded-circle border border-2 border-success">
                <span class="brand-title" style="color: var(--huasteca-verde);"><span class="d-sm-none">{{ $siteNombreCorto }}</span><span class="d-none d-sm-inline">{{ $siteNombre }}</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navPublic" aria-controls="navPublic" aria-expanded="false" aria-label="Menú principal">
                <span class="navbar-toggler-icon" aria-hidden="true"></span>
            </button>
            <div class="collapse navbar-collapse" id="navPublic">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
                    <li class="nav-item"><a class="nav-link px-2" href="{{ route('home') }}">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link px-2" href="{{ route('public.quienes_somos') }}">Quienes Somos</a></li>
                    <li class="nav-item"><a class="nav-link px-2" href="{{ route('public.emprendedores') }}">Emprendedores</a></li>
                    <li class="nav-item"><a class="nav-link px-2" href="{{ route('public.productos') }}">Productos</a></li>
                    <li class="nav-item"><a class="nav-link px-2" href="{{ route('public.contacto') }}">Contacto</a></li>
                </ul>

                <!-- Retorno al portal solo cuando ya existe una sesión autenticada -->
                @auth
                    <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 mt-2 mt-lg-0">
                        @if(Auth::user()->role === 'admin')
                            <a href="{{ route('admin.dashboard') }}" class="btn bg-brand text-white btn-sm rounded-0 fw-bold px-3">
                                <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Panel Admin
                            </a>
                        @else
                            <a href="{{ route('emprendedor.dashboard') }}" class="btn bg-brand text-white btn-sm rounded-0 fw-bold px-3">
                                <i class="bi bi-person-workspace me-1" aria-hidden="true"></i> Mi Portal
                            </a>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Contenido Dinámico -->
    <main id="contenido-principal" class="flex-grow-1" tabindex="-1">
        @yield('content')
    </main>

    <!-- PIE DE PÁGINA (FOOTER) -->
    <footer style="background-color: var(--huasteca-texto); border-top: 5px solid var(--huasteca-amarillo);" class="text-white py-5 mt-auto">
        <div class="container">
            <div class="row">
                <!-- Columna 1: Logo y Descripción -->
                <div class="col-md-4 mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img src="{{ $siteLogo }}" alt="Logo de {{ $siteNombreCorto }}" style="width: 35px; height: 35px; object-fit: cover;" class="rounded-circle border">
                        <h5 class="fw-bold mb-0" style="color: var(--huasteca-amarillo);">{{ $siteNombreCorto }}</h5>
                    </div>
                    <p class="text-light small" style="opacity: 0.9;">
                        {{ $siteConfig['footer_descripcion'] ?? 'Plataforma dedicada a la promoción de artesanos y emprendedores locales.' }}
                    </p>
                </div>
                
                <!-- Columna 2: Navegación -->
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3" style="color: var(--huasteca-amarillo);">Navegación</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="{{ route('public.quienes_somos') }}" class="text-light text-decoration-none small" style="opacity: 0.9;">Quiénes Somos</a></li>
                        <li class="mb-2"><a href="{{ route('public.productos') }}" class="text-light text-decoration-none small" style="opacity: 0.9;">Catálogo de Productos</a></li>
                        <li class="mb-2"><a href="{{ route('public.emprendedores') }}" class="text-light text-decoration-none small" style="opacity: 0.9;">Directorio de Emprendedores</a></li>
                        @auth
                            <li class="mb-2">
                                <a href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('emprendedor.dashboard') }}" class="text-warning text-decoration-none small fw-bold">
                                    Volver a mi panel de gestión
                                </a>
                            </li>
                        @endauth
                    </ul>
                </div>
                
                <!-- Columna 3: Redes Sociales -->
                <div class="col-md-4 mb-4">
                    <h5 class="fw-bold mb-3" style="color: var(--huasteca-amarillo);">Síguenos</h5>
                    <div class="d-flex gap-3">
                        @if(!empty($siteConfig['footer_instagram']))
                            <a href="{{ $siteConfig['footer_instagram'] }}" target="_blank" class="text-white fs-5" aria-label="Instagram"><i class="bi bi-instagram" aria-hidden="true"></i></a>
                        @endif
                        
                        @if(!empty($siteConfig['footer_facebook']))
                            <a href="{{ $siteConfig['footer_facebook'] }}" target="_blank" class="text-white fs-5" aria-label="Facebook"><i class="bi bi-facebook" aria-hidden="true"></i></a>
                        @endif
                        
                        @if(!empty($siteConfig['footer_tiktok']))
                            <a href="{{ $siteConfig['footer_tiktok'] }}" target="_blank" class="text-white fs-5" aria-label="TikTok"><i class="bi bi-tiktok" aria-hidden="true"></i></a>
                        @endif
                    </div>
                </div>
            </div>
            
            <hr class="border-secondary mt-2 mb-4" style="opacity: 0.3;">
            
            <!-- Copyright dinámico -->
            <div class="text-center text-light small" style="opacity: 0.8;">
                &copy; {{ date('Y') }} {{ $siteConfig['footer_copyright'] ?? $siteNombre . '. Todos los derechos reservados.' }}
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 