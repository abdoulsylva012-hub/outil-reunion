<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({
    users: { type: Array, required: true },
    isAdmin: { type: Boolean, required: true },
    roleLabels: { type: Object, required: true },
});

const form = reactive({
    id: null,
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'participant',
});

const showModal = ref(false);
const errors = ref({});

const isEditing = computed(() => !!form.id);

function openCreateModal() {
    form.id = null;
    form.name = '';
    form.email = '';
    form.password = '';
    form.password_confirmation = '';
    form.role = 'participant';
    errors.value = {};
    showModal.value = true;
}

function openEditModal(user) {
    form.id = user.id;
    form.name = user.name ?? '';
    form.email = user.email ?? '';
    form.password = '';
    form.password_confirmation = '';
    form.role = user.role ?? 'participant';
    errors.value = {};
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
}

function submit() {
    errors.value = {};

    const payload = {
        name: form.name,
        email: form.email,
        role: form.role,
    };

    // Only include password when provided (required for create, optional for update)
    if (form.password) {
        payload.password = form.password;
        payload.password_confirmation = form.password_confirmation;
    }

    if (form.id) {
        router.put(route('users.update', form.id), payload, {
            onError: (e) => {
                errors.value = e;
            },
            onSuccess: () => {
                showModal.value = false;
            },
        });
        return;
    }

    // For create, password is required
    if (!form.password) {
        errors.value = { password: ['Le mot de passe est obligatoire pour la création.'] };
        return;
    }

    router.post(route('users.store'), payload, {
        onError: (e) => {
            errors.value = e;
        },
        onSuccess: () => {
            showModal.value = false;
        },
    });
}

function destroy(userId) {
    if (!confirm('Supprimer cet utilisateur ? Cette action est irréversible.')) return;

    router.delete(route('users.destroy', userId));
}
</script>

<template>
    <Head title="Utilisateurs" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Gestion des utilisateurs
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="flex items-center justify-between mb-4">
                    <div class="text-gray-700 dark:text-gray-200">Liste des utilisateurs</div>

                    <button
                        v-if="isAdmin"
                        type="button"
                        class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                        @click="openCreateModal"
                    >
                        + Créer un utilisateur
                    </button>
                </div>

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg dark:bg-gray-800">
                    <div class="p-6">
                        <div v-if="users.length === 0" class="text-gray-600 dark:text-gray-300">
                            Aucun utilisateur.
                        </div>

                        <table class="w-full text-left" v-else>
                            <thead>
                                <tr class="border-b border-gray-200 dark:border-gray-700">
                                    <th class="py-3 pr-2">Nom</th>
                                    <th class="py-3 pr-2">Email</th>
                                    <th class="py-3 pr-2">Rôle</th>
                                    <th class="py-3 pr-2">Date de création</th>
                                    <th v-if="isAdmin" class="py-3">Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                    v-for="u in users"
                                    :key="u.id"
                                    class="border-b border-gray-100 dark:border-gray-700"
                                >
                                    <td class="py-3 pr-2 font-medium">{{ u.name }}</td>
                                    <td class="py-3 pr-2 text-gray-600 dark:text-gray-400">{{ u.email }}</td>
                                    <td class="py-3 pr-2">
                                        <span
                                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="{
                                                'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200': u.role === 'admin',
                                                'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': u.role === 'organisateur',
                                                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': u.role === 'participant',
                                            }"
                                        >
                                            {{ u.role_label }}
                                        </span>
                                    </td>
                                    <td class="py-3 pr-2 text-sm text-gray-500 dark:text-gray-400">
                                        {{ new Date(u.created_at).toLocaleDateString('fr-FR', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                    </td>

                                    <td v-if="isAdmin" class="py-3">
                                        <div class="flex gap-2">
                                            <button
                                                type="button"
                                                class="rounded border border-indigo-200 px-3 py-1 text-indigo-700 hover:bg-indigo-50 dark:border-indigo-900 dark:text-indigo-300 dark:hover:bg-indigo-900"
                                                @click="openEditModal(u)"
                                            >
                                                Modifier
                                            </button>

                                            <button
                                                type="button"
                                                class="rounded border border-red-200 px-3 py-1 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-900"
                                                @click="destroy(u.id)"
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

        <!-- Modal Création / Édition -->
        <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
            <div class="w-full max-w-xl rounded bg-white p-6 shadow dark:bg-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">
                        {{ isEditing ? 'Modifier l\'utilisateur' : 'Créer un utilisateur' }}
                    </h3>
                    <button type="button" class="text-gray-500 hover:text-gray-700" @click="closeModal">✕</button>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nom</label>
                        <input
                            v-model="form.name"
                            type="text"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.name" class="mt-1 text-sm text-red-600">{{ errors.name[0] || errors.name }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Email</label>
                        <input
                            v-model="form.email"
                            type="email"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.email" class="mt-1 text-sm text-red-600">{{ errors.email[0] || errors.email }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">
                            Mot de passe
                            <span v-if="isEditing" class="text-xs text-gray-500">(laisser vide pour ne pas modifier)</span>
                        </label>
                        <input
                            v-model="form.password"
                            type="password"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.password" class="mt-1 text-sm text-red-600">{{ errors.password[0] || errors.password }}</div>
                    </div>

                    <div v-if="form.password">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Confirmer le mot de passe</label>
                        <input
                            v-model="form.password_confirmation"
                            type="password"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        />
                        <div v-if="errors.password_confirmation" class="mt-1 text-sm text-red-600">{{ errors.password_confirmation[0] || errors.password_confirmation }}</div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-200">Rôle</label>
                        <select
                            v-model="form.role"
                            class="mt-1 w-full rounded border-gray-300 bg-white px-3 py-2 dark:border-gray-700 dark:bg-gray-900"
                        >
                            <option v-for="(label, key) in roleLabels" :key="key" :value="key">
                                {{ label }}
                            </option>
                        </select>
                        <div v-if="errors.role" class="mt-1 text-sm text-red-600">{{ errors.role[0] || errors.role }}</div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded border border-gray-300 px-3 py-2 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700"
                            @click="closeModal"
                        >
                            Annuler
                        </button>

                        <button
                            type="submit"
                            class="rounded bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700"
                        >
                            {{ isEditing ? 'Enregistrer' : 'Créer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

