<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';


const props = defineProps({
    salles: { type: Array, required: true },
    isAdmin: { type: Boolean, required: true },
    editing: { type: Object, default: null },
});

const form = reactive({
    id: null,
    nom: '',
    localisation: '',
    capacite: '',
    notes: '',
});

const showModal = ref(false);
const errors = ref({});

const canUse = computed(() => props.isAdmin);

function openCreateModal() {
    if (!canUse.value) return;
    form.id = null;
    form.nom = '';
    form.localisation = '';
    form.capacite = '';
    form.notes = '';
    errors.value = {};
    showModal.value = true;
}

function openEditModal(salle) {
    if (!canUse.value) return;
    form.id = salle.id;
    form.nom = salle.nom ?? '';
    form.localisation = salle.localisation ?? '';
    form.capacite = salle.capacite ?? '';
    form.notes = salle.notes ?? '';
    errors.value = {};
    showModal.value = true;
}

// Calendrier modal: quand props.editing change côté serveur
if (props.editing) {
    openEditModal(props.editing);
}



function closeModal() {
    showModal.value = false;
}

function submit() {
    errors.value = {};

    const payload = {
        nom: form.nom,
        localisation: form.localisation,
        capacite: form.capacite,
        notes: form.notes,
    };

    if (form.id) {
        router.put(route('salles.update', form.id), payload, {
            onError: (e) => {
                errors.value = e;
            },
            onSuccess: () => {
                showModal.value = false;
            },
        });
        return;
    }

    router.post(route('salles.store'), payload, {
        onError: (e) => {
            errors.value = e;
        },
        onSuccess: () => {
            showModal.value = false;
        },
    });
}

function destroy(salleId) {
    if (!canUse.value) return;
    if (!confirm('Supprimer cette salle ?')) return;

    router.delete(route('salles.destroy', salleId));
}

// Support chargement mode édition (via contrôleur)
if (props.editing) {
    openEditModal(props.editing);
}
</script>

<template>
    <Head title="Salles" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Gestion des salles
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-gray-700 dark:text-gray-200">Liste des salles</div>

                    <button
                        v-if="isAdmin"
                        type="button"
                        class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                        @click="openCreateModal"
                    >
                        + Créer une salle
                    </button>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6">
                        <div v-if="salles.length === 0" class="text-gray-600 dark:text-gray-300">
                            Aucune salle.
                        </div>

                        <table class="w-full text-left" v-else>
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="py-3 pr-2">Nom</th>
                                    <th class="py-3 pr-2">Localisation</th>
                                    <th class="py-3 pr-2">Capacité</th>
                                    <th class="py-3 pr-2">Notes</th>
                                    <th v-if="isAdmin" class="py-3">Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="s in salles"
                                    :key="s.id"
                                    class="border-b border-gray-100 dark:border-gray-700"
                                >
                                    <td class="py-3 pr-2">{{ s.nom }}</td>
                                    <td class="py-3 pr-2">{{ s.localisation }}</td>
                                    <td class="py-3 pr-2">{{ s.capacite }}</td>
                                    <td class="py-3 pr-2">{{ s.notes }}</td>

                                    <td v-if="isAdmin" class="py-3">
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="rounded border border-indigo-200 px-3 py-1 text-indigo-700 hover:bg-indigo-50 dark:border-indigo-900 dark:text-indigo-300 dark:hover:bg-indigo-900"
                                                @click="openEditModal(s)"
                                            >
                                                Modifier
                                            </button>

                                            <button
                                                type="button"
                                                class="rounded border border-red-200 px-3 py-1 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-900"
                                                @click="destroy(s.id)"
                                            >
                                                Supprimer
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-xl rounded bg-white p-6 shadow dark:bg-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">
                        {{ form.id ? 'Modifier la salle' : 'Créer une salle' }}
                    </h3>
                    <button type="button" class="text-gray-500 hover:text-gray-700" @click="closeModal">✕</button>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nom</label>
                        <input
                            v-model="form.nom"
                            type="text"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.nom" class="mt-1 text-sm text-red-600">{{ errors.nom }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Localisation</label>
                        <input
                            v-model="form.localisation"
                            type="text"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.localisation" class="mt-1 text-sm text-red-600">{{ errors.localisation }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Capacité</label>
                        <input
                            v-model="form.capacite"
                            type="number"
                            min="1"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.capacite" class="mt-1 text-sm text-red-600">{{ errors.capacite }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Notes</label>
                        <textarea
                            v-model="form.notes"
                            rows="3"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        ></textarea>
                        <div v-if="errors.notes" class="mt-1 text-sm text-red-600">{{ errors.notes }}</div>
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded border border-gray-300 px-3 py-2 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700"
                            @click="closeModal"
                        >
                            Annuler
                        </button>

                        <button
                            v-if="isAdmin"
                            type="submit"
                            class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                        >
                            {{ form.id ? 'Enregistrer' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

