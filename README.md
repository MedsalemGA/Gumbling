# Le Musée des Paris Temporels • 2046

> Nuit de l'Info 2026 — défi « All in sur l'expérience utilisateur » (thème : Ergonomie & accessibilité).
> Sujet : **Musée des réussites de l'Humanité**. Aucun argent réel : tous les jetons sont fictifs.

Un musée de 2006 à 2046 que l'on visite **en pariant**. Chaque carte révèle une invention, vraie ou
inventée par le « Croupier », une IA maison. Le visiteur mise des jetons nommés **Souvenirs** sur
« avant / après 2030 » ou bien **dénonce l'hallucination** quand il croit la carte générée par l'IA.

Un **avatar flottant du Croupier**, branché sur un LLM, tente de manipuler le visiteur. Son humeur et
l'atmosphère du musée changent selon le succès de son plan.

> ⚠️ **Le Croupier LLM ne fonctionne qu'avec une vraie clé API.** Sans clé valide, le jeu reste
> entièrement jouable, mais l'avatar ne dit que des **répliques locales prédéfinies** (peu nombreuses,
> donc répétitives). Voir la section 6, « Activer le Croupier LLM ».

---

## 1. Où se trouve chaque fonctionnalité, et comment l'utiliser

| Fonctionnalité | Fichier | Comment l'utiliser |
| --- | --- | --- |
| Écran de jeu | `frontend/src/app/components/game.component.ts` | Page d'accueil (`/`). |
| Carte « Comment jouer » | `frontend/src/app/components/how-to-play-modal.component.ts` | S'ouvre seule à la première visite (tutoriel en 6 étapes). Bouton **Comment jouer ?** dans l'en-tête pour la rouvrir. |
| Avatar flottant du Croupier (LLM) | `frontend/src/app/components/croupier-avatar.component.ts` | Visage en bas à gauche : clic pour ouvrir / réduire la bulle. Affiche la réplique, la technique utilisée et la jauge d'emprise. |
| Service du Croupier LLM | `frontend/src/app/services/croupier-llm.service.ts` | Calcule l'emprise et l'humeur, appelle le backend, joue des répliques locales si l'API est indisponible. |
| Route LLM (backend) | `backend/app/Http/Controllers/CroupierTalkController.php` | `POST /api/croupier/talk` : appelle l'API Groq côté serveur avec la clé du `.env`. |
| Hall du musée 3D & parallaxe | `frontend/src/app/components/hall-background.component.ts` | Arrière-plan WebGL Three.js paresseux (sablier, particules, grille) + repli CSS. |
| Carte-souvenir 3D + mise + pari | `frontend/src/app/components/card-stage.component.ts` | Carte 3D (retournement, inclinaison, reflet holo), pioche 3D, mise (10 / 25 / All-In), pari « Avant / Après 2030 » ou **Dénoncer l'hallucination**. |
| Pile de jetons & pioche 3D | `frontend/src/app/components/chip-stack.component.ts`, `card-deck.component.ts` | Pile de jetons évoluant avec le solde et pioche avec dé temporel (repli SVG). |
| Illustrations SVG & confettis | `frontend/src/app/components/room-illustration.component.ts`, `confetti-canvas.component.ts` | Illustrations vectorielles par salle et pluie de jetons dorés à la victoire. |
| Croupier, salles, IA explicable, journal | `frontend/src/app/components/croupier-panel.component.ts` | Colonne de droite : profil, choix de salle, « Vision croupier », « Au hasard », journal de table. |
| Collection / restauration | `frontend/src/app/components/collection-strip.component.ts` | Bandeau du bas : état de chaque archive de la salle (Restaurée / Échouée / En cours / Verrouillée). |
| Roulette des paradoxes 3D | `frontend/src/app/components/wheel-modal.component.ts`, `roulette-wheel.component.ts` | Roue 3D qui décélère sur le modificateur tiré toutes les 3 bonnes réponses. |
| Ticket de caisse + export PNG | `frontend/src/app/components/receipt-modal.component.ts` | Bouton **Ticket** en haut à droite, animation d'impression, puis **Exporter en PNG**. |
| Page 404 thématisée | `frontend/src/app/components/not-found.component.ts` | Ouvrir une URL inconnue (ex. `http://localhost:4200/salle-impossible`). |
| Sons (Web Audio) | `frontend/src/app/services/sound.service.ts` | Bouton **Son coupé / Son actif** dans l'en-tête. |
| Cœur de l'IA locale & utilitaires 3D | `frontend/src/app/services/croupier.ts`, `scene.service.ts` | Fonctions pures IA + chargement paresseux de Three.js et détection WebGL. |
| État du jeu | `frontend/src/app/services/game.service.ts` | Tous les `signal()`s et la logique de manche. Il prévient le Croupier LLM à chaque carte et chaque manche. |
| API des inventions | `backend/app/Http/Controllers/InventionController.php` | `GET /api/inventions` (les 15 cartes), `GET /api/inventions/{id}`. |
| Proxy de développement | `frontend/proxy.conf.json` | Redirige `/api` (port 4200) vers le backend (port 8000). |

