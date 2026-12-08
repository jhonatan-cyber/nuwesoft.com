<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ArrowLeft, Save, Upload, X, Image as ImageIcon, CalendarClock } from 'lucide-vue-next';
import { ref } from 'vue';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import TipTapEditor from '@/Components/TipTapEditor.vue';

const { t } = useI18n();

const props = defineProps({
    post: Object,
});

const categories = ['general', 'engineering', 'tutorial', 'case-study', 'news', 'opinion'];

const form = useForm({
    title: props.post?.title ?? '',
    excerpt: props.post?.excerpt ?? '',
    content: props.post?.content ?? '',
    category: props.post?.category ?? 'general',
    cover_image: null,
    is_published: props.post?.is_published ?? false,
    is_featured: props.post?.is_featured ?? false,
    publish_at: props.post?.publish_at ? props.post.publish_at.substring(0, 16) : '',
});

const coverPreview = ref(props.post?.cover_image || null);
const fileInput = ref(null);

const handleCoverUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        form.cover_image = file;
        coverPreview.value = URL.createObjectURL(file);
    }
};

const removeCover = () => {
    form.cover_image = null;
    coverPreview.value = null;
    if (fileInput.value) fileInput.value.value = '';
};

const submit = () => {
    if (props.post) {
        form.post(route('posts.update', props.post.id), {
            _method: 'put',
            forceFormData: true,
            onSuccess: () => {},
        });
    } else {
        form.post(route('posts.store'), {
            forceFormData: true,
            onSuccess: () => {},
        });
    }
};
</script>

<template>
    <Head :title="post ? t('posts.edit') : t('posts.create')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('posts.index')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <h2 class="text-2xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                    {{ post ? t('posts.edit') : t('posts.create') }}
                </h2>
            </div>
        </template>

        <form @submit.prevent="submit" class="max-w-4xl space-y-6">
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8 space-y-6">
                <div class="space-y-2">
                    <Label>{{ t('posts.fields.title') }}</Label>
                    <Input v-model="form.title" required class="rounded-xl text-lg" />
                    <p v-if="form.errors.title" class="text-sm text-red-500">{{ form.errors.title }}</p>
                </div>

                <div class="space-y-2">
                    <Label>{{ t('posts.fields.excerpt') }}</Label>
                    <Textarea v-model="form.excerpt" rows="2" class="rounded-xl" placeholder="Brief summary of the post..." />
                </div>

                <div class="space-y-2">
                    <Label>{{ t('posts.fields.content') }}</Label>
                    <TipTapEditor v-model="form.content" :auto-save="true" :auto-save-key="post ? `post-draft-${post.id}` : 'post-draft-new'" placeholder="Start writing your blog post..." />
                    <p v-if="form.errors.content" class="text-sm text-red-500">{{ form.errors.content }}</p>
                </div>

                <!-- Cover Image -->
                <div class="space-y-2">
                    <Label>{{ t('posts.fields.cover_image') || 'Cover Image' }}</Label>
                    <div v-if="coverPreview" class="relative group">
                        <img :src="coverPreview" alt="Cover preview" class="w-full h-48 object-cover rounded-xl border-2 border-slate-200 dark:border-slate-700" />
                        <button
                            type="button"
                            @click="removeCover"
                            class="absolute top-2 right-2 p-1.5 bg-red-500 text-white rounded-lg opacity-0 group-hover:opacity-100 transition-opacity hover:bg-red-600"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                    <div v-else>
                        <input
                            ref="fileInput"
                            type="file"
                            accept="image/jpeg,image/png,image/gif,image/webp"
                            @change="handleCoverUpload"
                            class="hidden"
                            id="cover-image-input"
                        />
                        <label
                            for="cover-image-input"
                            class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-xl cursor-pointer hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors bg-slate-50 dark:bg-slate-800/30"
                        >
                            <Upload class="w-8 h-8 text-slate-400 mb-2" />
                            <span class="text-sm font-medium text-slate-500">Click to upload cover image</span>
                            <span class="text-xs text-slate-400 mt-1">JPEG, PNG, GIF, WebP • Max 5MB</span>
                        </label>
                    </div>
                    <p v-if="form.errors.cover_image" class="text-sm text-red-500">{{ form.errors.cover_image }}</p>
                </div>

                <!-- Schedule for later -->
                <div class="space-y-2">
                    <div class="flex items-center gap-2">
                        <CalendarClock class="w-4 h-4 text-indigo-500" />
                        <Label>{{ t('posts.fields.publish_at') || 'Schedule for later' }}</Label>
                    </div>
                    <Input
                        v-model="form.publish_at"
                        type="datetime-local"
                        :min="new Date().toISOString().slice(0, 16)"
                        class="rounded-xl"
                    />
                    <p class="text-xs text-slate-400 dark:text-slate-500">
                        Leave empty to publish immediately. Set a date to schedule.
                    </p>
                    <p v-if="form.errors.publish_at" class="text-sm text-red-500">{{ form.errors.publish_at }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="space-y-2">
                        <Label>{{ t('posts.fields.category') }}</Label>
                        <select v-model="form.category" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/50 dark:bg-slate-900/50 px-3 text-sm">
                            <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-3 pt-6">
                        <Switch :checked="form.is_published" @update:checked="form.is_published = $event" />
                        <Label class="text-sm">{{ t('posts.fields.published') }}</Label>
                    </div>
                    <div class="flex items-center gap-3 pt-6">
                        <Switch :checked="form.is_featured" @update:checked="form.is_featured = $event" />
                        <Label class="text-sm">{{ t('posts.fields.featured') }}</Label>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <Link :href="route('posts.index')">
                    <Button type="button" variant="outline" class="rounded-xl">{{ t('dashboard_panel.projects.actions.cancel') }}</Button>
                </Link>
                <Button type="submit" :disabled="form.processing" class="bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-lg shadow-indigo-600/20 flex items-center gap-2">
                    <Save class="w-4 h-4" />
                    {{ form.processing ? t('dashboard_panel.projects.actions.saving') : t('technologies.modals.save') }}
                </Button>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
