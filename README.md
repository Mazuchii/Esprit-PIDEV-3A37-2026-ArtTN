# ArtTN - Plateforme web de gestion museale

ArtTN est une application web Symfony developpee dans le cadre du projet PIDEV 3A.  
La plateforme centralise plusieurs services autour d'un portail museal : gestion des utilisateurs, boutique de produits, evenements, reservations, forum communautaire, offres d'emploi, sponsors, dons, moderation et modules d'aide par intelligence artificielle.

## Topics

Symfony 6.4, PHP 8.1, Doctrine ORM, Twig, MySQL, Bootstrap/CSS, JavaScript, OAuth Google, Mailer SMTP, PDF, QR Code, Machine Learning, Python, moderation, detection de fraude, e-commerce, reservation, forum, dashboard admin.

## Mots cles

ArtTN, musee, portail culturel, application web, gestion museale, utilisateurs, authentification, compte banni, inscription, connexion Google, reinitialisation mot de passe, dashboard, admin, produits, panier, commandes, Stripe, evenements, reservations, billets PDF, forum, commentaires, votes, signalements, moderation IA, detection fraude, offres emploi, candidatures, analyse CV, sponsors, dons, statistiques, export PDF.

## Objectif du projet

L'objectif d'ArtTN est de fournir une plateforme complete pour un musee numerique. Elle permet aux visiteurs de consulter les evenements, acheter ou commander des produits, reserver des billets, participer a un forum et postuler a des offres. Elle donne aussi aux administrateurs un espace de supervision pour gerer les contenus, les utilisateurs, les signalements, les statistiques et les comptes suspects.

## Fonctionnalites principales

### Gestion des utilisateurs

- Inscription avec validation des donnees.
- Connexion classique par email et mot de passe.
- Connexion Google OAuth.
- Reinitialisation du mot de passe par code envoye par email.
- Profil utilisateur avec photo de profil.
- Role utilisateur et role administrateur.
- Detection de comptes frauduleux.
- Bannissement et debannissement des comptes.
- Blocage effectif des comptes bannis lors de la connexion.
- Export PDF de la liste des utilisateurs.

### Dashboard administrateur

- Tableau de bord centralise.
- Gestion des utilisateurs.
- Creation d'administrateurs.
- Suppression d'utilisateurs.
- Consultation des statistiques utilisateurs.
- Detection des comptes suspects.
- Gestion des bans.
- Acces aux modules produits, evenements, reservations, forum, sponsors et candidatures.

### Forum communautaire

- Creation, modification et suppression de posts.
- Commentaires sur les publications.
- Votes et reactions.
- Sauvegarde des publications.
- Categories et communautes.
- Signalement de contenus.
- Moderation automatique via service Python.
- Moderation manuelle cote administrateur.
- Traduction de contenu.
- Suivi des vues.

### Produits et boutique

- Catalogue public des produits.
- Gestion administrative des produits.
- Ajout au panier.
- Modification des quantites.
- Confirmation de commande.
- Historique des commandes.
- Paiement via lien Stripe.
- Envoi d'email lie a la commande.
- Export PDF des produits.
- Statistiques produits.
- Prediction des ventes via service Python.

### Evenements, packs et reservations

- Catalogue public des evenements.
- Details d'un evenement.
- Gestion administrative des evenements.
- Creation et edition par formulaires/modales.
- Packs associes aux evenements.
- Generation de packs assistee par IA.
- Reservation d'evenements par les utilisateurs.
- Gestion admin des reservations.
- Acceptation ou refus d'une reservation.
- Generation de billet PDF.
- Historique des reservations utilisateur.

### Offres d'emploi et candidatures

- Consultation des offres d'emploi.
- Ajout aux favoris.
- Creation, modification et suppression d'offres.
- Generation assistee de description d'offre.
- Candidature avec CV PDF.
- Analyse automatique de CV.
- Acceptation ou refus des candidatures.
- Export PDF et CSV.
- Statistiques des candidatures.

### Sponsors et dons

- Gestion des sponsors.
- Ajout, modification, suppression et changement de statut.
- Export PDF des sponsors.
- Gestion des dons.
- Consultation des dons utilisateur.
- Validation de champs via endpoints dedies.

### Intelligence artificielle et services Python

- Detection de fraude utilisateur.
- Moderation de contenu du forum.
- Prediction des ventes produit.
- Analyse de CV.
- Generation de packs evenementiels.
- Generation de descriptions d'offres d'emploi.

## Technologies utilisees

### Backend