**Commandes de lancement : voir la section 7 (moins de 5 minutes).**

---

## 2. La mécanique casino retenue, et la valeur apportée

Le casino est un **prétexte pédagogique** : on n'y gagne pas de l'argent, on y apprend à **jauger sa
confiance** et à **repérer un contenu généré par IA**.

- **Jetons « Souvenirs »** : monnaie fictive (départ 100). Aucun paiement, aucune notion d'argent réel.
- **Mise** : 10, 25 ou All-In. La mise est **bornée au solde** ; en « Visite apaisée », on ne mise rien.
- **Série** : multiplicateur `×(1 + 0,25 × (série mod 3))` sur les gains.
- **Sursis du musée** : si le solde tombe à 0, il repasse à **20 Souvenirs** — on ne bloque jamais le
  visiteur (accessibilité : aucune impasse).
- **Pari « avant / après 2030 »** : on parie sur l'année réelle de l'invention.
- **« Dénoncer l'hallucination »** : gain **×2** si la carte est bien un faux souvenir, perte de la mise
  sinon. On est donc récompensé pour son **esprit critique**.
- **Bluff de l'IA** : un faux souvenir fait **toujours perdre** le pari « avant / après » (le piège
  temporel), mais se **dénonce** pour un gain doublé.
- **Roulette des paradoxes** (toutes les 3 bonnes réponses) : `double`, `fleeting`, `shield`.
- **Quitte ou double** : après une victoire, on peut rejouer son gain (doublé en cas de réussite,
  perdu en cas d'échec), la perte restant bornée au solde.

**Valeur apportée** : apprendre en pariant sur sa propre confiance, garder un regard critique face aux
contenus générés par IA, et comprendre qu'un « faux » a souvent des **tics** repérables.

### Le tutoriel « Comment jouer »

Une carte flottante s'ouvre à la première visite et guide le visiteur en 6 étapes : le but du jeu, la
mise, les deux paris (avec un tableau des gains et pertes), le repérage d'un faux souvenir (exemple
vrai / faux côte à côte), les bonus (série, roulette, quitte ou double) et les aides d'accessibilité.
La case **« Ne plus afficher au démarrage »** mémorise le choix dans `localStorage` ; le bouton
**Comment jouer ?** de l'en-tête la rouvre à tout moment.

---

## 3. Comment l'IA intervient

Le jeu repose sur **deux couches**. La première est le cœur du jeu et ne dépend d'aucun service
externe ; la seconde est facultative.

### 3.1 Couche locale : algorithme maison, hors-ligne

Pure, déterministe à entrée près — donc **fiable en démo hors-ligne**.

1. **Estimation bayésienne par salle** — `estimate()` :
   probabilité de réussite `Beta(1 + V, 1 + D)`, pénalisée par la difficulté de la carte.
   Plus on réussit dans une salle, plus l'indice monte : le croupier « lit » le joueur.
2. **Choix adaptatif de la difficulté** — `pickNext()` :
   le croupier vise une difficulté cible (`1` / `2` / `3`) en fonction de la probabilité estimée et
   **évite les cartes déjà restaurées** tant qu'il en reste.
3. **Génération de faux souvenirs** — `makeFake()` / `makeTrap()` :
   **mixage** de deux vraies cartes (le nom d'une + l'histoire d'une autre) et pose de **« tics » garantis** :
   - *Tic 1* : les initiales du n° de série **ne reprennent pas** celles du nom
     (règle : initiales des **2 premiers mots de plus de 3 lettres**) ;
   - *Tic 2* : l'année du n° de série **diffère toujours** de l'année affichée ;
   - un faux souvenir **n'est jamais identique** à une vraie carte (nom et série garantis uniques).
   Les vraies cartes, elles, respectent le format `INITIALES-ANNÉE-NUMÉRO`.
4. **Vision Croupier (IA explicable, XAI)** — `risk()` / `riskLabel()` :
   affiche un **indice de risque bruité** (jamais une certitude) + la probabilité estimée.
5. **Humeur locale du croupier** — `croupierMode()` : accueillant, neutre, adversaire ou piègeur,
   selon la série, le solde et le taux de réussite.

Tout est dans `frontend/src/app/services/croupier.ts` (fonctions pures) et testé dans
`frontend/src/app/services/croupier.spec.ts`.

### 3.2 Couche LLM : l'avatar flottant du Croupier (facultative)

Un LLM (API **Groq**) fait parler l'avatar. Il joue un croupier de comédie qui tente de pousser le
visiteur à mal décider, avec **9 techniques de manipulation** classiques. Après chaque réplique,
l'avatar **nomme la technique et l'explique** : c'est le volet pédagogique (on apprend à reconnaître
les ficelles en les subissant dans un cadre sans risque).

