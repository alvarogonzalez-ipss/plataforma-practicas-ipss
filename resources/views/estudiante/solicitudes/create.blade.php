@extends('layouts.app')

@section('title', 'Nueva Postulación de Práctica — IPSS')

@section('content')
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
            <h1 style="margin:0;">Nueva Postulación de Práctica</h1>
            <a href="{{ route('estudiante.panel') }}" class="btn btn-secondary btn-sm">Volver al panel</a>
        </div>
        <p class="muted">
            Todos los documentos deben adjuntarse en formato <strong>PDF</strong> (máximo 10 MB) y se resguardan en repositorio privado.
        </p>

        <form method="POST" action="{{ route('estudiante.solicitudes.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="grid-2">
                <div class="form-group">
                    <label for="anio">Año Académico</label>
                    <input id="anio" name="anio" type="number" min="2024" max="2035" value="{{ old('anio', now()->year) }}" required>
                </div>

                <div class="form-group">
                    <label for="trimestre">Trimestre</label>
                    <select id="trimestre" name="trimestre" required>
                        @foreach($trimestres as $trimestre)
                            <option value="{{ $trimestre }}" @selected(old('trimestre', 'T1') === $trimestre)>{{ $trimestre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="modalidad">Modalidad de Práctica</label>
                <select id="modalidad" name="modalidad" required>
                    <option value="convencional" @selected(old('modalidad', $modalidadInicial) === 'convencional')>
                        Práctica Convencional (360 hrs, empresa, Seguro Escolar, Taller individual)
                    </option>
                    <option value="convalidacion" @selected(old('modalidad', $modalidadInicial) === 'convalidacion')>
                        Convalidación Laboral / Emprendimiento (mín. 12 meses, RTM inicial, Taller individual)
                    </option>
                    <option value="clinica_tecnologica" @selected(old('modalidad', $modalidadInicial) === 'clinica_tecnologica')>
                        Clínica Tecnológica IPSS (sin empresa externa, Taller grupal 2 a 3 integrantes)
                    </option>
                </select>
            </div>

            <div id="bloque-empresa" class="card" style="background:#f8fafc;">
                <h3>Datos del Centro de Práctica / Empresa</h3>
                <div class="grid-2">
                    <div class="form-group">
                        <label for="empresa_nombre">Nombre o Razón Social</label>
                        <input id="empresa_nombre" name="empresa_nombre" type="text" value="{{ old('empresa_nombre') }}">
                    </div>
                    <div class="form-group">
                        <label for="empresa_rut">RUT Empresa</label>
                        <input id="empresa_rut" name="empresa_rut" type="text" value="{{ old('empresa_rut') }}" placeholder="76.123.456-7">
                    </div>
                    <div class="form-group">
                        <label for="supervisor_empresa_nombre">Nombre Supervisor(a) Empresa</label>
                        <input id="supervisor_empresa_nombre" name="supervisor_empresa_nombre" type="text" value="{{ old('supervisor_empresa_nombre') }}">
                    </div>
                    <div class="form-group">
                        <label for="supervisor_empresa_email">Correo Supervisor(a) Empresa</label>
                        <input id="supervisor_empresa_email" name="supervisor_empresa_email" type="email" value="{{ old('supervisor_empresa_email') }}">
                    </div>
                    <div class="form-group">
                        <label for="supervisor_empresa_telefono">Teléfono Supervisor(a)</label>
                        <input id="supervisor_empresa_telefono" name="supervisor_empresa_telefono" type="text" value="{{ old('supervisor_empresa_telefono') }}">
                    </div>
                    <div class="form-group" id="bloque-meses-convalidacion">
                        <label for="meses_experiencia_declarados">Meses de experiencia acreditados (mín. 12)</label>
                        <input id="meses_experiencia_declarados" name="meses_experiencia_declarados" type="number" min="12" value="{{ old('meses_experiencia_declarados') }}">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="funciones_declaradas">Descripción de Funciones / Proyecto</label>
                <textarea id="funciones_declaradas" name="funciones_declaradas" rows="3">{{ old('funciones_declaradas') }}</textarea>
            </div>

            <div class="card" style="background:#f8fafc;">
                <h3>Documentación Obligatoria en PDF (máx. 10 MB)</h3>

                <div class="form-group" id="doc-convencional">
                    <label for="ficha_inscripcion_firmada">Ficha de Inscripción Firmada (Convencional)</label>
                    <input id="ficha_inscripcion_firmada" name="ficha_inscripcion_firmada" type="file" accept="application/pdf">
                </div>

                <div id="doc-convalidacion">
                    <div class="form-group">
                        <label for="certificado_antiguedad_laboral">Certificado de Antigüedad Laboral (PDF)</label>
                        <input id="certificado_antiguedad_laboral" name="certificado_antiguedad_laboral" type="file" accept="application/pdf">
                    </div>
                    <div class="form-group">
                        <label for="certificado_cotizaciones_12m">Certificado de Cotizaciones 12+ meses (PDF)</label>
                        <input id="certificado_cotizaciones_12m" name="certificado_cotizaciones_12m" type="file" accept="application/pdf">
                    </div>
                    <div class="form-group">
                        <label for="rtm_inicial">RTM Inicial (PDF obligatorio)</label>
                        <input id="rtm_inicial" name="rtm_inicial" type="file" accept="application/pdf">
                    </div>
                </div>

                <div class="form-group" id="doc-clinica">
                    <label for="comprobante_inscripcion">Comprobante de Inscripción Clínica (PDF opcional)</label>
                    <input id="comprobante_inscripcion" name="comprobante_inscripcion" type="file" accept="application/pdf">
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Enviar Postulación</button>
        </form>
    </div>

    <script>
        (function () {
            const select = document.getElementById('modalidad');
            const bloqueEmpresa = document.getElementById('bloque-empresa');
            const bloqueMeses = document.getElementById('bloque-meses-convalidacion');
            const docConvencional = document.getElementById('doc-convencional');
            const docConvalidacion = document.getElementById('doc-convalidacion');
            const docClinica = document.getElementById('doc-clinica');

            function actualizarCampos() {
                const mod = select.value;
                bloqueEmpresa.style.display = (mod === 'clinica_tecnologica') ? 'none' : 'block';
                bloqueMeses.style.display = (mod === 'convalidacion') ? 'block' : 'none';
                docConvencional.style.display = (mod === 'convencional') ? 'block' : 'none';
                docConvalidacion.style.display = (mod === 'convalidacion') ? 'block' : 'none';
                docClinica.style.display = (mod === 'clinica_tecnologica') ? 'block' : 'none';
            }

            select.addEventListener('change', actualizarCampos);
            actualizarCampos();
        })();
    </script>
@endsection
