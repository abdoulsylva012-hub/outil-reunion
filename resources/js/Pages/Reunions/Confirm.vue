<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AttachmentUploader from '@/Components/AttachmentUploader.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    meeting: Object,
    slotData: { type: Array, default: () => [] },
    salles: { type: Array, default: () => [] },
    membersCount: { type: Number, default: 0 },
    recommendedSlotId: { type: Number, default: null },
});

const selectedSlotId = ref(null);
const selectedSalleId = ref(null);
const confirming = ref(false);
const errorMessage = ref(null);
const errorList = ref({});

const page = usePage();

// Filtrer les salles par capacité suffisante
const sallesFiltrees = computed(() => {
    return props.salles.filter(s => s.capacite >= props.membersCount);
});

// Vérifier si la combinaison est valide
const canConfirm = computed(() => {
    return selectedSlotId.value !== null && selectedSalleId.value !== null;
});

// Récupérer le créneau sélectionné
const selectedSlot = computed(() => {
    return props.slotData.find(s => s.id === selectedSlotId.value);
});

// Récupérer la salle sélectionnée
const selectedSalle = computed(() => {
    return props.salles.find(s => s.id === selectedSalleId.value);
});

// Score maximum pour la barre de progression
const maxScore = computed(() => {
    return Math.max(...props.slotData.map(s => s.score), 1);
});

// Total des votes maximum pour la barre de progression des votes
const maxVotes = computed(() => {
    return Math.max(...props.slotData.map(s => s.votes.total), 1);
});

// Couleurs pour les badges de score
function scoreColor(score) {
    if (score >= 10) return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
    if (score >= 5) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200';
    return 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200';
}

// Largeur de barre de progression
function barWidth(value, max) {
    return Math.round((value / max) * 100);
}

async function handleConfirm() {
    if (!canConfirm.value || confirming.value) return;
    
    confirming.value = true;
    errorMessage.value = null;
    errorList.value = {};

    try {
        router.post(route('reunions.confirm', props.meeting.id), {
            horaire_id: selectedSlotId.value,
            salle_id: selectedSalleId.value,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                // Redirigé automatiquement par Inertia
            },
            onError: (errors) => {
                // Gérer les erreurs de validation (422)
                if (errors.message) {
                    errorMessage.value = errors.message;
                }
                if (errors.horaire_id) {
                    errorList.value.horaire_id = errors.horaire_id;
                }
                if (errors.salle_id) {
                    errorList.value.salle_id = errors.salle_id;
                }
                // Erreurs génériques
                if (typeof errors === 'string') {
                    errorMessage.value = errors;
                } else if (Array.isArray(errors)) {
                    errorMessage.value = errors.join(', ');
                }
            },
            onFinish: () => {
                confirming.value = false;
            },
        });
    } catch (e) {
        console.error('Erreur lors de la confirmation', e);
        errorMessage.value = 'Une erreur inattendue est survenue.';
        confirming.value = false;
    }
}
</script>