| Technique | Principe |
| --- | --- |
| Ancrage | Un gros chiffre rend la mise normale trop petite. |
| Fausse confiance | Un conseil sûr de lui, sans aucune preuve. |
| Pression sociale | « Les autres misent gros » ne change pas les chances. |
| Sophisme du joueur | Chaque carte est indépendante : perdre ne rend pas la suivante plus facile. |
| Quasi-victoire | « À un souffle » donne envie de rejouer. |
| Poursuite des pertes | Miser plus pour « se refaire » augmente le risque. |
| Fausse urgence | Un compte à rebours inventé empêche de réfléchir. |
| Flatterie | Un compliment rend trop sûr de soi. |
| Minimisation | « Juste des jetons » : une perte reste une perte. |

**L'emprise du Croupier** (0 à 100 %) mesure le succès de son plan. Elle part de 35 :

- **monte** de 12 quand le joueur perd, et de 8 de plus s'il mise 25 ou plus (ou All-In) ;
- **baisse** de 12 quand le joueur gagne, et de 8 de plus s'il démasque un faux souvenir.

L'emprise détermine l'**humeur**, donc l'**atmosphère** (visage, aura de la salle, ton des répliques) :

| Emprise | Humeur | Atmosphère |
| --- | --- | --- |
| moins de 20 | Vexé | aura bleue, visage boudeur, ton piqué |
| 20 à 44 | Joueur | aura violette, visage neutre, ton charmeur |
| 45 à 69 | Rusé | aura dorée, sourire en coin, ton sournois |
| 70 et plus | Triomphant | aura rouge qui pulse, grand sourire, ton suffisant |

**Garde-fous** :

- **Le LLM ne décide d'aucun résultat.** Les gains et pertes sont calculés par le code du jeu.
- **Il ne connaît pas la vérité** : il reçoit le nom de la carte et l'état de la partie, jamais l'année
  réelle ni le caractère faux ou vrai de la carte. Il bluffe, sans pouvoir tricher ni divulguer.
- **Aucun texte libre du joueur** n'est envoyé : pas d'injection de prompt possible.
- **La clé API reste côté serveur** (`backend/.env`), jamais dans le navigateur ni dans le dépôt.
- La réponse du LLM est **filtrée** (identifiant de technique vérifié, HTML retiré, texte tronqué) et la
  route est **limitée en débit**.
- **Pression coupée** en Visite apaisée, quand le solde est ≤ 20, ou après 3 pertes d'affilée : le
  Croupier devient bienveillant et peut suggérer la Visite apaisée.
- **Jetons fictifs uniquement.** Ce discours manipulateur n'a de sens que dans ce cadre pédagogique.

> Le service de jeu contient aussi un mécanisme d'ajout de cartes « défis » supplémentaires
> (`addChallengeCards`, `generateLocalChallenge`). À documenter ici selon ton implémentation.

---

## 4. Liste exhaustive des références casino (easter eggs)

- **Jetons « Souvenirs »** : monnaie fictive, annoncée explicitement comme telle (« Aucun argent réel »).
- **Roulette des paradoxes** : tirage toutes les 3 bonnes réponses ; modificateurs `Double ou rien`,
  `Vision fugace`, `Filet temporel`.
- **« Quitte ou double »** : rejouer son gain après une victoire.
- **All-In** : mise de tout le solde.
- **Indice de risque du croupier** (mode Vision Croupier) : « plus ou moins chaud » comme une table de jeu.
- **Avatar du Croupier** dont l'humeur et l'aura changent selon le succès de son plan.
- **Code Konami** ↑↑↓↓←→←→BA : **jackpot +200 Souvenirs**, message animé et annonce `aria-live`.
- **Sons synthétisés** (Web Audio API, aucun fichier) : jeton, retournement, roue, gain, perte, jackpot.
  **Désactivés par défaut**, bouton visible pour les activer, **jamais joués en mode « sans animation »**.
