<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Button } from '@/Components/ui/button';
import { Shield, Key, AlertCircle, Smartphone } from 'lucide-vue-next';

const form = useForm({
    code: '',
});

const useRecoveryCode = ref(false);

const submit = () => {
    form.post(route('two-factor.verify'), {
        onFinish: () => form.reset('code'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Two-Factor Verification" />

        <div class="mb-8 space-y-1 text-center">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center mb-4">
                <Shield class="w-7 h-7 text-indigo-600" />
            </div>
            <h1 class="text-3xl font-display font-bold tracking-tight text-slate-900 dark:text-white">Two-Factor Check</h1>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 uppercase tracking-widest">
                {{ useRecoveryCode ? 'Enter a recovery code' : 'Enter the code from your authenticator' }}
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-6">
            <div class="space-y-2">
                <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 ml-1">
                    {{ useRecoveryCode ? 'Recovery Code' : 'Verification Code' }}
                </Label>
                <div class="relative group">
                    <component :is="useRecoveryCode ? Key : Smartphone"
                        class="absolute left-4 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 group-focus-within:text-indigo-500 transition-colors" />
                    <Input
                        v-model="form.code"
                        :type="useRecoveryCode ? 'text' : 'text'"
                        :inputmode="useRecoveryCode ? 'text' : 'numeric'"
                        :maxlength="useRecoveryCode ? 20 : 6"
                        :pattern="useRecoveryCode ? '' : '[0-9a-fA-F]*'"
                        required
                        autofocus
                        :placeholder="useRecoveryCode ? 'Enter recovery code' : '000000'"
                        :class="[
                            'h-12 bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-2xl focus:ring-indigo-500 focus:border-indigo-500 transition-all',
                            !useRecoveryCode && 'text-center text-2xl font-mono tracking-[0.3em]'
                        ]"
                    />
                </div>
                <p v-if="form.errors.code" class="text-xs font-medium text-rose-500 flex items-center gap-1.5 mt-1 ml-1">
                    <AlertCircle class="w-3.5 h-3.5" />
                    {{ form.errors.code }}
                </p>
            </div>

            <Button
                type="submit"
                class="w-full h-12 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold uppercase tracking-widest text-xs shadow-lg shadow-indigo-600/20 transition-all active:scale-[0.98]"
                :class="{ 'opacity-50 cursor-not-allowed': form.processing }"
                :disabled="form.processing"
            >
                <template v-if="form.processing">
                    <span class="animate-pulse">Verifying...</span>
                </template>
                <template v-else>
                    Verify
                </template>
            </Button>

            <div class="text-center">
                <button
                    type="button"
                    @click="useRecoveryCode = !useRecoveryCode"
                    class="text-[10px] font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors"
                >
                    {{ useRecoveryCode ? 'Use authenticator code instead' : 'Use a recovery code instead' }}
                </button>
            </div>
        </form>
    </GuestLayout>
</template>
