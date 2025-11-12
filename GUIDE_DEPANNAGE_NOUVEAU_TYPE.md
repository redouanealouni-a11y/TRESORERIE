# 🔧 GUIDE DE DÉPANNAGE - Bouton "Nouveau Type"

## Problèmes courants et solutions

### 1. Le bouton "Nouveau Type" n'apparaît pas

**Symptôme** : Bouton invisible dans l'onglet Types

**Solutions** :
- Vérifiez que vous utilisez le bon fichier `index.php` (celui modifié)
- Videz le cache du navigateur (Ctrl + F5)
- Vérifiez la console développeur pour les erreurs CSS

**Vérification** :
```html
<!-- Le bouton doit être présent dans index.php : -->
<button id="btnNouveauType" onclick="openNouveauTypeModal()" 
        class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
    ➕ Nouveau Type
</button>
```

### 2. Le modal ne s'ouvre pas

**Symptôme** : Clic sur le bouton sans réaction

**Solutions** :
- Vérifiez que la fonction JavaScript `openNouveauTypeModal()` existe
- Vérifiez qu'il n'y a pas d'erreur dans la console (F12)
- Assurez-vous que l'élément `#nouveauTypeModal` existe dans le DOM

**Vérification JavaScript** :
```javascript
// Dans la console du navigateur, tapez :
document.getElementById('btnNouveauType')
// Doit retourner l'élément bouton
```

### 3. Erreur "API non trouvée" (404)

**Symptôme** : Erreur lors de la sauvegarde du nouveau type

**Solutions** :
- Vérifiez que le fichier `api/master_data_add.php` existe
- Vérifiez les permissions du fichier (644 pour fichiers, 755 pour répertoires)
- Assurez-vous que l'URL est correcte dans le JavaScript

**Vérification URL** :
- L'API doit être accessible à : `http://tresorerie.13.test/api/master_data_add.php`
- Testez manuellement : `curl -X POST http://tresorerie.13.test/api/master_data_add.php`

### 4. Erreur de base de données

**Symptôme** : "Erreur de connexion à la base de données"

**Solutions** :
- Vérifiez la configuration dans `config/database.php`
- Testez la connexion PostgreSQL avec `test_database_connection.php`
- Vérifiez que la table `master_data` existe

**Configuration à vérifier** :
```php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'caisse_regie');
define('DB_USER', 'postgres');
define('DB_PASS', 'admin');
```

**Test de connexion** :
```bash
# Dans le terminal Laragon, testez la connexion :
psql -h localhost -p 5432 -U postgres -d caisse_regie
```

### 5. Le type n'est pas créé

**Symptôme** : Le modal se ferme mais le nouveau type n'apparaît pas

**Solutions** :
- Vérifiez les logs PHP pour les erreurs
- Testez l'API directement avec le fichier de test
- Vérifiez que la table `master_data` accepte les insertions

**Test direct de l'API** :
1. Ouvrez `http://tresorerie.13.test/test_api_master_data_add.php`
2. Vérifiez le résultat du test
3. Consultez la section "Vérification en base" pour voir si le type a été inséré

### 6. Messages d'erreur JavaScript

**Symptômes常见** :
- "TypeError: fetch is not defined"
- "Cannot read property 'value' of null"
- "TypeError: Cannot read property 'add' of undefined"

**Solutions** :
- Vérifiez que vous utilisez un navigateur moderne (ES6+ supporté)
- Vérifiez que les IDs des éléments HTML sont corrects :
  - `#nomType`
  - `#descriptionType`
  - `#btnEnregistrer`
  - `#nouveauTypeMessage`

**Test des IDs** :
```javascript
// Dans la console du navigateur :
console.log(document.getElementById('nomType'));      // Doit exister
console.log(document.getElementById('descriptionType')); // Doit exister
console.log(document.getElementById('btnEnregistrer'));  // Doit exister
```

### 7. CORS errors (Cross-Origin Resource Sharing)

