# Module « Bibliothèque » — ZwiiCampus / ZwiiCMS

**PDF · Markdown · EPUB · CBZ — lecture fluide, sans dépendances fragiles**

## 1) Pourquoi ce module est utile

Le module « Bibliothèque » sert à l'enseignant à mettre à disposition, sur une page ZwiiCampus/ZwiiCMS, une **bibliothèque de documents** consultables immédiatement par les apprenants :

- **PDF** : affichage direct en lecteur intégré 
- **Markdown** : rendu **HTML côté serveur** 
- **CBZ** : lecture page par page, **sans extraction complète** (plus rapide, surtout sur de gros fichiers).
- **EPUB** : lecture par chapitres, simple et accessible, sans scripts lourds.

L’objectif principal est la **fiabilité  et la fluidité**   grâce au cache disque.

------

## 2) Installation

1. Dans l’administration : **Modules → Installer un module**.
2. Importer l’archive du module.
3. Aller sur la page où le module est placé, puis ouvrir la configuration (icône crayon/roue selon ta barre admin).

> Astuce : si une ancienne version te provoquait une page blanche, renomme temporairement le dossier `module/bibliotheque` en `module/bibliotheque.off`, recharge l’admin, puis réinstalle proprement.

------

## 3) Où déposer tes fichiers

Le module lit dans un dossier de `site/file/source/`.

Par défaut, il choisit automatiquement :

- `site/file/source/bibliothequeS/` **s’il existe**
- sinon `site/file/source/bibliotheque/`

Tu peux organiser tes contenus en **sous-dossiers** (recommandé) :

```
site/file/source/bibliothequeS/
├── numerique/
│   ├── bedu.cbz
│   └── cours-photo.md
├── romans/
│   └── Thomas King - Un Indien qui dérange.epub
└── pdf/
    └── support.pdf
```

------

## 4) Utilisation (côté lecteur)

### Index de la bibliothèque

- Affiche les fichiers détectés (PDF, MD, EPUB, CBZ).
- Les sous-dossiers peuvent être présentés de façon groupée (selon la version d’UI installée).

### Lecture Markdown

- Le `.md` est converti en **HTML serveur**.
- Le rendu est donc stable, sans dépendre de JavaScript.

### Lecture CBZ

- Navigation via boutons **Préc./Suiv.**
- Possibilité d’aller directement à une page via un champ « Aller à ».
- Selon l’UI : clic sur l’image pour avancer.

### Lecture EPUB

- Navigation par **chapitre** (sommaire déroulant).
- Boutons **Préc./Suiv.** + compteur `X / Y`.
- Selon l’UI : raccourcis clavier ← →.

------

## 5) Configuration (côté admin)

Les options typiques sont :

- **Dossier source** : `bibliotheque` ou `bibliothequeS` (ou un autre dossier).
- **Inclure les sous-dossiers** : oui/non.
- **Markdown “safe”** : active un mode prudent (évite d’exécuter du HTML arbitraire dans les fichiers Markdown).
- **Cache CBZ** : met en cache les pages extraites à la demande.
- **Cache EPUB** : met en cache les chapitres rendus à la demande.

------

## 6) Diagnostic

Une page de diagnostic est disponible (réservée admin) :

- `https://ton-site/TA-PAGE-BIBLIOTHEQUE/diag`

Elle affiche notamment :

- Version du module
- **ZipArchive : OK / NON**
- Dossier source réel (realpath)
- Nombre de fichiers détectés

Si `ZipArchive = NON`, alors **CBZ et EPUB ne peuvent pas fonctionner** (c’est une dépendance PHP côté serveur).

------

## 7) Fonctionnement technique (détails)

### 7.1 Architecture générale

Le module suit un schéma simple :

- **index** : scanne le dossier source, liste les fichiers.
- **read** : affiche la page de lecture selon l’extension.
- **asset** : sert les contenus (PDF direct, image CBZ, chapitre EPUB, ressources EPUB).
- **config** : enregistre les préférences.
- **diag** : état système.

### 7.2 Tokens, résolution de chemin, sécurité

Pour éviter d’exposer des chemins bruts :

- Un fichier est résolu à partir d’un **token** (souvent une forme encodée/clé interne).
- Toute résolution applique :
  - normalisation des séparateurs `/`
  - nettoyage des segments suspects
  - contrôle que le chemin final reste **dans le dossier source** (principe du « jardin clos »).

Objectif : empêcher la traversée de répertoires du type `../../…`.

### 7.3 Markdown (serveur)

Pipeline typique :

1. `file_get_contents()` du `.md`
2. Conversion en HTML via **Parsedown** (inclus)
3. (Optionnel) réécriture de liens/ressources si nécessaire
4. Sortie HTML dans la vue

Avantages :

- pas de Marked.js, pas d’ESM, pas de soucis de compatibilité navigateur
- rendu identique pour tous les utilisateurs

### 7.4 CBZ (serveur + cache)

Un CBZ est un ZIP contenant des images.

Stratégie :

1. Création (ou lecture) d’un **manifest** : liste ordonnée des images (tri naturel).
2. À la demande, pour la page N :
   - si l’image N est déjà en cache disque → **readfile() direct**
   - sinon :
     - ouverture ZipArchive
     - extraction **uniquement** de l’entrée correspondante
     - écriture en cache
     - service au client

Avantage :

- pas d’extraction massive
- navigation plus fluide sur gros fichiers
- charge serveur maîtrisée

### 7.5 EPUB (serveur + cache)

Un EPUB est un ZIP structuré (OPF + spine).

Stratégie :

1. Lecture des métadonnées OPF : **manifest** + **spine**
2. Le « chapitre i » correspond à `spine[i] → manifest[idref] → href`
3. Service d’un chapitre :
   - si cache présent → `readfile()`
   - sinon → extraction du HTML du chapitre + réécriture des ressources (images/css) vers une route dédiée, puis cache disque

Les ressources (images, CSS) sont servies via une route `epub-res` :

- cache disque prioritaire
- sinon extraction à la demande depuis le ZIP

Avantage :

- lecture stable, sans moteur JS lourd
- consultation plus rapide après le premier passage (cache)

### 7.6 En-têtes HTTP et cache navigateur

Les assets servent généralement :

- `Cache-Control: public, max-age=31536000` (long cache)
- `Content-Type` cohérent (pdf, image, html, css, etc.)

Objectif : éviter les rechargements inutiles et accélérer la navigation.

------

## 8) Gestion du cache

Le cache se trouve en général dans :

- `site/tmp/bibliotheque/`

Sous-dossiers typiques :

- `cbz/…` : images extraites
- `epub/…` : chapitres + ressources

Si tu as des comportements bizarres après mises à jour :

- supprimer `site/tmp/bibliotheque/` est la remise à zéro la plus efficace.

------

## 9) Limites connues

- EPUB très complexes : certains styles très spécifiques peuvent rendre différemment qu’un lecteur dédié.
- Fichiers énormes : la première ouverture peut prendre un peu de temps (création manifest/cache), puis devient rapide.
- EPUB/CBZ exigent **ZipArchive** côté PHP.

------

## 10) Dépendances tierces

- **Parsedown** (Markdown → HTML) est inclus dans l’archive du module.

------