- **Salle au hasard** : bouton **Au hasard** dans le panneau des salles.
- **Avatars thématiques** (as / dame / roi) attribués selon le profil du ticket de caisse
  (audace = All-In & dénonciations ; prudence = bon ratio de réussite ; sinon équilibré).
- **Effet brillant** sur les cartes **légendaires** (désactivé en mode « sans animation »).
- **Page 404 thématisée** : « Cette salle n'existe pas… vous avez tout perdu », retour au vestibule.
- **Flou de la salle** selon son % de restauration ; **animation glitch** en cas de défaite.
- **Ticket de caisse** exportable en PNG (souvenir de la visite).

Modes d'accessibilité intégrés : **Vision croupier (XAI)**, **Sans animation**, **Visite apaisée**
(sans mise). Le mode « sans animation » respecte aussi `prefers-reduced-motion`.

---

## 5. Lancer le projet (moins de 5 minutes)

### Prérequis
- PHP **8.3+** et Composer, Node.js **20+** (npm).
- (Optionnel) Docker.
- (Optionnel) Une clé API Groq, pour activer le Croupier LLM (section 6).

### En un script
- **Windows** : double-cliquer sur `start.bat` (ou `.\start.bat`).
- **macOS / Linux** : `./start.sh`.

Le script installe, initialise la base, migre + seed, puis lance les deux serveurs.

### À la main

**Backend** (Laravel, SQLite) :

```bash
cd backend
composer install
cp .env.example .env            # Windows : copy .env.example .env
php artisan key:generate
# DB_CONNECTION=sqlite est déjà la valeur par défaut
php artisan migrate:fresh --seed
php artisan serve               # http://localhost:8000
```

Vérifier l'API : `http://localhost:8000/api/inventions` doit renvoyer **15 cartes**.

**Frontend** (Angular) :

```bash
cd frontend
npm install
npm start                       # ng serve --proxy-config proxy.conf.json → http://localhost:4200
```

Ouvrir **http://localhost:4200**. Le CORS est déjà configuré (voir `backend/config/cors.php`) pour
les origines `localhost:4200` / `127.0.0.1:4200`. Le script `start` du `package.json` doit utiliser
le proxy : `"start": "ng serve --proxy-config proxy.conf.json"`.

### Docker (bonus démo)

```bash
docker compose up --build
# backend  : http://localhost:8000
# frontend : http://localhost:4200
```

### Tests

```bash
cd frontend && npm test          # unitaires : croupier + GameService
cd backend  && php artisan test  # Feature : API /api/inventions
```

> `GameService` injecte désormais `CroupierLlmService`. Dans les tests unitaires, il faut le fournir
> ou le simuler (mock), sinon l'injection peut échouer.

---

## 6. Activer le Croupier LLM

> ### ⚠️ Tant qu'aucune vraie clé API n'est configurée, le LLM ne fonctionne pas.
> Le jeu reste jouable à 100 %. L'avatar du Croupier affiche alors uniquement ses **répliques de
> secours locales** : seulement 2 phrases par humeur, qui **se répètent**. Si tu vois toujours les mêmes
> répliques, c'est presque sûrement que le LLM n'est pas actif.

### Étape 1 — Obtenir une clé

Créer une clé API sur la console **Groq** (les clés commencent par `gsk_`).

> 🔒 **Ne jamais coller la clé dans le code, dans un message public ou dans Git.** Une clé affichée
> quelque part doit être considérée comme compromise : la **régénérer** dans la console Groq.

### Étape 2 — La placer côté backend

Dans `backend/.env` (sans guillemets, sans espaces autour du `=`) :

```env
GROQ_API_KEY=gsk_ta_cle_ici
# Optionnel : changer de modèle (liste dans ta console Groq)
# GROQ_MODEL=llama-3.3-70b-versatile
```

Dans `backend/config/services.php`, dans le tableau retourné :

```php
'groq' => ['key' => env('GROQ_API_KEY'), 'model' => env('GROQ_MODEL', 'llama-3.3-70b-versatile')],
```

### Étape 3 — Déclarer la route

Dans `backend/routes/api.php` :

```php
use App\Http\Controllers\CroupierTalkController;

Route::post('/croupier/talk', CroupierTalkController::class)->middleware('throttle:20,1');
```

### Étape 4 — Recharger la configuration et relancer

```bash
cd backend
php artisan config:clear
php artisan route:clear
php artisan route:list --path=croupier     # doit afficher : POST api/croupier/talk
php artisan serve
```

