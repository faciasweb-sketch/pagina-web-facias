<?php
// Sanitizar el ID para prevenir directory traversal
$id = isset($_GET['id']) ? basename($_GET['id']) : '';
$file_path = __DIR__ . '/datos/novedades/' . $id . '.json';

$noticia = null;
if ($id && file_exists($file_path)) {
    $content = file_get_contents($file_path);
    if ($content !== false) {
        $noticia = json_decode($content, true);
    }
}

if (!$noticia) {
    // Redirigir a la home si no existe la noticia
    header('Location: index.php');
    exit;
}

$categoria_map = [
    'AMBIENTE' => 'Estudiantes',
    'SALUD' => 'Estudiantes',
    'INSTITUCIONAL' => 'Académica',
    'Estudiantes' => 'Estudiantes',
    'Academica' => 'Académica',
    'Dpto. Docente' => 'Dpto. Docente',
    'ESTUDIANTES' => 'Estudiantes',
    'ACADEMICA' => 'Académica',
    'DPTO_DOCENTE' => 'Dpto. Docente'
];

$publico = isset($noticia['publico']) && !empty($noticia['publico']) ? $noticia['publico'] : 'Todos';
$tema = isset($noticia['tema']) && !empty($noticia['tema']) ? $noticia['tema'] : 'Todos';

if (is_array($publico)) $publico = implode(', ', $publico);
if (is_array($tema)) $tema = implode(', ', $tema);

// Fallbacks para publicaciones antiguas
if ($publico === 'Todos' && isset($noticia['categoria'])) {
    $cat = strtolower($noticia['categoria']);
    if (in_array($cat, ['estudiantes', 'ambiente', 'salud'])) $publico = 'Estudiantes';
    elseif (in_array($cat, ['docentes', 'dpto. docente', 'dpto_docente'])) $publico = 'Docentes';
}
if ($tema === 'Todos' && isset($noticia['title'])) {
    $t = strtolower($noticia['title']);
    if (strpos($t, 'beca') !== false) $tema = 'Becas';
    elseif (strpos($t, 'concurso') !== false) $tema = 'Concursos docentes';
    elseif (strpos($t, 'horario') !== false) $tema = 'Horarios';
    elseif (strpos($t, 'mesa') !== false || strpos($t, 'examen') !== false) $tema = 'Mesas de examen';
    elseif (strpos($t, 'convocatoria') !== false) $tema = 'Convocatorias';
    elseif (strpos($t, 'posgrado') !== false) $tema = 'Posgrado';
    elseif (strpos($t, 'curso') !== false || strpos($t, 'seminario') !== false) $tema = 'Cursos';
}

$cat_pretty = ($tema !== 'Todos') ? $tema : (($publico !== 'Todos') ? $publico : (isset($categoria_map[$noticia['categoria']]) ? $categoria_map[$noticia['categoria']] : 'Institucional'));

