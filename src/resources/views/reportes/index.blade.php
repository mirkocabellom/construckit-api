<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reportes de flota | Construckit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f8; }
        .metric-value { font-size: 1.65rem; font-weight: 700; }
        .login-panel { min-height: calc(100vh - 5rem); }
        .table thead th { white-space: nowrap; }
        .floating-notice { top: 4.5rem; right: 1rem; z-index: 1090; width: min(380px, calc(100vw - 2rem)); }
    </style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-semibold" href="/reportes">Construckit · Reportes</a>
        <div class="d-flex align-items-center gap-3">
            <span id="sessionStatus" class="badge text-bg-success d-none"></span>
            <button id="logoutButton" type="button" class="btn btn-sm btn-outline-light d-none">Cerrar sesión</button>
        </div>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    <div id="notice" class="alert alert-dismissible shadow position-fixed floating-notice d-none" role="alert" aria-live="polite">
        <span id="noticeMessage"></span>
        <button id="noticeClose" type="button" class="btn-close" aria-label="Cerrar aviso"></button>
    </div>

    <div id="loginPanel" class="row justify-content-center align-items-center login-panel">
        <div class="col-12 col-md-9 col-lg-7 col-xl-6">
            <section class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <div class="mb-4">
                        <span class="badge text-bg-primary-subtle text-primary-emphasis mb-3">Portal de flota</span>
                        <h1 class="h3 mb-2">Iniciar sesión</h1>
                        <p class="text-secondary mb-0">Accede para consultar reportes y mantenciones preventivas.</p>
                    </div>
                    <form id="loginForm" class="vstack gap-3">
                        <div>
                            <label for="email" class="form-label">Correo</label>
                            <input id="email" name="email" type="email" class="form-control form-control-lg" autocomplete="username" required>
                        </div>
                        <div>
                            <label for="password" class="form-label">Contraseña</label>
                            <input id="password" name="password" type="password" class="form-control form-control-lg" autocomplete="current-password" required>
                        </div>
                        <button id="loginButton" class="btn btn-primary btn-lg fw-semibold mt-2" type="submit">Ingresar</button>
                    </form>
                </div>
            </section>
        </div>
    </div>

    <div id="dashboard" class="d-none">
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Reporte por equipo y fechas</h2>
                <span class="badge rounded-pill text-bg-light border">Solo lectura</span>
            </div>
            <form id="reportForm" class="row g-3 align-items-end">
                <div class="col-lg-4">
                    <label for="equipoSelect" class="form-label">Equipo</label>
                    <select id="equipoSelect" class="form-select" disabled required>
                        <option value="">Inicia sesión para cargar equipos</option>
                    </select>
                </div>
                <div class="col-sm-4 col-lg-3">
                    <label for="desde" class="form-label">Desde</label>
                    <input id="desde" type="date" class="form-control" required>
                </div>
                <div class="col-sm-4 col-lg-3">
                    <label for="hasta" class="form-label">Hasta</label>
                    <input id="hasta" type="date" class="form-control" required>
                </div>
                <div class="col-sm-4 col-lg-2 d-grid">
                    <button id="reportButton" class="btn btn-primary fw-semibold" type="submit" disabled>Consultar reporte</button>
                </div>
            </form>
            <div id="reportLoading" class="small text-secondary mt-3 d-none" role="status">Consultando reporte…</div>
            <div id="reportEmpty" class="text-secondary mt-3">Selecciona un equipo y rango de fechas para consultar.</div>
            <div id="reportResults" class="row g-3 mt-1 d-none">
                <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-secondary small">Litros totales</div><div id="litrosTotal" class="metric-value">—</div></div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-secondary small">Gasto combustible</div><div id="gastoCombustible" class="metric-value">—</div></div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-secondary small">Gasto mantenciones</div><div id="gastoMantenciones" class="metric-value">—</div></div></div></div>
                <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-secondary small">Rendimiento promedio</div><div id="rendimiento" class="metric-value">—</div></div></div></div>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Mantención preventiva requerida</h2>
                    <p class="text-secondary small mb-0">Equipos con más de 250 horas desde la última mantención preventiva.</p>
                </div>
                <span class="badge rounded-pill text-bg-warning">Más de 250 horas</span>
                <button id="refreshPreventiveButton" type="button" class="btn btn-outline-primary" disabled>Refrescar</button>
            </div>
            <div id="preventiveLoading" class="small text-secondary mb-2 d-none" role="status">Cargando equipos…</div>
            <div id="preventiveEmpty" class="text-secondary">Inicia sesión para consultar los equipos.</div>
            <div class="table-responsive d-none" id="preventiveTableWrap">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead><tr><th>Código</th><th>Equipo</th><th>Tipo / marca / modelo</th><th>Horómetro actual</th><th>Intervalo</th><th>Última mantención</th><th>Horas desde mantención</th></tr></thead>
                    <tbody id="preventiveRows"></tbody>
                </table>
            </div>
        </div>
    </section>
    </div>
