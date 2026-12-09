# Site vitrine + tableau de bord (Laravel 13)

Un site vitrine pour boutique, entièrement réglable depuis un tableau de bord simple.
Aucune compétence technique n'est nécessaire au quotidien : tout se gère depuis `/admin`.

## Ce que contient le site

**Site public — en français, anglais et arabe**
- Sélecteur de langue dans l'entête ; à la première visite, la langue du téléphone du visiteur est utilisée
- Arabe affiché de droite à gauche, avec une police arabe (choix dans *Paramètres → Langues*)
- Design « Sélection & style » : vert profond, titres Playfair Display, textes Plus Jakarta Sans, icônes au trait
- Accueil : bandeau d'informations, grande bannière avec **image de fond réglable** et photo encadrée, 3 points forts, catégories, coups de cœur filtrables par catégorie, « À propos », bloc « Besoin d'un conseil ? » (WhatsApp / appel)
- Catalogue avec filtres par catégorie et recherche, **photo en haut de page réglable** (ou image de la catégorie)
- Fiche produit : galerie photos, prix et promo (% calculé automatiquement), stock (« Plus que 2 en stock »), **nombre de vues** (commence à 20), tarifs de livraison (domicile / bureau ou « Livraison incluse »), description mise en forme (gras, italique, listes), boutons **Ajouter au panier**, **Commander sur WhatsApp**, **Appeler** et **Demander des infos**
- **Panier** : ajout sans recharger la page avec une **fenêtre « Ajouté à votre panier »** (Voir mon panier / Commander maintenant), compteur dans l'entête, quantités limitées au stock disponible, photo en haut de page réglable
- **Livraison** : à domicile et/ou **au bureau de livraison (stop desk)**, frais par défaut, frais propres à chaque produit ou « livraison incluse », tarif propre à chaque bureau, livraison offerte à partir d'un montant
- **Commande** : mode de livraison choisi en premier (avec les prix), nom, téléphone, **N° d'identification nationale (NIN)**, wilaya + **daïra**, adresse ou bureau de la wilaya ; paiement à la livraison
- **Page « Bravo et merci »** : étapes de la suite, **bon de commande téléchargeable en PDF** (toutes les infos de la commande), envoi possible sur WhatsApp
- Page contact : cartes WhatsApp / téléphone / expédition / adresse, formulaire (nom, téléphone, wilaya, sujet, message) envoyé **sur le site** ou **via WhatsApp**, questions fréquentes, photo en haut de page réglable (protégé contre les robots et les envois en rafale)
- Bouton WhatsApp flottant, mode maintenance, compatible mobile
- **Listes déroulantes avec recherche** partout (site et tableau de bord) : on tape « bej », « 16 » ou « بج » pour trouver une wilaya, sans se soucier des accents ; au clavier (flèches, Entrée, Échap) ; plein écran sur téléphone. Pour garder une liste classique : ajouter `data-no-combo` au `<select>`
- **Page « À propos »** : titre, introduction, photos, votre histoire (texte mis en forme), 3 chiffres clés, 3 valeurs avec icône, questions fréquentes et bloc de contact — tout se règle dans *Paramètres → Page « À propos »*
- **Questions fréquentes** sur les pages Contact et À propos
- Mention fixe « Créé par Massaid Safia » en bas à droite du site, avec un lien vers https://massaid-safia.netlify.app/

**Tableau de bord (`/admin`)**
- Accueil : chiffres clés (commandes à traiter, ventes sur 7 jours avec objectif, produits en ligne, messages, ruptures), courbe du chiffre d'affaires, ventes par catégorie, statut des commandes, dernières commandes (confirmer en 1 clic, WhatsApp), catalogue avec **modification du stock en direct**, actions rapides
- **Notifications** (cloche) : nouvelles commandes, messages, alertes de stock ; vérifiées toutes les 30 secondes avec un son, et alertes du navigateur si vous les activez
- Recherche en haut de page : numéro de commande, client, téléphone, NIN, produit, message
- **Commandes** : liste filtrable par statut, détail (NIN, daïra, domicile ou bureau), boutons Appeler / WhatsApp, **export CSV** pour Excel ; une commande annulée remet les articles en stock
- Produits : ajout / modification / suppression, photo principale + galerie, **stock disponible** (à 0 le produit disparaît du site), frais de livraison ou livraison incluse, nombre de vues, éditeur de description (gras, italique, souligné, listes, intertitres)
- **Bureaux de livraison** : liste des bureaux (stop desk) par wilaya, avec adresse, téléphone et tarif
- **Questions fréquentes** : ajout, modification, ordre (flèches), affichage on/off, traductions anglais / arabe
- Catégories : avec image et ordre d'affichage
- Messages reçus via le formulaire, avec réponse par e-mail ou WhatsApp en un clic
- **Paramètres** (tout le site) :
  - Général : nom, slogan, logo, favicon, devise, afficher/masquer les prix, maintenance
  - Langues : langue principale, langues proposées (anglais, arabe), police arabe
  - Apparence : couleurs, polices (dont polices compatibles arabe), arrondis, produits par ligne
  - Bandeau du haut : message (avec lien), point clignotant, 3 infos avec icône, couleurs claires / principale / sombre / personnalisées
  - Page d'accueil : tous les textes, image de fond (avec son atténuation), photo encadrée, sections activables/désactivables
  - Images des pages : photos en haut des pages « Nos produits », « Contact », « Mon panier » et « Finaliser ma commande »
  - Livraison : domicile / bureau activables, frais par défaut, livraison offerte, daïra obligatoire ou non
  - Contact : téléphone, WhatsApp, e-mail, adresse, horaires, carte, textes de la page contact, questions fréquentes
  - Panier & commandes : activer/désactiver le panier, NIN obligatoire / facultatif / masqué, seuil « stock faible », objectif de ventes, textes de la commande
  - Réseaux sociaux : Facebook, Instagram, TikTok, YouTube
  - Référencement & pied de page
