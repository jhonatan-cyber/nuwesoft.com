<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';import { 
    User, Mail, Lock, Trash2, Save, Shield, 
    ChevronRight, AlertTriangle, CheckCircle, Loader2
} from 'lucide-vue-next';

const props = defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});

const { t } = useI18n();
const page = usePage();

// Profile form
const profileForm = useForm({
    name: page.props.auth.user.name,
    email: page.props.auth.user.email,
});

// Password form
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Delete form
const deleteForm = useForm({
    password: '',
});

const showDeleteConfirm = ref(false);

const updateProfile = () => {
    profileForm.patch(route('profile.update'), {
        preserveScroll: true,
    });
};

const updatePassword = () => {
    passwordForm.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => passwordForm.reset(),
    });
};

const deleteAccount = () => {
    deleteForm.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            window.location.href = '/';
        },
    });
};
</script>

<template>
    <Head title="Perfil" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        Perfil
                    </h2>
                    <div class="flex items-center gap-3">
                        <div class="h-0.5 w-8 bg-indigo-500 rounded-full"></div>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">
                            Configuración de cuenta
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-8 max-w-3xl">
            <!-- Email Verification Notice -->
            <div v-if="mustVerifyEmail && !status"
                class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-6 rounded-3xl">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 bg-amber-100 dark:bg-amber-900/40 rounded-2xl flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-5 h-5 text-amber-600 dark:text-amber-400" />
                    </div>
                    <div>
                        <p class="text-sm font-bold text-amber-800 dark:text-amber-200">
                            Tu dirección de email no ha sido verificada.
                        </p>
                        <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                            Revisa tu bandeja de entrada para verificar tu cuenta.
                        </p>
                    </div>
                </div>
            </div>

            <div v-if="status === 'verification-link-sent'"
                class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 p-6 rounded-3xl">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/40 rounded-2xl flex items-center justify-center shrink-0">
                        <CheckCircle class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                    </div>
                    <div>
                        <p class="text-sm font-bold text-emerald-800 dark:text-emerald-200">
                            Se ha enviado un enlace de verificación a tu email.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Profile Information -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-slate-800/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/30 rounded-2xl flex items-center justify-center">
                            <User class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Información Personal</h3>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Actualiza tus datos de cuenta</p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="updateProfile" class="p-6 space-y-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nombre</Label>
                        <Input v-model="profileForm.name" 
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                        <p v-if="profileForm.errors.name" class="text-xs text-rose-500 font-medium">{{ profileForm.errors.name }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Email</Label>
                        <Input v-model="profileForm.email" type="email"
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                        <p v-if="profileForm.errors.email" class="text-xs text-rose-500 font-medium">{{ profileForm.errors.email }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800/50">
                        <Button type="submit" :disabled="profileForm.processing"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-2xl font-bold uppercase tracking-widest text-[10px] shadow-lg shadow-indigo-600/20 transition-all flex items-center gap-2">
                            <Loader2 v-if="profileForm.processing" class="w-4 h-4 animate-spin" />
                            <Save v-else class="w-4 h-4" />
                            Guardar
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Update Password -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-slate-800/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-amber-100 dark:bg-amber-900/30 rounded-2xl flex items-center justify-center">
                            <Lock class="w-5 h-5 text-amber-600 dark:text-amber-400" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Actualizar Contraseña</h3>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Asegura tu cuenta con una contraseña fuerte</p>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="updatePassword" class="p-6 space-y-6">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Contraseña Actual</Label>
                        <Input v-model="passwordForm.current_password" type="password"
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                        <p v-if="passwordForm.errors.current_password" class="text-xs text-rose-500 font-medium">{{ passwordForm.errors.current_password }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nueva Contraseña</Label>
                        <Input v-model="passwordForm.password" type="password"
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                        <p v-if="passwordForm.errors.password" class="text-xs text-rose-500 font-medium">{{ passwordForm.errors.password }}</p>
                    </div>

                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Confirmar Contraseña</Label>
                        <Input v-model="passwordForm.password_confirmation" type="password"
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800/50">
                        <Button type="submit" :disabled="passwordForm.processing"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-2xl font-bold uppercase tracking-widest text-[10px] shadow-lg shadow-indigo-600/20 transition-all flex items-center gap-2">
                            <Loader2 v-if="passwordForm.processing" class="w-4 h-4 animate-spin" />
                            <Lock v-else class="w-4 h-4" />
                            Actualizar
                        </Button>
                    </div>
                </form>
            </div>

            <!-- Delete Account -->
            <div class="bg-white dark:bg-slate-900/50 border border-rose-200 dark:border-rose-900/50 rounded-3xl shadow-sm overflow-hidden">
                <div class="p-6 border-b border-rose-100 dark:border-rose-900/30">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-rose-100 dark:bg-rose-900/30 rounded-2xl flex items-center justify-center">
                            <Trash2 class="w-5 h-5 text-rose-600 dark:text-rose-400" />
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Eliminar Cuenta</h3>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Elimina permanentemente tu cuenta</p>
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <p class="text-sm text-slate-500 dark:text-slate-400 mb-6">
                        Una vez eliminada tu cuenta, todos los recursos serán eliminados permanentemente. Antes de eliminar tu cuenta, descarga cualquier dato que desees conservar.
                    </p>

                    <Button @click="showDeleteConfirm = true"
                        class="bg-rose-600 hover:bg-rose-700 text-white px-8 py-3 rounded-2xl font-bold uppercase tracking-widest text-[10px] shadow-lg shadow-rose-600/20 transition-all flex items-center gap-2">
                        <Trash2 class="w-4 h-4" />
                        Eliminar Cuenta
                    </Button>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-3xl p-8 max-w-md w-full shadow-2xl">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 bg-rose-100 dark:bg-rose-900/30 rounded-3xl flex items-center justify-center mx-auto mb-4">
                        <AlertTriangle class="w-8 h-8 text-rose-600 dark:text-rose-400" />
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white">¿Eliminar cuenta?</h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-2">
                        Esta acción es irreversible. Se eliminarán todos tus datos permanentemente.
                    </p>
                </div>

                <form @submit.prevent="deleteAccount" class="space-y-4">
                    <div class="space-y-2">
                        <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Confirma tu contraseña
                        </Label>
                        <Input v-model="deleteForm.password" type="password" placeholder="••••••••"
                            class="bg-white/50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-800 rounded-xl" />
                        <p v-if="deleteForm.errors.password" class="text-xs text-rose-500 font-medium">{{ deleteForm.errors.password }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4">
                        <Button type="button" @click="showDeleteConfirm = false"
                            variant="ghost"
                            class="rounded-2xl font-bold uppercase tracking-widest text-[10px]">
                            Cancelar
                        </Button>
                        <Button type="submit" :disabled="deleteForm.processing"
                            class="bg-rose-600 hover:bg-rose-700 text-white px-8 py-3 rounded-2xl font-bold uppercase tracking-widest text-[10px] shadow-lg shadow-rose-600/20 transition-all">
                            Eliminar Permanentemente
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
