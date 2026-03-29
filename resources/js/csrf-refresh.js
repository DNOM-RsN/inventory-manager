/**
 * CSRF Token Manager — solución definitiva para el error 419 (TokenMismatch)
 *
 * Estrategia de 3 capas:
 * 1. Refrescamos el token cada 14 minutos (justo antes del límite de sesión)
 * 2. Si el servidor devuelve 419 en una petición fetch, redirigimos al login
 * 3. Si la página actual ya muestra un 419, redirigimos al login inmediatamente
 */
document.addEventListener('DOMContentLoaded', function () {

    // ── Constantes ────────────────────────────────────────────────────────────
    const REFRESH_INTERVAL_MS = 14 * 60 * 1000; // 14 minutos en milisegundos
    const LOGIN_URL            = '/login';
    const CSRF_URL             = '/refresh-csrf';

    // ── Función de refresco ───────────────────────────────────────────────────
    function refreshCSRFToken() {
        fetch(CSRF_URL, { credentials: 'same-origin' })
            .then(response => {
                // Si la sesión expiró mientras refrescamos, redirigir al login
                if (response.status === 419 || response.status === 401) {
                    redirectToLogin();
                    return;
                }
                if (!response.ok) {
                    throw new Error('Error al actualizar el token CSRF');
                }
                return response.text();
            })
            .then(newToken => {
                if (!newToken) return;
                // Actualizar meta tag (para axios/fetch)
                document.querySelectorAll('meta[name="csrf-token"]').forEach(meta => {
                    meta.setAttribute('content', newToken);
                });
                // Actualizar inputs hidden en formularios abiertos
                document.querySelectorAll('input[name="_token"]').forEach(input => {
                    input.setAttribute('value', newToken);
                });
            })
            .catch(() => {
                // Fallo silencioso — el backend manejará el siguiente submit
            });
    }

    // ── Redirección al login con mensaje ─────────────────────────────────────
    function redirectToLogin() {
        // Evitar bucles de redirección si ya estamos en login
        if (window.location.pathname !== LOGIN_URL) {
            window.location.href = LOGIN_URL + '?expired=1';
        }
    }

    // ── Interceptar fetch() globalmente para detectar 419 ─────────────────────
    const originalFetch = window.fetch;
    window.fetch = function (...args) {
        return originalFetch.apply(this, args).then(response => {
            if (response.status === 419) {
                redirectToLogin();
            }
            return response;
        });
    };

    // ── Interceptar XMLHttpRequest (jQuery, axios legacy) para detectar 419 ──
    const originalOpen = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (...args) {
        this.addEventListener('load', function () {
            if (this.status === 419) {
                redirectToLogin();
            }
        });
        return originalOpen.apply(this, args);
    };

    // ── Refrescar el token periódicamente ─────────────────────────────────────
    setInterval(refreshCSRFToken, REFRESH_INTERVAL_MS);

    // ── Refrescar al volver a la pestaña (page visibility) ───────────────────
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            refreshCSRFToken();
        }
    });
});


