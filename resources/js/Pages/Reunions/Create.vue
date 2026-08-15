<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    canCreateMeeting: { type: Boolean, default: false },
    users: { type: Array, default: () => [] },
    salles: { type: Array, default: () => [] },
});

const form = ref({
    titre: '',
    agenda: '',
    duration_minutes: 60,
    salle_id: null,
    members: [],
});

const errors = ref({});
const processing = ref(false);
const searchQuery = ref('');
const filteredUsers = ref([]);
const showUserDropdown = ref(false);

// Filtrer les utilisateurs disponibles (ceux pas encore sélectionnés)
const availableUsers = computed(() => {
    return props.users.filter(
        (user) => !form.value.members.some((m) => m.id === user.id)
    );
});

// Filtrer les utilisateurs selon la recherche
watch(searchQuery, async (newQuery) => {
    if (newQuery.trim().length === 0) {
        filteredUsers.value = availableUsers.value;
        return;
    }

    // Recherche locale d'abord
    const localMatches = availableUsers.value.filter(
        (user) =>
            user.name.toLowerCase().includes(newQuery.toLowerCase()) ||
            user.email.toLowerCase().includes(newQuery.toLowerCase())
    );

    if (localMatches.length > 0) {
        filteredUsers.value = localMatches;
    } else {
        // Appel API pour rechercher si pas de correspondance locale
        try {
            const response = await fetch(
                `/reunions/users?search=${encodeURIComponent(newQuery)}`
            );
            if (response.ok) {
                const data = await response.json();
                filteredUsers.value = data.filter(
                    (user) =>
                        !form.value.members.some((m) => m.id === user.id)
                );
            }
        } catch (error) {
            console.error('Erreur lors de la recherche:', error);
        }
    }
});

const addMember = (user) => {
    if (!form.value.members.some((m) => m.id === user.id)) {
        form.value.members.push({
            id: user.id,
            name: user.name,
            email: user.email,
            role: user.role,
        });
    }
    searchQuery.value = '';
    filteredUsers.value = availableUsers.value;
    showUserDropdown.value = false;
};

const removeMember = (userId) => {
    form.value.members = form.value.members.filter((m) => m.id !== userId);
    filteredUsers.value = availableUsers.value;
};

const onFocusUserInput = () => {
    showUserDropdown.value = true;
    filteredUsers.value = availableUsers.value;
};

const onBlurUserInput = () => {
    setTimeout(() => {
        showUserDropdown.value = false;
    }, 200);
};

const submit = () => {
    processing.value = true;
    errors.value = {};

    // Validation locale d'abord
    if (!form.value.titre.trim()) {
        errors.value.titre = 'Le titre est requis.';
    }
    if (form.value.duration_minutes < 15 || form.value.duration_minutes > 480) {
        errors.value.duration_minutes =
            'La durée doit être entre 15 et 480 minutes.';
    }
    if (form.value.members.length === 0) {
        errors.value.members =
            'Vous devez sélectionner au moins un participant.';
    }

    if (Object.keys(errors.value).length > 0) {
        processing.value = false;
        return;
    }

    // Envoyer le formulaire
    router.post('/reunions', {
        titre: form.value.titre,
        agenda: form.value.agenda || null,
        duration_minutes: parseInt(form.value.duration_minutes),
        salle_id: form.value.salle_id ? parseInt(form.value.salle_id) : null,
        members: form.value.members.map((m) => m.id),
    });
};

const isFormValid = computed(() => {
    return (
        form.value.titre.trim() !== '' &&
        form.value.duration_minutes >= 15 &&
        form.value.duration_minutes <= 480 &&
        form.value.members.length > 0
    );
});

