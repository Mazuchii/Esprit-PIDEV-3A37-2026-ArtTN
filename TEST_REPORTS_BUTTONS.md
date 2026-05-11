# 🧪 Test des boutons de signalement

## ⚡ Test rapide (5 minutes)

### 1. Prérequis
```bash
# Démarrer le serveur
symfony server:start

# Ouvrir le dashboard
http://localhost:8000/dashboard?section=forum
```

### 2. Aller dans la section Signalements
- Scroller jusqu'à la section "Signalements"
- Vérifier qu'il y a des signalements dans le tableau

### 3. Tester le bouton "Voir"

**Test :**
```
1. Cliquer sur le bouton "Voir" d'un signalement
2. Observer ce qui se passe
```

**Résultat attendu :**
- ✅ Une modal s'ouvre
- ✅ Le contenu du post s'affiche
- ✅ On peut fermer la modal avec le bouton X

**Si ça ne marche pas :**
```javascript
// Ouvrir la console (F12)
// Vérifier les erreurs
// Tester manuellement :
openPostModal(1); // Remplacer 1 par un ID de post valide
```

### 4. Tester le bouton "Résoudre"

**Test :**
```
1. Cliquer sur "Résoudre" pour un signalement
2. Observer ce qui se passe
```

**Résultat attendu :**
- ✅ Le signalement disparaît du tableau
- ✅ Le post reste visible dans le forum
- ✅ Pas de message d'erreur

**Vérification :**
```
1. Aller sur http://localhost:8000/forum
2. Chercher le post
3. Vérifier qu'il est toujours là
```

### 5. Tester le bouton "Supprimer post"

**Test :**
```
1. Cliquer sur "Supprimer post" pour un signalement
2. Observer la confirmation
3. Confirmer la suppression
```

**Résultat attendu :**
- ✅ Une confirmation s'affiche : "⚠️ ATTENTION : Cela va supprimer le post ET tous ses signalements. Êtes-vous sûr ?"
- ✅ Après confirmation, le signalement disparaît
- ✅ Le post est supprimé du forum

**Vérification :**
```
1. Aller sur http://localhost:8000/forum
2. Chercher le post
3. Vérifier qu'il n'existe plus
4. Retourner au dashboard
5. Vérifier que tous les signalements liés ont disparu
```

---

## 📋 Checklist complète

### Bouton "Voir"
- [ ] Le bouton est visible
- [ ] Le bouton est cliquable
- [ ] La modal s'ouvre
- [ ] Le contenu du post s'affiche
- [ ] On peut fermer la modal
- [ ] Pas d'erreur dans la console

### Bouton "Résoudre"
- [ ] Le bouton est visible
- [ ] Le bouton est cliquable
- [ ] Le signalement disparaît du tableau
- [ ] Le post reste dans le forum
- [ ] Pas d'erreur

### Bouton "Supprimer post"
- [ ] Le bouton est visible (remplace "Rejeter")
- [ ] Le bouton est cliquable
- [ ] La confirmation s'affiche
- [ ] Après confirmation, le signalement disparaît
- [ ] Le post est supprimé du forum
- [ ] Tous les signalements liés disparaissent
- [ ] Pas d'erreur

---

## 🐛 Problèmes courants

### Problème 1 : Bouton "Voir" ne fait rien

**Diagnostic :**
```javascript
// Console (F12)
console.log(typeof openPostModal);
// Si "undefined" → La fonction n'est pas chargée
```

**Solutions :**
1. Vider le cache du navigateur (Ctrl + Shift + Delete)
2. Forcer le rechargement (Ctrl + F5)
3. Vérifier qu'il n'y a pas d'erreur JavaScript dans la console
4. Vérifier que le script est bien dans le template

### Problème 2 : Erreur 404 sur la route AJAX

**Diagnostic :**
```bash
# Tester la route
curl http://localhost:8000/forum/post/1/ajax
```

