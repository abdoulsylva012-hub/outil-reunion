<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    meeting: Object,
    horaires: { type: Array, default: () => [] },
    userVotes: { type: Object, default: () => ({}) },
    scores: { type: Object, default: () => ({}) },
});

const isVotingOpen = computed(() => props.meeting?.status === 'EN_VOTE');
const isClosed = computed(() => props.meeting?.status === 'CONFIRMER' || props.meeting?.status === 'ANNULER');

// État local pour les scores (mis à jour via AJAX)
const localScores = ref({ ...props.scores });
const localUserVotes = ref({ ...props.userVotes });
const submitting = ref(null); // horaire_id en cours

function voteLabel(vote) {
    const labels = { ok: 'OK', si_besoin: 'Si besoin', indispo: 'Indisponible' };
    return labels[vote] ?? vote;
}

function voteColor(vote) {
    const colors = {
        ok: 'bg-green-500 hover:bg-green-600 text-white',
        si_besoin: 'bg-orange-400 hover:bg-orange-500 text-white',
        indispo: 'bg-red-500 hover:bg-red-600 text-white',
    };
    return colors[vote] ?? 'bg-gray-300';
}

function voteActiveColor(vote) {
    const colors = {
        ok: 'bg-green-700 ring-2 ring-green-300 text-white',
        si_besoin: 'bg-orange-600 ring-2 ring-orange-300 text-white',
        indispo: 'bg-red-700 ring-2 ring-red-300 text-white',
    };
    return colors[vote] ?? 'bg-gray-300';
}

async function castVote(horaireId, vote) {
    if (!isVotingOpen.value) return;
    submitting.value = horaireId;

    try {
        const response = await fetch(route('reunions.vote.store', props.meeting.id), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ horaire_id: horaireId, vote }),
        });

        if (!response.ok) throw new Error('Erreur serveur');

        const data = await response.json();
        if (data.success && data.newScore) {
            localScores.value[horaireId] = data.newScore;
        }
        localUserVotes.value[horaireId] = vote;
    } catch (e) {
        console.error('Échec du vote', e);
    } finally {
        submitting.value = null;
    }
}

function progressWidth(score, total) {
    if (total === 0) return 0;
    return Math.round((score / total) * 100);
}
</script>

