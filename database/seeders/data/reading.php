<?php

return [
    [
        'slug' => 'comprehension-ecrite-1',
        'title' => 'Compréhension écrite — Série 1',
        'skill' => 'reading',
        'duration_minutes' => 20,
        'level' => 'B1-B2',
        'description' => 'Dix documents courts de la vie quotidienne au Canada : courriels, annonces, articles et messages, avec des questions de compréhension détaillée, d’inférence et de vocabulaire.',
        'questions' => [
            [
                'document' => "Objet : Confirmation de votre entrevue d'embauche

Bonjour Mme Tremblay,

Nous avons bien reçu votre candidature au poste de coordonnatrice des admissions à l'Université de Moncton. Nous sommes heureux de vous inviter à une entrevue qui aura lieu le mardi 14 mai à 9 h 30, dans nos bureaux du campus, au pavillon Léopold-Taillon, bureau 214. L'entrevue durera environ quarante-cinq minutes. Veuillez apporter une copie de votre curriculum vitæ ainsi que deux références professionnelles. Si l'horaire ne vous convient pas, écrivez-nous avant le vendredi 11 mai pour convenir d'une autre date.

Cordialement,
Service des ressources humaines",
                'prompt' => "Que doit faire Mme Tremblay si l'horaire proposé ne lui convient pas ?",
                'options' => [
                    'A' => "Se présenter quand même à l'entrevue pour expliquer la situation",
                    'B' => "Écrire à l'université avant le 11 mai pour proposer une autre date",
                    'C' => "Appeler le bureau 214 le matin même de l'entrevue",
                    'D' => "Envoyer un nouveau curriculum vitæ avec d'autres références",
                ],
                'answer' => 'B',
                'explanation' => "Le courriel indique : « écrivez-nous avant le vendredi 11 mai pour convenir d'une autre date ». Il faut donc écrire avant le 11 mai, et non se présenter sans prévenir ni apporter de nouveaux documents.",
            ],
            [
                'document' => "À LOUER : beau 4 et demi rénové, rue Fabre, plateau Mont-Royal. Deux chambres fermées, salon lumineux, cuisine équipée avec lave-vaisselle inclus, balcon arrière. Loyer de 1 650 $ par mois, électricité non incluse. L'appartement n'est pas meublé. Les animaux de compagnie sont acceptés sous certaines conditions : les chats oui, les chiens non. Disponible dès le 1er juillet. La laverie commune se trouve au sous-sol. Visites sur rendez-vous uniquement le samedi, entre 10 h et 16 h. Pour prendre rendez-vous, communiquez avec Marc au 514 555-0192. Le premier mois de loyer doit être payé à la signature du bail.",
                'prompt' => "Quel énoncé au sujet de l'appartement est exact ?",
                'options' => [
                    'A' => 'Il est entièrement meublé.',
                    'B' => 'Les chiens y sont acceptés sans condition.',
                    'C' => 'Il sera disponible au début du mois de juillet.',
                    'D' => "On peut le visiter n'importe quel jour de la semaine.",
                ],
                'answer' => 'C',
                'explanation' => "L'annonce précise « Disponible dès le 1er juillet ». L'appartement n'est pas meublé, les chiens ne sont pas acceptés et les visites se font uniquement le samedi sur rendez-vous.",
            ],
            [
                'document' => "À partir de l'automne prochain, la ligne bleue du métro montréalais comptera cinq nouvelles stations. L'extension vers l'arrondissement de Saint-Léonard et la ville d'Anjou vise à désengorger la ligne verte, actuellement la plus achalandée du réseau. Selon l'agence régionale des transports, plus de 120 000 voyageurs supplémentaires pourraient emprunter le réseau chaque jour. Le projet, évalué à près de quatre milliards de dollars, comprendra aussi des stationnements incitatifs et des arrêts d'autobus réaménagés. Les travaux, entamés il y a trois ans, se poursuivront de nuit afin de limiter les dérangements pour les résidents. L'inauguration officielle est prévue en décembre.",
                'prompt' => "Quelle est l'idée principale de ce texte ?",
                'options' => [
                    'A' => 'La ligne bleue sera prolongée pour répondre à la très forte demande de transport.',
                    'B' => 'Le métro de Montréal est le réseau le plus fréquenté du pays.',
                    'C' => 'Les travaux de nuit dérangent énormément les résidents de Saint-Léonard.',
                    'D' => 'Le projet coûtera plus de cent vingt millions de dollars.',
                ],
                'answer' => 'A',
                'explanation' => "Tout le texte tourne autour du prolongement de la ligne bleue : son objectif (« désengorger la ligne verte »), ses conséquences attendues et ses modalités. Les autres options reprennent un détail ou déforment l'information.",
            ],
            [
                'document' => "Bonjour Mme Diallo, ceci est un message du CLSC des Faubourgs. Un rappel pour votre rendez-vous de vaccination, jeudi le 6 juin à 14 h, au 3e étage, local 312. Veuillez arriver une quinzaine de minutes avant l'heure prévue afin de remplir un formulaire. Apportez votre carte d'assurance maladie et, si possible, votre carnet de vaccination. Si vous ne pouvez pas vous présenter, merci de nous en aviser au moins 24 heures à l'avance, afin que nous puissions offrir cette plage horaire à un autre patient. Des places sont aussi disponibles en soirée si cet horaire ne vous convient pas.",
                'prompt' => "Que peut-on déduire de ce message ?",
                'options' => [
                    'A' => 'La vaccination coûtera plus cher si Mme Diallo choisit un créneau du soir.',
                    'B' => 'Mme Diallo doit payer un dépôt pour conserver sa réservation.',
                    'C' => 'Le CLSC accepte volontiers les patients qui arrivent en retard.',
                    'D' => 'Un retard important pourrait faire perdre sa place à Mme Diallo.',
                ],
                'answer' => 'D',
                'explanation' => "Le message demande d'arriver quinze minutes à l'avance et de prévenir 24 heures à l'avance « afin que nous puissions offrir cette plage horaire à un autre patient ». On en déduit que les retards et absences non signalées entraînent la perte du rendez-vous. Le message ne parle ni de dépôt ni de frais.",
            ],
            [
                'document' => "Rappel aux usagers de la bibliothèque municipale de Gatineau : depuis le 1er avril, les prêts sont limités à vingt documents par carte. Les livres dont le prêt est en souffrance, c'est-à-dire non retournés à la date convenue, entraînent la suspension des privilèges d'emprunt. De plus, tout usager qui endommage un document sera tenu de rembourser le coût du remplacement. La bibliothèque offre par ailleurs un service gratuit de prêt de lecteurs de livres numériques pour les personnes ayant de la difficulté à lire les caractères imprimés. L'accès aux salles d'étude reste libre, sans réservation, du lundi au samedi.",
                'prompt' => "Dans ce texte, que signifie l'expression « en souffrance » ?",
                'options' => [
                    'A' => 'très populaire auprès des lecteurs de la bibliothèque',
                    'B' => 'prêté en ce moment à un autre usager',
                    'C' => "en attente d'être acheté par la bibliothèque",
                    'D' => 'non retourné à la date convenue',
                ],
                'answer' => 'D',
                'explanation' => "Le texte donne lui-même la définition : « en souffrance, c'est-à-dire non retourné à la date convenue ». Ces prêts entraînent la suspension des privilèges d'emprunt.",
            ],
            [
                'document' => "Objet : Le bruit nocturne

Bonjour M. Leduc,

Je vous écris en tant que locataire de l'appartement 3 depuis deux ans. Depuis le début du mois, la ventilation du restaurant du rez-de-chaussée fonctionne toute la nuit et le bruit constant m'empêche de dormir. J'ai déjà mentionné le problème à votre concierge à deux reprises, mais rien n'a changé. Je vous demande donc de faire inspecter l'appareil par un technicien dans les meilleurs délais. Si la situation ne s'améliore pas d'ici deux semaines, je me verrai dans l'obligation de déposer une plainte officielle auprès du Tribunal administratif du logement. Je reste toutefois confiant que nous pourrons régler cette situation à l'amiable.

Bien à vous,
Samira Ouellet",
                'prompt' => "Quelle est l'intention principale de l'autrice de ce courriel ?",
                'options' => [
                    'A' => 'Remercier le propriétaire pour la réparation déjà effectuée',
                    'B' => 'Inviter le propriétaire à venir dîner au restaurant',
                    'C' => 'Obtenir une intervention rapide du propriétaire pour régler le problème',
                    'D' => 'Annoncer son déménagement à la fin du mois',
                ],
                'answer' => 'C',
                'explanation' => "L'autrice demande « de faire inspecter l'appareil par un technicien dans les meilleurs délais » et n'envisage une plainte officielle que si rien ne change. Son but est donc d'obtenir une action rapide, pas de déménager ni de remercier.",
            ],
            [
                'document' => "Poste : commis à la comptabilité (temps plein, 35 heures par semaine)

L'entreprise Les Produits du Nord, basée à Chicoutimi, recherche un commis à la comptabilité. Tâches : saisie des factures, rapprochement bancaire mensuel, préparation des paies. Exigences : diplôme d'études professionnelles en comptabilité, excellente maîtrise d'Excel, français écrit impeccable ; l'anglais est un atout. Expérience minimale : deux ans dans un poste similaire. Salaire : de 45 000 $ à 52 000 $ selon l'expérience, assurance collective après trois mois et quatre semaines de vacances après deux ans. Télétravail possible deux jours par semaine. Les personnes intéressées doivent faire parvenir leur candidature avant le 20 du mois courant ; les entrevues se tiendront en personne à notre bureau.",
                'prompt' => "Lequel des avantages suivants N'EST PAS offert pour ce poste ?",
                'options' => [
                    'A' => 'Une assurance collective',
                    'B' => 'Quatre semaines de vacances',
                    'C' => 'La possibilité de télétravailler une partie de la semaine',
                    'D' => 'Le remboursement des frais de déménagement à Chicoutimi',
                ],
                'answer' => 'D',
                'explanation' => "L'annonce mentionne l'assurance collective, les quatre semaines de vacances et le télétravail partiel, mais elle ne parle à aucun moment du remboursement des frais de déménagement.",
            ],
            [
                'document' => "Chers nouveaux étudiants et nouvelles étudiantes,

Bienvenue au collège La Cité! Votre journée d'accueil aura lieu le 29 août, de 9 h à 15 h, au campus principal. Au programme : présentation des programmes, visite des laboratoires, rencontre des professeurs et information sur les services aux étudiants, dont l'aide financière et le centre d'aide en français. Vous recevrez votre horaire définitif ainsi que votre carte étudiante, qui donne accès à la bibliothèque, au centre sportif et aux tarifs réduits en transport en commun. Cette journée est facultative, mais fortement recommandée, car elle facilite grandement l'intégration. Aucune inscription n'est nécessaire : présentez-vous simplement à l'auditorium à 9 h.",
                'prompt' => "Quel est le sujet principal de ce courriel ?",
                'options' => [
                    'A' => 'Les modalités de paiement des frais de scolarité',
                    'B' => "La présentation de la journée d'accueil destinée aux nouveaux étudiants",
                    'C' => "Les règles d'utilisation de la bibliothèque du collège",
                    'D' => "Le calendrier des examens de la session d'automne",
                ],
                'answer' => 'B',
                'explanation' => "Le courriel présente la journée d'accueil du 29 août : son horaire, son contenu et son utilité. Les cartes étudiantes et les services ne sont mentionnés qu'en tant que détails de cette journée.",
            ],
            [
                'document' => "Salut Karim! Nouvelles de mon déménagement à Sherbrooke : tout s'est bien passé, sauf que le camion de location coûtait le double du prix annoncé. Heureusement, mes cousins m'ont aidé à porter les meubles, sinon j'aurais encore payé pour une deuxième journée de location. L'appartement est plus petit que sur les photos, mais le balcon donne sur la rivière, alors je pardonne. Le voisin du dessus semble tranquille, on verra bien. Viens me visiter quand tu veux : j'ai une chambre d'amis — enfin, un matelas au sol, mais tu es le bienvenu! À bientôt, Lise.",
                'prompt' => "Que peut-on déduire du message de Lise ?",
                'options' => [
                    'A' => 'Elle regrette complètement son déménagement à Sherbrooke.',
                    'B' => "Elle n'a pas encore réussi à s'installer dans son nouvel appartement.",
                    'C' => 'Elle est globalement satisfaite malgré quelques désagréments.',
                    'D' => "Elle a payé ses cousins pour l'aider à transporter ses meubles.",
                ],
                'answer' => 'C',
                'explanation' => "Malgré le prix du camion et un appartement plus petit que prévu, Lise écrit « alors je pardonne » et invite Karim à venir visiter. Elle est donc globalement contente. Ses cousins l'ont aidée gratuitement (« heureusement, mes cousins m'ont aidé »).",
            ],
            [
                'document' => "Objet : Réception de votre demande d'assurance habitation

Madame, Monsieur,

Nous confirmons la réception de votre demande. Avant d'émettre la police, notre agent devra inspecter le logement à une date qui vous conviendra. Notez que toute modification apportée aux renseignements fournis doit nous être signalée sans délai, faute de quoi la police pourrait être annulée. La prime annuelle de 620 $ est payable en deux versements égaux, ou en un seul paiement si vous préférez bénéficier d'un escompte de 5 %. Nous vous transmettrons la proposition détaillée d'ici cinq jours ouvrables.",
                'prompt' => "Dans ce courriel, que signifie le mot « prime » ?",
                'options' => [
                    'A' => "Le montant à payer pour la couverture d'assurance",
                    'B' => 'Un bonus offert aux clients fidèles',
                    'C' => 'La première année du contrat',
                    'D' => 'Une pénalité en cas de paiement en retard',
                ],
                'answer' => 'A',
                'explanation' => "La « prime annuelle de 620 $ » est payable en versements : il s'agit donc du prix de la couverture d'assurance pour une année, et non d'un bonus, d'une pénalité ou d'une durée de contrat.",
            ],
        ],
    ],
    [
        'slug' => 'comprehension-ecrite-2',
        'title' => 'Compréhension écrite — Série 2',
        'skill' => 'reading',
        'duration_minutes' => 25,
        'level' => 'B2',
        'description' => 'Dix documents administratifs et professionnels canadiens : immigration, santé, études, travail et consommation, avec des questions de détail, d’inférence et de vocabulaire plus exigeantes.',
        'questions' => [
            [
                'document' => "Objet : Mise à jour de votre dossier d'immigration

Bonjour,

Votre demande de résidence permanente, présentée dans le cadre d'Entrée express, a fait l'objet d'une mise à jour. Vous avez soumis votre preuve de fonds le 3 mars ; toutefois, la lettre de votre institution financière ne précisait pas le montant en dollars canadiens ni le taux de conversion utilisé. Veuillez nous faire parvenir, dans les trente jours suivant ce message, une nouvelle attestation indiquant clairement le solde disponible, le taux de change appliqué et la date du calcul. À défaut de réponse dans ce délai, votre dossier pourrait être considéré comme abandonné. Vous pouvez déposer le document directement dans votre compte en ligne.",
                'prompt' => "Que doit faire le destinataire de ce courriel ?",
                'options' => [
                    'A' => 'Payer des frais additionnels pour que le traitement continue',
                    'B' => 'Transmettre une nouvelle attestation financière dans un délai de trente jours',
                    'C' => "Se présenter en personne à un bureau d'immigration",
                    'D' => 'Confirmer son adresse postale dans son compte en ligne',
                ],
                'answer' => 'B',
                'explanation' => "Le courriel demande « une nouvelle attestation indiquant clairement le solde disponible » dans « les trente jours suivant ce message ». Aucun frais ni rendez-vous en personne n'est demandé.",
            ],
            [
                'document' => "Objet : Admissibilité conditionnelle au baccalauréat en administration

Chère candidate,

Nous avons le plaisir de vous informer que votre admission au baccalauréat en administration des affaires de l'Université Laval est acceptée à titre conditionnel. Pour que votre admission devienne définitive, vous devrez nous faire parvenir, avant le 1er septembre, le relevé de notes final de votre dernier semestre et réussir le cours de français langue seconde FLS-2104 avec une note minimale de 70 %. Par ailleurs, votre offre d'admission inclut une bourse d'entrée de 3 000 $, renouvelable une fois si vous maintenez une moyenne de 3,5 sur 4,3. Aucune autre condition ne s'applique. Félicitations!",
                'prompt' => "À quelle condition la bourse d'entrée pourra-t-elle être renouvelée ?",
                'options' => [
                    'A' => "Si la candidate termine son premier semestre sans échec",
                    'B' => 'Si la candidate réussit le cours FLS-2104 avec 70 %',
                    'C' => "Si la candidate maintient une moyenne élevée à l'université",
                    'D' => "Si la candidate fait parvenir son relevé de notes final avant le 1er septembre",
                ],
                'answer' => 'C',
                'explanation' => "Le courriel précise que la bourse est « renouvelable une fois si vous maintenez une moyenne de 3,5 sur 4,3 ». Les autres éléments (relevé de notes, cours FLS-2104) sont des conditions d'admission, pas de renouvellement de la bourse.",
            ],
            [
                'document' => "Objet : Couverture d'assurance maladie — nouvelle arrivante

Madame Nguyen,

Le régime d'assurance maladie vous informe que votre période d'attente pour la couverture provinciale prendra fin le 15 juillet. À partir de cette date, vous et les membres de votre famille inscrits sur votre demande serez admissibles aux services assurés. Vous recevrez vos cartes par la poste dans les trois semaines suivantes. En attendant, conservez le présent courriel : les hôpitaux peuvent l'accepter comme preuve d'admissibilité en cas de besoin médical urgent. Notez que certains services, comme les soins dentaires et les médicaments sur ordonnance, ne sont pas couverts par le régime provincial. Des assurances privées complémentaires existent.",
                'prompt' => "Selon le courriel, que devrait faire une personne couverte qui n'a pas encore reçu sa carte ?",
                'options' => [
                    'A' => 'Attendre la réception de la carte avant de consulter un médecin',
                    'B' => "Présenter le courriel comme preuve d'admissibilité",
                    'C' => 'Payer les services et demander un remboursement plus tard',
                    'D' => "Souscrire obligatoirement une assurance privée complémentaire",
                ],
                'answer' => 'B',
                'explanation' => "Le courriel indique : « En attendant, conservez le présent courriel : les hôpitaux peuvent l'accepter comme preuve d'admissibilité en cas de besoin médical urgent ». La personne couverte n'a donc pas besoin d'attendre sa carte.",
            ],
            [
                'document' => "Objet : Changements à l'horaire de la ligne 26

Chers usagers,

À la suite des nombreux commentaires reçus depuis la rentrée, le service des transports de la ville de Longueuil a pris la décision d'ajouter trois départs supplémentaires à la ligne 26 en période de pointe du matin. Nous sommes conscients que l'affluence des étudiants rendait certains trajets inconfortables, voire impraticables. Ces nouveaux départs prendront effet le 8 octobre. Nous remercions tous ceux qui ont pris le temps de nous faire part de leur expérience : c'est elle qui guide nos ajustements. Continuez à nous écrire — chaque observation est consignée et analysée.",
                'prompt' => "Pourquoi l'auteur a-t-il rédigé ce message ?",
                'options' => [
                    'A' => 'Pour annoncer une amélioration du service à la suite des commentaires des usagers',
                    'B' => "Pour expliquer pourquoi la ligne 26 sera supprimée en octobre",
                    'C' => 'Pour annoncer une hausse du prix des titres de transport',
                    'D' => "Pour inviter les usagers à une assemblée publique sur la circulation",
                ],
                'answer' => 'A',
                'explanation' => "L'auteur annonce l'ajout de « trois départs supplémentaires » grâce aux « nombreux commentaires reçus » et remercie les usagers. Il s'agit donc d'une amélioration du service issue des plaintes, et non d'une suppression de ligne ni d'une hausse tarifaire.",
            ],
            [
                'document' => "Objet : Votre candidature au poste d'agent de communications

Monsieur Bouchard,

Nous vous remercions d'avoir soumis votre candidature. Après une évaluation approfondie, nous regrettons de ne pas pouvoir retenir votre dossier pour ce poste. Votre parcours a suscité un vif intérêt chez notre comité et votre entrevue a été fort appréciée ; cependant, la candidate retenue possédait une expérience directe de la gestion de crise, compétence jugée essentielle pour les fonctions à pourvoir. Nous conserverons votre dossier dans notre banque de candidatures pour une période de six mois et vous invitons à postuler à toute future occasion correspondant à votre profil.",
                'prompt' => "Que peut-on déduire de cette lettre ?",
                'options' => [
                    'A' => "Monsieur Bouchard a mal réussi son entrevue.",
                    'B' => "L'entreprise ne recrutera plus pendant six mois.",
                    'C' => "La décision de l'entreprise repose sur une compétence précise qui manquait au candidat.",
                    'D' => "Monsieur Bouchard devrait changer complètement de domaine professionnel.",
                ],
                'answer' => 'C',
                'explanation' => "La lettre précise que la candidate retenue « possédait une expérience directe de la gestion de crise, compétence jugée essentielle ». Le refus repose donc sur un manque précis, alors que l'entrevue a été « fort appréciée ».",
            ],
            [
                'document' => "Le bail au Québec : ce que tout locataire devrait savoir

Au Québec, le bail est un contrat qui lie le locataire et le propriétaire. Pour un logement non meublé, le locataire doit donner un préavis d'au moins trois mois avant de quitter un logement de huit unités ou plus; ce délai est d'un mois pour un logement meublé. Le propriétaire, quant à lui, ne peut pas augmenter le loyer en cours de bail : toute hausse doit être proposée à la reconduction, généralement trois à six mois avant la fin du bail pour un logement non meublé. Le locataire peut refuser l'augmentation; il doit alors s'adresser au Tribunal administratif du logement dans un délai d'un mois.",
                'prompt' => "Combien de temps de préavis un locataire doit-il donner pour un logement meublé ?",
                'options' => [
                    'A' => 'Trois mois',
                    'B' => 'Six mois',
                    'C' => 'Un an',
                    'D' => 'Un mois',
                ],
                'answer' => 'D',
                'explanation' => "Le texte indique que le préavis est « d'au moins trois mois » pour un logement non meublé, mais « d'un mois pour un logement meublé ».",
            ],
            [
                'document' => "Objet : Appareil défectueux — demande de remboursement

Madame, Monsieur,

Le 12 juin dernier, j'ai acheté un aspirateur robot dans votre succursale de la rue Sainte-Catherine. Dès la première utilisation, l'appareil s'arrêtait sans raison et retournait à sa base sans avoir terminé le nettoyage. Après plusieurs essais et une réinitialisation conforme aux instructions du fabricant, les problèmes persistent. L'appareil est manifestement défectueux et, à ce titre, je demande son remboursement complet plutôt qu'une réparation, la panne étant survenue moins de dix jours après l'achat. Vous trouverez en pièce jointe une copie du reçu ainsi qu'une vidéo démontrant le problème. J'attends une réponse rapide.",
                'prompt' => "Dans ce courriel, que signifie le mot « défectueux » ?",
                'options' => [
                    'A' => "Qui coûte trop cher pour son usage réel",
                    'B' => "Qui présente un défaut de fonctionnement",
                    'C' => "Qui n'est plus disponible en magasin",
                    'D' => "Qui a été endommagé pendant le transport",
                ],
                'answer' => 'B',
                'explanation' => "L'appareil « s'arrêtait sans raison » et les problèmes « persistent » malgré la réinitialisation : « défectueux » signifie donc qui ne fonctionne pas correctement, sans que le client ne soit responsable du défaut.",
            ],
            [
                'document' => "Avis aux citoyens — Nouveau calendrier de collecte

La Ville de Terrebonne informe ses citoyens qu'à partir du 1er janvier, la collecte des matières recyclables passera d'une fois par semaine à une fois toutes les deux semaines. Cette modification s'inscrit dans le cadre de la nouvelle entente intermunicipale de traitement, qui permettra de réduire les coûts tout en modernisant les installations. Les bacs bruns pour les matières organiques continueront d'être ramassés chaque semaine, et ce, toute l'année. Des calendriers détaillés seront distribués dans toutes les boîtes aux lettres avant les Fêtes. Les citoyens sont invités à consulter le site Web de la Ville pour toute question.",
                'prompt' => "Quel est le message principal de cet avis ?",
                'options' => [
                    'A' => "La collecte du recyclage sera moins fréquente à compter du nouvel an.",
                    'B' => "La ville abolit la collecte des matières organiques.",
                    'C' => "Les citoyens devront acheter de nouveaux bacs bruns.",
                    'D' => "La collecte des déchets deviendra payante en janvier.",
                ],
                'answer' => 'A',
                'explanation' => "L'annonce centrale de l'avis est que « la collecte des matières recyclables passera d'une fois par semaine à une fois toutes les deux semaines » à partir du 1er janvier. La collecte organique, elle, continue chaque semaine.",
            ],
            [
                'document' => "Objet : Annulation du cours de natation du samedi

Bonjour à tous,

Le cours de natation du samedi 22 septembre, prévu de 10 h à 11 h à la piscine du centre communautaire, est malheureusement annulé en raison d'une fuite d'eau majeure détectée dans le bassin principal vendredi soir. Les techniciens doivent vider partiellement le bassin et vérifier la plomberie. Le cours sera reprogrammé et un message vous sera envoyé dès que le nouveau créneau sera confirmé. Les cours de mardi et de jeudi ne sont pas touchés et auront lieu normalement. Vos frais pour la séance du 22 seront crédités automatiquement sur votre compte.",
                'prompt' => "Que peut-on conclure au sujet de la fuite d'eau ?",
                'options' => [
                    'A' => 'Elle rendra la piscine fermée pendant plusieurs mois.',
                    'B' => 'Elle a déjà été complètement réparée par les techniciens.',
                    'C' => "Sa gravité exige une vérification de l'installation avant de rouvrir le bassin.",
                    'D' => "Elle a été causée par les nageurs du cours précédent.",
                ],
                'answer' => 'C',
                'explanation' => "La fuite est qualifiée de « majeure » et les techniciens « doivent vider partiellement le bassin et vérifier la plomberie ». On conclut donc qu'une inspection est nécessaire avant la réouverture. Le texte ne dit ni qu'elle est réparée, ni qu'elle causera une fermeture de plusieurs mois.",
            ],
            [
                'document' => "Objet : Grille salariale en vigueur

Chers employés,

La nouvelle grille salariale entrera en vigueur le 1er avril et sera appliquée automatiquement sur la paie du 15 avril. Cette grille prévoit une augmentation moyenne de 3,2 %, échelonnée selon les années de service. Les employés comptant moins de deux ans d'ancienneté recevront 2 %, tandis que ceux dépassant dix ans obtiendront jusqu'à 4,1 %. Les heures supplémentaires seront dorénavant payées à temps et demi après quarante heures hebdomadaires, conformément aux normes du travail. Les échelles seront affichées dans la salle du personnel. Contactez les ressources humaines pour toute question.",
                'prompt' => "Que signifie l'expression « en vigueur » dans ce courriel ?",
                'options' => [
                    'A' => "En cours d'application",
                    'B' => "En cours de négociation",
                    'C' => "Réservée aux employés syndiqués",
                    'D' => "Annulée pour l'année en cours",
                ],
                'answer' => 'A',
                'explanation' => "La grille « entrera en vigueur le 1er avril et sera appliquée automatiquement sur la paie du 15 avril » : être en vigueur, c'est donc être appliqué officiellement.",
            ],
        ],
    ],
    [
        'slug' => 'comprehension-ecrite-3',
        'title' => 'Compréhension écrite — Série 3',
        'skill' => 'reading',
        'duration_minutes' => 25,
        'level' => 'B2-C1',
        'description' => 'Dix textes plus complexes : articles d’opinion, avis officiels et courriels professionnels exigeant une compréhension fine des idées, des intentions et du vocabulaire.',
        'questions' => [
            [
                'document' => "Chaque année, des milliers de nouveaux arrivants choisissent le Canada pour bâtir leur avenir. Or, trop d'entre eux se heurtent à un obstacle que les statistiques ignorent : la reconnaissance des diplômes étrangers. On compte dans nos hôpitaux des infirmières formées ailleurs qui occupent des postes de préposées aux bénéficiaires, et dans nos rues des ingénieurs qui conduisent des taxis. Il ne suffit pas d'ouvrir nos frontières ; encore faut-il ouvrir nos ordres professionnels, alléger les procédures et offrir des cours de perfectionnement adaptés. Le talent ne connaît pas de nationalité — mais sans reconnaissance des qualifications, notre pays se prive des compétences mêmes qu'il est allé chercher ailleurs.",
                'prompt' => "Quel est le but principal de l'auteur de ce texte ?",
                'options' => [
                    'A' => "Féliciter le gouvernement pour ses politiques d'immigration",
                    'B' => "Dénoncer la lenteur des infirmières formées à l'étranger",
                    'C' => "Critiquer les nouveaux arrivants qui refusent les emplois offerts",
                    'D' => "Plaider pour une meilleure reconnaissance des qualifications acquises à l'étranger",
                ],
                'answer' => 'D',
                'explanation' => "L'auteur soutient qu'il faut « ouvrir nos ordres professionnels, alléger les procédures et offrir des cours de perfectionnement adaptés ». Son plaidoyer porte donc sur la reconnaissance des diplômes étrangers, qu'il présente comme un « obstacle » injuste.",
            ],
            [
                'document' => "Programme d'aide financière pour l'énergie

Les ménages à faible revenu peuvent obtenir une aide allant jusqu'à 1 200 $ pour des travaux d'isolation ou le remplacement d'un système de chauffage. Pour être admissibles, les demandeurs doivent occuper leur résidence à titre de propriétaire occupant, faire partie d'un ménage dont le revenu est sous le seuil fixé et obtenir, avant les travaux, une évaluation énergétique réalisée par un conseiller certifié. De plus, la résidence doit avoir été construite avant 1990. Les locataires ne sont pas admissibles, mais peuvent diriger leur propriétaire vers le programme. La demande se fait en ligne, avec une preuve de revenu et les soumissions des entrepreneurs. Les travaux doivent être terminés dans les douze mois suivant l'approbation.",
                'prompt' => "Qui peut présenter une demande dans le cadre de ce programme ?",
                'options' => [
                    'A' => "Un propriétaire occupant d'une résidence construite avant 1990",
                    'B' => "Tout locataire dont le loyer dépasse 30 % de son revenu",
                    'C' => "Un locataire dont le propriétaire a déjà reçu une aide similaire",
                    'D' => "Un ménage qui fait construire une maison neuve cette année",
                ],
                'answer' => 'A',
                'explanation' => "Le texte énumère les conditions : « occuper leur résidence à titre de propriétaire occupant » et « la résidence doit avoir été construite avant 1990 ». Le texte précise d'ailleurs que « les locataires ne sont pas admissibles ».",
            ],
            [
                'document' => "Objet : Aménagement des heures de travail

Bonjour Mme Caron,

Comme convenu lors de notre rencontre de mardi, je vous confirme ma demande écrite : je sollicite un aménagement de mes heures de travail afin de débuter à 7 h et de terminer à 15 h, et ce, à compter du 1er octobre. Comme je vous l'ai expliqué, les traitements médicaux de mon conjoint se déroulent chaque semaine en fin d'après-midi, et j'aimerais pouvoir l'accompagner sans épuiser mes congés. Mes collègues sont au courant et la répartition de mes tâches est déjà assurée : Nadia reprendra la permanence de 15 h à 16 h. Je demeure bien entendu disponible pour toute heure supplémentaire au besoin. Merci de votre compréhension.",
                'prompt' => "Que peut-on déduire de ce courriel ?",
                'options' => [
                    'A' => "La demande a déjà été discutée en personne auparavant.",
                    'B' => "L'employée compte démissionner d'ici peu.",
                    'C' => "Nadia a refusé de remplacer l'employée en fin de journée.",
                    'D' => "Mme Caron a déjà refusé une première demande similaire.",
                ],
                'answer' => 'A',
                'explanation' => "Le courriel commence par « Comme convenu lors de notre rencontre de mardi » et « Comme je vous l'ai expliqué » : la demande a donc déjà été abordée en personne avant la confirmation écrite. Rien n'indique un refus ni une démission.",
            ],
            [
                'document' => "Dans plusieurs villes canadiennes, la transformation des bureaux en logements suscite de plus en plus d'enthousiasme. Depuis la pandémie, le télétravail a laissé vide une part importante des tours du centre-ville, et les municipalités y voient une occasion de répondre à la pénurie de logements. Les partisans du projet soulignent que ces bâtiments, déjà raccordés aux services, permettraient de créer des appartements au cœur de quartiers animés. Les sceptiques répondent que la conversion coûte cher : plomberie à refaire, fenêtres à ajouter, planchers profonds qui limitent la lumière naturelle. Toronto et Calgary ont néanmoins lancé des programmes d'incitation, et les premiers projets pilotes livreront leurs unités d'ici deux ans.",
                'prompt' => "Quelle est l'idée principale de ce texte ?",
                'options' => [
                    'A' => "Le télétravail a ruiné l'économie des centres-villes canadiens.",
                    'B' => "La conversion de bureaux en logements est présentée comme une réponse à la crise du logement, malgré des défis importants.",
                    'C' => "Toronto et Calgary ont abandonné leurs projets de conversion.",
                    'D' => "Les conversions de bureaux coûtent toujours moins cher que les constructions neuves.",
                ],
                'answer' => 'B',
                'explanation' => "Le texte expose d'abord l'intérêt de la transformation des bureaux vides « pour répondre à la pénurie de logements », puis présente les objections des « sceptiques ». L'idée principale combine donc l'opportunité et les défis de cette solution.",
            ],
            [
                'document' => "Le conseil municipal a approuvé, à l'unanimité, la subvention demandée pour la restauration de l'ancien théâtre du boulevard Saint-Laurent. Le bâtiment, vétuste depuis des années, avait vu son toit se dégrader au point que la Ville en avait exigé la fermeture en 2019. Les travaux, qui débuteront au printemps, prévoient le renforcement de la structure, la réfection complète de la toiture et la remise en état de la façade d'origine, dont les briques seront nettoyées une à une. Le théâtre devrait rouvrir ses portes dans trois ans, avec une salle de 420 places et un volet jeunesse. La Ville estime que les retombées touristiques seront importantes pour le quartier.",
                'prompt' => "Dans ce texte, le mot « vétuste » signifie :",
                'options' => [
                    'A' => "Trop grand pour le nombre de ses usagers",
                    'B' => "Protégé par une loi municipale",
                    'C' => "Transformé pour un autre usage",
                    'D' => "En mauvais état à cause de sa vieillesse",
                ],
                'answer' => 'D',
                'explanation' => "Le texte précise que le bâtiment « vétuste depuis des années » avait « son toit se dégrader » jusqu'à la fermeture en 2019. « Vétuste » désigne donc un édifice usé et délabré par le vieillissement.",
            ],
            [
                'document' => "Objet : Renouvellement de votre permis de stationnement résidentiel

Madame, Monsieur,

Votre permis de stationnement résidentiel expire le 31 mars. Le renouvellement s'effectue uniquement en ligne, sur le portail citoyen, et ne peut être fait plus de trente jours avant la date d'expiration. Munissez-vous du certificat d'immatriculation du véhicule et d'une preuve de résidence de moins de trois mois. Le tarif annuel demeure de 84 $ ; toutefois, les véhicules électriques bénéficient d'une exemption de la moitié des frais. Une fois la demande approuvée, l'autocollant sera expédié sous cinq jours ouvrables. Notez que les permis ne sont pas transférables entre véhicules ni entre résidents.",
                'prompt' => "Quel avantage les propriétaires de véhicules électriques obtiennent-ils ?",
                'options' => [
                    'A' => "Un permis entièrement gratuit",
                    'B' => "Un délai de renouvellement plus long",
                    'C' => "Une réduction de la moitié des frais",
                    'D' => "Un stationnement prioritaire près des services",
                ],
                'answer' => 'C',
                'explanation' => "Le courriel indique que « les véhicules électriques bénéficient d'une exemption de la moitié des frais ». Ils paient donc 42 $ au lieu de 84 $, mais pas un permis gratuit.",
            ],
            [
                'document' => "Vous préparez le TCF Canada? Ne laissez pas la compréhension écrite réduire vos chances! Nos ateliers du samedi matin, donnés par des professeurs certifiés, vous entraînent sur des textes authentiques : annonces, courriels professionnels, articles de presse. En huit semaines, vous apprendrez à repérer les informations clés, à gérer votre temps et à éviter les pièges des questions à choix multiples. Les groupes sont limités à douze personnes afin que chacun reçoive une rétroaction personnalisée. Nos anciens participants améliorent en moyenne leur score de deux niveaux. Les places partent vite chaque session — inscrivez-vous dès aujourd'hui et bénéficiez du tarif hâtif jusqu'au 15 du mois!",
                'prompt' => "Quel est le principal objectif de ce texte ?",
                'options' => [
                    'A' => "Informer les candidats sur les dates des prochaines sessions d'examen",
                    'B' => "Expliquer en détail le fonctionnement de l'examen TCF Canada",
                    'C' => "Recruter des professeurs certifiés pour donner les ateliers",
                    'D' => "Convaincre le lecteur de s'inscrire rapidement à l'atelier",
                ],
                'answer' => 'D',
                'explanation' => "Le texte est publicitaire : il utilise des phrases incitative comme « inscrivez-vous dès aujourd'hui », « Les places partent vite » et promet des résultats concrets. Son but est de pousser le lecteur à s'inscrire vite, pas d'expliquer l'examen.",
            ],
            [
                'document' => "Les files d'attente dans les salles d'urgence de la province continuent de s'allonger. Selon les plus récentes données, un patient sur quatre a attendu plus de huit heures avant d'être vu par un médecin. Les autorités répliquent que la situation reflète surtout le mauvais usage des urgences : une grande partie des consultations pourrait être traitée dans une clinique sans rendez-vous ou par le service d'info-santé téléphonique. Les groupes de patients rappellent toutefois que le manque de médecins de famille force des centaines de milliers de résidents à n'avoir d'autre choix que l'urgence, faute de suivi régulier. Un programme d'ajout de patients aux pratiques médicales est en cours de déploiement.",
                'prompt' => "Quelle cause profonde des longues attentes le texte suggère-t-il ?",
                'options' => [
                    'A' => "La lenteur du service téléphonique d'info-santé",
                    'B' => "Le manque de médecins de famille pour assurer un suivi régulier",
                    'C' => "La réticence des patients à se déplacer jusqu'aux cliniques",
                    'D' => "L'absence totale de cliniques sans rendez-vous dans la province",
                ],
                'answer' => 'B',
                'explanation' => "Les groupes de patients rappellent que « le manque de médecins de famille force des centaines de milliers de résidents à n'avoir d'autre choix que l'urgence, faute de suivi régulier ». C'est la cause profonde présentée par le texte.",
            ],
            [
                'document' => "Objet : Suivi du projet d'implantation

Bonjour à toutes et à tous,

Voici l'échéancier révisé du projet d'implantation du nouveau système de gestion. La phase de conception est terminée et la migration des données débutera le 4 novembre, pour une durée estimée à trois semaines. Veuillez noter que le système actuel sera inaccessible le week-end du 16 et 17 novembre ; planifiez vos tâches en conséquence. Les formations du personnel auront lieu à distance, par blocs de deux heures, entre le 25 novembre et le 6 décembre. Chaque service doit confirmer la participation de ses employés auprès de son représentant d'ici vendredi. La date de mise en production complète demeure fixée au 13 janvier.",
                'prompt' => "Dans ce courriel, que signifie le mot « échéancier » ?",
                'options' => [
                    'A' => "Un budget prévisionnel du projet",
                    'B' => "Un calendrier des étapes et des dates du projet",
                    'C' => "Une liste des employés à former",
                    'D' => "Un rapport de fin de projet",
                ],
                'answer' => 'B',
                'explanation' => "L'« échéancier révisé » énumère des étapes avec leurs dates : migration « le 4 novembre », formation « entre le 25 novembre et le 6 décembre », mise en production « le 13 janvier ». Il s'agit donc d'un calendrier de réalisation.",
            ],
            [
                'document' => "Bénévoles recherchés — Banque alimentaire du quartier

La Banque alimentaire Saint-Pierre cherche des bénévoles pour la période des Fêtes. Les tâches comprennent le tri des dons, la préparation des paniers et l'accueil des familles. Aucune expérience n'est requise ; une courte formation d'une heure est offerte sur place. Nous demandons un minimum d'un quart de travail de trois heures par semaine, du 1er décembre au 15 janvier. Les quarts sont disponibles du mardi au samedi, en matinée ou en après-midi. Un certificat de bénévolat est remis sur demande — utile pour un dossier de demande de citoyenneté ou de résidence permanente, ou tout simplement pour l'expérience. Écrivez-nous pour vous inscrire.",
                'prompt' => "Quel engagement minimal les bénévoles doivent-ils accepter ?",
                'options' => [
                    'A' => "Trois heures par semaine pendant la période des Fêtes",
                    'B' => "Un quart de travail chaque jour ouvrable",
                    'C' => "Une formation payée de dix heures en classe",
                    'D' => "Deux week-ends complets par mois",
                ],
                'answer' => 'A',
                'explanation' => "L'annonce demande « un minimum d'un quart de travail de trois heures par semaine, du 1er décembre au 15 janvier ». La formation d'une heure est offerte gratuitement sur place et n'est pas un engagement supplémentaire.",
            ],
        ],
    ],
];
