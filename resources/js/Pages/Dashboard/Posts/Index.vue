<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref, computed } from 'vue';
import { 
    Plus, Search, Trash2, Eye, EyeOff, FileText, 
    ArrowLeft, Edit, Tag, ToggleLeft, ToggleRight, Upload, X, CheckSquare, Square, Clock, CalendarClock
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
import EmptyState from '@/Components/EmptyState.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { useToast } from '@/composables/useToast';

const { t } = useI18n();

const props = defineProps({
    posts: Object,
});

const showCreateDialog = ref(false);
const searchQuery = ref('');
const selectedIds = ref([]);
const categories = ['general', 'engineering', 'tutorial', 'case-study', 'news', 'opinion'];

const form = useForm({
    title: '',
    excerpt: '',
    content: '',
    category: 'general',
    cover_image: null,
    is_published: false,
    is_featured: false,
    publish_at: '',
});

const coverPreview = ref(null);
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

const createPost = () => {
    form.post(route('posts.store'), {
        forceFormData: true,
        onSuccess: () => {
            showCreateDialog.value = false;
            form.reset();
            coverPreview.value = null;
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

const toggleSelect = (id) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx > -1) selectedIds.value.splice(idx, 1);
    else selectedIds.value.push(id);
};

const selectAll = () => {
    if (selectedIds.value.length === props.posts.data.length) {
        selectedIds.value = [];
    } else {
        selectedIds.value = props.posts.data.map(p => p.id);
    }
};

const bulkPublish = () => {
    selectedIds.value.forEach(id => {
        const post = props.posts.data.find(p => p.id === id);
        if (post && !post.is_published) {
            router.patch(route('posts.update', id), { title: post.title, content: post.content, category: post.category, is_published: true });
        }
    });
    selectedIds.value = [];
};

const bulkUnpublish = () => {
    selectedIds.value.forEach(id => {
        const post = props.posts.data.find(p => p.id === id);
        if (post && post.is_published) {
            router.patch(route('posts.update', id), { title: post.title, content: post.content, category: post.category, is_published: false });
        }
    });
    selectedIds.value = [];
};

const toast = useToast();
const showBulkDeleteConfirm = ref(false);

const bulkDelete = () => {
    showBulkDeleteConfirm.value = true;
};
const confirmBulkDelete = () => {
    const count = selectedIds.value.length;
    selectedIds.value.forEach(id => {
        router.delete(route('posts.destroy', id));
    });
    selectedIds.value = [];
    showBulkDeleteConfirm.value = false;
    toast.success(`${count} posts deleted.`);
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
                            <!-- Cover Image -->
                            <div class="space-y-2">
                                <Label>{{ t('posts.fields.cover_image') || 'Cover Image' }}</Label>
                                <div v-if="coverPreview" class="relative group">
                                    <img :src="coverPreview" alt="Cover preview" class="w-full h-32 object-cover rounded-xl border-2 border-slate-200 dark:border-slate-700" />
                                    <button
                                        type="button"
                                        @click="removeCover"
                                        class="absolute top-2 right-2 p-1 bg-red-500 text-white rounded-lg opacity-0 group-hover:opacity-100 transition-opacity"
                                    >
                                        <X class="w-3 h-3" />
                                    </button>
                                </div>
                                <div v-else>
                                    <input
                                        ref="fileInput"
                                        type="file"
                                        accept="image/jpeg,image/png,image/gif,image/webp"
                                        @change="handleCoverUpload"
                                        class="hidden"
                                        id="cover-input-dialog"
                                    />
                                    <label
                                        for="cover-input-dialog"
                                        class="flex flex-col items-center justify-center w-full h-24 border-2 border-dashed border-slate-300 dark:border-slate-600 rounded-xl cursor-pointer hover:border-indigo-400 transition-colors"
                                    >
                                        <Upload class="w-6 h-6 text-slate-400 mb-1" />
                                        <span class="text-xs font-medium text-slate-500">Upload cover image</span>
                                    </label>
                                </div>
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
                                <p class="text-[10px] text-slate-400 dark:text-slate-500">
                                    Leave empty to publish immediately.
                                </p>
                                <p v-if="form.errors.publish_at" class="text-sm text-red-500">{{ form.errors.publish_at }}</p>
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
            <!-- Search & Bulk Actions -->
            <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center justify-between">
                <form @submit.prevent="applySearch" class="relative max-w-md">
                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                    <Input v-model="searchQuery" :placeholder="t('posts.search_placeholder')" class="pl-10 rounded-xl" />
                </form>
                <div v-if="selectedIds.length > 0" class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-500">{{ selectedIds.length }} selected</span>
                    <Button variant="outline" size="sm" @click="bulkPublish" class="rounded-xl text-xs">
                        <Eye class="w-3 h-3 mr-1" /> Publish
                    </Button>
                    <Button variant="outline" size="sm" @click="bulkUnpublish" class="rounded-xl text-xs">
                        <EyeOff class="w-3 h-3 mr-1" /> Unpublish
                    </Button>
                    <Button variant="destructive" size="sm" @click="bulkDelete" class="rounded-xl text-xs">
                        <Trash2 class="w-3 h-3 mr-1" /> Delete
                    </Button>
                </div>
            </div>

            <!-- Posts Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div
                    v-for="post in posts.data"
                    :key="post.id"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 hover:shadow-xl transition-all group"
                >
                    <!-- Cover Image -->
                    <div v-if="post.cover_image" class="mb-4 -mx-6 -mt-6">
                        <img :src="post.cover_image" :alt="post.title" class="w-full h-32 object-cover" />
                    </div>

                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button @click="toggleSelect(post.id)" class="shrink-0">
                                <CheckSquare v-if="selectedIds.includes(post.id)" class="w-4 h-4 text-indigo-600" />
                                <Square v-else class="w-4 h-4 text-slate-300" />
                            </button>
                            <span class="px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-[10px] font-bold uppercase rounded-lg">
                                {{ post.category }}
                            </span>
                            <span v-if="post.is_featured" class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 text-[10px] font-bold uppercase rounded-lg">
                                ★ {{ t('posts.featured') }}
                            </span>
                            <span v-if="post.publish_at && post.is_published" class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 text-[10px] font-bold uppercase rounded-lg flex items-center gap-1">
                                <Clock class="w-3 h-3" /> Scheduled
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
            <EmptyState
                v-if="posts.data.length === 0"
                :icon="FileText"
                :title="t('posts.empty')"
                description="Write your first blog post to share knowledge with your audience."
                :action-text="t('posts.create')"
                :action-handler="() => showCreateDialog = true"
                color="indigo"
            >
                <template #hint>Content is king — start writing today</template>
            </EmptyState>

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

        <ConfirmDialog
            :open="showBulkDeleteConfirm"
            @update:open="showBulkDeleteConfirm = $event"
            :title="`Delete ${selectedIds.length} posts?`"
            description="This action cannot be undone. All selected posts will be permanently removed."
            :confirm-text="t('actions.delete')"
            :cancel-text="t('technologies.modals.cancel')"
            variant="danger"
            @confirm="confirmBulkDelete"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
