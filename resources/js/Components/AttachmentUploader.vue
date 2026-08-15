<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
    meeting: {
        type: Object,
        required: true,
    },
});

const attachments = ref([]);
const isLoading = ref(false);
const isDragging = ref(false);
const uploadProgress = ref({});
const errors = ref([]);

const canUpload = computed(() => {
    const user = usePage().props.auth.user;
    return user.role === 'admin' || user.id === props.meeting.organizer_id;
});

// Charger les attachments au montage
onMounted(async () => {
    await loadAttachments();
});

// Charger la liste des attachments
async function loadAttachments() {
    try {
        isLoading.value = true;
        const response = await axios.get(route('attachments.index', props.meeting.id));
        attachments.value = response.data.attachments || [];
    } catch (error) {
        console.error('Erreur lors du chargement des fichiers:', error);
        errors.value.push('Erreur lors du chargement des fichiers.');
    } finally {
        isLoading.value = false;
    }
}

// Gérer le drag and drop
function handleDragOver(e) {
    e.preventDefault();
    isDragging.value = true;
}

function handleDragLeave() {
    isDragging.value = false;
}

async function handleDrop(e) {
    e.preventDefault();
    isDragging.value = false;

    const files = Array.from(e.dataTransfer.files);
    await uploadFiles(files);
}

// Gérer la sélection de fichiers via input
async function handleFileInput(e) {
    const files = Array.from(e.target.files);
    await uploadFiles(files);
    // Réinitialiser l'input
    e.target.value = '';
}

// Upload les fichiers
async function uploadFiles(files) {
    if (files.length === 0) return;

    errors.value = [];
    
    for (const file of files) {
        await uploadFile(file);
    }
}

// Upload un fichier unique
async function uploadFile(file) {
    const fileId = file.name + '-' + Date.now();
    uploadProgress.value[fileId] = 0;

    try {
        const formData = new FormData();
        formData.append('file', file);

        const response = await axios.post(
            route('attachments.store', props.meeting.id),
            formData,
            {
                headers: {
                    'Content-Type': 'multipart/form-data',
                },
                onUploadProgress: (progressEvent) => {
                    if (progressEvent.total) {
                        uploadProgress.value[fileId] = Math.round(
                            (progressEvent.loaded * 100) / progressEvent.total
                        );
                    }
                },
            }
        );

        if (response.data.success) {
            attachments.value.unshift(response.data.attachment);
        }
    } catch (error) {
        const errorMsg = error.response?.data?.error || 'Erreur lors de l\'upload du fichier.';
        errors.value.push(`${file.name}: ${errorMsg}`);
    } finally {
        delete uploadProgress.value[fileId];
    }
}

// Supprimer un attachment
async function deleteAttachment(attachment) {
    if (!confirm(`Êtes-vous sûr de vouloir supprimer ${attachment.filename} ?`)) {
        return;
    }

    try {
        await axios.delete(route('attachments.destroy', attachment.id));
        attachments.value = attachments.value.filter((a) => a.id !== attachment.id);
    } catch (error) {
        const errorMsg = error.response?.data?.error || 'Erreur lors de la suppression.';
        errors.value.push(errorMsg);
    }
}

// Obtenir l'icône selon l'extension
function getIcon(extension) {
    const icons = {
        pdf: '📄',
        doc: '📝',
        docx: '📝',
        jpg: '🖼️',
        jpeg: '🖼️',
        png: '🖼️',
    };
    return icons[extension.toLowerCase()] || '📎';
}

// Formater la taille du fichier
function formatSize(bytes) {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + ' ' + sizes[i];
}

// Importer usePage
import { usePage } from '@inertiajs/vue3';
</script>

<template>
    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <!-- Titre -->
        <h3 class="mb-6 text-lg font-medium text-gray-900 dark:text-gray-100">
            📎 Fichiers joints
        </h3>

        <!-- Messages d'erreur -->
        <div v-if="errors.length > 0" class="mb-4 space-y-2">
            <div v-for="(error, index) in errors" :key="index"
                 class="rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-3">
                <p class="text-sm text-red-700 dark:text-red-200">{{ error }}</p>
            </div>
        </div>

        <!-- Zone de drag & drop (visible seulement si l'utilisateur peut uploader) -->
        <div v-if="canUpload" class="mb-6">
            <div
                @dragover="handleDragOver"
                @dragleave="handleDragLeave"
                @drop="handleDrop"
                :class="[
                    'relative rounded-lg border-2 border-dashed p-8 text-center transition',
                    isDragging
                        ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20'
                        : 'border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/30 hover:border-gray-400 dark:hover:border-gray-500'
                ]"
            >
                <div class="space-y-2">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                            Glissez-déposez vos fichiers ici
                        </p>
                        <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                            ou
                            <label class="cursor-pointer text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 font-medium">
                                cliquez pour sélectionner
                                <input
                                    type="file"
                                    multiple
                                    class="hidden"
                                    accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                                    @change="handleFileInput"
                                />
                            </label>
                        </p>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Types autorisés : PDF, Word, images (JPG, PNG) • Taille max : 10 Mo
                    </p>
                </div>
            </div>
        </div>

        <!-- Liste des fichiers uploadés -->
        <div v-if="isLoading" class="text-center py-8">
            <div class="inline-block">
                <svg class="animate-spin h-6 w-6 text-gray-400" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                </svg>
            </div>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Chargement...</p>
        </div>

        <div v-else-if="attachments.length === 0" class="py-8 text-center text-gray-500 dark:text-gray-400">
            <p class="text-sm">Aucun fichier joint pour le moment</p>
        </div>

        <div v-else class="space-y-2">
            <div v-for="attachment in attachments" :key="attachment.id"
                 class="flex items-center justify-between rounded-lg bg-gray-50 dark:bg-gray-700/50 p-3 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                <!-- Info du fichier -->
                <div class="flex items-center gap-3 flex-1 min-w-0">
                    <span class="text-2xl flex-shrink-0">
                        {{ getIcon(attachment.extension) }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <a :href="attachment.url"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="block text-sm font-medium text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 truncate">
                            {{ attachment.filename }}
                        </a>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ attachment.size }}
                            </span>
                            <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ new Date(attachment.created_at).toLocaleDateString('fr-FR', {
                                    year: 'numeric',
                                    month: 'short',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                }) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Bouton supprimer (visible seulement si l'utilisateur peut uploader) -->
                <button v-if="canUpload"
                        @click="deleteAttachment(attachment)"
                        class="ml-2 p-1 text-gray-500 hover:text-red-600 dark:hover:text-red-400 transition flex-shrink-0"
                        title="Supprimer">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Indicateurs de progression upload -->
        <div v-if="Object.keys(uploadProgress).length > 0" class="mt-6 space-y-3 border-t border-gray-200 dark:border-gray-700 pt-4">
            <div v-for="(progress, fileId) in uploadProgress" :key="fileId"
                 class="space-y-1">
                <div class="flex justify-between text-xs">
                    <span class="text-gray-600 dark:text-gray-400">Upload en cours...</span>
                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ progress }}%</span>
                </div>
                <div class="h-2 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full bg-blue-500 transition-all"
                         :style="{ width: progress + '%' }">
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
