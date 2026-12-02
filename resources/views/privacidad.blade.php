<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aviso de privacidad · IESTP-ESPINAR</title>
    <style>
        :root { --azul: #1565C0; --texto: #222; --suave: #556; --fondo: #F4F6F9; --tarjeta: #fff; --borde: #DDE2E8; }
        @media (prefers-color-scheme: dark) { :root { --texto: #E6E8EB; --suave: #A0A8B4; --fondo: #15181D; --tarjeta: #1F242B; --borde: #343B45; --azul: #1E5AA8; } }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--fondo); color: var(--texto); line-height: 1.55; }
        main { max-width: 760px; margin: 32px auto; padding: 0 16px; }
        .tarjeta { background: var(--tarjeta); border: 1px solid var(--borde); border-radius: 10px; overflow: hidden; }
        header { background: var(--azul); color: #fff; padding: 14px 18px; font-weight: 600; }
        .cuerpo { padding: 6px 22px 18px; }
        h2 { font-size: 1.02rem; margin: 20px 0 6px; }
        p, li { font-size: .95rem; } ul { padding-left: 1.2rem; }
        .pie { color: var(--suave); font-size: .85rem; margin-top: 18px; }
        a { color: inherit; }
    </style>
</head>
<body>
<main>
    <div class="tarjeta">
        <header>IESTP «ESPINAR» · Aviso de privacidad del Sistema Académico</header>
        <div class="cuerpo">
            <p>En cumplimiento de la <b>Ley N.° 29733, Ley de Protección de Datos Personales</b>, y su Reglamento (D.S. N.° 016-2024-JUS), el Instituto de Educación Superior Tecnológico Público «Espinar» informa cómo trata los datos personales registrados en el Sistema Académico.</p>

            <h2>1. Responsable</h2>
            <p>IESTP «Espinar», Espinar, Cusco, Perú. Las consultas y solicitudes se atienden en la <b>Unidad Académica</b>.</p>

            <h2>2. Datos que se tratan</h2>
            <ul>
                <li>Docentes: nombres, apellidos, DNI, correo, celular, especialidad y condición laboral; cursos asignados, horarios y sílabos.</li>
                <li>Estudiantes: nombres, apellidos, DNI, programa y ciclo, recibidos del Sistema de Matrículas del instituto; asistencia, calificaciones y notas finales. <b>No se reciben su correo ni su teléfono.</b></li>
                <li>Registros de uso: accesos y acciones realizadas en el sistema (auditoría).</li>
            </ul>

            <h2>3. Finalidad</h2>
            <p>Organizar la carga académica del período y llevar el registro de evaluación y asistencia, emitir las actas de evaluación y de recuperación y enviar las notas finales al Sistema de Matrículas, donde forman la historia académica del estudiante. Los datos no se usan para fines comerciales.</p>

            <h2>4. Destinatarios</h2>
            <ul>
                <li><b>Personal autorizado</b> del instituto: cada docente ve solo los estudiantes de sus cursos; la Unidad Académica y la Administración, lo que su función requiere.</li>
                <li><b>Sistema de Matrículas</b> del mismo instituto, que recibe las notas finales por una conexión cifrada y autenticada.</li>
                <li><b>Proveedor de alojamiento web</b>, donde se guardan la base de datos y los archivos.</li>
            </ul>

            <h2>5. Conservación y seguridad</h2>
            <p>Las actas y notas se conservan como parte de la historia académica. Conexión cifrada (HTTPS), contraseñas protegidas, acceso por roles, archivos en almacenamiento privado, registro de auditoría y copias de respaldo.</p>

            <h2>6. Derechos del titular</h2>
            <p>Usted puede ejercer sus derechos de <b>acceso, rectificación, cancelación y oposición</b> (ARCO) con una solicitud en la Unidad Académica. Si considera que no fueron atendidos, puede acudir a la Autoridad Nacional de Protección de Datos Personales del Ministerio de Justicia y Derechos Humanos.</p>

            <p class="pie">Última actualización: diciembre de 2026 · <a href="{{ route('login') }}">Volver al sistema</a></p>
        </div>
    </div>
</main>
</body>
</html>