**Solutions :**
1. Vérifier que la route existe dans ForumController
2. Vider le cache Symfony : `php bin/console cache:clear`
3. Vérifier les logs : `tail -f var/log/dev.log`

### Problème 3 : Bouton "Supprimer post" ne supprime pas

**Diagnostic :**
```bash
# Vérifier les logs
tail -f var/log/dev.log
```

**Solutions :**
1. Vérifier que la route existe
2. Vérifier les permissions (ROLE_ADMIN)
3. Vérifier qu'il n'y a pas d'erreur de base de données

---

## 🎯 Scénarios de test

### Scénario 1 : Faux positif
```
Contexte : Un post a été signalé par erreur

1. Admin clique sur "Voir"
   → La modal s'ouvre avec le contenu du post
   
2. Admin lit le post
   → Le post est OK, pas de problème
   
3. Admin clique sur "Résoudre"
   → Le signalement disparaît
   → Le post reste visible dans le forum
   
✅ Résultat : Le post est conservé, le signalement est résolu
```

### Scénario 2 : Post problématique
```
Contexte : Un post contient du spam

1. Admin clique sur "Voir"
   → La modal s'ouvre avec le contenu du post
   
2. Admin lit le post
   → Le post est du spam
   
3. Admin clique sur "Supprimer post"
   → Confirmation demandée
   
4. Admin confirme
   → Le post est supprimé
   → Tous les signalements liés disparaissent
   
✅ Résultat : Le post est supprimé, le forum est nettoyé
```

### Scénario 3 : Post avec plusieurs signalements
```
Contexte : Un post a 5 signalements

1. Admin examine le post (bouton "Voir")
   → Le post est problématique
   
2. Admin clique sur "Supprimer post"
   → Confirmation
   
3. Admin confirme
   → Le post est supprimé
   → Les 5 signalements disparaissent du tableau
   
✅ Résultat : Un seul clic supprime tout
```

---

## 📊 Résultats attendus

### Tableau avant
```
┌────┬─────────┬────────┬─────────┬─────────────────────────────────┐
│ ID │ Post ID │ Raison │ Statut  │ Actions                         │
├────┼─────────┼────────┼─────────┼─────────────────────────────────┤
│ 1  │ #4      │ Spam   │ PENDING │ [Voir] [Résoudre] [Rejeter]    │
│ 2  │ #4      │ Toxic  │ PENDING │ [Voir] [Résoudre] [Rejeter]    │
│ 3  │ #5      │ Spam   │ PENDING │ [Voir] [Résoudre] [Rejeter]    │
└────┴─────────┴────────┴─────────┴─────────────────────────────────┘
```

### Tableau après
```
┌────┬─────────┬────────┬─────────┬──────────────────────────────────────┐
│ ID │ Post ID │ Raison │ Statut  │ Actions                              │
├────┼─────────┼────────┼─────────┼──────────────────────────────────────┤
│ 1  │ #4      │ Spam   │ PENDING │ [Voir] [Résoudre] [Supprimer post]  │
│ 2  │ #4      │ Toxic  │ PENDING │ [Voir] [Résoudre] [Supprimer post]  │
│ 3  │ #5      │ Spam   │ PENDING │ [Voir] [Résoudre] [Supprimer post]  │
└────┴─────────┴────────┴─────────┴──────────────────────────────────────┘
```

**Changements :**
- ✅ "Rejeter" → "Supprimer post"
- ✅ Confirmation avant suppression
- ✅ Suppression du post + tous les signalements

---

## ✅ Validation finale

Une fois tous les tests passés :

```bash
# Commit des changements
git add .
git commit -m "fix: Improve report management - Voir, Résoudre, Supprimer post"
git push

# Déployer en production
```

---

**Temps estimé** : 5-10 minutes  
**Prérequis** : Serveur Symfony démarré  
**Niveau** : Facile  
**Status** : ⏳ À tester
