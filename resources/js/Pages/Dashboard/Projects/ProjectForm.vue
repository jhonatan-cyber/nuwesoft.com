<script setup>
import { ref, onMounted } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { Save, X, Upload, XCircle, Image as ImageIcon, Camera, Loader2, Plus, Trash2, Globe } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import { capitalizeWords, capitalizeFirstLetter } from '@/utils/text';

const props = defineProps({
    project: Object,
    technologies: Array,
    onSuccess: Function
});

const { t } = useI18n();

const existingImages = ref(props.project?.images || []);
const newImages = ref([]);
const removeImageIds = ref([]);
const selectedTechnologies = ref(props.project?.technologies?.map(t => t.id) || []);
const capturingScreenshot = ref(false);
const showScreenshotDialog = ref(false);
const useAuth = ref(false);

// Auth state for protected systems
const screenshotAuth = ref({
    loginUrl: '',
    username: '',
    password: '',
    usernameSelector: '',
    passwordSelector: '',
    submitSelector: '',
});

// Multi-page screenshot state
const screenshotPages = ref([
    { url: props.project?.project_url || '', name: 'home' },
]);

const form = useForm({
    name: props.project?.name ?? '',
    category: props.project?.category ?? 'web',
    desc: props.project?.desc ?? '',
    icon: props.project?.icon ?? 'Briefcase',
    project_url: props.project?.project_url ?? '',
    is_active: props.project?.is_active ?? true,
});

const handleImagesChange = (event) => {
    const files = Array.from(event.target.files);
    if (files.length) {
        newImages.value = [...newImages.value, ...files];
    }
};

const removeExistingImage = (imageId) => {
    removeImageIds.value.push(imageId);
    existingImages.value = existingImages.value.filter(img => img.id !== imageId);
};

const removeNewImage = (index) => {
    newImages.value.splice(index, 1);
};

// ── Multi-page screenshot ──

const addScreenshotPage = () => {
    const baseUrl = form.project_url || screenshotPages.value[0]?.url || '';
    const baseOrigin = baseUrl ? new URL(baseUrl).origin : '';
    screenshotPages.value.push({ url: baseOrigin, name: '' });
};

const removeScreenshotPage = (index) => {
    screenshotPages.value.splice(index, 1);
};

const quickAddCommonPages = () => {
    const baseUrl = form.project_url || screenshotPages.value[0]?.url || '';
    if (!baseUrl) return;

    try {
        const origin = new URL(baseUrl).origin;
        const commonPaths = [
            { path: '/', name: 'home' },
            { path: '/about', name: 'about' },
            { path: '/services', name: 'services' },
            { path: '/contact', name: 'contact' },
            { path: '/blog', name: 'blog' },
        ];

        // Only add pages that don't already exist
        const existingUrls = new Set(screenshotPages.value.map(p => p.url));
        for (const { path, name } of commonPaths) {
            const url = origin + path;
            if (!existingUrls.has(url)) {
                screenshotPages.value.push({ url, name });
                existingUrls.add(url);
            }
        }
    } catch {
        // Invalid URL — ignore
    }
};

const captureScreenshot = () => {
    if (!props.project?.id) return;

    // Filter out empty URLs
    const validPages = screenshotPages.value.filter(p => p.url && p.url.trim());
    if (validPages.length === 0) return;

    capturingScreenshot.value = true;
    showScreenshotDialog.value = false;

    const payload = { pages: validPages };

    // Include auth if enabled and filled
    if (useAuth.value && screenshotAuth.value.loginUrl && screenshotAuth.value.username && screenshotAuth.value.password) {
        payload.auth = { ...screenshotAuth.value };
        // Remove empty selectors (use defaults)
        if (!payload.auth.usernameSelector) delete payload.auth.usernameSelector;
        if (!payload.auth.passwordSelector) delete payload.auth.passwordSelector;
        if (!payload.auth.submitSelector) delete payload.auth.submitSelector;
    }

    router.post(route('projects.screenshot', props.project.id), payload, {
        preserveScroll: true,
        onFinish: () => {
            capturingScreenshot.value = false;
        },
    });
};

const captureSingleScreenshot = () => {
    if (!props.project?.id || !props.project?.project_url) return;
    capturingScreenshot.value = true;
    router.post(route('projects.screenshot', props.project.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            capturingScreenshot.value = false;
        },
    });
};

const getPreviewUrl = (file) => URL.createObjectURL(file);

const submit = () => {
    const data = {
        ...form.data(),
        technologies: selectedTechnologies.value,
        _method: props.project ? 'put' : 'post',
    };

    const url = props.project
        ? route('projects.update', props.project.id)
        : route('projects.store');

    const submitForm = useForm(data);

    submitForm.post(url, {
        forceFormData: true,
        onSuccess: () => {
            if (props.onSuccess) props.onSuccess();
        },
    });
};
</script>

