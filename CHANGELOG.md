## 0.36.19 — 23/12/2026
- Renommage de l'ancienne Base tampon en kompBuffer : l'onglet d'administration, le titre de la page et les mentions du fichier de configuration portent le nom de l'application. Les routes techniques /admin/basetampon restent inchangées.

## 0.36.18 — 22/12/2026
- Vue élève : correction du routage de l aperçu élève qui produisait une erreur interne. Le bouton d ouverture d un élève fonctionne de nouveau, ainsi que les routes formateur « volumes » et « livret » ayant le même défaut.

## 0.36.17 — 22/12/2026
- Nouvelle session de formation : la période (début et fin) est maintenant placée avant le nom. Un nom de session est proposé automatiquement à partir du titre choisi, par exemple « Collège - 5ème - Technologies » pour EN-TECH-5E, et reste modifiable avant la création. L assistant suit le même ordre.
- La case « Créer malgré des liens REAC non validés » est masquée et désactivée pour les programmes d éducation nationale, qui n ont pas de liens REAC.

## 0.36.16 — 22/12/2026
- Nouvelle session de formation et assistant : préfiltre par source (RNCP ou Éducation nationale). Seuls les titres ayant atteint le niveau validé dans kompBuffer sont proposés : volume validé et compétences prêtes, ce qui écarte les fiches sans compétences.
- Programmes de technologie : les compteurs affichent désormais les thèmes, compétences, critères, savoir-faire et savoirs réels lus dans le programme et sa check-list, au lieu de 0 compétence et 0 critère. La création d une session depuis un programme généré est également prise en charge.

## 0.36.15 — 22/12/2026
- Volume horaire validé dans kompBuffer : la lecture des certifications connaît désormais volume_heures, volume_mode et volume_valide (avec repli tant que la migration 025 du buffer n est pas appliquée). La création d une session depuis un titre et l assistant « Nouvelle session » reprennent automatiquement le volume validé.
- Les listes de titres et l écran Base tampon affichent « volume validé · X h » ou « volume à valider · X h » ; le volume prérempli reste modifiable dans l assistant.

## 0.36.14 — 22/12/2026
- Nouvelle session de formation : la liste des titres actifs était vide à cause d'une colonne `millesime` inexistante sur `rncp_certification` dans la requête (l'erreur était masquée). Le millésime est désormais lu sur le document REAC analysé, et le même défaut est corrigé dans les deux lectures faites à la création. Un même titre peut donc de nouveau avoir plusieurs sessions, chacune avec son propre libellé et ses propres étudiants.
- Mode sombre : les accordéons par source et leurs cartes de formation gardaient un fond blanc et des textes sombres. Les couleurs suivent maintenant le thème, sur la page Formations comme dans Administration → Formations.

## 0.36.13 – 22/12/2026
- Dossier de la barre latérale : un dossier comptant une formation ouvrait une page vide. Le filtre compare l'identifiant du dossier de la formation à celui du lien, mais la requête des formations ne renvoyait pas ce dossier (`folder_id`) : toutes les cartes étaient écartées. Le champ est désormais renvoyé, et « Titres professionnels - Tertiaire » affiche bien sa formation.
- Sans changement pour l'affichage « Toutes les formations » ni pour les autres filtres.

## 0.36.12 — 22/12/2026
- Page Formations : les formations sont rangées dans un accordéon par source, « RNCP · Titres professionnels » puis « Éducation nationale · Programmes scolaires » (et « Sans source » au besoin). Chaque en-tête indique le nombre de formations ; le premier volet est ouvert, les autres s'ouvrent au toucher. Accordéon natif, sans script.
- Onglet Administration → Formations : mêmes accordéons par source ; les dossiers restent rappelés à l'intérieur de chaque source. Le déplacement, le renommage et la suppression d'une formation sont inchangés.
- La source est lue sur la certification du buffer via le code de la formation ; une formation sans code reste classée « Sans source ».

## 0.36.11 — 20/12/2026
- Les entrees du profil quittent le volet et reviennent dans le menu du compte, ouverts par
  l'avatar de l'en-tete : Mon compte, Mot de passe, Administration, Calendrier, Visite guidee
  et Se deconnecter, en CSS pur.
