<script setup>
import { ref, onErrorCaptured } from 'vue';
import { AlertTriangle, Home, RefreshCw, Bug, ChevronRight } from 'lucide-vue-next';

const error = ref(null);
const errorInfo = ref(null);
const isRecovering = ref(false);

onErrorCaptured((err, instance, info) => {
    error.value = err;
    errorInfo.value = info;
    console.error('[GlobalErrorBoundary]', err, info);
    return false; // Stop propagation
});

const goHome = () => {
    window.location.href = '/dashboard';
};

const reloadPage = () => {
    window.location.reload();
};

const copyError = () => {
    const errorReport = [
        `Error: ${error.value?.message || 'Unknown error'}`,
        `Stack: ${error.value?.stack || 'No stack trace'}`,
        `Component: ${errorInfo.value || 'Unknown'}`,
        `URL: ${window.location.href}`,
        `Time: ${new Date().toISOString()}`,
        `User Agent: ${navigator.userAgent}`,
    ].join('\n\n');

    navigator.clipboard.writeText(errorReport).then(() => {
        alert('Error report copied to clipboard. Please share it when reporting the issue.');
    });
};
</script>

<template>
    <div v-if="error" class="min-h-screen bg-[#FAFAFC] dark:bg-[#030303] flex items-center justify-center p-6">
        <div class="w-full max-w-lg">
            <!-- Error Card -->
            <div class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-[2rem] shadow-2xl overflow-hidden">
                <!-- Header with animated background -->
                <div class="relative px-8 pt-10 pb-8 bg-gradient-to-br from-rose-50 to-amber-50 dark:from-rose-950/30 dark:to-amber-950/30 border-b border-slate-200 dark:border-slate-800">
                    <div class="absolute top-4 right-4 opacity-10">
                        <Bug class="w-32 h-32 text-rose-500" />
                    </div>
                    
                    <!-- Icon -->
                    <div class="relative">
                        <div class="w-16 h-16 bg-rose-100 dark:bg-rose-900/30 rounded-2xl flex items-center justify-center mb-6 border border-rose-200 dark:border-rose-800/50">
                            <AlertTriangle class="w-8 h-8 text-rose-600 dark:text-rose-400" />
                        </div>

                        <h1 class="text-2xl font-display font-bold uppercase tracking-tight text-slate-900 dark:text-white mb-2">
                            Something went wrong
                        </h1>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                            An unexpected error occurred while rendering this page. The error has been logged.
                        </p>
                    </div>
                </div>

                <!-- Error Details (collapsible) -->
                <details class="group">
                    <summary class="px-8 py-4 cursor-pointer flex items-center justify-between hover:bg-slate-50 dark:hover:bg-slate-900 transition-colors border-b border-slate-100 dark:border-slate-800">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Error Details</span>
                        <ChevronRight class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-90" />
                    </summary>
                    <div class="px-8 py-4 bg-slate-50 dark:bg-slate-900/50">
                        <pre class="text-xs font-mono text-rose-600 dark:text-rose-400 whitespace-pre-wrap break-all leading-relaxed max-h-40 overflow-y-auto">{{ error.message }}</pre>
                        <pre v-if="error.stack" class="mt-3 text-[10px] font-mono text-slate-400 dark:text-slate-500 whitespace-pre-wrap break-all leading-relaxed max-h-32 overflow-y-auto">{{ error.stack }}</pre>
                    </div>
                </details>

                <!-- Actions -->
                <div class="px-8 py-6 space-y-3">
                    <button
                        @click="reloadPage"
                        class="w-full flex items-center justify-center gap-3 px-6 py-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold uppercase tracking-widest text-xs transition-all hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-indigo-600/20"
                    >
                        <RefreshCw class="w-4 h-4" />
                        Reload Page
                    </button>

                    <button
                        @click="goHome"
                        class="w-full flex items-center justify-center gap-3 px-6 py-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 rounded-2xl font-bold uppercase tracking-widest text-xs transition-all hover:bg-slate-50 dark:hover:bg-slate-800"
                    >
                        <Home class="w-4 h-4" />
                        Go to Dashboard
                    </button>

                    <button
                        @click="copyError"
                        class="w-full flex items-center justify-center gap-3 px-6 py-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 rounded-2xl font-bold uppercase tracking-widest text-[10px] transition-colors"
                    >
                        <Bug class="w-3.5 h-3.5" />
                        Copy Error Report
                    </button>
                </div>
            </div>

            <!-- Subtle branding -->
            <p class="text-center mt-6 text-[10px] font-bold text-slate-300 dark:text-slate-600 uppercase tracking-[0.2em]">
                NUWESOFT CORE &bull; ERROR HANDLER
            </p>
        </div>
    </div>

    <!-- Normal render when no error -->
    <slot v-else />
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