- PHP 8.1 ou superieur.
- Symfony 6.4.
- Doctrine ORM.
- Doctrine Migrations.
- Symfony Security.
- Symfony Mailer.
- Symfony Forms.
- Symfony Validator.
- Twig.

### Frontend

- Twig.
- CSS personnalise.
- JavaScript.
- Font Awesome.
- Templates responsives pour les espaces utilisateur et admin.

### Base de donnees

- MySQL dans la configuration principale du projet.
- Support Docker PostgreSQL present via `compose.yaml`, a adapter si necessaire.

### IA et traitement externe

- Python.
- scikit-learn.
- numpy.
- pandas.
- joblib.
- PyMuPDF.
- FastAPI / Uvicorn pour certains microservices.

### Librairies importantes

- `dompdf/dompdf` pour les exports PDF.
- `endroid/qr-code` pour les QR codes.
- `knpuniversity/oauth2-client-bundle` pour OAuth.
- `league/oauth2-google` pour Google Login.
- `rubix/ml` pour certains traitements ML en PHP.

## Structure du projet

```text
.
|-- assets/                 # CSS et JS sources
|-- bin/                    # Console Symfony
|-- config/                 # Configuration Symfony
|-- migrations/             # Migrations Doctrine
|-- ml/                     # Scripts et modeles IA pour fraude
|-- public/                 # Point d'entree web, images, CSS publics, uploads
|-- scripts/                # Scripts Python, API IA, entrainement et outils
|-- src/
|   |-- Command/            # Commandes Symfony
|   |-- Controller/         # Controleurs web
|   |-- Entity/             # Entites Doctrine
|   |-- EventSubscriber/    # Subscribers
|   |-- Form/               # Formulaires Symfony
|   |-- Repository/         # Repositories Doctrine
|   |-- Security/           # Securite et authentification
|   |-- Service/            # Services metier
|-- templates/              # Templates Twig
|-- tests/                  # Tests unitaires et fonctionnels
|-- translations/           # Traductions
|-- training_data/          # Donnees d'entrainement
|-- composer.json           # Dependances PHP
|-- requirements.txt        # Dependances Python principales
|-- phpunit.xml.dist        # Configuration PHPUnit
```

## Prerequis

Avant de lancer le projet, installer :

- PHP 8.1 ou plus.
- Composer.
- Symfony CLI, recommande.
- MySQL ou MariaDB.
- Python 3.10 ou plus, pour les modules IA.
- pip.
- Git.
- Extensions PHP courantes : `ctype`, `iconv`, `pdo_mysql`, `intl`, `openssl`, `mbstring`.
- Optionnel pour l'analyse CV : outils Poppler (`pdftotext`, `pdftoppm`) et Tesseract.

## Installation

### 1. Cloner le projet

```bash
git clone <url-du-repository>
cd Esprit-PIDEV-3A37-2026-ArtTN-verification
```

### 2. Installer les dependances PHP

```bash
composer install
```

### 3. Configurer les variables d'environnement

Verifier le fichier `.env` et adapter les valeurs selon votre machine :

```env
APP_ENV=dev
DATABASE_URL="mysql://root:@127.0.0.1:3306/esprit_museum"
MAILER_DSN="smtp://user:password@smtp.example.com:587?encryption=tls"
MAILER_FROM="contact@example.com"
GOOGLE_CLIENT_ID="votre-client-id"
GOOGLE_CLIENT_SECRET="votre-client-secret"
PYTHON_API_URL="http://localhost:5000"
PYTHON_BINARY=python
```

Important : les cles API, mots de passe SMTP et secrets OAuth ne doivent pas etre publies dans un depot public. Utiliser de preference un fichier `.env.local` ignore par Git.

### 4. Creer la base de donnees

```bash
php bin/console doctrine:database:create
```

### 5. Executer les migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 6. Vider le cache

```bash
php bin/console cache:clear
```

### 7. Lancer le serveur Symfony

```bash
symfony serve
```

Si Symfony CLI n'est pas installe :

```bash
php -S 127.0.0.1:8000 -t public
```

Application disponible ensuite sur :

```text
http://127.0.0.1:8000
```

## Installation des dependances Python

Installer les dependances Python principales :

```bash
pip install -r requirements.txt
```

Installer les dependances du microservice IA si necessaire :

```bash
pip install -r scripts/requirements.txt
```

## Lancer les services IA

### Moderation forum

Des scripts de lancement sont fournis :

```bash
start_moderation_server.bat
```

ou sous Linux/macOS :

```bash
sh start_moderation_server.sh
```

