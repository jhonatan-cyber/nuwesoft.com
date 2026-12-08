<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ArrowLeft, Download, Copy, CheckCircle, AlertTriangle } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';

const props = defineProps({
    recovery_codes: Array,
});

const copied = ref(false);

const copyAll = () => {
    navigator.clipboard.writeText(props.recovery_codes.join('\n'));
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const downloadCodes = () => {
    const content = [
        'NUWESOFT 2FA Recovery Codes',
        '==========================',
        '',
        ...props.recovery_codes,
        '',
        'Keep these codes safe. Each code can only be used once.',
    ].join('\n');

    const blob = new Blob([content], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'nuwesoft-2fa-recovery-codes.txt';
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head title="Recovery Codes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('two-factor.settings')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                    Recovery Codes
                </h2>
            </div>
        </template>

        <div class="max-w-2xl mx-auto space-y-6">
            <!-- Warning -->
            <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-3xl p-6">
                <div class="flex items-start gap-3">
                    <AlertTriangle class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-bold text-amber-800 dark:text-amber-200">Save these recovery codes</h3>
                        <p class="text-xs text-amber-700 dark:text-amber-300 mt-1">
                            If you lose access to your authenticator app, you can use these codes to sign in.
                            Each code can only be used once. Store them in a safe place.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Codes -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                <div class="grid grid-cols-2 gap-3 mb-6">
                    <div v-for="(code, i) in recovery_codes" :key="i"
                        class="bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-center">
                        <span class="font-mono font-bold text-sm text-slate-700 dark:text-slate-300 tracking-wider">{{ code }}</span>
                    </div>
                </div>

                <div class="flex gap-3">
                    <Button variant="outline" @click="copyAll" class="flex-1 rounded-xl">
                        <Copy class="w-4 h-4 mr-2" />
                        {{ copied ? 'Copied!' : 'Copy All' }}
                    </Button>
                    <Button variant="outline" @click="downloadCodes" class="flex-1 rounded-xl">
                        <Download class="w-4 h-4 mr-2" />
                        Download
                    </Button>
                </div>
            </div>

            <!-- Done -->
            <div class="flex justify-center">
                <Link :href="route('dashboard')">
                    <Button class="bg-indigo-600 hover:bg-indigo-700 rounded-xl px-8 font-bold uppercase tracking-wider text-xs">
                        <CheckCircle class="w-4 h-4 mr-2" />
                        Done — Go to Dashboard
                    </Button>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