<template>
    <Head title="Confirmer la réunion" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Confirmer — {{ meeting?.titre }}
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl sm:px-6 lg:px-8">
                <!-- En-tête avec infos -->
                <div class="mb-6 rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                Participants : <span class="font-semibold text-gray-900 dark:text-gray-100">{{ membersCount }}</span>
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                Statut : 
                                <span class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                    EN_VOTE
                                </span>
                            </p>
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            Sélectionnez un créneau et une salle pour confirmer la réunion.
                        </div>
                    </div>
                </div>

                <!-- Message d'erreur global -->
                <div v-if="errorMessage" 
                     class="mb-6 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-4">
                    <div class="flex">
                        <svg class="h-5 w-5 text-red-400 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd" />
                        </svg>
                        <p class="ml-3 text-sm text-red-700 dark:text-red-200">{{ errorMessage }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <!-- Colonne de gauche : Tableau des créneaux (2/3) -->
                    <div class="lg:col-span-2">
                        <div class="rounded-lg bg-white shadow-sm dark:bg-gray-800 overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                                    Créneaux proposés
                                </h3>
                            </div>

                            <!-- En-tête du tableau -->
                            <div class="hidden md:grid grid-cols-12 gap-4 px-6 py-3 bg-gray-50 dark:bg-gray-700/50 text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                <div class="col-span-2">Créneau</div>
                                <div class="col-span-1 text-center">Score</div>
                                <div class="col-span-2 text-center">Votes OK</div>
                                <div class="col-span-2 text-center">Si besoin</div>
                                <div class="col-span-2 text-center">Indispo</div>
                                <div class="col-span-3 text-center">Barre des votes</div>
                            </div>

                            <!-- Lignes du tableau -->
                            <div v-for="(slot, index) in slotData" :key="slot.id"
                                 :class="[
                                     'grid grid-cols-1 md:grid-cols-12 gap-3 md:gap-4 px-4 md:px-6 py-4 border-b border-gray-100 dark:border-gray-700/50 cursor-pointer transition',
                                     selectedSlotId === slot.id 
                                         ? 'bg-indigo-50 dark:bg-indigo-900/20 border-l-4 border-l-indigo-500' 
                                         : 'hover:bg-gray-50 dark:hover:bg-gray-700/30 border-l-4 border-l-transparent',
                                     index % 2 === 0 ? 'bg-white dark:bg-gray-800' : 'bg-gray-50/50 dark:bg-gray-800/50'
                                 ]"
                                 @click="selectedSlotId = slot.id">
                                
                                <!-- Version mobile: affichage compact -->
                                <div class="md:hidden col-span-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center gap-2">
                                            <input type="radio" :checked="selectedSlotId === slot.id" 
                                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500" 
                                                   @click.stop="selectedSlotId = slot.id" />
                                            <span class="font-medium text-gray-900 dark:text-gray-100">
                                                {{ slot.debut_a }} — {{ slot.termine_a }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', scoreColor(slot.score)]">
                                                Score: {{ slot.score }}
                                            </span>
                                            <span v-if="slot.is_recommended" 
                                                  class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 dark:bg-indigo-900 dark:text-indigo-200">
                                                ★ Recommandé
                                            </span>
                                        </div>
                                    </div>
                                    <!-- Mini barres de progression mobile -->
                                    <div class="flex h-2 rounded-full overflow-hidden bg-gray-200 dark:bg-gray-700">
                                        <div v-if="slot.votes.ok > 0" 
                                             class="bg-green-500 transition-all" 
                                             :style="{ width: barWidth(slot.votes.ok, maxVotes) + '%' }"></div>
                                        <div v-if="slot.votes.si_besoin > 0" 
                                             class="bg-orange-400 transition-all" 
                                             :style="{ width: barWidth(slot.votes.si_besoin, maxVotes) + '%' }"></div>
                                        <div v-if="slot.votes.indispo > 0" 
                                             class="bg-red-500 transition-all" 
                                             :style="{ width: barWidth(slot.votes.indispo, maxVotes) + '%' }"></div>
                                    </div>
                                    <div class="flex justify-between mt-1 text-xs text-gray-500 dark:text-gray-400">
                                        <span>OK {{ slot.votes.ok }}</span>
                                        <span>Si besoin {{ slot.votes.si_besoin }}</span>
                                        <span>Indispo {{ slot.votes.indispo }}</span>
                                    </div>
                                </div>

                                <!-- Version desktop -->
                                <div class="hidden md:flex col-span-2 items-center gap-2">
                                    <input type="radio" :checked="selectedSlotId === slot.id" 
                                           class="h-4 w-4 text-indigo-600 focus:ring-indigo-500" 
                                           @click.stop="selectedSlotId = slot.id" />
                                    <div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                            {{ slot.debut_a }}
                                        </span>
                                        <span class="text-sm text-gray-500 dark:text-gray-400"> — </span>
                                        <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                            {{ slot.termine_a }}
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="hidden md:flex col-span-1 items-center justify-center">
                                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', scoreColor(slot.score)]">
                                        {{ slot.score }}
                                    </span>
                                </div>
                                
                                <div class="hidden md:flex col-span-2 items-center justify-center">
                                    <span class="text-sm font-semibold text-green-600 dark:text-green-400">{{ slot.votes.ok }}</span>
                                    <span v-if="slot.required_ok > 0" class="ml-1 text-xs text-green-500 dark:text-green-400">
                                        ({{ slot.required_ok }} requis)
                                    </span>
                                </div>
                                
                                <div class="hidden md:flex col-span-2 items-center justify-center">
                                    <span class="text-sm font-semibold text-orange-500 dark:text-orange-400">{{ slot.votes.si_besoin }}</span>
                                </div>
                                
                                <div class="hidden md:flex col-span-2 items-center justify-center">
                                    <span class="text-sm font-semibold text-red-500 dark:text-red-400">{{ slot.votes.indispo }}</span>
                                </div>
                                
                                <div class="hidden md:flex col-span-3 items-center gap-2">
                                    <div class="flex-1 h-3 rounded-full overflow-hidden bg-gray-200 dark:bg-gray-700">
                                        <div class="flex h-full">
                                            <div v-if="slot.votes.ok > 0" 
                                                 class="bg-green-500 transition-all duration-500" 
                                                 :style="{ width: barWidth(slot.votes.ok, maxVotes) + '%' }"
                                                 :title="'OK: ' + slot.votes.ok"></div>
                                            <div v-if="slot.votes.si_besoin > 0" 
                                                 class="bg-orange-400 transition-all duration-500" 
                                                 :style="{ width: barWidth(slot.votes.si_besoin, maxVotes) + '%' }"
                                                 :title="'Si besoin: ' + slot.votes.si_besoin"></div>
                                            <div v-if="slot.votes.indispo > 0" 
                                                 class="bg-red-500 transition-all duration-500" 
                                                 :style="{ width: barWidth(slot.votes.indispo, maxVotes) + '%' }"
                                                 :title="'Indispo: ' + slot.votes.indispo"></div>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 min-w-[2rem] text-right">
                                        {{ slot.votes.total }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="slotData.length === 0" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Aucun créneau défini pour cette réunion.
                            </div>
                        </div>
                    </div>

                    <!-- Colonne de droite : Sélecteur de salle + Confirmer -->
                    <div class="space-y-6">
                        <!-- Carte : Créneau sélectionné -->
                        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                            <h3 class="text-base font-medium text-gray-900 dark:text-gray-100 mb-4">
                                Créneau sélectionné
                            </h3>
                            <div v-if="selectedSlot" class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Début</span>
                                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ selectedSlot.debut_a }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Fin</span>
                                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ selectedSlot.termine_a }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600 dark:text-gray-400">Score</span>
                                    <span :class="['inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium', scoreColor(selectedSlot.score)]">
                                        {{ selectedSlot.score }}
                                    </span>
                                </div>
                                <div v-if="selectedSlot.is_recommended" 
                                     class="mt-3 flex items-center gap-2 rounded-md bg-indigo-50 dark:bg-indigo-900/30 p-3">
                                    <span class="text-lg">★</span>
                                    <span class="text-sm font-medium text-indigo-700 dark:text-indigo-300">
                                        Créneau recommandé
                                    </span>
                                </div>
                            </div>
                            <div v-else class="text-sm text-gray-400 dark:text-gray-500 italic">
                                Aucun créneau sélectionné
                            </div>
                        </div>

                        <!-- Carte : Sélecteur de salle -->
                        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
                            <h3 class="text-base font-medium text-gray-900 dark:text-gray-100 mb-4">
                                Salle
                            </h3>

                            <!-- Message si aucune salle n'a la capacité suffisante -->
                            <div v-if="sallesFiltrees.length === 0" 
                                 class="rounded-md bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 p-3">
                                <p class="text-sm text-red-700 dark:text-red-200">
                                    Aucune salle n'a une capacité suffisante pour {{ membersCount }} participants.
                                </p>
                            </div>

                            <!-- Liste des salles filtrées -->
                            <div v-else class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                <div v-for="salle in sallesFiltrees" :key="salle.id"
                                     :class="[
                                         'flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition',
                                         selectedSalleId === salle.id
                                             ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 dark:border-indigo-400'
                                             : 'border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600'
                                     ]"
                                     @click="selectedSalleId = salle.id">
                                    <input type="radio" :checked="selectedSalleId === salle.id" 
                                           class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 shrink-0"
                                           @click.stop="selectedSalleId = salle.id" />
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100 truncate">
                                                {{ salle.nom }}
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400 ml-2 shrink-0">
                                                {{ salle.capacite }} places
                                            </span>
                                        </div>
                                        <p v-if="salle.localisation" class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                            {{ salle.localisation }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Message d'erreur pour la salle -->
                            <p v-if="errorList.salle_id" class="mt-2 text-sm text-red-600 dark:text-red-400">
                                {{ errorList.salle_id[0] || errorList.salle_id }}
                            </p>
                        </div>

                        <!-- Bouton Confirmer -->
                        <button @click="handleConfirm"
                                :disabled="!canConfirm || confirming"
                                :class="[
                                    'w-full py-3 px-4 rounded-lg font-semibold text-sm transition flex items-center justify-center gap-2',
                                    canConfirm && !confirming
                                        ? 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm'
                                        : 'bg-gray-300 dark:bg-gray-700 text-gray-500 dark:text-gray-400 cursor-not-allowed'
                                ]">
                            <svg v-if="confirming" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                            </svg>
                            <span v-if="confirming">Confirmation en cours…</span>
                            <span v-else>Confirmer la réunion</span>
                        </button>

                        <!-- Bouton Télécharger .ics -->
                        <a :href="route('reunions.download-ics', meeting.id)"
                           target="_blank"
                           class="w-full py-3 px-4 rounded-lg font-semibold text-sm transition flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white shadow-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-4m0 0V8m0 4l4-4m-4 4l-4-4M4 12a8 8 0 1116 0 8 8 0 01-16 0z" />
                            </svg>
                            <span>Télécharger .ics</span>
                        </a>

                        <!-- Récapitulatif de la confirmation -->
                        <div v-if="selectedSlot && selectedSalle" 
                             class="rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
                            <h4 class="text-sm font-medium text-green-800 dark:text-green-200 mb-2">
                                Récapitulatif
                            </h4>
                            <div class="space-y-1 text-sm text-green-700 dark:text-green-300">
                                <p><span class="font-medium">Créneau :</span> {{ selectedSlot.debut_a }} — {{ selectedSlot.termine_a }}</p>
                                <p><span class="font-medium">Salle :</span> {{ selectedSalle.nom }} ({{ selectedSalle.capacite }} places)</p>
                                <p><span class="font-medium">Participants :</span> {{ membersCount }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section fichiers joints -->
                <div class="mt-8">
                    <AttachmentUploader :meeting="meeting" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