- Mon compte : changer l'e-mail et le mot de passe

> Pour ajouter un nouveau réglage : ajoutez une ligne dans `config/shop.php`, il apparaît
> tout seul dans le tableau de bord, puis utilisez `{{ setting('ma_cle') }}` dans une vue.
> Ajoutez `'i18n' => ['en' => '…', 'ar' => '…']` pour qu'il soit traduisible.

### Traduire le site
- **Vos contenus** (produits, catégories, textes des paramètres) : saisissez-les en français, puis
  remplissez les champs *Anglais* / *Arabe* juste à côté. Un texte non traduit s'affiche en français.
  Dans la liste des produits, les étiquettes `EN` / `AR` en vert indiquent ce qui est déjà traduit.
- **Textes fixes du site** (boutons, menus, messages) : fichiers `lang/en.json` et `lang/ar.json`
  (à gauche le texte français, à droite sa traduction).
- Le tableau de bord reste en français.

## Connexion par défaut

- Adresse : `https://votre-site/admin`
- E-mail : `admin@boutique.dz`
- Mot de passe : `ChangezMoi123`

⚠️ **Changez-les immédiatement** dans *Mon compte* (ou avant l'installation dans le fichier `.env`).

Mot de passe oublié ? En SSH : `php artisan boutique:admin votre@email.com NouveauMotDePasse`

---

## Héberger gratuitement sur alwaysdata (recommandé)

alwaysdata propose une offre gratuite avec PHP, accès SSH et base de données — idéal pour Laravel.
Le site utilise **SQLite** par défaut : pas de base MySQL à créer.
Le dossier `vendor/` est déjà inclus : **pas besoin de Composer**.

### 1. Créer le compte
1. Inscrivez-vous sur https://www.alwaysdata.com et choisissez l'offre **Gratuite**.
2. Le nom de compte choisi donne votre adresse : `https://NOMDUCOMPTE.alwaysdata.net`

### 2. Envoyer les fichiers
1. Dans l'administration alwaysdata : **Accès distant → SSH** et activez la connexion par mot de passe.
2. Envoyez `boutique.zip` dans votre espace (menu **Fichiers**, ou un logiciel comme FileZilla
   en SFTP sur `ssh-NOMDUCOMPTE.alwaysdata.net`).
3. Connectez-vous en SSH (ou via le terminal web dans l'administration) puis :

```bash
cd ~
unzip boutique.zip          # crée le dossier ~/boutique
cd boutique
cp .env.example .env
nano .env                   # mettez APP_URL=https://NOMDUCOMPTE.alwaysdata.net
                            # et votre ADMIN_EMAIL / ADMIN_PASSWORD
php artisan key:generate --force
touch database/database.sqlite
php artisan migrate --seed --force
php artisan optimize
chmod -R 775 storage bootstrap/cache public/uploads database
```

### 3. Configurer le site
1. **Web → Sites** → modifiez le site par défaut (ou *Ajouter un site*).
2. Type : **PHP**, version **8.3 ou plus**.
3. Répertoire racine : `/boutique/public` (⚠️ bien le dossier **public**).
4. Enregistrez, attendez quelques secondes et ouvrez `https://NOMDUCOMPTE.alwaysdata.net`.

### Mettre à jour plus tard
Remplacez les fichiers modifiés puis lancez `php artisan migrate --force && php artisan optimize`.
Ne remplacez jamais `.env`, `database/database.sqlite` ni `public/uploads/` : ils contiennent vos données.

---

## Autres hébergeurs

Tout hébergeur avec **PHP 8.3+** fonctionne (InfinityFree, Hostinger, o2switch…). Points importants :
- La racine web doit pointer vers le dossier `public/`.
  Si c'est impossible (souvent sur les offres gratuites type `htdocs`), mettez le contenu de `public/`
  dans `htdocs/`, le reste dans un dossier voisin, et adaptez les chemins dans `htdocs/index.php`.
- Pour MySQL au lieu de SQLite, dans `.env` :
  ```
  DB_CONNECTION=mysql
  DB_HOST=...
  DB_DATABASE=...
  DB_USERNAME=...
  DB_PASSWORD=...
  ```
- Sans accès SSH, préparez le site sur votre ordinateur (`.env`, `key:generate`, `migrate --seed`)
  puis envoyez tout par FTP, y compris `.env` et `database/database.sqlite`.

## Sauvegarde
Il suffit de copier régulièrement `database/database.sqlite` et le dossier `public/uploads/`.

## Développement local
```bash
cp .env.example .env    # puis APP_ENV=local et APP_DEBUG=true
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve       # http://127.0.0.1:8000
```
