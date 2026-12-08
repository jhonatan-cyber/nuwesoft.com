import { reactive } from 'vue';

const toasts = reactive([]);
let nextId = 0;

export function useToast() {
    const addToast = (message, options = {}) => {
        const id = nextId++;
        const toast = {
            id,
            message,
            type: options.type || 'success', // success, error, info, warning
            duration: options.duration || 3000,
            action: options.action || null, // { label: string, handler: Function }
        };
        toasts.push(toast);

        if (toast.duration > 0) {
            setTimeout(() => removeToast(id), toast.duration);
        }

        return id;
    };

    const removeToast = (id) => {
        const idx = toasts.findIndex(t => t.id === id);
        if (idx !== -1) toasts.splice(idx, 1);
    };

    const success = (message, options = {}) => addToast(message, { ...options, type: 'success' });
    const error = (message, options = {}) => addToast(message, { ...options, type: 'error' });
    const info = (message, options = {}) => addToast(message, { ...options, type: 'info' });
    const warning = (message, options = {}) => addToast(message, { ...options, type: 'warning' });

    return { toasts, addToast, removeToast, success, error, info, warning };
}
