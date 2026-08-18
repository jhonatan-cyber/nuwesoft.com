<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ArrowLeft, Save } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';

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
    is_published: props.post?.is_published ?? false,
    is_featured: props.post?.is_featured ?? false,
});

const submit = () => {
    if (props.post) {
        form.put(route('posts.update', props.post.id), {
            onSuccess: () => {},
        });
    } else {
        form.post(route('posts.store'), {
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
                    <Label>{{ t('posts.fields.content') }} (Markdown)</Label>
                    <Textarea v-model="form.content" rows="20" required class="rounded-xl font-mono text-sm" />
                    <p v-if="form.errors.content" class="text-sm text-red-500">{{ form.errors.content }}</p>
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