</main>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(function () {
    const apiBase = @json(url('/api'));
    const tokenKey = 'construckit_api_token';
    let token = localStorage.getItem(tokenKey) || '';

    function setNotice(message, kind = 'info') {
        $('#notice').removeClass('d-none alert-info alert-success alert-warning alert-danger')
            .addClass(`alert-${kind}`);
        $('#noticeMessage').text(message);
    }

    function hideNotice() {
        $('#notice').addClass('d-none');
        $('#noticeMessage').text('');
    }

    function clearSession(message = 'Sesión cerrada.') {
        token = '';
        localStorage.removeItem(tokenKey);
        $('#sessionStatus').addClass('d-none').removeClass('text-bg-success').text('');
        $('#logoutButton').addClass('d-none').prop('disabled', false).text('Cerrar sesión');
        $('#loginPanel').removeClass('d-none');
        $('#dashboard').addClass('d-none');
        $('#refreshPreventiveButton').prop('disabled', true);
        $('#equipoSelect').prop('disabled', true).empty().append($('<option>').val('').text('Inicia sesión para cargar equipos'));
        $('#reportButton').prop('disabled', true);
        $('#preventiveRows').empty();
        $('#preventiveTableWrap').addClass('d-none');
        $('#preventiveEmpty').removeClass('d-none').text('Inicia sesión para consultar los equipos.');
        $('#reportResults').addClass('d-none');
        $('#reportEmpty').removeClass('d-none').text('Selecciona un equipo y rango de fechas para consultar.');
        setNotice(message, 'info');
    }

    function responseMessage(xhr) {
        if (xhr.status === 401) {
            clearSession('La sesión expiró o el token no es válido. Inicia sesión de nuevo.');
            return;
        }
        if (xhr.status === 404) {
            setNotice('No se encontró el equipo o recurso solicitado (404). Actualiza la lista y vuelve a intentar.', 'warning');
            return;
        }
        if (xhr.status === 422) {
            const errors = xhr.responseJSON?.errors || {};
            const details = Object.values(errors).flat().join(' ');
            setNotice(details ? `Revisa los datos (422): ${details}` : 'La API rechazó los datos enviados (422).', 'warning');
            return;
        }
        if (xhr.status === 0) {
            setNotice('No se pudo conectar con la API. Revisa la conexión e inténtalo nuevamente.', 'danger');
            return;
        }
        const message = xhr.responseJSON?.message || 'No fue posible completar la solicitud. Intenta nuevamente.';
        setNotice(message, 'danger');
    }

    function authorizedRequest(options) {
        return $.ajax({
            ...options,
            headers: { ...(options.headers || {}), Authorization: `Bearer ${token}`, Accept: 'application/json' }
        });
    }

    function payloadData(response) {
        return response?.data ?? response;
    }

    function firstValue(objects, names) {
        for (const object of objects) {
            if (!object || typeof object !== 'object') continue;
            for (const name of names) {
                const value = name.split('.').reduce((current, key) => current?.[key], object);
                if (value !== undefined && value !== null) return value;
            }
        }
        return null;
    }

    function numberText(value, maximumFractionDigits = 2) {
        const numeric = Number(value);
        return value === null || value === undefined || value === '' || !Number.isFinite(numeric)
            ? '—'
            : new Intl.NumberFormat('es-CL', { maximumFractionDigits }).format(numeric);
    }

    function currencyText(value) {
        const numeric = Number(value);
        return value === null || value === undefined || value === '' || !Number.isFinite(numeric)
            ? '—'
            : new Intl.NumberFormat('es-CL', { style: 'currency', currency: 'CLP', maximumFractionDigits: 0 }).format(numeric);
    }

    function localDate(daysAgo = 0) {
        const date = new Date();
        date.setDate(date.getDate() - daysAgo);
        return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
    }

    function setSignedIn(userName) {
        $('#sessionStatus').removeClass('d-none text-bg-secondary').addClass('text-bg-success').text(`Sesión activa${userName ? ` · ${userName}` : ''}`);
        $('#logoutButton').removeClass('d-none').prop('disabled', false).text('Cerrar sesión');
        $('#loginPanel').addClass('d-none');
        $('#dashboard').removeClass('d-none');
        $('#refreshPreventiveButton').prop('disabled', false);
        $('#equipoSelect').prop('disabled', false);
        $('#reportButton').prop('disabled', false);
        hideNotice();
        loadEquipos();
        loadPreventive();
    }

    function loadEquipos() {
        $('#equipoSelect').empty().append($('<option>').val('').text('Cargando equipos…'));
        authorizedRequest({ url: `${apiBase}/equipos?per_page=100`, method: 'GET' })
            .done(function (response) {
                const items = Array.isArray(response?.data) ? response.data : (Array.isArray(payloadData(response)) ? payloadData(response) : []);
                $('#equipoSelect').empty();
                if (!items.length) {
                    $('#equipoSelect').append($('<option>').val('').text('No hay equipos disponibles'));
                    return;
                }
                $('#equipoSelect').append($('<option>').val('').text('Selecciona un equipo'));
                items.forEach(function (equipo) {
                    const label = [equipo.codigo, equipo.nombre].filter(Boolean).join(' · ') || `Equipo ${equipo.id}`;
                    $('#equipoSelect').append($('<option>').val(equipo.id).text(label));
                });
            })
            .fail(responseMessage);
    }

    function showReport(response) {
        const data = payloadData(response) || {};
        const objects = [data, data.resumen, data.reporte, data.metrics, data.metricas, data.combustible];
        $('#litrosTotal').text(numberText(firstValue(objects, ['litros_totales', 'total_litros', 'litros_total', 'combustible.litros_acumulados'])));
        $('#gastoCombustible').text(currencyText(firstValue(objects, ['gasto_combustible_clp', 'costo_combustible_clp', 'gasto_total_combustible', 'costo_combustible', 'combustible.costo_total'])));
        $('#gastoMantenciones').text(currencyText(firstValue(objects, ['gasto_mantenciones_clp', 'costo_mantenciones_clp', 'gasto_total_mantenciones', 'costo_mantenciones'])));
        $('#rendimiento').text(`${numberText(firstValue(objects, ['rendimiento_promedio_l_h', 'rendimiento_promedio', 'consumo_promedio_l_h']))} L/h`);
        $('#reportEmpty').addClass('d-none');
        $('#reportResults').removeClass('d-none');
    }

    function loadPreventive() {
        $('#preventiveLoading').removeClass('d-none');
        $('#preventiveEmpty').addClass('d-none');
        $('#preventiveTableWrap').addClass('d-none');
        authorizedRequest({ url: `${apiBase}/equipos/mantencion-preventiva`, method: 'GET' })
            .done(function (response) {
                const items = Array.isArray(response?.data) ? response.data : [];
                const $rows = $('#preventiveRows').empty();
                items.forEach(function (equipo) {
                    const $row = $('<tr>');
                    [
                        equipo.codigo,
                        equipo.nombre,
                        [equipo.tipo, equipo.marca, equipo.modelo].filter(Boolean).join(' / ') || '—',
                        numberText(equipo.horometro_actual, 1),
                        numberText(equipo.intervalo_mantencion_horas, 1),
                        numberText(equipo.ultimo_horometro_mantencion, 1),
                        numberText(equipo.horas_desde_ultima_mantencion, 1)
                    ].forEach(function (value) {
                        $('<td>').text(value ?? '—').appendTo($row);
                    });
                    $rows.append($row);
                });
                if (items.length) {
                    $('#preventiveTableWrap').removeClass('d-none');
                } else {
                    $('#preventiveEmpty').removeClass('d-none').text('No hay equipos que requieran mantención preventiva.');
                }
            })
            .fail(responseMessage)
            .always(function () { $('#preventiveLoading').addClass('d-none'); });
    }

    $('#desde').val(localDate(30));
    $('#hasta').val(localDate());

    $('#loginForm').on('submit', function (event) {
        event.preventDefault();
        hideNotice();
        $('#loginButton').prop('disabled', true).text('Ingresando…');
        $.ajax({
            url: `${apiBase}/auth/login`,
            method: 'POST',
            contentType: 'application/json',
            dataType: 'json',
            data: JSON.stringify({ email: $('#email').val(), password: $('#password').val() }),
            headers: { Accept: 'application/json' }
        }).done(function (response) {
            token = response?.data?.token || '';
            if (!token) {
                setNotice('La API respondió sin token. Revisa la respuesta del login.', 'danger');
                return;
            }
            localStorage.setItem(tokenKey, token);
            $('#password').val('');
            setSignedIn(response?.data?.user?.name || response?.data?.user?.email || '');
        }).fail(responseMessage).always(function () {
            $('#loginButton').prop('disabled', false).text('Ingresar');
        });
    });

    $('#logoutButton').on('click', function () {
        const currentToken = token;
        if (!currentToken) {
            clearSession();
            return;
        }
        $('#logoutButton').prop('disabled', true).text('Cerrando…');
        let logoutMessage = 'Sesión cerrada y token eliminado.';
        authorizedRequest({ url: `${apiBase}/auth/logout`, method: 'POST' })
            .fail(function (xhr) {
                responseMessage(xhr);
                logoutMessage = $('#notice').text() || 'Token eliminado del navegador.';
            })
            .always(function () {
                clearSession(logoutMessage);
            });
    });

    $('#reportForm').on('submit', function (event) {
        event.preventDefault();
        if (!token) return setNotice('Inicia sesión para consultar el reporte.', 'warning');
        if (!$('#equipoSelect').val()) return setNotice('Selecciona un equipo.', 'warning');
        if ($('#desde').val() > $('#hasta').val()) return setNotice('La fecha “desde” debe ser anterior o igual a “hasta”.', 'warning');

        $('#reportButton').prop('disabled', true);
        $('#reportLoading').removeClass('d-none');
        $('#reportResults').addClass('d-none');
        $('#reportEmpty').addClass('d-none');
        hideNotice();
        const query = $.param({ desde: $('#desde').val(), hasta: $('#hasta').val() });
        authorizedRequest({ url: `${apiBase}/equipos/${encodeURIComponent($('#equipoSelect').val())}/reporte?${query}`, method: 'GET' })
            .done(showReport)
            .fail(function (xhr) {
                $('#reportEmpty').removeClass('d-none').text('No se pudo cargar el reporte.');
                responseMessage(xhr);
            })
            .always(function () {
                $('#reportLoading').addClass('d-none');
                $('#reportButton').prop('disabled', !token);
            });
    });

    $('#refreshPreventiveButton').on('click', function () {
        hideNotice();
        loadPreventive();
    });

    $('#noticeClose').on('click', hideNotice);

    if (token) {
        authorizedRequest({ url: `${apiBase}/auth/me`, method: 'GET' })
            .done(function (response) {
                const user = payloadData(response) || {};
                setSignedIn(user.name || user.email || '');
            })
            .fail(responseMessage);
    }
});
</script>
</body>
</html>