- L'en-tete retrouve la lune pour basculer clair / sombre et la cloche des notifications,
  prete pour le futur systeme, avec sa pastille de compteur.
- Le volet reste donc consacre aux formations, a l'administration et aux dossiers.

## 0.36.10 — 20/12/2026
- Le nom affiche ne depend plus de la configuration du serveur : les anciens gabarits
  reprennent kompBoard, l'ancien titre restant en base n'a plus d'effet.
- L'onglet Base tampon passe par la meme page que les autres onglets d'administration,
  donc meme en-tete, meme volet et memes onglets partout.
- Le mode sombre couvre maintenant les panneaux, tableaux, champs, pastilles, messages
  et onglets des pages d'administration, qui gardaient des couleurs claires en dur.

## 0.36.9 — 20/12/2026
- La rubrique Compte du volet reunit toutes les entrees du profil : Mon compte, Mot de passe,
  Calendrier, Theme clair / sombre, Visite guidee, Notifications et Se deconnecter.
- La bascule clair / sombre fonctionne aussi sur les pages d'administration, par un fichier
  de script separe : aucun script en ligne, le choix reste enregistre dans le navigateur.
- Notifications figure deja dans le menu, en attente du systeme d'envoi prevu ensuite.

## 0.36.8 — 20/12/2026
- Le volet de gauche porte une rubrique Compte commune a toutes les pages : Mon compte,
  Calendrier, Visite guidee et Se deconnecter, en plus de l'acces Administration.
- L'onglet Maintenance etait dessine par une autre page que Dossiers, Formations et
  Utilisateurs : il passe par la meme en-tete, le meme volet et la meme barre d'onglets.
- Retour au bleu du projet d'origine : bandeau marine, recherche claire sur fond sombre,
  volet legerement bleute et onglet actif en marine au lieu du violet.

## 0.36.7 — 20/12/2026
- Le nom s'écrit désormais kompBoard partout : bandeau, titres d'onglet, pieds de page,
  page de connexion, espace élève, manifeste, installateur, messages du terminal et documentation.
  Les chemins techniques (dossier kompboard, URL /kompbc, préfixe board_) ne changent pas.

## 0.36.6 — 20/12/2026
- Le volet de gauche devient rabattable sur grand écran : un chevron le réduit à une bande d'icônes,
  et le contenu reprend la largeur libérée. Sur mobile, le bouton à trois traits continue d'ouvrir le volet.
- L'entrée Administration ouvre un sous-menu vers ses onglets : Dossiers, Formations, Utilisateurs,
  Maintenance, Déploiement et Base tampon, sans repasser par la barre d'onglets. Tout est en CSS pur,
  sans JavaScript en ligne.

## 0.36.5 — 20/12/2026
- La barre d'onglets de l'administration devient identique sur tous les écrans : Dossiers, Formations,
  Utilisateurs, Maintenance, Déploiement, Base tampon, avec le même style et le même libellé partout.
- Les pages Dossiers, Formations, Maintenance et Base tampon n'affichent plus « Tableaux » ni une barre
  amputée de Déploiement.

## 0.36.4 — 20/12/2026
- Le volet de gauche des pages rendues par l'ancien gabarit (Dossiers, Maintenance, formations) reprend
  le menu du reste de l'application : Formations, Administration, puis Dossiers avec « Toutes les
  formations » et la liste des dossiers, au lieu de Tableau de bord / Mes tableaux / Calendrier.
- Les dossiers sont desormais listes par PHP, sans attendre le script de navigation.

## 0.36.3 — 20/12/2026
- L'accès à la base tampon devient un onglet à part entière de la barre d'administration, placé après
  Déploiement, avec une pastille et un liseré bleu marine #14304a qui rappellent kompBuffer.
- Le même marquage est repris dans la barre de la vue Base tampon, en clair comme en thème sombre.
  Aucun changement de comportement : l'onglet ouvre la même page et la même entrée automatique.

## 0.36.2 — 20/12/2026
- Administration : nouvel onglet « Base tampon ». Il liste les formations mises en favori dans kompBuffer
  avec leur etat : 1 chargement de la fiche, 2 referentiel charge (REAC ou programme), puis liens a valider et
  simulation prete.
- Un bouton ouvre kompBuffer deja connecte, par une entree automatique qui passe la cle en parametre.
  Adresse et cle se reglent dans la configuration : buffer.url et buffer.secret.

