<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { 
    ArrowLeft, Shield, ShieldOff, ShieldCheck, Key, 
    AlertCircle, AlertTriangle, Copy, CheckCircle, Download
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import {
    Dialog, DialogContent, DialogDescription, DialogFooter,
    DialogHeader, DialogTitle
} from '@/Components/ui/dialog';

const props = defineProps({
    user: Object,
});

const showDisableDialog = ref(false);
const disableForm = useForm({ password: '' });

const enable2FA = () => {
    router.post(route('two-factor.generate'));
};

const disable2FA = () => {
    disableForm.delete(route('two-factor.destroy'), {
        onFinish: () => {
            showDisableDialog.value = false;
            disableForm.reset();
        },
    });
};

const regenerateCodes = () => {
    router.post(route('two-factor.recovery-codes'));
};
</script>

<template>
    <Head title="Two-Factor Authentication" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <Link :href="route('profile.edit')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div>
                    <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        2FA Security
                    </h2>
                    <p class="text-xs text-slate-500 mt-1">Two-factor authentication settings</p>
                </div>
            </div>
        </template>

        <div class="max-w-2xl mx-auto space-y-6">
            <!-- Status Card -->
            <div :class="[
                'rounded-3xl p-8 border',
                user.has_two_factor
                    ? 'bg-emerald-50 dark:bg-emerald-500/5 border-emerald-200 dark:border-emerald-500/20'
                    : 'bg-amber-50 dark:bg-amber-500/5 border-amber-200 dark:border-amber-500/20'
            ]">
                <div class="flex items-center gap-4">
                    <div :class="[
                        'w-14 h-14 rounded-2xl flex items-center justify-center',
                        user.has_two_factor
                            ? 'bg-emerald-100 dark:bg-emerald-900/30'
                            : 'bg-amber-100 dark:bg-amber-900/30'
                    ]">
                        <ShieldCheck v-if="user.has_two_factor" class="w-7 h-7 text-emerald-600" />
                        <Shield v-else class="w-7 h-7 text-amber-600" />
                    </div>
                    <div>
                        <h3 :class="[
                            'text-lg font-bold',
                            user.has_two_factor ? 'text-emerald-800 dark:text-emerald-200' : 'text-amber-800 dark:text-amber-200'
                        ]">
                            {{ user.has_two_factor ? '2FA is Enabled' : '2FA is Not Enabled' }}
                        </h3>
                        <p :class="[
                            'text-sm',
                            user.has_two_factor ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'
                        ]">
                            {{ user.has_two_factor
                                ? 'Your account is protected with two-factor authentication.'
                                : 'Add an extra layer of security to your account.'
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="space-y-4">
                <!-- Enable -->
                <div v-if="!user.has_two_factor" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                            <Key class="w-5 h-5 text-indigo-600" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Enable 2FA</h3>
                            <p class="text-xs text-slate-500">Use an authenticator app like Google Authenticator, Authy, or 1Password</p>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                        Once enabled, you'll be asked for a verification code from your authenticator app each time you sign in.
                        You'll also receive 8 recovery codes to use if you lose access to your app.
                    </p>
                    <Button @click="enable2FA" class="bg-indigo-600 hover:bg-indigo-700 rounded-xl font-bold uppercase tracking-wider text-xs">
                        <Shield class="w-4 h-4 mr-2" />
                        Set Up Two-Factor Authentication
                    </Button>
                </div>

                <!-- Disable -->
                <div v-if="user.has_two_factor" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center">
                            <ShieldOff class="w-5 h-5 text-rose-600" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Disable 2FA</h3>
                            <p class="text-xs text-slate-500">Remove the two-factor authentication requirement</p>
                        </div>
                    </div>
                    <div class="bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 rounded-xl p-4 mb-4">
                        <div class="flex items-start gap-2">
                            <AlertTriangle class="w-4 h-4 text-rose-600 mt-0.5 shrink-0" />
                            <p class="text-xs text-rose-700 dark:text-rose-300">
                                Disabling 2FA will make your account less secure. You'll only need your password to sign in.
                            </p>
                        </div>
                    </div>
                    <Button @click="showDisableDialog = true" variant="destructive" class="rounded-xl font-bold uppercase tracking-wider text-xs">
                        <ShieldOff class="w-4 h-4 mr-2" />
                        Disable 2FA
                    </Button>
                </div>

                <!-- Recovery Codes -->
                <div v-if="user.has_two_factor" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-10 h-10 rounded-2xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                            <Key class="w-5 h-5 text-purple-600" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider">Recovery Codes</h3>
                            <p class="text-xs text-slate-500">
                                {{ user.recovery_codes_remaining }} of 8 codes remaining
                            </p>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                        Recovery codes let you access your account if you lose your authenticator device.
                        Each code can only be used once.
                    </p>
                    <div class="flex gap-3">
                        <Button @click="regenerateCodes" variant="outline" class="rounded-xl font-bold uppercase tracking-wider text-xs">
                            <Key class="w-4 h-4 mr-2" />
                            Regenerate Codes
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Disable 2FA Dialog -->
    <Dialog v-model:open="showDisableDialog">
        <DialogContent>
            <DialogHeader>
                <DialogTitle class="text-red-600">Disable Two-Factor Authentication</DialogTitle>
                <DialogDescription>
                    Enter your password to confirm. This will remove the 2FA requirement from your account.
                </DialogDescription>
            </DialogHeader>
            <form @submit.prevent="disable2FA" class="space-y-4 mt-4">
                <div class="space-y-2">
                    <Label>Password</Label>
                    <Input v-model="disableForm.password" type="password" required class="rounded-xl"
                        placeholder="Enter your current password" autofocus />
                    <p v-if="disableForm.errors.password" class="text-sm text-red-500 flex items-center gap-1.5">
                        <AlertCircle class="w-4 h-4" />
                        {{ disableForm.errors.password }}
                    </p>
                </div>
                <DialogFooter>
                    <Button type="button" variant="outline" @click="showDisableDialog = false" class="rounded-xl">Cancel</Button>
                    <Button type="submit" variant="destructive" :disabled="disableForm.processing" class="rounded-xl font-bold uppercase tracking-wider text-xs">
                        {{ disableForm.processing ? 'Disabling...' : 'Disable 2FA' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
