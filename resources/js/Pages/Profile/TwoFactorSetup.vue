<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ArrowLeft, Shield, Copy, CheckCircle, AlertCircle, Smartphone } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';

const props = defineProps({
    user: Object,
    qrCode: String,
    secret: String,
});

const form = useForm({ code: '' });
const copied = ref(false);

const copySecret = () => {
    navigator.clipboard.writeText(props.secret);
    copied.value = true;
    setTimeout(() => copied.value = false, 2000);
};

const submit = () => {
    form.post(route('two-factor.confirm'), {
        onFinish: () => form.reset('code'),
    });
};
</script>

<template>
    <Head title="Setup Two-Factor Authentication" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('two-factor.settings')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                    Setup 2FA
                </h2>
            </div>
        </template>

        <div class="max-w-2xl mx-auto space-y-6">
            <!-- Instructions -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-2xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                        <Smartphone class="w-5 h-5 text-indigo-600" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Scan QR Code</h3>
                        <p class="text-xs text-slate-500">Open your authenticator app and scan this code</p>
                    </div>
                </div>

                <!-- QR Code -->
                <div class="flex justify-center mb-6">
                    <div class="bg-white p-4 rounded-2xl border-2 border-slate-200 dark:border-slate-700 shadow-inner">
                        <div v-html="qrCode" class="w-48 h-48"></div>
                    </div>
                </div>

                <!-- Manual entry -->
                <div class="space-y-3">
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider text-center">Or enter this code manually:</p>
                    <div class="flex items-center gap-2">
                        <code class="flex-1 bg-slate-100 dark:bg-slate-800 px-4 py-3 rounded-xl text-sm font-mono font-bold text-slate-700 dark:text-slate-300 text-center tracking-widest select-all">
                            {{ secret }}
                        </code>
                        <button
                            @click="copySecret"
                            class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <CheckCircle v-if="copied" class="w-4 h-4 text-emerald-500" />
                            <Copy v-else class="w-4 h-4 text-slate-400" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Verification -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                <div class="flex items-center gap-3 mb-6">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                        <Shield class="w-5 h-5 text-emerald-600" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Verify Setup</h3>
                        <p class="text-xs text-slate-500">Enter the 6-digit code from your authenticator app</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-2">
                        <Label>Verification Code</Label>
                        <Input
                            v-model="form.code"
                            type="text"
                            inputmode="numeric"
                            maxlength="6"
                            pattern="[0-9]{6}"
                            placeholder="000000"
                            class="text-center text-2xl font-mono tracking-[0.3em] h-14 rounded-xl"
                            autofocus
                            required
                        />
                        <p v-if="form.errors.code" class="text-sm text-red-500 flex items-center gap-1.5">
                            <AlertCircle class="w-4 h-4" />
                            {{ form.errors.code }}
                        </p>
                    </div>

                    <div class="flex gap-3">
                        <Link :href="route('two-factor.settings')" class="flex-1">
                            <Button type="button" variant="outline" class="w-full rounded-xl">Cancel</Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing || form.code.length !== 6"
                            class="flex-1 bg-indigo-600 hover:bg-indigo-700 rounded-xl font-bold uppercase tracking-wider text-xs">
                            {{ form.processing ? 'Verifying...' : 'Enable 2FA' }}
                        </Button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