const durationOptions = computed(() => {
    const options = [];
    for (let i = 15; i <= 480; i += 15) {
        options.push(i);
    }
    return options;
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Créer une Réunion" />

        <div class="py-12">
            <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h2 class="text-2xl font-bold mb-6">Créer une Nouvelle Réunion</h2>

                        <form @submit.prevent="submit" class="space-y-6">
                            <!-- Titre -->
                            <div>
                                <label for="titre" class="block text-sm font-medium text-gray-700"
                                    >Titre de la Réunion <span class="text-red-500">*</span></label
                                >
                                <input
                                    v-model="form.titre"
                                    type="text"
                                    id="titre"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    placeholder="Ex: Réunion d'équipe"
                                    :class="{ 'border-red-500': errors.titre }"
                                />
                                <p v-if="errors.titre" class="mt-1 text-sm text-red-600">
                                    {{ errors.titre }}
                                </p>
                            </div>

                            <!-- Agenda -->
                            <div>
                                <label for="agenda" class="block text-sm font-medium text-gray-700"
                                    >Agenda</label
                                >
                                <textarea
                                    v-model="form.agenda"
                                    id="agenda"
                                    rows="4"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    placeholder="Décrivez le contenu et les objectifs de la réunion..."
                                ></textarea>
                            </div>

                            <!-- Durée -->
                            <div>
                                <label for="duration_minutes" class="block text-sm font-medium text-gray-700"
                                    >Durée (minutes) <span class="text-red-500">*</span></label
                                >
                                <select
                                    v-model.number="form.duration_minutes"
                                    id="duration_minutes"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                    :class="{ 'border-red-500': errors.duration_minutes }"
                                >
                                    <option v-for="duration in durationOptions" :key="duration" :value="duration">
                                        {{ duration }} minute{{ duration > 1 ? 's' : '' }}
                                    </option>
                                </select>
                                <p v-if="errors.duration_minutes" class="mt-1 text-sm text-red-600">
                                    {{ errors.duration_minutes }}
                                </p>
                            </div>

                            <!-- Lieu (optionnel) -->
                            <div>
                                <label for="salle_id" class="block text-sm font-medium text-gray-700"
                                    >Lieu (optionnel)</label
                                >
                                <select
                                    v-model="form.salle_id"
                                    id="salle_id"
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                >
                                    <option :value="null">-- Choisir un lieu --</option>
                                    <option v-for="salle in salles" :key="salle.id" :value="salle.id">
                                        {{ salle.nom }}
                                        <span v-if="salle.localisation">({{ salle.localisation }})</span>
                                        - Capacité: {{ salle.capacite }}
                                    </option>
                                </select>
                            </div>

                            <!-- Participants -->
                            <div>
                                <label for="members" class="block text-sm font-medium text-gray-700"
                                    >Participants <span class="text-red-500">*</span></label
                                >
                                <p class="text-sm text-gray-500 mb-2">
                                    Sélectionnez les participants à la réunion
                                </p>

                                <!-- Participants sélectionnés -->
                                <div class="mb-3 space-y-2">
                                    <div
                                        v-for="member in form.members"
                                        :key="member.id"
                                        class="flex items-center justify-between bg-indigo-50 p-3 rounded-md border border-indigo-200"
                                    >
                                        <div>
                                            <p class="text-sm font-medium text-gray-900">{{ member.name }}</p>
                                            <p class="text-xs text-gray-500">{{ member.email }}</p>
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeMember(member.id)"
                                            class="inline-flex items-center px-2 py-1 bg-red-100 hover:bg-red-200 text-red-800 text-xs rounded"
                                        >
                                            Retirer
                                        </button>
                                    </div>
                                </div>

                                <!-- Champ de recherche pour ajouter participants -->
                                <div class="relative">
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        id="members"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                        placeholder="Rechercher un participant par nom ou email..."
                                        @focus="onFocusUserInput"
                                        @blur="onBlurUserInput"
                                        :class="{ 'border-red-500': errors.members }"
                                    />

                                    <!-- Dropdown de résultats -->
                                    <div
                                        v-if="showUserDropdown && filteredUsers.length > 0"
                                        class="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-300 rounded-md shadow-lg z-10 max-h-48 overflow-y-auto"
                                    >
                                        <button
                                            v-for="user in filteredUsers"
                                            :key="user.id"
                                            type="button"
                                            @click="addMember(user)"
                                            class="w-full text-left px-3 py-2 hover:bg-indigo-50 border-b border-gray-100 last:border-b-0"
                                        >
                                            <p class="text-sm font-medium text-gray-900">{{ user.name }}</p>
                                            <p class="text-xs text-gray-500">{{ user.email }}</p>
                                        </button>
                                    </div>

                                    <!-- Message si aucun utilisateur disponible -->
                                    <div
                                        v-if="
                                            showUserDropdown &&
                                            searchQuery.length > 0 &&
                                            filteredUsers.length === 0
                                        "
                                        class="absolute top-full left-0 right-0 mt-1 bg-white border border-gray-300 rounded-md shadow-lg z-10 p-3"
                                    >
                                        <p class="text-sm text-gray-500">Aucun participant trouvé</p>
                                    </div>
                                </div>

                                <p v-if="errors.members" class="mt-1 text-sm text-red-600">
                                    {{ errors.members }}
                                </p>
                            </div>

                            <!-- Boutons d'action -->
                            <div class="flex gap-3 pt-6 border-t">
                                <button
                                    type="submit"
                                    :disabled="!isFormValid || processing"
                                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    <span v-if="processing" class="mr-2">
                                        <svg
                                            class="animate-spin h-4 w-4"
                                            xmlns="http://www.w3.org/2000/svg"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                        >
                                            <circle
                                                class="opacity-25"
                                                cx="12"
                                                cy="12"
                                                r="10"
                                                stroke="currentColor"
                                                stroke-width="4"
                                            ></circle>
                                            <path
                                                class="opacity-75"
                                                fill="currentColor"
                                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                            ></path>
                                        </svg>
                                    </span>
                                    Créer la Réunion
                                </button>

                                <a
                                    href="/dashboard"
                                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 transition ease-in-out duration-150"
                                >
                                    Annuler
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
