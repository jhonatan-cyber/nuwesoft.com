<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import { 
    Plus, Search, Trash2, Eye, EyeOff, FileText, 
    ArrowLeft, Edit, Tag, ToggleLeft, ToggleRight
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { useForm } from '@inertiajs/vue3';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/Components/ui/dialog';
import { Label } from '@/Components/ui/label';
import { Textarea } from '@/Components/ui/textarea';
import { Switch } from '@/Components/ui/switch';

const { t } = useI18n();

const props = defineProps({
    posts: Object,
});

const showCreateDialog = ref(false);
const searchQuery = ref('');
const categories = ['general', 'engineering', 'tutorial', 'case-study', 'news', 'opinion'];

const form = useForm({
    title: '',
    excerpt: '',
    content: '',
    category: 'general',
    is_published: false,
    is_featured: false,
});

const createPost = () => {
    form.post(route('posts.store'), {
        onSuccess: () => {
            showCreateDialog.value = false;
            form.reset();
        }
    });
};

const deletePost = (id) => {
    router.delete(route('posts.destroy', id));
};

const togglePublished = (post) => {
    router.patch(route('posts.update', post.id), {
        title: post.title,
        content: post.content,
        category: post.category,
        is_published: !post.is_published,
    });
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};

const applySearch = () => {
    router.get(route('posts.index'), { search: searchQuery.value }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head :title="t('posts.title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <ArrowLeft class="w-4 h-4" />
                        </Link>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            {{ t('posts.title') }}
                        </h2>
                    </div>
                </div>
                <Dialog v-model:open="showCreateDialog">
                    <DialogTrigger as-child>
                        <Button class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-600/20">
                            <Plus class="w-4 h-4 mr-2" /> {{ t('posts.create') }}
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
                        <DialogHeader>
                            <DialogTitle class="text-xl font-bold uppercase">{{ t('posts.create') }}</DialogTitle>
                            <DialogDescription>{{ t('posts.create_desc') }}</DialogDescription>
                        </DialogHeader>
                        <form @submit.prevent="createPost" class="space-y-4 mt-4">
                            <div class="space-y-2">
                                <Label>{{ t('posts.fields.title') }}</Label>
                                <Input v-model="form.title" required class="rounded-xl" />
                                <p v-if="form.errors.title" class="text-sm text-red-500">{{ form.errors.title }}</p>
                            </div>
                            <div class="space-y-2">
                                <Label>{{ t('posts.fields.excerpt') }}</Label>
                                <Textarea v-model="form.excerpt" rows="2" class="rounded-xl" />
                            </div>
                            <div class="space-y-2">
                                <Label>{{ t('posts.fields.content') }}</Label>
                                <Textarea v-model="form.content" rows="10" required class="rounded-xl font-mono text-sm" placeholder="Write in Markdown..." />
                                <p v-if="form.errors.content" class="text-sm text-red-500">{{ form.errors.content }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>{{ t('posts.fields.category') }}</Label>
                                    <select v-model="form.category" class="w-full h-10 rounded-xl border border-slate-200 dark:border-slate-800 bg-white/50 dark:bg-slate-900/50 px-3 text-sm">
                                        <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
                                    </select>
                                </div>
                                <div class="space-y-4 pt-6">
                                    <div class="flex items-center gap-3">
                                        <Switch :checked="form.is_published" @update:checked="form.is_published = $event" />
                                        <Label class="text-sm">{{ t('posts.fields.published') }}</Label>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <Switch :checked="form.is_featured" @update:checked="form.is_featured = $event" />
                                        <Label class="text-sm">{{ t('posts.fields.featured') }}</Label>
                                    </div>
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 pt-4">
                                <Button type="button" variant="outline" @click="showCreateDialog = false" class="rounded-xl">{{ t('technologies.modals.cancel') }}</Button>
                                <Button type="submit" :disabled="form.processing" class="bg-indigo-600 hover:bg-indigo-700 rounded-xl">{{ t('technologies.modals.save') }}</Button>
                            </div>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Search -->
            <form @submit.prevent="applySearch" class="relative max-w-md">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                <Input v-model="searchQuery" :placeholder="t('posts.search_placeholder')" class="pl-10 rounded-xl" />
            </form>

            <!-- Posts Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div
                    v-for="post in posts.data"
                    :key="post.id"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 hover:shadow-xl transition-all group"
                >
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-[10px] font-bold uppercase rounded-lg">
                                {{ post.category }}
                            </span>
                            <span v-if="post.is_featured" class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 text-[10px] font-bold uppercase rounded-lg">
                                ★ {{ t('posts.featured') }}
                            </span>
                        </div>
                        <Button variant="ghost" size="sm" @click="togglePublished(post)" class="rounded-xl">
                            <Eye v-if="post.is_published" class="w-4 h-4 text-emerald-500" />
                            <EyeOff v-else class="w-4 h-4 text-slate-400" />
                        </Button>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-2 line-clamp-2">{{ post.title }}</h3>
                    <p class="text-xs text-slate-500 mb-4 line-clamp-3">{{ post.excerpt || post.content?.substring(0, 150) }}</p>
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-800">
                        <span class="text-[10px] text-slate-400">{{ formatDate(post.created_at) }}</span>
                        <div class="flex items-center gap-1">
                            <Link :href="route('posts.edit', post.id)" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                                <Edit class="w-3.5 h-3.5 text-slate-500" />
                            </Link>
                            <Dialog>
                                <DialogTrigger as-child>
                                    <button class="p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors">
                                        <Trash2 class="w-3.5 h-3.5 text-rose-500" />
                                    </button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>{{ t('actions.confirm_delete') }}</DialogTitle>
                                    </DialogHeader>
                                    <DialogFooter>
                                        <Button variant="outline">{{ t('technologies.modals.cancel') }}</Button>
                                        <Button @click="deletePost(post.id)" class="bg-rose-600">{{ t('actions.delete') }}</Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="posts.data.length === 0" class="text-center py-20">
                <FileText class="w-12 h-12 text-slate-300 mx-auto mb-4" />
                <p class="text-sm font-bold text-slate-400 uppercase tracking-widest">{{ t('posts.empty') }}</p>
            </div>

            <!-- Pagination -->
            <div v-if="posts.last_page > 1" class="flex items-center justify-center gap-2 pt-6">
                <Button
                    v-for="page in posts.last_page"
                    :key="page"
                    @click="router.get(route('posts.index', { page }))"
                    :class="[
                        'w-8 h-8 rounded-lg text-xs font-bold transition-all',
                        page === posts.current_page ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'
                    ]"
                >
                    {{ page }}
                </Button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