### Étape 5 — Tester la route

Sous **Windows (cmd)**, tout sur **une seule ligne** (les `\` de fin de ligne ne fonctionnent pas) :

```bat
curl -X POST http://localhost:8000/api/croupier/talk -H "Content-Type: application/json" -H "Accept: application/json" -d "{\"event\":\"card\",\"balance\":100}"
```

Sous PowerShell, écrire `curl.exe` au lieu de `curl`.

| Réponse | Signification |
| --- | --- |
| `{"line":"...","trick":"..."}` | ✅ Le LLM fonctionne. |
| `{"error":"llm_unavailable"}` (503) | La route existe mais l'appel à Groq échoue : lire le log (voir ci-dessous). |
| `The route api/croupier/talk could not be found` (404) | La route n'est pas déclarée, ou le serveur tourne depuis un autre dossier. |
| Erreur 422 | Un champ envoyé est invalide. |

### Comment savoir si le LLM est actif dans le jeu

- Dans le navigateur (F12, onglet **Réseau**) : l'appel `/api/croupier/talk` doit répondre **200**.
  Une réponse **503** ou **404** signifie que l'avatar joue ses répliques locales.
- Les répliques **varient** et réagissent à ce qui vient de se passer.

### Dépannage

Lire la cause exacte dans `backend/storage/logs/laravel.log` (chercher « Croupier LLM »).

| Message du log | Cause | Solution |
| --- | --- | --- |
| `HTTP 401` | Clé absente ou invalide | Vérifier `GROQ_API_KEY` dans `backend/.env`, le bloc `'groq'` de `config/services.php`, puis `php artisan config:clear`. |
| `HTTP 404` ou `400` | Nom de modèle incorrect | Mettre un modèle existant dans `GROQ_MODEL`. |
| `HTTP 429` | Trop de requêtes | Attendre une minute ; le jeu continue avec les répliques locales. |
| `cURL error 60: SSL certificate problem` | PHP sous Windows n'a pas de certificats | Voir ci-dessous. |
| `cURL error 28` | Délai dépassé (8 s) | Vérifier la connexion Internet. |

**Corriger l'erreur SSL sous Windows** :

1. Télécharger `https://curl.se/ca/cacert.pem` et l'enregistrer, par exemple dans `C:\php\extras\cacert.pem`.
2. Trouver le `php.ini` utilisé : `php --ini` (ligne « Loaded Configuration File »).
3. Y ajouter (ou décommenter) :
   ```ini
   curl.cainfo = "C:\php\extras\cacert.pem"
   openssl.cafile = "C:\php\extras\cacert.pem"
   ```
4. Redémarrer `php artisan serve`, puis vérifier avec `php -i | findstr cainfo`.

> Ne jamais désactiver la vérification SSL dans le code (`'verify' => false`) : la clé partirait sur une
> connexion non vérifiée.

**Piège fréquent : deux copies du projet.** Si un ancien `php artisan serve` tourne depuis un autre
dossier (par exemple `Desktop` et `Documents`), `localhost:8000` répond avec l'ancien code. Arrêter
le processus (`netstat -ano | findstr :8000` puis `taskkill /PID <pid> /F`), n'en garder qu'une copie
et lancer `php artisan serve` et `ng serve` depuis le **même** dossier.

---

## Accessibilité (thème du défi)

- **Clavier** : navigation complète, focus visible (`:focus-visible`), lien d'évitement,
  piège de focus dans les modales, `Échap` ferme les modales, **focus rendu au déclencheur**,
  et après un pari le focus passe sur « Carte suivante ».
- **Lecteurs d'écran** : résultats annoncés via `aria-live`, rôles `dialog`/`aria-modal`,
  `aria-labelledby`, `aria-describedby`, états exprimés par du **texte** (jamais la couleur seule).
  La jauge d'emprise du Croupier est un `role="meter"` et ses répliques sont annoncées en `aria-live`.
- **Lisibilité** : contrastes visés AA, cibles tactiles **≥ 44 px**, responsive **360 → 1440 px**
  sans défilement horizontal.
- **Mouvement** : respect de `prefers-reduced-motion` + mode « sans animation » manuel. L'aura et les
  animations de l'avatar passent par `motion-safe`.
- **Pas de pression** : la **Visite apaisée** coupe les mises et la manipulation du Croupier.
- **Robustesse** : si le backend est lent ou absent, un message clair et un bouton **Réessayer** ; si le
  LLM est indisponible, le Croupier bascule sur ses répliques locales sans interrompre la partie.