<template>
    <Head title="Vote" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                Vote - {{ meeting?.titre }}
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <!-- Message si le vote est clôturé -->
                <div v-if="isClosed"
                     class="mb-6 rounded-lg bg-yellow-100 dark:bg-yellow-900/30 border border-yellow-300 dark:border-yellow-700 p-4 text-yellow-800 dark:text-yellow-200 text-center font-semibold">
                    🗳️ Vote clôturé
                </div>

                <div v-if="isVotingOpen"
                     class="mb-6 rounded-lg bg-blue-100 dark:bg-blue-900/30 border border-blue-300 dark:border-blue-700 p-4 text-blue-800 dark:text-blue-200 text-center">
                    Cliquez sur un créneau pour voter. Vous pouvez modifier votre vote à tout moment.
                </div>

                <!-- Message si EN_VOTE mais pas encore de participant connecté (ne devrait pas arriver avec middleware auth) -->
                <div v-if="!isVotingOpen && !isClosed && meeting?.status === 'BROUILLON'"
                     class="mb-6 rounded-lg bg-gray-100 dark:bg-gray-700/50 p-4 text-center text-gray-500 dark:text-gray-400">
                    Cette réunion n'est pas encore ouverte au vote.
                </div>

                <!-- Liste des créneaux -->
                <div v-for="h in horaires" :key="h.id"
                     class="mb-6 rounded bg-white p-6 shadow-sm dark:bg-gray-800">

                    <!-- Titre du créneau -->
                    <div class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                        {{ h.debut_a }} — {{ h.termine_a }}
                    </div>

                    <!-- Boutons de vote -->
                    <div v-if="isVotingOpen" class="flex flex-wrap gap-3 mb-5">
                        <button v-for="v in ['ok', 'si_besoin', 'indispo']" :key="v"
                                :disabled="submitting === h.id"
                                :class="localUserVotes[h.id] === v
                                    ? voteActiveColor(v)
                                    : voteColor(v)"
                                class="px-5 py-2 rounded-lg font-medium transition disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                                @click="castVote(h.id, v)">
                            {{ voteLabel(v) }}
                        </button>

                        <span v-if="submitting === h.id" class="text-sm text-gray-400 self-center">
                            Enregistrement…
                        </span>
                    </div>

                    <!-- Barre de progression horizontale des scores -->
                    <div class="mt-4">
                        <div class="flex h-6 rounded-full overflow-hidden bg-gray-200 dark:bg-gray-700 text-xs font-medium text-white">
                            <!-- OK -->
                            <div v-if="progressWidth(localScores[h.id]?.ok || 0, localScores[h.id]?.total || 0) > 0"
                                 class="flex items-center justify-center bg-green-500 transition-all duration-500"
                                 :style="{ width: progressWidth(localScores[h.id]?.ok || 0, localScores[h.id]?.total || 0) + '%' }"
                                 :title="'OK: ' + (localScores[h.id]?.ok || 0)">
                                <span v-if="progressWidth(localScores[h.id]?.ok || 0, localScores[h.id]?.total || 0) > 15">
                                    {{ localScores[h.id]?.ok || 0 }}
                                </span>
                            </div>
                            <!-- Si besoin -->
                            <div v-if="progressWidth(localScores[h.id]?.si_besoin || 0, localScores[h.id]?.total || 0) > 0"
                                 class="flex items-center justify-center bg-orange-400 transition-all duration-500"
                                 :style="{ width: progressWidth(localScores[h.id]?.si_besoin || 0, localScores[h.id]?.total || 0) + '%' }"
                                 :title="'Si besoin: ' + (localScores[h.id]?.si_besoin || 0)">
                                <span v-if="progressWidth(localScores[h.id]?.si_besoin || 0, localScores[h.id]?.total || 0) > 15">
                                    {{ localScores[h.id]?.si_besoin || 0 }}
                                </span>
                            </div>
                            <!-- Indispo -->
                            <div v-if="progressWidth(localScores[h.id]?.indispo || 0, localScores[h.id]?.total || 0) > 0"
                                 class="flex items-center justify-center bg-red-500 transition-all duration-500"
                                 :style="{ width: progressWidth(localScores[h.id]?.indispo || 0, localScores[h.id]?.total || 0) + '%' }"
                                 :title="'Indisponible: ' + (localScores[h.id]?.indispo || 0)">
                                <span v-if="progressWidth(localScores[h.id]?.indispo || 0, localScores[h.id]?.total || 0) > 15">
                                    {{ localScores[h.id]?.indispo || 0 }}
                                </span>
                            </div>
                        </div>

                        <!-- Légende des scores -->
                        <div class="flex items-center gap-6 mt-2 text-xs text-gray-500 dark:text-gray-400">
                            <span class="flex items-center gap-1">
                                <span class="inline-block w-3 h-3 rounded-full bg-green-500"></span>
                                OK: {{ localScores[h.id]?.ok || 0 }}
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="inline-block w-3 h-3 rounded-full bg-orange-400"></span>
                                Si besoin: {{ localScores[h.id]?.si_besoin || 0 }}
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="inline-block w-3 h-3 rounded-full bg-red-500"></span>
                                Indispo: {{ localScores[h.id]?.indispo || 0 }}
                            </span>
                            <span class="font-medium">Total: {{ localScores[h.id]?.total || 0 }}</span>
                        </div>
                    </div>
                </div>

                <div v-if="horaires.length === 0" class="text-center text-gray-500 dark:text-gray-400 py-8">
                    Aucun créneau défini pour cette réunion.
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

