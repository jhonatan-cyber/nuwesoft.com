<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ArrowLeft, Mail, Trash2, EyeOff, Clock, User, AtSign } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/Components/ui/dialog';

const { t } = useI18n();

const props = defineProps({
    message: Object,
});

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const deleteMessage = () => {
    router.delete(route('messages.destroy', props.message.id));
};

const toggleRead = () => {
    if (props.message.is_read) {
        router.patch(route('messages.markAsUnread', props.message.id));
    } else {
        router.patch(route('messages.markAsRead', props.message.id));
    }
};
</script>

<template>
    <Head :title="`${t('messages.detail')} - ${message.name}`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('messages.index')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-5 h-5" />
                </Link>
                <div>
                    <h2 class="text-2xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        {{ t('messages.detail') }}
                    </h2>
                </div>
            </div>
        </template>

        <div class="max-w-3xl space-y-6">
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                <!-- Header -->
                <div class="flex items-start justify-between mb-8">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center">
                            <Mail class="w-7 h-7 text-rose-600 dark:text-rose-400" />
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 dark:text-white">{{ message.name }}</h3>
                            <div class="flex items-center gap-2 mt-1">
                                <AtSign class="w-3 h-3 text-slate-400" />
                                <a :href="`mailto:${message.email}`" class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">{{ message.email }}</a>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span v-if="!message.is_read" class="px-3 py-1 bg-rose-500 text-white text-[10px] font-bold uppercase rounded-full">NEW</span>
                        <span v-else class="px-3 py-1 bg-slate-100 dark:bg-slate-800 text-slate-500 text-[10px] font-bold uppercase rounded-full">READ</span>
                    </div>
                </div>

                <!-- Meta -->
                <div class="flex items-center gap-6 mb-8 pb-6 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <Clock class="w-3 h-3" />
                        {{ formatDate(message.created_at) }}
                    </div>
                </div>

                <!-- Message Content -->
                <div class="prose prose-slate dark:prose-invert max-w-none">
                    <p class="text-base leading-relaxed text-slate-700 dark:text-slate-300 whitespace-pre-wrap">{{ message.message }}</p>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex items-center gap-3">
                <Button @click="toggleRead" variant="outline" class="rounded-xl">
                    <EyeOff class="w-4 h-4 mr-2" />
                    {{ message.is_read ? t('messages.mark_unread') : t('messages.mark_read') }}
                </Button>
                <a :href="`mailto:${message.email}?re=Re: Contact from NUWESOFT`" class="rounded-xl">
                    <Button variant="outline" class="rounded-xl">
                        <Mail class="w-4 h-4 mr-2" />
                        {{ t('messages.reply') }}
                    </Button>
                </a>
                <div class="flex-1"></div>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button variant="destructive" class="rounded-xl">
                            <Trash2 class="w-4 h-4 mr-2" />
                            {{ t('actions.delete') }}
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>{{ t('messages.confirm_delete') }}</DialogTitle>
                            <DialogDescription>{{ t('actions.confirm_delete') }}</DialogDescription>
                        </DialogHeader>
                        <DialogFooter>
                            <Button variant="outline">{{ t('dashboard_panel.projects.actions.cancel') }}</Button>
                            <Button @click="deleteMessage" class="bg-rose-600">{{ t('actions.delete') }}</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