// Formatear el contenido del body (soporte para HTML rico con imágenes, videos y texto plano clásico)
$body_html = '';
if (isset($noticia['body'])) {
    $body_raw = $noticia['body'];
    // Detectar si el contenido contiene etiquetas HTML (generadas por el editor Quill)
    if (preg_match('/<(p|img|div|h[1-6]|ul|ol|li|blockquote|strong|em|br|a|iframe|video|figure)[^>]*>/i', $body_raw)) {
        // Es HTML rico: normalizar rutas relativas de imágenes y videos
        $body_html = str_replace('../assets/', 'assets/', $body_raw);
        $body_html = str_replace('../Assets/', 'assets/', $body_html);
    } else {
        // Es texto plano tradicional: procesar párrafos con enlaces como antes
        $body_html = implode('', array_map(function($p) {
            $p = trim($p);
            if (!$p) return '';
            $text = htmlspecialchars($p);
            // Convertir URLs a enlaces clicables
            $text = preg_replace(
                '/(https?:\/\/[^\s<]+)/i',
                '<a href="$1" target="_blank" rel="noopener noreferrer" style="color: var(--color-secondary); text-decoration: underline; font-weight: 600; word-break: break-all;">$1</a>',
                $text
            );
            // Convertir correos a mailto
            $text = preg_replace(
                '/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/i',
                '<a href="mailto:$1" style="color: var(--color-secondary); text-decoration: underline; font-weight: 600;">$1</a>',
                $text
            );
            return '<p style="margin-bottom: 1.5rem; font-size: 1.1rem; line-height: 1.8; color: var(--color-text-dark);">' . nl2br($text) . '</p>';
        }, explode("\n\n", $body_raw)));
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($noticia['title']); ?> | FACIAS</title>
    <link rel="stylesheet" href="styles.css?v=3.1">
    <style>
        .article-container {
            max-width: 800px;
            margin: 4rem auto;
            padding: 0 1.5rem;
        }
        .article-header {
            margin-bottom: 2rem;
        }
        .article-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .article-category {
            background-color: var(--color-secondary);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.05em;
        }
        .article-date {
            color: var(--color-text-muted);
            font-weight: 600;
        }
        .article-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--color-primary);
            line-height: 1.2;
            margin-bottom: 1.5rem;
        }
        .article-img-wrapper {
            width: 100%;
            height: 450px;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow-md);
        }
        .article-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .article-body {
            font-size: 1.15rem;
            color: var(--color-text-dark);
            line-height: 1.8;
        }
        .article-body p {
            margin-bottom: 1.5rem;
            font-size: 1.15rem;
            line-height: 1.8;
        }
        .article-body img {
            max-width: 100%;
            height: auto;
            border-radius: var(--border-radius-md);
            margin: 2rem auto;
            display: block;
            box-shadow: var(--shadow-md);
        }
        .article-body iframe,
        .article-body iframe.ql-video {
            width: 100%;
            aspect-ratio: 16 / 9;
            height: auto;
            border-radius: var(--border-radius-md);
            margin: 2rem auto;
            display: block;
            border: none;
            box-shadow: var(--shadow-md);
        }
        .article-body video {
            width: 100%;
            max-width: 100%;
            max-height: 540px;
            border-radius: var(--border-radius-md);
            margin: 2rem auto;
            display: block;
            background-color: #000000;
            box-shadow: var(--shadow-md);
        }
        .article-body h2, .article-body h3, .article-body h4 {
            color: var(--color-primary);
            margin-top: 2rem;
            margin-bottom: 1rem;
            font-weight: 800;
        }
        .article-body ul, .article-body ol {
            margin-bottom: 1.5rem;
            padding-left: 2rem;
        }
        .article-body li {
            margin-bottom: 0.5rem;
        }
        .article-body a {
            color: var(--color-secondary);
            text-decoration: underline;
            font-weight: 600;
        }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--color-primary);
            text-decoration: none;
            font-weight: 700;
            margin-bottom: 3rem;
            transition: var(--transition-smooth);
        }
        .btn-back:hover {
            color: var(--color-secondary);
            transform: translateX(-5px);
        }
        @media (max-width: 768px) {
            .article-title {
                font-size: 1.8rem;
            }
            .article-img-wrapper {
                height: 250px;
            }
        }
    </style>
</head>
<body style="background-color: var(--color-bg-light);">

    <!-- ENCABEZADO INSTITUCIONAL -->
    <?php include 'header.php'; ?>

    <main class="article-container">
        <a href="index.php" class="btn-back">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Volver al Inicio
        </a>

        <article>
            <header class="article-header">
                <div class="article-meta" style="gap: 0.6rem; flex-wrap: wrap; align-items: center;">
                    <?php if ($tema !== 'Todos'): ?>
                        <span class="article-category"><?php echo htmlspecialchars($tema); ?></span>
                    <?php endif; ?>
                    <?php if ($publico !== 'Todos'): ?>
                        <span class="article-category" style="background-color: var(--color-secondary);"><?php echo htmlspecialchars($publico); ?></span>
                    <?php endif; ?>
                    <?php if ($tema === 'Todos' && $publico === 'Todos'): ?>
                        <span class="article-category"><?php echo htmlspecialchars($cat_pretty); ?></span>
                    <?php endif; ?>
                    <span class="article-date"><?php echo htmlspecialchars($noticia['fecha']); ?></span>
                </div>
                <h1 class="article-title"><?php echo htmlspecialchars($noticia['title']); ?></h1>
            </header>

            <div class="article-img-wrapper">
                <img src="<?php echo htmlspecialchars($noticia['imagen']); ?>" alt="<?php echo htmlspecialchars($noticia['title']); ?>" class="article-img">
            </div>

            <div class="article-body">
                <?php echo $body_html; ?>
            </div>
        </article>
    </main>

    <!-- Footer simple -->
    <footer style="background-color: var(--color-primary); color: white; padding: 2rem 0; text-align: center; margin-top: 5rem;">
        <p style="font-size: 0.9rem; opacity: 0.8; margin: 0;">&copy; 2026 Facultad de Ciencias del Ambiente y la Salud - Universidad Nacional del Comahue</p>
    </footer>

</body>
</html>
