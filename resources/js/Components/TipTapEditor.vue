<script setup>
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import Highlight from '@tiptap/extension-highlight';import { Bold, Italic, Strikethrough, Code, Heading1, Heading2, Heading3,
    List, ListOrdered, Quote, CodeSquare, Minus, Image as ImageIcon,
    Link as LinkIcon, Undo2, Redo2, Highlighter, Eye, Pencil, Loader2
} from 'lucide-vue-next';
import { ref, watch, onBeforeUnmount, computed } from 'vue';
import axios from 'axios';
import { Save, Check } from 'lucide-vue-next';
import { useToast } from '@/composables/useToast';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Start writing your post...' },
    autoSave: { type: Boolean, default: false },
    autoSaveKey: { type: String, default: 'draft' },
});

const emit = defineEmits(['update:modelValue']);

const showPreview = ref(false);
const lastSaved = ref(null);
const isSaving = ref(false);

// Auto-save to localStorage
let autoSaveTimer = null;
const scheduleAutoSave = () => {
    if (!props.autoSave) return;
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(() => {
        if (editor.value) {
            isSaving.value = true;
            localStorage.setItem(props.autoSaveKey, editor.value.getHTML());
            lastSaved.value = new Date();
            setTimeout(() => { isSaving.value = false; }, 1000);
        }
    }, 10000); // Save after 10s of inactivity
};

// Restore draft on mount
const restoreDraft = () => {
    if (!props.autoSave) return;
    const saved = localStorage.getItem(props.autoSaveKey);
    if (saved && !props.modelValue) {
        emit('update:modelValue', saved);
    }
};

// Clear draft after successful submit
const clearDraft = () => {
    if (props.autoSave) {
        localStorage.removeItem(props.autoSaveKey);
    }
};

const toast = useToast();

const editor = useEditor({
    content: props.modelValue,
    extensions: [
        StarterKit.configure({
            heading: { levels: [1, 2, 3] },
        }),
        Image.configure({
            inline: false,
            allowBase64: true,
        }),
        Link.configure({
            openOnClick: false,
            HTMLAttributes: { class: 'text-brutalist-pink underline' },
        }),
        Placeholder.configure({
            placeholder: props.placeholder,
        }),
        Highlight,
    ],
    onUpdate: ({ editor: e }) => {
        emit('update:modelValue', e.getHTML());
        scheduleAutoSave();
    },
    onCreate: () => {
        restoreDraft();
    },
});

watch(() => props.modelValue, (value) => {
    if (editor.value && value !== editor.value.getHTML()) {
        editor.value.commands.setContent(value, false);
    }
});

const togglePreview = () => {
    showPreview.value = !showPreview.value;
};

const imageInput = ref(null);
const isUploading = ref(false);

const triggerImageUpload = () => {
    imageInput.value?.click();
};

