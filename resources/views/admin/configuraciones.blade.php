@extends('layouts.admin') 

@section('content')
<div class="container py-4">
    <h2 class="fw-bold mb-4">Gestión de Contenidos (Sitio Público)</h2>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('admin.configuraciones.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- Sección IDENTIDAD DEL SITIO -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Identidad del Sitio (Nombre y Logotipo)</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-4 bg-light p-3 border">
                    <label class="form-label fw-bold" for="cms_site_logo">Logotipo del Colectivo (Opcional)</label>
                    <div class="mb-3">
                        <span class="d-block small text-muted mb-1">Logotipo actual:</span>
                        <img src="{{ !empty($config['site_logo']) ? asset('storage/' . $config['site_logo']) : asset('images/logo.png') }}" alt="Logotipo Actual" class="rounded-circle border" style="width: 70px; height: 70px; object-fit: cover;">
                    </div>
                    <input type="file" name="site_logo" class="form-control rounded-0" accept="image/jpeg, image/png, image/webp" id="cms_site_logo">
                    <div class="form-text">Sube una imagen cuadrada (JPG, PNG o WebP, máximo 2 MB). Si no subes ninguna, se mantendrá el logotipo actual.</div>
                </div>

                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label class="form-label fw-bold" for="cms_site_nombre">Nombre Completo del Colectivo</label>
                        <input type="text" name="site_nombre" class="form-control rounded-0" value="{{ $config['site_nombre'] ?? 'Artesanos y Emprendedores en Movimiento' }}" id="cms_site_nombre">
                        <div class="form-text">Se muestra en la barra superior (escritorio), pestaña del navegador y pantalla de inicio de sesión.</div>
                    </div>
                    <div class="col-md-5 mb-3">
                        <label class="form-label fw-bold" for="cms_site_nombre_corto">Nombre Corto</label>
                        <input type="text" name="site_nombre_corto" class="form-control rounded-0" value="{{ $config['site_nombre_corto'] ?? 'Artesanos y Emprendedores' }}" id="cms_site_nombre_corto">
                        <div class="form-text">Se muestra en el pie de página (footer) y pantallas de celular.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección INICIO -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Página de Inicio</h5>
            </div>
            <div class="card-body p-4">
                
                <h6 class="fw-bold text-dark mb-3">Hero Banner Principal</h6>

                <div class="mb-4 bg-light p-3 border">
                    <label class="form-label fw-bold" for="cms_home_banner_image">Imagen de Fondo Oscurecida</label>
                    @if(isset($config['home_banner_image']))
                        <div class="mb-3">
                            <span class="d-block small text-muted mb-1">Imagen actual:</span>
                            <img src="{{ asset('storage/' . $config['home_banner_image']) }}" alt="Fondo Actual" class="img-thumbnail" style="height: 100px; object-fit: cover;">
                        </div>
                    @endif
                    <input type="file" name="home_banner_image" class="form-control rounded-0" accept="image/jpeg, image/png, image/webp" id="cms_home_banner_image">
                    <div class="form-text">Se aplicará un filtro oscuro automáticamente para que las letras blancas resalten. (Recomendado: 1920x1080px).</div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_home_subtitulo">Subtítulo Pequeño</label>
                    <input type="text" name="home_subtitulo" class="form-control rounded-0" value="{{ $config['home_subtitulo'] ?? 'Descubre el arte de nuestra tierra' }}" id="cms_home_subtitulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_home_titulo">Título Principal</label>
                    <input type="text" name="home_titulo" class="form-control rounded-0" value="{{ $config['home_titulo'] ?? 'Artesanías de la Huasteca Potosina' }}" id="cms_home_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_home_descripcion">Descripción / Mensaje de Bienvenida</label>
                    <textarea name="home_descripcion" rows="3" class="form-control rounded-0" id="cms_home_descripcion">{{ $config['home_descripcion'] ?? 'Apoya a los artesanos locales y lleva un pedazo de nuestra cultura a tu hogar.' }}</textarea>
                </div>

                <!-- BANNER PROMOCIONAL -->
                <hr class="my-4">
                <h6 class="fw-bold text-dark mb-3">Banner Promocional (Directorio)</h6>

                <div class="mb-4 bg-light p-3 border">
                    <label class="form-label fw-bold" for="cms_home_promo_image">Imagen Promocional</label>
                    @if(isset($config['home_promo_image']))
                        <div class="mb-3">
                            <span class="d-block small text-muted mb-1">Imagen actual:</span>
                            <img src="{{ asset('storage/' . $config['home_promo_image']) }}" alt="Promocional Actual" class="img-thumbnail" style="height: 100px; object-fit: cover;">
                        </div>
                    @endif
                    <input type="file" name="home_promo_image" class="form-control rounded-0" accept="image/jpeg, image/png, image/webp" id="cms_home_promo_image">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_home_promo_titulo">Título Promocional</label>
                    <input type="text" name="home_promo_titulo" class="form-control rounded-0" value="{{ $config['home_promo_titulo'] ?? 'Descubre el talento de nuestra región' }}" id="cms_home_promo_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_home_promo_descripcion">Descripción</label>
                    <textarea name="home_promo_descripcion" rows="2" class="form-control rounded-0" id="cms_home_promo_descripcion">{{ $config['home_promo_descripcion'] ?? 'Conoce a los creadores detrás de cada pieza y apoya el comercio local.' }}</textarea>
                </div>

            </div>
        </div>

        <!-- Sección QUIENES SOMOS -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Quiénes Somos</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_quienes_historia">Historia / Descripción Principal</label>
                    <textarea name="quienes_historia" rows="5" class="form-control rounded-0" id="cms_quienes_historia">{{ $config['quienes_historia'] ?? 'Somos un colectivo dedicado a preservar y promover el arte...' }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_quienes_mision">Texto Misión</label>
                        <textarea name="quienes_mision" rows="3" class="form-control rounded-0" id="cms_quienes_mision">{{ $config['quienes_mision'] ?? 'Impulsar el desarrollo económico local.' }}</textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_quienes_vision">Texto Visión</label>
                        <textarea name="quienes_vision" rows="3" class="form-control rounded-0" id="cms_quienes_vision">{{ $config['quienes_vision'] ?? 'Ser el referente número uno en la región.' }}</textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_quienes_valores">Texto Valores</label>
                        <textarea name="quienes_valores" rows="3" class="form-control rounded-0" id="cms_quienes_valores">{{ $config['quienes_valores'] ?? 'Comercio justo, identidad y respeto.' }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección EMPRENDEDORES -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Página de Emprendedores</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_emprendedores_subtitulo">Subtítulo Pequeño</label>
                    <input type="text" name="emprendedores_subtitulo" class="form-control rounded-0" value="{{ $config['emprendedores_subtitulo'] ?? 'Nuestros Creadores' }}" id="cms_emprendedores_subtitulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_emprendedores_titulo">Título Principal</label>
                    <input type="text" name="emprendedores_titulo" class="form-control rounded-0" value="{{ $config['emprendedores_titulo'] ?? 'Directorio de Emprendedores' }}" id="cms_emprendedores_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_emprendedores_descripcion">Descripción</label>
                    <textarea name="emprendedores_descripcion" rows="3" class="form-control rounded-0" id="cms_emprendedores_descripcion">{{ $config['emprendedores_descripcion'] ?? 'Conoce a las manos talentosas detrás de cada producto.' }}</textarea>
                </div>
            </div>
        </div>

        <!-- Sección PRODUCTOS -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Página de Productos (Catálogo)</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_productos_subtitulo">Subtítulo Pequeño</label>
                    <input type="text" name="productos_subtitulo" class="form-control rounded-0" value="{{ $config['productos_subtitulo'] ?? 'Catálogo' }}" id="cms_productos_subtitulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_productos_titulo">Título Principal</label>
                    <input type="text" name="productos_titulo" class="form-control rounded-0" value="{{ $config['productos_titulo'] ?? 'Nuestros Productos' }}" id="cms_productos_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_productos_descripcion">Descripción</label>
                    <textarea name="productos_descripcion" rows="2" class="form-control rounded-0" id="cms_productos_descripcion">{{ $config['productos_descripcion'] ?? 'Explora las piezas artesanales elaboradas por nuestros creadores.' }}</textarea>
                </div>
            </div>
        </div>

        <!-- Sección CONTACTO -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Página de Contacto</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_subtitulo">Subtítulo Pequeño</label>
                    <input type="text" name="contacto_subtitulo" class="form-control rounded-0" value="{{ $config['contacto_subtitulo'] ?? 'Contáctanos' }}" id="cms_contacto_subtitulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_titulo">Título Principal</label>
                    <input type="text" name="contacto_titulo" class="form-control rounded-0" value="{{ $config['contacto_titulo'] ?? 'Ponte en contacto con nosotros' }}" id="cms_contacto_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_descripcion">Descripción</label>
                    <textarea name="contacto_descripcion" rows="2" class="form-control rounded-0" id="cms_contacto_descripcion">{{ $config['contacto_descripcion'] ?? 'Estamos aquí para resolver tus dudas y escuchar tus propuestas.' }}</textarea>
                </div>
                
                <hr class="my-4">
                <h6 class="fw-bold text-dark mb-3">Información de Contacto y Ubicación</h6>

                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_info_titulo">Título del Bloque de Información</label>
                    <input type="text" name="contacto_info_titulo" class="form-control rounded-0" value="{{ $config['contacto_info_titulo'] ?? 'Información de Contacto' }}" id="cms_contacto_info_titulo">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_dir_label">Etiqueta Dirección</label>
                        <input type="text" name="contacto_dir_label" class="form-control rounded-0" value="{{ $config['contacto_dir_label'] ?? 'Ubicación' }}" id="cms_contacto_dir_label">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_dir_texto">Texto Dirección</label>
                        <input type="text" name="contacto_dir_texto" class="form-control rounded-0" value="{{ $config['contacto_dir_texto'] ?? 'Ciudad Valles, San Luis Potosí' }}" id="cms_contacto_dir_texto">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_mapa_url">Ubicación Exacta en Google Maps (Opcional)</label>
                    <input
                        type="text"
                        name="contacto_mapa_url"
                        class="form-control rounded-0 @error('contacto_mapa_url') is-invalid @enderror"
                        value="{{ old('contacto_mapa_url', $config['contacto_mapa_url'] ?? '') }}"
                        placeholder="Pega aquí el código <iframe> de 'Insertar un mapa', el enlace de Google Maps o coordenadas (ej. 21.989715, -99.018596)"
                        id="cms_contacto_mapa_url">
                    <div class="form-text">
                        Para ubicación exacta: en Google Maps abre el lugar → <strong>Compartir → Insertar un mapa → Copiar HTML</strong> y pégalo aquí (o haz clic derecho sobre el punto exacto en el mapa, copia las coordenadas y pégalas aquí). Si lo dejas vacío, se conserva la ubicación predeterminada.
                    </div>
                    @error('contacto_mapa_url')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_email_label">Etiqueta Correo</label>
                        <input type="text" name="contacto_email_label" class="form-control rounded-0" value="{{ $config['contacto_email_label'] ?? 'Correo Electrónico' }}" id="cms_contacto_email_label">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_email_texto">Texto Correo</label>
                        <input type="text" name="contacto_email_texto" class="form-control rounded-0" value="{{ $config['contacto_email_texto'] ?? 'contacto@artesanos.com' }}" id="cms_contacto_email_texto">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_tel_label">Etiqueta Teléfono</label>
                        <input type="text" name="contacto_tel_label" class="form-control rounded-0" value="{{ $config['contacto_tel_label'] ?? 'Teléfono' }}" id="cms_contacto_tel_label">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold" for="cms_contacto_tel_texto">Texto Teléfono</label>
                        <input type="text" name="contacto_tel_texto" class="form-control rounded-0" value="{{ $config['contacto_tel_texto'] ?? '+52 (481) 000 0000' }}" id="cms_contacto_tel_texto">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_extra_titulo">Título o Mensaje Adicional (Pie de Tarjeta)</label>
                    <input type="text" name="contacto_extra_titulo" class="form-control rounded-0" value="{{ $config['contacto_extra_titulo'] ?? 'Horarios de atención' }}" id="cms_contacto_extra_titulo">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_contacto_extra_desc">Descripción Adicional</label>
                    <textarea name="contacto_extra_desc" rows="2" class="form-control rounded-0" id="cms_contacto_extra_desc">{{ $config['contacto_extra_desc'] ?? 'Lunes a Viernes de 9:00 AM a 6:00 PM.' }}</textarea>
                </div>
            </div>
        </div>

        <!-- Sección PIE DE PÁGINA (FOOTER) -->
        <div class="card border-0 shadow-sm rounded-0 mb-4">
            <div class="card-header bg-dark text-white rounded-0">
                <h5 class="mb-0">Pie de Página (Footer)</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_footer_descripcion">Descripción Corta</label>
                    <textarea name="footer_descripcion" rows="2" class="form-control rounded-0" id="cms_footer_descripcion">{{ $config['footer_descripcion'] ?? 'Plataforma dedicada a la promoción de artesanos y emprendedores locales.' }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_footer_instagram">Enlace de Instagram</label>
                        <input type="url" name="footer_instagram" class="form-control rounded-0" placeholder="https://instagram.com/..." value="{{ $config['footer_instagram'] ?? '' }}" id="cms_footer_instagram">
                        <div class="form-text">Déjalo en blanco para ocultar el ícono.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_footer_facebook">Enlace de Facebook</label>
                        <input type="url" name="footer_facebook" class="form-control rounded-0" placeholder="https://facebook.com/..." value="{{ $config['footer_facebook'] ?? '' }}" id="cms_footer_facebook">
                        <div class="form-text">Déjalo en blanco para ocultar el ícono.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-bold" for="cms_footer_tiktok">Enlace de TikTok</label>
                        <input type="url" name="footer_tiktok" class="form-control rounded-0" placeholder="https://tiktok.com/..." value="{{ $config['footer_tiktok'] ?? '' }}" id="cms_footer_tiktok">
                        <div class="form-text">Déjalo en blanco para ocultar el ícono.</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold" for="cms_footer_copyright">Texto de Copyright (Derechos Reservados)</label>
                    <input type="text" name="footer_copyright" class="form-control rounded-0" value="{{ $config['footer_copyright'] ?? 'Artesanos y Emprendedores en Movimiento. Todos los derechos reservados.' }}" id="cms_footer_copyright">
                </div>
            </div>
        </div>

        <!-- Botón Guardar -->
        <div class="text-end bg-white p-3 border-top shadow">
            <button type="submit" class="btn btn-primary px-5 rounded-0 fw-bold">Guardar Cambios</button>
        </div>
    </form>
</div>
@endsection