# Journal des évolutions — kompBoard

## 0.36.1 — Horaires en popup et barre tricolore

- Le bloc des horaires quitte le flux du tableau : il s'ouvre en popup depuis Gérer > Horaires.
- La barre de progression de l'en-tête reprend les trois couleurs, vert pour validé, jaune pour en cours, rouge pour à revoir, et gris pour non évalué.


## 0.36.0 — Vue étudiant accessible

- Le menu Vue ouvre la vue de n'importe quel étudiant, y compris pour un formateur de la session et non plus seulement pour l'administration.
- Un incident d'affichage ne produit plus une page d'erreur interne : la raison est écrite à l'écran et dans le journal, avec une vue de repli.


## 0.35.9 — En-tête du plateau allégé

- L'en-tête du plateau ne garde que la barre de progression et une ligne de synthèse : compétences, critères, savoir-faire et savoirs validés.
- Le titre Plateau de la formation disparaît et les neuf liens encombrants sont remplacés par deux menus : Vue, avec la vue de chaque étudiant, et Gérer, avec dossier auditeur, livret ECF, étiquettes, formateurs et suivi de l'activité.


## 0.35.8 — Titre nettoyé et étiquettes modifiables

- Le titre de la carte ne répète plus le code de compétence, déjà affiché en petit au-dessus : le titre commence directement sur la première ligne.
- Les étiquettes se gèrent depuis la carte : croix sur chaque pastille pour la retirer, et un bloc « + Étiquette » pour rattacher une étiquette existante ou en créer une avec sa couleur.


## 0.35.7 — Compteurs dans les onglets

- Chaque onglet de la carte affiche son compteur en pastille : commentaires, activités et cahier de texte.
- Les onglets prennent la forme de pastilles, celle de l'onglet actif en violet, pour rester lisibles sur mobile.


## 0.35.6 — Onglets au-dessus des formulaires

- L'onglet s'appelle désormais Commentaires, sur la carte comme dans le popover du plateau.
- La barre d'onglets passe au-dessus du contenu : le formulaire de note ou de réponse apparaît sous la sélection de l'onglet, et non plus au-dessus.


## 0.35.5 — Popover réduit à la barre

- Le popover d'une compétence ne garde que la barre de progression : le statut, l'échéance, les compteurs de listes et le détail des cases ne s'affichent plus, seuls le pourcentage et la barre restent.


## 0.35.4 — Compteurs du popover et échéance

- Le popover d'une compétence reprend les compteurs calculés pour la carte : il affiche désormais le même pourcentage, au lieu de 0 % sur 0 case.
- L'échéance est masquée dans le popover comme sur la fiche, en attendant sa réintégration.


## 0.35.3 — Formateurs en pastilles et échéance masquée

- La fiche de compétence affiche les formateurs affectés en pastilles rondes avec leurs deux initiales, prêtes à recevoir une image d'avatar quand elle existera.
- Un bouton plus ouvre la liste des formateurs de la session, avec le choix du rôle, pour en affecter un autre manuellement.
- Le champ Échéance est masqué pour le moment, le code reste en place pour le réintégrer plus tard.


## 0.35.2 — Erreur interne sur le tableau et la vue apprenant

- Le calcul des statistiques par compétence et de la progression de l'apprenant ne peut plus faire tomber la page : une requête en échec renvoie des compteurs à zéro et l'erreur part au journal au lieu de s'afficher à l'écran.


## 0.35.1 — Correction du pourcentage par compétence

- Le numérateur ne compte plus que les coches des apprenants actifs du tableau : les états laissés par des élèves désinscrits gonflaient le chiffre jusqu'à 253 %.
- Le pourcentage est borné à 100 %, et le dénominateur reste le nombre de contrôles de la compétence multiplié par les apprenants actifs.


## 0.35.0 — Compteur de validation par compétence

- Chaque compétence porte désormais son pourcentage de validations, calculé comme pour la formation : cases vertes divisées par le nombre de contrôles de la compétence multiplié par le nombre d'apprenants.
- Il s'affiche sur la carte, en pastille à côté des comptes de critères, de savoir-faire et de savoirs, avec une barre tricolore fine, et en grand dans le popover avec le détail cases vertes, en cours, à revoir et non renseignées.


