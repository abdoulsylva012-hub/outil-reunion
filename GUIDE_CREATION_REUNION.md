# Guide d'Utilisation - Système de Création de Réunion

## 🎯 Vue d'ensemble

Un nouveau système complet de création de réunion a été implémenté, permettant aux administrateurs et organisateurs de créer facilement des réunions avec les fonctionnalités suivantes:

- ✅ Ajout de participants (avec recherche)
- ✅ Choix du lieu (optionnel)
- ✅ Définition de la durée
- ✅ Ajout d'un agenda
- ✅ Gestion des autorisations (Admin & Organisateur seulement)

---

## 📝 Utilisation

### Accès au Formulaire
1. Connectez-vous avec un compte **Admin** ou **Organisateur**
2. Cliquez sur le bouton "Créer une Réunion" ou allez à `/reunions/create`

### Remplissage du Formulaire

#### **Titre de la Réunion** (Obligatoire)
- Entrez le titre de la réunion (max 255 caractères)
- Exemple: "Réunion d'équipe mensuelle"

#### **Agenda** (Optionnel)
- Décrivez les objectifs et le contenu de la réunion
- Maximum 5000 caractères
- Utile pour communiquer les points à traiter

#### **Durée** (Obligatoire)
- Sélectionnez la durée estimée de la réunion
- Options: 15 min à 480 min (8 heures) par pas de 15 minutes
- Par défaut: 60 minutes

#### **Lieu** (Optionnel)
- Choisissez une salle parmi la liste disponible
- Les salles affichent leur capacité
- Le lieu peut être défini plus tard si nécessaire

#### **Participants** (Obligatoire - minimum 1)
1. Cliquez sur le champ "Rechercher un participant"
2. Tapez le nom ou l'email du participant
3. Cliquez sur le participant dans la liste
4. Le participant apparaît dans la section "Participants sélectionnés"
5. Pour retirer un participant, cliquez sur "Retirer"

**Fonctionnalités de recherche:**
- Recherche instantanée parmi les utilisateurs locaux
- Recherche en API si l'utilisateur n'est pas trouvé localement
- Affichage du nom et email du participant
- Les utilisateurs déjà sélectionnés sont masqués de la liste

---

## 🔄 Flux de Création

```
1. Remplir le formulaire
   ↓
2. Valider les données
   ↓
3. Créer l'enregistrement Meeting
   ↓
4. Ajouter les participants (statut: EN_ATTENTE)
   ↓
5. Redirection vers Dashboard
   ↓
6. Ajouter les créneaux horaires (prochaine étape)
   ↓
7. Publier la réunion (état: EN_VOTE)
   ↓
8. Les participants votent
   ↓
9. Confirmer avec le créneau et la salle choisis
```

---

## 📋 États de la Réunion

| État | Description | Actions Possibles |
|------|-------------|-------------------|
| **BROUILLON** | Réunion nouvellement créée | Modifier les participants, ajouter créneaux, publier |
| **EN_VOTE** | Réunion publiée en attente des votes | Lancer le vote, consulter les résultats |
| **CONFIRMER** | Réunion finalisée avec créneau et salle | Générer ICS, consulter les détails |
| **ANNULER** | Réunion annulée | Affichage uniquement |

---

## 🔐 Permissions

### Qui peut créer une réunion?
- ✅ **Administrateurs** (role: admin)
- ✅ **Organisateurs** (role: organisateur)
- ❌ Participants (role: participant)

### Qui peut modifier une réunion?
- L'organisateur original
- Un administrateur

---

## ⚙️ Données Stockées

### Table `reunion`
```sql
- id: ID unique
- titre: Titre de la réunion
- agenda: Contenu/objectifs
- organizer_id: ID de l'organisateur
- duration_minutes: Durée en minutes
- salle_id: ID du lieu (nullable)
- status: État actuel (BROUILLON, EN_VOTE, CONFIRMER, ANNULER)
- deadline_vote: Date limite du vote (nullable)
- final_slot_id: Créneau horaire final (nullable)
- created_at, updated_at: Timestamps
```

### Table `membre_reunion` (Participants)
```sql
- id: ID unique
- reunion_id: ID de la réunion
- user_id: ID du participant
- role: 'required' ou 'optional'
- invite_status: État de l'invitation
  - EN_ATTENTE: En attente de réponse
  - ACCEPTER: A accepté
  - REFUSER: A refusé
  - TENTATIVE: Tentative de join
```

---

## 📌 Points Importants

1. **Les participants sont obligatoires** - Au moins 1 participant doit être sélectionné

2. **Les créneaux horaires sont ajoutés après** - Après la création, vous devez ajouter les créneaux horaires disponibles

3. **Le lieu peut être défini plus tard** - Il est optionnel à la création mais obligatoire à la confirmation

4. **Les notifications** - Les participants recevront une notification lors de la publication de la réunion

5. **La durée est indicative** - Elle peut être modifiée lors de l'ajout des créneaux horaires

---

## 🐛 Dépannage

### Le formulaire n'apparaît pas?
- Vérifiez que vous êtes connecté
- Vérifiez que votre rôle est Admin ou Organisateur

### Les participants ne s'ajoutent pas?
- Vérifiez que vous n'êtes pas en train de vous ajouter vous-même
- Essayez de rechercher avec le nom complet ou l'email

### La création échoue?
- Vérifiez que tous les champs obligatoires sont remplis
- Vérifiez qu'au moins 1 participant est sélectionné
- Vérifiez que la durée est entre 15 et 480 minutes

---

## 🚀 Prochaines Étapes Après la Création

Une fois la réunion créée, vous pouvez:

1. **Ajouter des créneaux horaires** - Proposez plusieurs créneaux aux participants
2. **Publier la réunion** - Lancez le processus de vote
3. **Consulter les résultats** - Voyez les votes des participants
4. **Confirmer la réunion** - Choisissez le créneau et la salle finaux

---

## 📞 Support Technique

Pour toute question ou problème:
1. Contactez votre administrateur système
2. Vérifiez la documentation technique dans `/memories/repo/meeting_creation_system.md`