const handleImageUpload = async (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    isUploading.value = true;
    try {
        const formData = new FormData();
        formData.append('image', file);

        const { data } = await axios.post(route('dashboard.uploadImage'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        if (data.url) {
            editor.value.chain().focus().setImage({ src: data.url, alt: file.name }).run();
            toast.success('Image uploaded successfully.');
        } else {
            toast.error(data.error || 'Upload failed');
        }
    } catch (e) {
        toast.error('Failed to upload image. Please try again.');
    } finally {
        isUploading.value = false;
        if (imageInput.value) imageInput.value.value = '';
    }
};

const addLink = () => {
    const url = prompt('Enter link URL:');
    if (url) {
        editor.value.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
    }
};

const insertHorizontalRule = () => {
    editor.value.chain().focus().setHorizontalRule().run();
};

defineExpose({ clearDraft });

onBeforeUnmount(() => {
    clearTimeout(autoSaveTimer);
    editor.value?.destroy();
});
</script>

<template>
    <div class="border-4 border-black dark:border-white rounded-xl overflow-hidden bg-white dark:bg-slate-900/50">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center gap-1 p-2 border-b-2 border-black/10 dark:border-white/10 bg-slate-50 dark:bg-slate-800/50">
            <!-- Text formatting -->
            <button
                type="button"
                @click="editor?.chain().focus().toggleBold().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('bold')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Bold"
            >
                <Bold class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleItalic().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('italic')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Italic"
            >
                <Italic class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleStrike().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('strike')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Strikethrough"
            >
                <Strikethrough class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleHighlight().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('highlight')
                        ? 'bg-brutalist-yellow text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Highlight"
            >
                <Highlighter class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleCode().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('code')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Inline Code"
            >
                <Code class="w-4 h-4" />
            </button>

            <div class="w-px h-6 bg-black/10 dark:bg-white/10 mx-1"></div>

            <!-- Headings -->
            <button
                type="button"
                @click="editor?.chain().focus().toggleHeading({ level: 1 }).run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('heading', { level: 1 })
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Heading 1"
            >
                <Heading1 class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleHeading({ level: 2 }).run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('heading', { level: 2 })
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Heading 2"
            >
                <Heading2 class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleHeading({ level: 3 }).run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('heading', { level: 3 })
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Heading 3"
            >
                <Heading3 class="w-4 h-4" />
            </button>

            <div class="w-px h-6 bg-black/10 dark:bg-white/10 mx-1"></div>

            <!-- Lists -->
            <button
                type="button"
                @click="editor?.chain().focus().toggleBulletList().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('bulletList')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Bullet List"
            >
                <List class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleOrderedList().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('orderedList')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Ordered List"
            >
                <ListOrdered class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleBlockquote().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('blockquote')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Blockquote"
            >
                <Quote class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().toggleCodeBlock().run()"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('codeBlock')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Code Block"
            >
                <CodeSquare class="w-4 h-4" />
            </button>

            <div class="w-px h-6 bg-black/10 dark:bg-white/10 mx-1"></div>

            <!-- Media & Links -->
            <input
                ref="imageInput"
                type="file"
                accept="image/jpeg,image/png,image/gif,image/webp"
                class="hidden"
                @change="handleImageUpload"
            />
            <button
                type="button"
                @click="triggerImageUpload"
                :disabled="isUploading"
                class="p-2 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors disabled:opacity-50"
                title="Upload Image to Cloudinary"
            >
                <Loader2 v-if="isUploading" class="w-4 h-4 animate-spin" />
                <ImageIcon v-else class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="addLink"
                :class="[
                    'p-2 rounded-lg transition-colors',
                    editor?.isActive('link')
                        ? 'bg-black text-white dark:bg-white dark:text-black'
                        : 'hover:bg-slate-200 dark:hover:bg-slate-700'
                ]"
                title="Insert Link"
            >
                <LinkIcon class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="insertHorizontalRule"
                class="p-2 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors"
                title="Horizontal Rule"
            >
                <Minus class="w-4 h-4" />
            </button>

            <div class="w-px h-6 bg-black/10 dark:bg-white/10 mx-1"></div>

            <!-- Undo/Redo -->
            <button
                type="button"
                @click="editor?.chain().focus().undo().run()"
                :disabled="!editor?.can().undo()"
                class="p-2 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors disabled:opacity-30"
                title="Undo"
            >
                <Undo2 class="w-4 h-4" />
            </button>
            <button
                type="button"
                @click="editor?.chain().focus().redo().run()"
                :disabled="!editor?.can().redo()"
                class="p-2 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors disabled:opacity-30"
                title="Redo"
            >
                <Redo2 class="w-4 h-4" />
            </button>

            <!-- Spacer -->
            <div class="flex-1"></div>

            <!-- Auto-save indicator -->
            <div v-if="autoSave && lastSaved" class="flex items-center gap-1.5 px-2 py-1 text-[10px] text-slate-400">
                <Check v-if="!isSaving" class="w-3 h-3 text-emerald-500" />
                <Loader2 v-else class="w-3 h-3 animate-spin text-indigo-500" />
                <span>{{ isSaving ? 'Saving...' : 'Draft saved' }}</span>
            </div>

            <!-- Preview toggle -->
            <button
                type="button"
                @click="togglePreview"
                :class="[
                    'flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider transition-colors',
                    showPreview
                        ? 'bg-brutalist-pink text-white'
                        : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-300 dark:hover:bg-slate-600'
                ]"
            >
                <Eye v-if="showPreview" class="w-3.5 h-3.5" />
                <Pencil v-else class="w-3.5 h-3.5" />
                {{ showPreview ? 'Editor' : 'Preview' }}
            </button>
        </div>

        <!-- Editor / Preview -->
        <div v-if="!showPreview" class="min-h-[400px]">
            <EditorContent
                :editor="editor"
                class="prose prose-lg prose-black dark:prose-invert max-w-none p-6 min-h-[400px]
                    focus:outline-none
                    prose-headings:font-black prose-headings:uppercase prose-headings:italic
                    prose-h2:text-2xl prose-h2:mt-8 prose-h2:mb-4
                    prose-h3:text-xl prose-h3:mt-6 prose-h3:mb-3
                    prose-p:text-base prose-p:leading-relaxed
                    prose-a:text-brutalist-pink prose-a:no-underline hover:prose-a:underline
                    prose-code:bg-black/5 prose-code:dark:bg-white/10 prose-code:px-2 prose-code:py-0.5 prose-code:rounded-none
                    prose-pre:bg-black prose-pre:text-white prose-pre:border-2 prose-pre:border-black
                    prose-img:border-2 prose-img:border-black prose-img:dark:border-white prose-img:shadow-lg
                    prose-blockquote:border-l-4 prose-blockquote:border-brutalist-yellow prose-blockquote:pl-4
                    prose-li:font-medium prose-strong:font-black"
            />
        </div>

        <!-- Preview Mode -->
        <div v-else class="min-h-[400px] p-6">
            <div
                v-html="modelValue || '<p class=&quot;text-slate-400 italic&quot;>Nothing to preview yet...</p>'"
                class="prose prose-lg prose-black dark:prose-invert max-w-none
                    prose-headings:font-black prose-headings:uppercase prose-headings:italic
                    prose-h2:text-2xl prose-h2:mt-8 prose-h2:mb-4
                    prose-h3:text-xl prose-h3:mt-6 prose-h3:mb-3
                    prose-p:text-base prose-p:leading-relaxed
                    prose-a:text-brutalist-pink prose-a:no-underline hover:prose-a:underline
                    prose-code:bg-black/5 prose-code:dark:bg-white/10 prose-code:px-2 prose-code:py-0.5
                    prose-pre:bg-black prose-pre:text-white
                    prose-img:border-2 prose-img:border-black prose-img:shadow-lg
                    prose-blockquote:border-l-4 prose-blockquote:border-brutalist-yellow
                    prose-strong:font-black"
            ></div>
        </div>
    </div>
