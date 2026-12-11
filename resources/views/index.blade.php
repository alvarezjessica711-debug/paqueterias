<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valle de San Remo - Panel de Control</title>
    <link rel="stylesheet" href="/estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <div class="layout-principal">
        @include('partials.navegacion')

        <main class="zona-trabajo">
            <div class="encabezado-seccion">
                <h2>Control y Recepción de Paquetería</h2>
                <p>Ingrese los datos del paquete recibido en portería para notificar al residente.</p>
            </div>

            <section class="contenedor-formulario">
                <form class="formulario-paquete" action="{{ route('paquetes.store') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    @if ($errors->any())
                        <div class="alerta-error" role="alert">
                            <strong>Revisa los campos marcados antes de registrar el paquete.</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="grupo-input">
                        <label for="casa_id"><i class="fas fa-house"></i> Código de casa</label>
                        <select id="casa_id" name="casa_id" required>
                            <option value="">Selecciona una casa</option>
                            @foreach ($casasParaFormulario as $casa)
                                <option value="{{ $casa['id'] }}" @selected((string) old('casa_id') === (string) $casa['id'])>{{ $casa['codigo'] }}</option>
                            @endforeach
                        </select>
                        @error('casa_id')
                            <span>{{ $message }}</span>
                        @enderror
                        <span id="aviso-residente" class="texto-ayuda" role="status" aria-live="polite">Selecciona la casa para cargar sus residentes; al elegir uno, el sistema completará su nombre y asociación.</span>
                    </div>

                    <div class="grupo-input">
                        <label for="destinatario"><i class="fas fa-user-tag"></i> Destinatario</label>
                        <select id="destinatario_select" aria-label="Selecciona el destinatario" data-has-options="{{ json_encode($residentesParaFormulario) }}">
                            <option value="">Selecciona un residente o escribe uno</option>
                            @foreach ($residentesParaFormulario as $residente)
                                <option value="{{ $residente['id'] }}" data-nombre="{{ $residente['nombre'] }}" @selected((string) old('residente_id') === (string) $residente['id'])>
                                    {{ $residente['nombre'] }} - Casa {{ $residente['codigo'] }}
                                </option>
                            @endforeach
                            <option value="manual" @selected(old('destinatario') !== null && old('residente_id') === null)>
                                Otro destinatario
                            </option>
                        </select>
                        <input type="text" id="destinatario" name="destinatario" value="{{ old('destinatario') }}" maxlength="255" autocomplete="off" placeholder="Escribe el nombre del destinatario" required>
                        @error('destinatario')<span>{{ $message }}</span>@enderror
                    </div>

                    <div class="grupo-input">
                        <label for="empresa"><i class="fas fa-truck"></i> Empresa de Mensajería</label>
                        <input type="text" id="empresa" name="empresa" value="{{ old('empresa') }}" placeholder="Ej: Servientrega, Coordinadora" required>
                        @error('empresa')
                            <span>{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grupo-input full-width">
                        <label for="foto"><i class="fas fa-camera"></i> Fotografía del paquete</label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="ayuda-foto">
                        <span id="ayuda-foto" class="texto-ayuda">Opcional. Formatos permitidos: JPG, PNG o WEBP. Tamaño máximo: 5 MB.</span>
                        @error('foto')
                            <span>{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grupo-input full-width">
                        <label for="detalles"><i class="fas fa-info-circle"></i> Detalles o Descripción</label>
                        <textarea id="detalles" name="detalles" placeholder="Ej: Caja mediana, sobre de manila, paquete frágil...">{{ old('detalles') }}</textarea>
                        @error('detalles')
                            <span>{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="zona-botones full-width">
                        <button type="submit" class="btn-notificar">
                            <i class="fas fa-bell"></i> Registrar y notificar al residente
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
    <script>
        const casaSelect = document.getElementById('casa_id');
        const destinatarioSelect = document.getElementById('destinatario_select');
        const destinatarioInput = document.getElementById('destinatario');
        const avisoResidente = document.getElementById('aviso-residente');
        const casas = @json($casasParaFormulario);
        let valorAnterior = @json(old('destinatario'));

        function poblarDestinatarios(residentes) {
            const opciones = [{
                value: '',
                text: 'Selecciona un residente',
            }, ...residentes.map((residente) => ({
                value: String(residente.id),
                text: `${residente.nombre} - Casa ${residente.codigo}`,
                nombre: residente.nombre,
            })), {
                value: 'manual',
                text: 'Otro destinatario',
            }];

            destinatarioSelect.innerHTML = opciones.map((opcion) => `
                <option value="${opcion.value}" data-nombre="${opcion.nombre || ''}">${opcion.text}</option>
            `).join('');

            const residenteAnterior = @json(old('residente_id'));
            const nombreAnterior = valorAnterior;
            const opcionElegida = opciones.find((opcion) => opcion.value === String(residenteAnterior || ''))
                || (residenteAnterior === null && valorAnterior ? opciones.find((opcion) => opcion.value === 'manual') : null);

            if (opcionElegida) {
                destinatarioSelect.value = opcionElegida.value;
                if (opcionElegida.value === 'manual') {
                    limpiarResidenteSeleccionado();
                    destinatarioInput.value = valorAnterior;
                    destinatarioInput.hidden = false;
                    destinatarioInput.disabled = false;
                } else {
                    destinatarioInput.value = opcionElegida.nombre;
                    establecerResidenteSeleccionado();
                    destinatarioInput.hidden = true;
                    destinatarioInput.disabled = true;
                }
                return;
            }

            destinatarioSelect.value = '';
            destinatarioInput.value = '';
            destinatarioInput.hidden = false;
            destinatarioInput.disabled = false;
        }

        function mostrarEntradaManual() {
            destinatarioInput.hidden = false;
            destinatarioInput.disabled = false;
        }

        function actualizarDestinatarioEnFormulario() {
            if (destinatarioSelect.value === 'manual') {
                limpiarResidenteSeleccionado();
                mostrarEntradaManual();
                destinatarioInput.value = destinatarioInput.value || '';
                return;
            }

            if (destinatarioSelect.value) {
                destinatarioInput.value = destinatarioSelect.selectedOptions[0]?.dataset.nombre || '';
                establecerResidenteSeleccionado();
                destinatarioInput.hidden = true;
                destinatarioInput.disabled = true;
                return;
            }

            limpiarResidenteSeleccionado();
            mostrarEntradaManual();
            destinatarioInput.value = '';
        }

        function limpiarResidenteSeleccionado() {
            document.querySelector('input[name="residente_id"]')?.remove();
        }

        function establecerResidenteSeleccionado() {
            limpiarResidenteSeleccionado();
            if (!destinatarioSelect.value || destinatarioSelect.value === 'manual') return;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'residente_id';
            input.value = destinatarioSelect.value;
            destinatarioSelect.form.appendChild(input);
        }

        async function cargarDestinatariosPorCasa() {
            const casaId = casaSelect.value;

            if (!casaId) {
                destinatarioSelect.innerHTML = '<option value="">Selecciona una casa</option><option value="manual">Otro destinatario</option>';
                limpiarResidenteSeleccionado();
                destinatarioInput.value = '';
                destinatarioInput.hidden = false;
                destinatarioInput.disabled = false;
                avisoResidente.textContent = 'Selecciona un residente de la lista para asociar el paquete; si no hay residentes, puedes escribir manualmente el destinatario.';
                return;
            }

            try {
                const respuesta = await fetch(`/casas/${casaId}/residentes`, {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!respuesta.ok) {
                    throw new Error('No se pudieron cargar los residentes');
                }

                const residentes = await respuesta.json();
                poblarDestinatarios(residentes);

                avisoResidente.textContent = residentes.length > 0
                    ? 'Selecciona el residente destinatario; su asociación se guardará automáticamente.'
                    : 'La casa no tiene residentes activos. Escribe manualmente el nombre del destinatario.';
            } catch (error) {
                console.error(error);
                destinatarioSelect.innerHTML = '<option value="">No se pudieron cargar los residentes</option><option value="manual">Otro destinatario</option>';
                limpiarResidenteSeleccionado();
                mostrarEntradaManual();
                avisoResidente.textContent = 'No se pudieron cargar los residentes de la casa seleccionada.';
            }
        }

        destinatarioSelect.addEventListener('change', actualizarDestinatarioEnFormulario);
        casaSelect.addEventListener('change', () => {
            valorAnterior = null;
            cargarDestinatariosPorCasa();
        });

        if (casaSelect.value) {
            cargarDestinatariosPorCasa();
        } else {
            actualizarDestinatarioEnFormulario();
        }
    </script>
</body>
</html>