## 0.34.9 — Comptage par apprenant

- Chaque contrôle est désormais compté pour chaque apprenant : le pourcentage est le nombre de validations obtenues divisé par les 270 contrôles multipliés par le nombre d'apprenants du tableau.
- La correction individuelle après validation de groupe se lit donc directement : une case jaune ou rouge retire sa part au chiffre global, une case jamais renseignée reste bleue.


## 0.34.8 — Pourcentage des check-lists validées

- Le pourcentage d'une formation est le nombre de check-lists validées divisé par les 270 contrôles du référentiel, 33 critères, 172 savoir-faire et 65 savoirs.
- Une check-list ne compte validée que lorsque tous les apprenants du tableau le sont ; une correction individuelle la fait ressortir en jaune ou en rouge, et une ligne jamais renseignée reste bleue. La correction individuelle reste possible après la validation de groupe.


## 0.34.7 — Progression réelle de la session et progression de l'apprenant

- La barre d'une formation compte désormais chaque case élève × contrôle des trois listes : bleu tant qu'une case n'est pas renseignée, vert pour un acquis, jaune pour un en cours, rouge hachuré pour un à revoir. Une session qui démarre est donc majoritairement bleue, et 100 % signifie que tous les contrôles ont été renseignés pour tous les élèves.
- La vue apprenant gagne le même bandeau « Ma progression », calculé sur ses seules cases.


## 0.34.6 — Couleurs calées sur la validation réelle

- Le vert ne compte plus que les contrôles effectivement validés, c'est-à-dire ceux dont l'état majoritaire du groupe est acquis : le total vert rejoint exactement les compteurs des trois listes, 15 sur 33 critères, 127 sur 172 savoir-faire, 51 sur 65 savoirs.
- Les lignes non applicables ont leur propre segment gris, et les lignes non évaluées restent en bleu.


## 0.34.5 — Barre de progression segmentée

- La barre de progression est découpée en quatre segments proportionnels qui affichent leur pourcentage : bleu pour les lignes à acquérir, vert pour les acquis, rouge hachuré pour les à revoir, jaune pour les en cours.
- Le détail chiffré reste sous la barre, avec une pastille bleue pour les lignes non évaluées.


## 0.34.4 — Progression globale des listes de contrôle

- Le pourcentage d'une formation ne porte plus sur les seuls critères : il mesure la part des listes de contrôle évaluées, critères de performance, savoir-faire et savoirs confondus. Il atteint 100 % quand toutes les lignes ont un état.
- La barre de progression est désormais tricolore et proportionnelle aux lignes vertes, ambre et rouges, avec le détail chiffré sous la barre et le rappel des critères au vert.


## 0.34.3 — Couleurs des pastilles dans les listes

- Les cases d'état des trois listes ouvertes depuis le plateau (critères, savoir-faire, savoirs) sont de nouveau colorées : vert pour acquis, ambre pour en cours, rouge pour non acquis, gris pour non évalué.
- Les règles de couleur existaient sur la carte de compétence mais manquaient dans la fenêtre du plateau.


## 0.34.2 — Colonnes de l'apprenant

- Les quatre colonnes de la vue apprenant s'appellent désormais **À acquérir**, **En cours**, **À revoir** et **Acquis**.
- Même vocabulaire sur la pastille d'état de chaque carte : plus de « à venir » ni de « à consolider » côté apprenant.


## 0.34.1 — Vue apprenant pour l'administrateur

- L'administrateur peut ouvrir la vue d'un apprenant sans quitter son compte : lien « Vue apprenant » sur chaque ligne de la liste des étudiants.
- La session bascule sur cet apprenant, avec un bandeau violet « Aperçu — vue apprenant » et un lien « Quitter l'aperçu » qui ramène à la liste des étudiants du tableau.
- Le bandeau est présent sur le tableau de l'apprenant, son cahier de texte et le détail d'une compétence.
- Accès réservé au rôle admin : un professeur qui suit le lien est renvoyé à l'accueil.


## 0.34.0 — Livret ECF

