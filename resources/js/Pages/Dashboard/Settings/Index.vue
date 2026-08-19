<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    Settings, Save, Loader2, Link2, Globe, Mail, FileText, 
    Facebook, Twitter, Linkedin, Github, Youtube, CheckCircle 
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';

const props = defineProps({ settings: Object });

const { t } = useI18n();

const form = useForm({
    site_name: props.settings.site_name || '',
    site_tagline: props.settings.site_tagline || '',
    site_email: props.settings.site_email || '',
    site_description: props.settings.site_description || '',
    social_facebook: props.settings.social_facebook || '',
    social_x: props.settings.social_x || '',
    social_tiktok: props.settings.social_tiktok || '',
    social_linkedin: props.settings.social_linkedin || '',
    social_github: props.settings.social_github || '',
    social_youtube: props.settings.social_youtube || '',
});

const siteFields = [
    { key: 'site_name', label: 'Nombre del Sitio', icon: Globe, placeholder: 'NUWESOFT Engineering' },
    { key: 'site_tagline', label: 'Tagline', icon: FileText, placeholder: 'Ingeniería de software de nueva generación' },
    { key: 'site_email', label: 'Email de Contacto', icon: Mail, placeholder: 'hello@nuwesoft.com', type: 'email' },
];

const socialFields = [
    { key: 'social_facebook', label: 'Facebook', icon: Facebook, color: 'text-blue-600', bg: 'bg-blue-50 dark:bg-blue-900/30', placeholder: 'https://facebook.com/tu-pagina' },
    { key: 'social_x', label: 'X (Twitter)', icon: Twitter, color: 'text-sky-500', bg: 'bg-sky-50 dark:bg-sky-900/30', placeholder: 'https://x.com/tu-usuario' },
    { key: 'social_tiktok', label: 'TikTok', icon: null, color: 'text-pink-600', bg: 'bg-pink-50 dark:bg-pink-900/30', placeholder: 'https://tiktok.com/@tu-usuario', svg: true },
    { key: 'social_linkedin', label: 'LinkedIn', icon: Linkedin, color: 'text-blue-700', bg: 'bg-blue-50 dark:bg-blue-900/30', placeholder: 'https://linkedin.com/in/tu-perfil' },
    { key: 'social_github', label: 'GitHub', icon: Github, color: 'text-slate-700 dark:text-slate-300', bg: 'bg-slate-100 dark:bg-slate-800', placeholder: 'https://github.com/tu-usuario' },
    { key: 'social_youtube', label: 'YouTube', icon: Youtube, color: 'text-red-600', bg: 'bg-red-50 dark:bg-red-900/30', placeholder: 'https://youtube.com/@tu-canal' },
];

const submit = () => {
    form.patch(route('settings.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Configuración" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        Configuración
                    </h2>
                    <div class="flex items-center gap-3">
                        <div class="h-0.5 w-8 bg-indigo-500 rounded-full"></div>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">
                            Sitio, redes sociales y enlaces
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-8 max-w-3xl">
            <!-- Success Banner -->
            <div v-if="$page.props.flash?.success" 
                class="flex items-center gap-4 p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800">
                <CheckCircle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <p class="text-sm font-bold text-emerald-700 dark:text-emerald-300">{{ $page.props.flash.success }}</p>
            </div>

            <form @submit.prevent="submit" class="space-y-8">
                <!-- Site Config Card -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 dark:border-slate-800/50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/30 rounded-2xl flex items-center justify-center">
                                <Globe class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Información del Sitio</h3>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Nombre, tagline y contacto</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">
                        <div v-for="field in siteFields" :key="field.key"
                            class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800/50">
                            <div class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl flex items-center justify-center shrink-0 mt-1">
                                <component :is="field.icon" class="w-5 h-5 text-indigo-500" />
                            </div>
                            <div class="flex-1 space-y-1.5">
                                <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ field.label }}
                                </Label>
                                <Input 
                                    v-model="form[field.key]"
                                    :type="field.type || 'text'"
                                    :placeholder="field.placeholder"
                                    class="bg-white dark:bg-slate-950 border-slate-200 dark:border-slate-800 rounded-xl font-mono text-sm"
                                />
                                <p v-if="form.errors[field.key]" class="text-xs text-rose-500 font-bold">{{ form.errors[field.key] }}</p>
                            </div>
                        </div>

                        <!-- Site Description -->
                        <div class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800/50">
                            <div class="w-10 h-10 bg-indigo-50 dark:bg-indigo-900/20 rounded-xl flex items-center justify-center shrink-0 mt-1">
                                <FileText class="w-5 h-5 text-indigo-500" />
                            </div>
                            <div class="flex-1 space-y-1.5">
                                <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Descripción del Sitio (SEO)
                                </Label>
                                <Textarea 
                                    v-model="form.site_description"
                                    rows="3"
                                    placeholder="Desarrollo fullstack, cloud, automatización y frontend premium."
                                    class="bg-white dark:bg-slate-950 border-slate-200 dark:border-slate-800 rounded-xl text-sm resize-none"
                                />
                                <p v-if="form.errors.site_description" class="text-xs text-rose-500 font-bold">{{ form.errors.site_description }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Social Links Card -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-sm overflow-hidden">
                    <div class="p-6 border-b border-slate-100 dark:border-slate-800/50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-pink-100 dark:bg-pink-900/30 rounded-2xl flex items-center justify-center">
                                <Link2 class="w-5 h-5 text-pink-600 dark:text-pink-400" />
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Redes Sociales</h3>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                                    Deja vacío para ocultar
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">
                        <div v-for="field in socialFields" :key="field.key"
                            class="flex items-start gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800/50">
                            <div :class="[field.bg, 'w-10 h-10 rounded-xl flex items-center justify-center shrink-0 mt-1']">
                                <svg v-if="field.svg" viewBox="0 0 24 24" :class="['w-5 h-5 fill-current', field.color]"><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.65h-3.2v12.43a2.88 2.88 0 1 1-2-2.75V8.47a6.08 6.08 0 1 0 5.2 6v-6.3a8.03 8.03 0 0 0 4.77 1.58V6.69Z" /></svg>
                                <svg v-else-if="field.key === 'social_x'" viewBox="0 0 24 24" :class="['w-5 h-5 fill-current', field.color]"><path d="M18.9 2H22l-6.77 7.74L23.2 22h-6.24l-4.89-7.4L5.6 22H2.5l7.24-8.27L1.8 2h6.4l4.42 6.76L18.9 2Zm-1.09 18h1.72L7.26 3.9H5.41L17.81 20Z" /></svg>
                                <component v-else-if="field.icon" :is="field.icon" :class="['w-5 h-5', field.color]" />
                            </div>
                            <div class="flex-1 space-y-1.5">
                                <Label class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    {{ field.label }}
                                </Label>
                                <Input 
                                    v-model="form[field.key]"
                                    :placeholder="field.placeholder"
                                    class="bg-white dark:bg-slate-950 border-slate-200 dark:border-slate-800 rounded-xl font-mono text-sm"
                                />
                                <p v-if="form.errors[field.key]" class="text-xs text-rose-500 font-bold">{{ form.errors[field.key] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-end">
                    <Button type="submit" :disabled="form.processing"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-2xl font-bold uppercase tracking-widest text-[10px] shadow-lg shadow-indigo-600/20 transition-all flex items-center gap-2">
                        <Loader2 v-if="form.processing" class="w-4 h-4 animate-spin" />
                        <Save v-else class="w-4 h-4" />
                        Guardar Configuración
                    </Button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