<template>
    <form @submit.prevent="submit" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div>
                    <Label for="name" class="dark:text-slate-200">{{ t('dashboard_panel.projects.fields.name') }}</Label>
                    <Input id="name" v-model="form.name" @blur="form.name = capitalizeWords(form.name)" class="mt-1 bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-800 focus:border-blue-500 rounded-xl transition-colors" />
                    <div v-if="form.errors.name" class="text-sm text-red-500">{{ form.errors.name }}</div>
                </div>

                <div>
                    <Label for="category" class="dark:text-slate-200">{{ t('dashboard_panel.projects.fields.category') }}</Label>
                    <select id="category" v-model="form.category" class="mt-1 w-full border border-gray-200 dark:border-slate-800 bg-white/50 dark:bg-slate-900/50 rounded-xl px-3 py-2 text-sm focus:border-blue-500 focus:outline-none transition-colors">
                        <option value="web">Web</option>
                        <option value="mobile">Mobile</option>
                        <option value="cloud">Cloud</option>
                        <option value="automation">Automatización</option>
                    </select>
                </div>

                <div>
                    <Label for="project_url" class="dark:text-slate-200">{{ t('dashboard_panel.projects.fields.url') }}</Label>
                    <Input id="project_url" v-model="form.project_url" placeholder="https://..." class="mt-1 bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-800 focus:border-blue-500 rounded-xl transition-colors" />
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <Label for="desc" class="dark:text-slate-200">{{ t('dashboard_panel.projects.fields.description') }}</Label>
                    <Textarea id="desc" v-model="form.desc" @blur="form.desc = capitalizeFirstLetter(form.desc)" rows="4" class="bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-800 focus:border-blue-500 rounded-xl transition-colors" />
                    <div v-if="form.errors.desc" class="text-sm text-red-500">{{ form.errors.desc }}</div>
                </div>

                <div class="flex items-center space-x-2 pt-4">
                    <Switch id="is_active" v-model="form.is_active" />
                    <Label for="is_active" class="dark:text-slate-200">{{ t('dashboard_panel.projects.fields.active') }}</Label>
                </div>
            </div>
        </div>

        <div class="space-y-4 pt-4 border-t border-gray-100 dark:border-slate-800">
            <div class="flex items-center justify-between">
                <Label class="text-lg font-semibold flex items-center gap-2 dark:text-slate-100">
                    <ImageIcon class="w-5 h-5 text-blue-500" />
                    {{ t('dashboard_panel.projects.fields.images') }}
                </Label>

                <!-- Screenshot Buttons -->
                <div v-if="props.project?.project_url" class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        :disabled="capturingScreenshot"
                        @click="captureSingleScreenshot"
                        class="flex items-center gap-2 border-dashed border-green-300 dark:border-green-700 text-green-700 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20"
                    >
                        <Loader2 v-if="capturingScreenshot" class="w-4 h-4 animate-spin" />
                        <Camera v-else class="w-4 h-4" />
                        {{ capturingScreenshot ? 'Capturando...' : 'Screenshot' }}
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="showScreenshotDialog = true"
                        class="flex items-center gap-2 border-dashed border-blue-300 dark:border-blue-700 text-blue-700 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20"
                    >
                        <Globe class="w-4 h-4" />
                        Multi-página
                    </Button>
                </div>
            </div>
            
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <!-- Existing Images -->
                <div v-for="image in existingImages" :key="image.id" class="relative group aspect-video rounded-xl overflow-hidden border border-gray-200 dark:border-slate-800 bg-gray-50 dark:bg-slate-900">
                    <img :src="image.url" class="w-full h-full object-cover" />
                    <button type="button" @click="removeExistingImage(image.id)" class="absolute top-1 right-1 p-1 bg-red-500 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 focus-visible:opacity-100">
                        <XCircle class="w-4 h-4" />
                    </button>
                </div>

                <!-- New Images Previews -->
                <div v-for="(file, index) in newImages" :key="index" class="relative group aspect-video rounded-xl overflow-hidden border border-blue-200 dark:border-blue-900/30 bg-blue-50 dark:bg-blue-900/20">
                    <img :src="getPreviewUrl(file)" class="w-full h-full object-cover" />
                    <button type="button" @click="removeNewImage(index)" class="absolute top-1 right-1 p-1 bg-red-500 text-white rounded-full opacity-0 group-hover:opacity-100 transition-opacity focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 focus-visible:opacity-100">
                        <XCircle class="w-4 h-4" />
                    </button>
                </div>

                <!-- Upload Button -->
                <label class="flex flex-col items-center justify-center aspect-video rounded-xl border-2 border-dashed border-gray-300 dark:border-slate-700 hover:border-blue-500 dark:hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all cursor-pointer group">
                    <Upload class="w-6 h-6 text-gray-400 group-hover:text-blue-500 dark:group-hover:text-blue-400" />
                    <span class="text-xs text-gray-500 dark:text-slate-400 mt-2 group-hover:text-blue-600 dark:group-hover:text-blue-300">{{ t('dashboard_panel.projects.actions.upload') }}</span>
                    <input type="file" multiple accept="image/*" class="hidden" @change="handleImagesChange" />
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-6 border-t border-gray-100 dark:border-slate-800">
            <Button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white px-8 rounded-xl shadow-lg shadow-blue-200 dark:shadow-blue-900/20 transition-all flex items-center gap-2">
                <Save class="w-4 h-4" />
                {{ form.processing ? t('dashboard_panel.projects.actions.saving') : t('dashboard_panel.projects.actions.save') }}
            </Button>
        </div>
    </form>

    <!-- Multi-page Screenshot Dialog -->
    <Teleport to="body">
        <div v-if="showScreenshotDialog" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm" @click.self="showScreenshotDialog = false">
            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 rounded-2xl shadow-2xl w-full max-w-2xl mx-4 max-h-[80vh] overflow-hidden flex flex-col">
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                            <Globe class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 dark:text-white">Capturar múltiples páginas</h3>
                            <p class="text-xs text-gray-500 dark:text-slate-400">Captura screenshots de las diferentes secciones del sitio</p>
                        </div>
                    </div>
                    <button @click="showScreenshotDialog = false" class="p-1 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-lg transition-colors">
                        <X class="w-5 h-5 text-gray-400" />
                    </button>
                </div>

                <!-- Pages List -->
                <div class="flex-1 overflow-y-auto px-6 py-4 space-y-3">
                    <div v-for="(page, index) in screenshotPages" :key="index" class="flex items-center gap-3 group">
                        <span class="text-xs font-mono text-gray-400 w-6 text-right">{{ index + 1 }}</span>
                        <Input
                            v-model="page.name"
                            placeholder="Nombre (home, about...)"
                            class="w-32 text-xs bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700"
                        />
                        <Input
                            v-model="page.url"
                            placeholder="https://example.com/page"
                            class="flex-1 text-xs bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700"
                        />
                        <button
                            v-if="screenshotPages.length > 1"
                            @click="removeScreenshotPage(index)"
                            class="p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors opacity-0 group-hover:opacity-100"
                        >
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Auth Section -->
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 mb-3">
                        <Switch id="use-auth" v-model="useAuth" />
                        <Label for="use-auth" class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-slate-400 cursor-pointer">
                            🔒 Requiere login (sistema protegido)
                        </Label>
                    </div>

                    <div v-if="useAuth" class="space-y-3 pl-4 border-l-2 border-blue-200 dark:border-blue-800">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <Label class="text-[10px] uppercase tracking-wider text-gray-400">URL de Login</Label>
                                <Input v-model="screenshotAuth.loginUrl" placeholder="https://app.example.com/login" class="mt-1 text-xs bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                            </div>
                            <div>
                                <Label class="text-[10px] uppercase tracking-wider text-gray-400">Usuario / Email</Label>
                                <Input v-model="screenshotAuth.username" placeholder="admin@example.com" class="mt-1 text-xs bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                            </div>
                        </div>
                        <div>
                            <Label class="text-[10px] uppercase tracking-wider text-gray-400">Contraseña</Label>
                            <Input v-model="screenshotAuth.password" type="password" placeholder="••••••••" class="mt-1 text-xs bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                        </div>
                        <details class="text-[10px] text-gray-400">
                            <summary class="cursor-pointer hover:text-gray-600 dark:hover:text-gray-300">Selectores CSS personalizados (opcional)</summary>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 mt-2">
                                <Input v-model="screenshotAuth.usernameSelector" placeholder="input[name=email]" class="text-[10px] bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                                <Input v-model="screenshotAuth.passwordSelector" placeholder="input[name=password]" class="text-[10px] bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                                <Input v-model="screenshotAuth.submitSelector" placeholder="button[type=submit]" class="text-[10px] bg-white/50 dark:bg-slate-900/50 border-gray-200 dark:border-slate-700" />
                            </div>
                        </details>
                        <p class="text-[10px] text-amber-500 dark:text-amber-400">
                            ⚠️ Las credenciales se usan solo para esta captura y no se almacenan.
                        </p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100 dark:border-slate-800 bg-gray-50 dark:bg-slate-900/50">
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="ghost" size="sm" @click="addScreenshotPage" class="flex items-center gap-1.5 text-xs">
                            <Plus class="w-4 h-4" />
                            Agregar página
                        </Button>
                        <Button type="button" variant="ghost" size="sm" @click="quickAddCommonPages" class="flex items-center gap-1.5 text-xs text-blue-600 dark:text-blue-400">
                            <Globe class="w-4 h-4" />
                            + Comunes (home, about, services...)
                        </Button>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button type="button" variant="ghost" size="sm" @click="showScreenshotDialog = false">
                            Cancelar
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :disabled="capturingScreenshot || screenshotPages.filter(p => p.url).length === 0"
                            @click="captureScreenshot"
                            class="bg-green-600 hover:bg-green-700 text-white flex items-center gap-2"
                        >
                            <Loader2 v-if="capturingScreenshot" class="w-4 h-4 animate-spin" />
                            <Camera v-else class="w-4 h-4" />
                            {{ capturingScreenshot ? 'Capturando...' : `Capturar ${screenshotPages.filter(p => p.url).length} página(s)` }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>
