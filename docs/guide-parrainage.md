# Guide du programme de parrainage

Ce guide explique le fonctionnement du parrainage pour les membres et pour l’administration de Réussir TCF Canada.

## 1. Vue d’ensemble

Chaque compte dispose d’un code et d’un lien de parrainage uniques. Quand une personne s’inscrit ou effectue son premier achat grâce à ce lien, le parrain touche une commission calculée sur le montant encaissé.

- Taux par défaut : **20 %** du premier paiement confirmé.
- Délai de rétention par défaut : **14 jours** avant validation.
- Durée d’attribution du lien : **30 jours** après le clic.
- Devise : celle du paiement du filleul (par exemple CAD ou RWF).

## 2. Guide membre

### Trouver votre lien

1. Connectez-vous à votre espace.
2. Ouvrez **Mon compte → Parrainage** (ou l’onglet **Parrainage** dans la navigation).
3. Copiez votre lien avec le bouton **Copier le lien**, ou partagez votre code affiché à côté.

Votre lien ressemble à :

```
https://reussir-tcf-tef-canada.ca/inscription?ref=ABCD2345
```

Il ouvre directement la page d’inscription avec votre code déjà renseigné.

### Comment ça marche

1. **Partagez votre lien** sur WhatsApp, les réseaux sociaux, par e-mail ou de vive voix avec votre code.
2. **Votre filleul s’inscrit** : le code est repris automatiquement s’il arrive par votre lien, ou il peut le saisir dans le champ « Code de parrainage » du formulaire d’inscription.
3. **Vous touchez votre commission** lorsque son premier paiement est confirmé. Le lien reste actif pendant 30 jours : même si votre filleul s’inscrit plus tard, l’attribution est conservée.

### Conditions et règles

- Seul le **premier achat** du filleul donne droit à une commission (réglage modifiable par l’administration).
- Vous ne pouvez pas être votre propre parrain.
- Les comptes administrateurs et enseignants ne peuvent pas être parrainés.
- Un membre ne peut être attribué qu’à un seul parrain.
- Un membre déjà payant ne peut plus être attribué à un nouveau parrain.
- Un clic répété du même appareil sur le même lien dans les 24 heures n’est compté qu’une seule fois.

### Statuts de commission

| Statut | Signification |
| --- | --- |
| **En attente** | Le paiement est confirmé, la commission attend la fin du délai de rétention. |
| **Validée** | Le délai de rétention est terminé, la commission est disponible pour le versement. |
| **Payée** | La commission a été versée par l’équipe. |
| **Annulée** | Le paiement a été remboursé ou la commission a été annulée par l’administration. |

### Remboursements

- **Remboursement total** : la commission passe à **Annulée** et son montant est ramené à zéro.
- **Remboursement partiel** : la commission est recalculée sur le montant net conservé.

### Suivi dans votre espace

La page **Parrainage** affiche :

- le nombre de **clics** sur votre lien ;
- le nombre de **filleuls inscrits** ;
- le nombre de **premiers achats confirmés** ;
- vos **gains disponibles**, **versés** et **en attente** ;
- la liste de vos **commissions** et de vos **filleuls**.

Le versement des commissions validées est effectué par l’équipe, puis marqué comme **Payée** dans votre historique.

## 3. Guide administrateur

### Accéder au programme

Dans **Administration → Parrainage**, retrouvez les indicateurs, les réglages, les commissions et les filleuls.

### Réglages

- **Programme actif** : active ou suspend le parrainage. Lorsqu’il est suspendu, aucun clic n’est enregistré et aucune nouvelle attribution n’est créée.
- **Taux de commission (%)** : pourcentage appliqué aux nouveaux paiements (0 à 50 %).
- **Délai de rétention (jours)** : durée avant qu’une commission en attente ne passe automatiquement en **Validée**.
- **Durée d’attribution du lien (jours)** : durée de vie du cookie de parrainage chez le visiteur.
- **Premier achat uniquement** : si activé, seule la première commande du filleul génère une commission.
- **Mode arbre** : rémunère aussi les parrains des niveaux supérieurs sur chaque achat du réseau.
- **Niveaux du réseau** : nombre total de niveaux rémunérés (0 = tous les niveaux / illimité, 1 = parrain direct seulement).
- **Taux des niveaux supérieurs (%)** : pourcentage appliqué au parrain de niveau 2, 3, etc. (5 % par défaut).

### Gérer les commissions

Pour chaque commission en attente ou validée :

- **Valider** : passe la commission de **En attente** à **Validée** avant la fin du délai.
- **Marquer payée** : enregistre le versement et la date de paiement.
- **Annuler** : passe la commission en **Annulée** (sans supprimer le paiement).

Le filtre de statut permet de retrouver rapidement les commissions en attente ou validées.

### Validation automatique

Une tâche planifiée (`php artisan referrals:approve`, toutes les heures) valide automatiquement les commissions dont la date de disponibilité est atteinte. En local, lancez :

```powershell
& 'C:\xampp\php\php.exe' artisan referrals:approve
```

Sur le serveur, le planificateur Laravel s’en charge via le service `scheduler`.

## 4. Informations techniques

- Les codes de parrainage sont générés automatiquement à la création de chaque compte (8 caractères, sans caractères ambigus).
- Les commissions sont créées au moment de la confirmation du paiement par Stripe, Dodo Payments ou MoPay.
- Chaque paiement ne peut générer qu’une seule commission.
- Les remboursements mettent automatiquement à jour la commission associée.
- Les tests automatisés du programme se trouvent dans `tests/Feature/ReferralTest.php`.