- Nouvelle fonction **Livret ECF** : une fiche par activité type et par candidat, sur le modèle du livret d'évaluations passées en cours de formation (IFPDL).
- Une **activité type** regroupe des compétences du plateau (administrateur) ; le livret en déduit les compétences mobilisées, leur état pour le candidat et les séances du cahier de texte correspondantes.
- Chaque fiche porte : compétences évaluées et état, séances réalisées, verdict « avoir satisfait / ne pas avoir satisfait », points d'attention, compétences à réévaluer, visas des formateurs concernés, avis du jury (administrateur).
- Bandeau de couverture : compétences abordées / total du référentiel, pour vérifier que les huit compétences sont couvertes avant le jury.
- Impression A4 : une activité type par page, boutons masqués.
- Accès : pastille « Livret ECF » du plateau. Schéma 013 (tables `board_ecf_activities`, `board_ecf_activity_cards`, `board_ecf_livrets`, `board_ecf_visas`) — à appliquer depuis Maintenance.


Ce fichier retrace les demandes successives et leur livraison. La version en service est lue dans `version.txt` ; l'onglet Déploiement affiche ce journal et le README installés.

## 0.32.0
- Les listes de contrôle (critères, savoir-faire, savoirs) sont accessibles depuis la carte qui s'ouvre en popover sur le plateau, dans la même fenêtre à trois onglets.

## 0.31.0
- Onglet « Élève » retiré du bas de carte : les élèves se trouvent sous chaque liste de contrôle.
- Onglet Activités transformé en journal des derniers événements : coches, séances du cahier de texte, notes internes et messages, activités.

## 0.30.2
- La coche de groupe s'applique réellement à tous les élèves et repeint les pastilles individuelles ; compteur rafraîchi sans rechargement.

## 0.30.1
- Onglets de la fenêtre de contrôle lisibles : trois segments égaux, onglet actif en blanc sur violet.

## 0.30.0
- Listes de contrôle déplacées dans une fenêtre à trois onglets ouverte depuis la carte ; chaque ligne devient un accordéon.

## 0.29.3
- Champ description supprimé de la carte et du popover (redondant avec les listes de contrôle).

## 0.29.2
- En-tête de carte réduit : échéance et formateurs seulement ; bloc, domaine et étape retirés car déjà portés par les pastilles et le fil d'Ariane.

## 0.29.1
- Bloc « Équipe de la compétence » retiré : l'évaluation reste réservée aux formateurs affectés à la carte.

## 0.29.0
- Étiquettes du formateur présentées en pastilles colorées dans un sélecteur multiple.

## 0.28.0
- Rattachement à une session obligatoire avant les étiquettes ; les étiquettes proposées découlent des compétences des sessions rattachées ; table de liaison créée à la volée si absente.

## 0.27.0
- Étiquettes de charge de formation en sélection multiple ; création d'étiquette (nom, famille, couleur).

## 0.26.0
- Rattachement aux sessions par boutons, une erreur explicite remplace l'échec silencieux.

## 0.25.0
- Affectation d'un formateur depuis le popover du plateau ; affectation automatique du professeur qui ouvre une compétence sans porteur.

## 0.24.1
- Correction du chemin du script des coches (`/public/js/...`), cause du rechargement constaté.

## 0.24.0
- Coche unique à cycle vide → en cours → acquis → non acquis → vide, enregistrée en Ajax, compteur rafraîchi sans rechargement.

## 0.23.0
- Onglet admin « Utilisateurs », panneau d'ajout d'un utilisateur.

## 0.22.0
- Listes de contrôle séparées en trois onglets ; coche de groupe ; accordéon « Élèves » par ligne.

## 0.21.0
- Autorisation liée à la session : un professeur non rattaché est en lecture seule ; bloc « Équipe de la compétence » et page Étiquettes.

## 0.20.0
- Onglet « Chargés de formation » (table `board_session_trainers`).

## 0.19.0
- Assistant de création de session en quatre étapes ; étiquettes de charge de formation.

## 0.18.0
- Volumes horaires par session.

## 0.17.0
- Journal des validations (schéma 009).

## Principes retenus
- Une carte = une compétence (CP) ; les listes portent les critères, les savoir-faire et les savoirs.
- Seuls les formateurs affectés à la carte évaluent ; le groupe d'abord, l'individu ensuite.
- Pas de JavaScript en ligne : les scripts sont servis depuis `public/js/`.
- Le buffer de certification reste en lecture seule ; seules les familles `board_` et `buffer_` sont écrites.
