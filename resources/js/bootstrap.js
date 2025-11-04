import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.axios = axios;

/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" cookie.
 */
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * CRITICAL FIX FOR 419 ERRORS IN INERTIA/VUE:
 *
 * 1. Tell Axios to send session cookies for stateful (SPA) authentication.
 * This ensures the XSRF-TOKEN cookie is included, which Laravel needs for CSRF validation.
 */
window.axios.defaults.withCredentials = true;

/* * NOTE: The block that read the token from the <meta name="csrf-token"> 
 * has been removed. In Inertia/Vue, manually setting the X-CSRF-TOKEN 
 * often interferes with token regeneration after login/logout, which causes the 419 error. 
 */


// --- Reverb/Echo Configuration ---

window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb', // Use 'reverb' broadcaster
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080, // Default Reverb port
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 8080, // Use same port for wss if needed
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    // Authorizer remains the same for private channels, correctly using the global axios instance
    authorizer: (channel, options) => {
        return {
            authorize: (socketId, callback) => {
                axios.post('/broadcasting/auth', {
                    socket_id: socketId,
                    channel_name: channel.name
                })
                .then(response => {
                    callback(false, response.data);
                })
                .catch(error => {
                    callback(true, error);
                });
            }
        };
    },
});