</template>

<style>
/* TipTap editor styling */
.tiptap {
    outline: none;
    min-height: 400px;
}

.tiptap p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    color: #adb5bd;
    pointer-events: none;
    height: 0;
    font-style: italic;
}

.tiptap .ProseMirror-selectednode {
    outline: 2px solid #6366f1;
    border-radius: 4px;
}

.tiptap blockquote {
    border-left: 4px solid #eab308;
    padding-left: 1rem;
    font-style: italic;
}

.tiptap pre {
    background: #0f172a;
    color: #e2e8f0;
    padding: 1rem;
    border-radius: 0.5rem;
    overflow-x: auto;
}

.tiptap code {
    background: rgba(0, 0, 0, 0.05);
    padding: 0.125rem 0.375rem;
    border-radius: 0.25rem;
    font-size: 0.875em;
}

.tiptap pre code {
    background: none;
    padding: 0;
    color: inherit;
    font-size: 0.875rem;
}

.tiptap img {
    max-width: 100%;
    height: auto;
    border: 2px solid black;
    margin: 1rem 0;
}

.tiptap mark {
    background-color: #fbbf24;
    padding: 0.125rem 0.25rem;
}

.tiptap hr {
    border: none;
    border-top: 3px solid black;
    margin: 2rem 0;
}

.dark .tiptap img {
    border-color: white;
}

.dark .tiptap pre {
    background: #1e293b;
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.dark .tiptap code {
    background: rgba(255, 255, 255, 0.1);
}

.dark .tiptap hr {
    border-color: white;
}
</style>
