import 'bootstrap';

/**
 * Axios HTTP library setup
 */
import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

/**
 * Laravel Echo setup for self-hosted Soketi WebSockets
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
window.Pusher = Pusher;

// Dynamically determine host from current browser location (supports localhost, 127.0.0.1, or remote IP)
const pusherKey = import.meta.env.VITE_PUSHER_APP_KEY || 'beershop_app_key';
const pusherCluster = import.meta.env.VITE_PUSHER_APP_CLUSTER || 'mt1';
const wsHost = (typeof window !== 'undefined' && window.location.hostname) ? window.location.hostname : 'localhost';
const wsPort = parseInt(import.meta.env.VITE_PUSHER_PORT || '6001', 10);
const isHttps = (typeof window !== 'undefined') && (window.location.protocol === 'https:');

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: pusherKey,
    cluster: pusherCluster,
    wsHost: wsHost,
    wsPort: wsPort,
    wssPort: wsPort,
    forceTLS: isHttps,
    disableStats: true,
    enabledTransports: ['ws', 'wss'],
    authEndpoint: '/broadcasting/auth',
    auth: {
        headers: {
            'X-CSRF-TOKEN': csrfToken || '',
        },
    },
});

if (typeof window !== 'undefined') {
    window.dispatchEvent(new CustomEvent('echo:ready', { detail: window.Echo }));
    console.log('[WebSockets] Laravel Echo successfully initialized for ' + (isHttps ? 'wss' : 'ws') + '://' + wsHost + ':' + wsPort + ' (cluster: ' + pusherCluster + ')');
}
