<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import { 
    Plus, Trash2, ArrowLeft, Star, GripVertical,
    ToggleLeft, ToggleRight
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Textarea } from '@/Components/ui/textarea';
import { Label } from '@/Components/ui/label';
import { Switch } from '@/Components/ui/switch';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/Components/ui/dialog';

import EmptyState from '@/Components/EmptyState.vue';

const { t } = useI18n();

const props = defineProps({
    testimonials: Object,
});

const showCreateDialog = ref(false);

const form = useForm({
    author_name: '',
    author_role: '',
    author_company: '',
    content: '',
    rating: 5,
    is_active: true,
});

const createTestimonial = () => {
    form.post(route('testimonials.store'), {
        onSuccess: () => {
            showCreateDialog.value = false;
            form.reset();
        }
    });
};

const deleteTestimonial = (id) => {
    router.delete(route('testimonials.destroy', id));
};

const toggleActive = (testimonial) => {
    router.patch(route('testimonials.update', testimonial.id), {
        ...testimonial,
        is_active: !testimonial.is_active,
    });
};
</script>

<template>
    <Head :title="t('testimonials.title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <ArrowLeft class="w-4 h-4" />
                        </Link>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            {{ t('testimonials.title') }}
                        </h2>
                    </div>
                </div>
                <Dialog v-model:open="showCreateDialog">
                    <DialogTrigger as-child>
                        <Button class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-lg shadow-indigo-600/20">
                            <Plus class="w-4 h-4 mr-2" /> {{ t('testimonials.create') }}
                        </Button>
                    </DialogTrigger>
                    <DialogContent class="max-w-lg">
                        <DialogHeader>
                            <DialogTitle class="text-xl font-bold uppercase">{{ t('testimonials.create') }}</DialogTitle>
                        </DialogHeader>
                        <form @submit.prevent="createTestimonial" class="space-y-4 mt-4">
                            <div class="space-y-2">
                                <Label>{{ t('testimonials.fields.author_name') }}</Label>
                                <Input v-model="form.author_name" required class="rounded-xl" />
                                <p v-if="form.errors.author_name" class="text-sm text-red-500">{{ form.errors.author_name }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>{{ t('testimonials.fields.author_role') }}</Label>
                                    <Input v-model="form.author_role" class="rounded-xl" />
                                </div>
                                <div class="space-y-2">
                                    <Label>{{ t('testimonials.fields.author_company') }}</Label>
                                    <Input v-model="form.author_company" class="rounded-xl" />
                                </div>
                            </div>
                            <div class="space-y-2">
                                <Label>{{ t('testimonials.fields.content') }}</Label>
                                <Textarea v-model="form.content" rows="4" required class="rounded-xl" />
                                <p v-if="form.errors.content" class="text-sm text-red-500">{{ form.errors.content }}</p>
                            </div>
                            <div class="space-y-2">
                                <Label>{{ t('testimonials.fields.rating') }}</Label>
                                <div class="flex gap-1">
                                    <button v-for="n in 5" :key="n" type="button" @click="form.rating = n" class="p-1">
                                        <Star :class="['w-6 h-6 transition-colors', n <= form.rating ? 'fill-yellow-400 text-yellow-400' : 'text-slate-300']" />
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <Switch :checked="form.is_active" @update:checked="form.is_active = $event" />
                                <Label class="text-sm">{{ t('testimonials.fields.is_active') }}</Label>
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

        <div class="space-y-4">
            <div
                v-for="testimonial in testimonials.data"
                :key="testimonial.id"
                class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 hover:shadow-lg transition-all group"
            >
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center shrink-0">
                        <span class="text-sm font-bold text-indigo-600">{{ testimonial.author_name.charAt(0) }}</span>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-2">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ testimonial.author_name }}</h4>
                            <span v-if="testimonial.author_role" class="text-xs text-slate-400">{{ testimonial.author_role }}</span>
                            <span v-if="testimonial.author_company" class="text-xs text-slate-400">@ {{ testimonial.author_company }}</span>
                            <span v-if="!testimonial.is_active" class="px-2 py-0.5 bg-slate-200 dark:bg-slate-700 text-slate-500 text-[9px] font-bold uppercase rounded-full">INACTIVE</span>
                        </div>
                        <div class="flex gap-0.5 mb-3">
                            <Star v-for="n in testimonial.rating" :key="n" class="w-3 h-3 fill-yellow-400 text-yellow-400" />
                        </div>
                        <p class="text-sm text-slate-600 dark:text-slate-300 italic">"{{ testimonial.content }}"</p>
                    </div>
                    <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                        <Button variant="ghost" size="sm" @click="toggleActive(testimonial)" class="rounded-xl">
                            <ToggleRight v-if="testimonial.is_active" class="w-4 h-4 text-emerald-500" />
                            <ToggleLeft v-else class="w-4 h-4 text-slate-400" />
                        </Button>
                        <Dialog>
                            <DialogTrigger as-child>
                                <Button variant="ghost" size="sm" class="rounded-xl text-rose-500 hover:text-rose-600">
                                    <Trash2 class="w-4 h-4" />
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>{{ t('actions.confirm_delete') }}</DialogTitle>
                                </DialogHeader>
                                <DialogFooter>
                                    <Button variant="outline">{{ t('technologies.modals.cancel') }}</Button>
                                    <Button @click="deleteTestimonial(testimonial.id)" class="bg-rose-600">{{ t('actions.delete') }}</Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>
            </div>

            <EmptyState
                v-if="testimonials.data.length === 0"
                :icon="Star"
                :title="t('testimonials.empty')"
                description="Add testimonials from your clients to build trust with potential customers."
                :action-text="t('testimonials.create')"
                :action-handler="() => showCreateDialog = true"
                color="amber"
            >
                <template #hint>Social proof is powerful — collect testimonials</template>
            </EmptyState>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