**Symptôme** : Erreur dans la console : "Access to fetch at 'api/master_data_add.php' from origin has been blocked by CORS policy"

**Solutions** :
- L'API est configurée pour accepter toutes les origins (`ALLOWED_ORIGIN: '*'`)
- Si vous testez depuis un autre domaine, ajoutez-le à la configuration
- Vérifiez que les headers CORS sont bien envoyés dans l'API

**Headers attendus** :
```http
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, X-Requested-With, Authorization
```

### 8. Problème de validation

**Symptômes** :
- "Le nom du type est obligatoire" malgré la saisie
- "Le nom doit contenir au moins 2 caractères" pour un nom valide

**Solutions** :
- Vérifiez que les IDs des champs sont corrects
- Vérifiez que la fonction `validateNouveauType()` est présente
- Testez avec des noms simples (sans caractères spéciaux)

**Test de validation** :
```javascript
// Dans la console du navigateur :
document.getElementById('nomType').value = "Test";
document.getElementById('descriptionType').value = "Description test";
```

## 🔍 Outils de diagnostic

### Fichiers de test disponibles

1. **`test_api_master_data_add.php`**
   - Test complet de l'API
   - Simulation de création de type
   - Vérification en base de données

2. **`test_database_connection.php`**
   - Test de connexion PostgreSQL
   - Vérification de la structure de la table

3. **`api/master_data.php` (existant)**
   - Test de récupération des types
   - Vérification de la structure JSON

### Console du navigateur

**Pour ouvrir la console** :
- Chrome/Edge : F12 → Onglet "Console"
- Firefox : F12 → Onglet "Console"
- Safari : Cmd + Option + J

**Commandes utiles** :
```javascript
// Vérifier les erreurs
console.log('Test');

// Vérifier les fonctions
typeof openNouveauTypeModal;
typeof closeNouveauTypeModal;
typeof saveNewType;

// Tester les éléments DOM
document.getElementById('nomType');
document.getElementById('btnNouveauType');
document.getElementById('nouveauTypeModal');
```

### Logs PHP

**Localisation des logs** :
- Laragon : `C:\laragon\bin\php\php-8.2.x.x\logs\`
- Ou dans le dossier `logs/` de votre projet

**Contexte de recherche** :
```
Erreur API master_data_add
```

### Base de données PostgreSQL

**Requêtes de diagnostic** :
```sql
-- Vérifier la structure de la table
\d master_data

-- Compter les types existants
SELECT COUNT(*) FROM master_data WHERE idtype = 1;

-- Voir les derniers types créés
SELECT id, nom, code, created_at 
FROM master_data 
WHERE idtype = 1 
ORDER BY created_at DESC 
LIMIT 5;

-- Vérifier l'ordre d'affichage
SELECT ordre_affichage, COUNT(*) 
FROM master_data 
WHERE idtype = 1 
GROUP BY ordre_affichage 
ORDER BY ordre_affichage;
```

## 🆘 Support d'urgence

### Étapes de dépannage rapide

1. **Vider le cache** (Ctrl + F5 ou Cmd + Shift + R)

2. **Vérifier la console navigateur** (F12 → Console)

3. **Tester l'API单独** avec `test_api_master_data_add.php`

4. **Vérifier la connexion DB** avec `test_database_connection.php`

5. **Redémarrer Laragon**

6. **Vérifier les permissions fichiers** (644 pour fichiers, 755 pour répertoires)

### Informations à收集 pour le support

- Version de PHP (php -v)
- Version de PostgreSQL
- Navigation et version
- Message d'erreur exact
- Screenshot de la console d'erreur
- Contenu du fichier `test_api_master_data_add.php`

### Récupération d'urgence

**Si tout échoue** :
1. Restaurez votre sauvegarde de `index.php`
2. Supprimez le fichier `api/master_data_add.php`
3. Redémarrez Laragon
4. Contactez le support avec les logs d'erreur

---

*Guide de dépannage créé le 2025-11-12 16:48:34*