### Prediction des ventes

Selon le besoin, lancer le script API de prediction :

```bash
python scripts/sales_prediction_api.py
```

L'URL utilisee par Symfony est configuree avec :

```env
PYTHON_API_URL="http://localhost:5000"
```

## Commandes utiles

### Voir les routes

```bash
php bin/console debug:router
```

### Verifier le conteneur Symfony

```bash
php bin/console lint:container
```

### Verifier les fichiers Twig

```bash
php bin/console lint:twig templates
```

### Verifier les fichiers YAML

```bash
php bin/console lint:yaml config
```

### Lancer les tests

```bash
php bin/phpunit
```

### Entrainement du modele de fraude

```bash
php bin/console app:train-fraud-detector
```

## Routes principales

| Module | Route | Description |
| --- | --- | --- |
| Accueil | `/` | Page d'accueil |
| Connexion | `/login` | Authentification utilisateur |
| Inscription | `/register` | Creation de compte |
| Mot de passe oublie | `/mot-de-passe-oublie` | Demande de code par email |
| Reinitialisation | `/reinitialiser-mot-de-passe` | Nouveau mot de passe |
| Google OAuth | `/connect/google` | Connexion Google |
| Dashboard | `/dashboard` | Espace administrateur |
| Profil | `/profile` | Profil utilisateur |
| Forum | `/forum` | Forum public |
| Produits | `/produit/front` | Catalogue boutique |
| Panier | `/produit/cart` | Panier utilisateur |
| Evenements | `/evenement/catalogue` | Catalogue evenements |
| Reservations | `/mes-reservations` | Reservations utilisateur |
| Offres emploi | `/offer/job` | Liste des offres |
| Sponsors | `/sponsor` | Gestion sponsors |
| Dons | `/don` | Gestion dons |

## Securite

Le projet utilise Symfony Security avec :

- Un provider Doctrine base sur l'entite `User`.
- Un login form classique.
- Un success handler personnalise.
- Un checker de compte actif.
- Des roles `ROLE_USER` et `ROLE_ADMIN`.
- Une protection CSRF sur les formulaires sensibles.

Les comptes bannis ou desactives sont bloques avant creation de la session de connexion. Cela evite qu'un utilisateur banni puisse acceder au site apres fermeture d'un message d'alerte.

## Tests

Le dossier `tests/` contient plusieurs tests pour les services et formulaires :

- Tests de validation utilisateur.
- Tests de compatibilite BCrypt Java.
- Tests de gestion produit.
- Tests de gestion sponsor.
- Tests de gestion des offres et candidatures.
- Tests de detection de fraude.
- Tests de KPI candidature.
- Tests de forum.

Lancer tous les tests :

```bash
php bin/phpunit
```

## Exports et documents generes

L'application peut generer plusieurs documents :

- Liste des utilisateurs en PDF.
- Liste des produits en PDF.
- Liste des sponsors en PDF.
- Export des candidatures en PDF.
- Export des candidatures en CSV.
- Billets de reservation en PDF.

## Bonnes pratiques de contribution

1. Creer une branche pour chaque fonctionnalite.
2. Ne pas committer `.env.local`, secrets, mots de passe ou cles API.
3. Executer les migrations apres modification d'entites Doctrine.
4. Lancer `php bin/console lint:twig templates` apres modification des vues.
5. Lancer `php bin/console lint:container` apres modification des services.
6. Ajouter ou mettre a jour les tests si le comportement metier change.
7. Verifier manuellement les pages principales avant livraison.

## Problemes frequents

### La base de donnees ne se connecte pas

Verifier `DATABASE_URL` dans `.env` ou `.env.local`, puis verifier que MySQL/MariaDB est demarre.

### Les emails ne partent pas

Verifier `MAILER_DSN`, `MAILER_FROM` et les identifiants SMTP.

### Google Login ne fonctionne pas

Verifier `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` et l'URL de redirection configuree dans Google Cloud Console.

### Les predictions IA ne fonctionnent pas

Verifier que le serveur Python est lance et que `PYTHON_API_URL` pointe vers le bon port.

### Les PDF de CV sont mal analyses

Installer Poppler et Tesseract, puis verifier que les commandes `pdftotext`, `pdftoppm` et `tesseract` sont accessibles dans le PATH.

## Auteurs

Projet realise par l'equipe PIDEV 3A37 - Esprit.  
Annee universitaire : 2025-2026.

## Licence

Projet pedagogique proprietaire. Utilisation limitee au cadre academique du projet.
