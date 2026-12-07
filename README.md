# Coaching — prise de RDV, espace client et panel coach

Projet Laravel 13 + Vue 3 (Vue Router, Vite, Tailwind) avec paiement Stripe.

## Fonctionnement
1. **Visiteur** : il choisit un jour et un créneau d'appel puis renseigne nom, prénom et téléphone.
   Les jours fériés sont récupérés avec l'API publique `calendrier.api.gouv.fr`, le numéro est vérifié avec `libphonenumber-js`.
2. **Coach** (`/admin`) : liste des clients avec une pastille de couleur :
   - 🔴 rouge : appel à faire
   - 🟠 orange : appel fait, en attente de paiement
   - 🟢 vert : payé, les séances peuvent être planifiées
   Après l'appel, le coach génère un code de connexion et l'envoie au client (SMS ou copier).
3. **Client** (`/connexion`) : il se connecte avec son code et accède à son planning, au paiement et au contact.
   Il paie par carte, Apple Pay ou Google Pay et passe automatiquement au vert.
4. **Coach** : il ajoute les séances et voit le planning global de tous les clients.

## Installation en local
```
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
composer dev
```
- Site : http://localhost:8000
- Panel coach : http://localhost:8000/admin (identifiants `ADMIN_EMAIL` / `ADMIN_PASSWORD` du `.env`)
- En local, le seeder crée 3 clients de démonstration (rouge, orange, vert).

## Tests
```
php artisan test
```
39 tests automatiques :
- `BookingTest` : prise de RDV, créneaux pris, week-end, numéro invalide…
- `AdminTest` : accès protégé, liste et compteurs, code de connexion, séances, planning global
- `ClientAreaTest` : connexion par code, planning du client uniquement, contact, paiement
- `StripeWebhookTest` : signature vérifiée, passage au vert après paiement
- `PagesTest` et `Unit/ClientTest`

Les tests sont aussi lancés automatiquement sur GitHub à chaque push (`.github/workflows/tests.yml`).

### Tests manuels avant la mise en ligne
- [ ] Parcours complet sur ordinateur et sur un vrai téléphone
- [ ] Carte `4242 4242 4242 4242` → paiement accepté, client vert
- [ ] Carte `4000 0025 0000 3155` → validation 3D Secure
- [ ] Carte `4000 0000 0000 9995` → paiement refusé, message d'erreur
- [ ] Apple Pay sur iPhone (Safari) et Google Pay sur Android (Chrome), en HTTPS
- [ ] Webhook reçu dans le dashboard Stripe (Développeurs → Webhooks)
- [ ] `APP_DEBUG=false` : une erreur n'affiche pas de détails techniques

## Mise en ligne
1. Mettre le projet sur GitHub (le fichier `.env` n'est jamais envoyé).
2. Choisir un hébergeur PHP 8.4 : Laravel Cloud, un VPS (OVH, Hetzner) avec Nginx, ou un hébergeur mutualisé.
3. Créer le `.env` de production à partir de `.env.production.example` :
   - `APP_DEBUG=false`, `APP_URL` en `https://`
   - une base MySQL ou PostgreSQL
   - un mot de passe admin solide
4. Commandes de déploiement :
   ```
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan key:generate      (uniquement la première fois)
   php artisan migrate --force
   php artisan db:seed --force   (crée le compte admin, pas de données de démo en production)
   php artisan optimize
   ```
5. Le dossier public du serveur doit pointer sur `public/`.

## Stripe
1. Créer un compte sur https://dashboard.stripe.com.
2. Copier les clés dans le `.env` : `STRIPE_KEY=pk_...` et `STRIPE_SECRET=sk_...`.
3. Webhook :
   - en local : `stripe listen --forward-to localhost:8000/api/stripe/webhook`
   - en production : ajouter l'endpoint `https://votre-domaine.fr/api/stripe/webhook` avec l'événement `payment_intent.succeeded`
   - copier le secret `whsec_...` dans `STRIPE_WEBHOOK_SECRET`
4. Dans *Paramètres → Moyens de paiement* : garder Cartes, Apple Pay et Google Pay, désactiver le reste.
5. Apple Pay : vérifier le domaine dans *Paramètres → Domaines des moyens de paiement* (HTTPS obligatoire).
6. Passer aux clés **live** uniquement quand le compte Stripe est activé et que tout est testé.
