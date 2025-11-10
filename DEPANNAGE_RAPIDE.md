# 🚨 DÉPANNAGE RAPIDE - ERREUR HTTP 500

## 📋 Diagnostic Immédiat

L'erreur HTTP 500 sur l'API master_data.php indique un problème de configuration ou de chemin de fichiers.

### 🔍 **Test Rapide**

1. **Ouvrez votre navigateur** et allez à :
   ```
   http://localhost:8080/TRESORERIE/diagnostic_chemin.php
   ```

2. **Ou testez l'API debug** directement :
   ```
   http://localhost:8080/TRESORERIE/api/master_data_debug.php
   ```

Ces outils vont vous dire exactement quel est le problème.

## 🔧 **Solutions par Ordre de Priorité**

### ✅ **Solution 1: Remplacer l'API**

Si votre API ne fonctionne pas, utilisez la version avec chemins fixes :

**Dans votre code JavaScript, remplacez :**
```javascript
const response = await fetch('api/master_data.php');
```

**Par :**
```javascript
const response = await fetch('api/master_data_fixed.php');
```

### ✅ **Solution 2: Créer la Configuration Manquante**

Si le diagnostic montre qu'il manque `config/config.php` :

1. **Copiez le fichier exemple :**
   ```bash
   cp config_example.php config/config.php
   ```

2. **Modifiez les paramètres PostgreSQL dans `config/config.php` :**
   ```php
   define('DB_HOST', 'localhost');
   define('DB_PORT', '5432');
   define('DB_NAME', 'caisse_regie');
   define('DB_USER', 'votre_utilisateur');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

### ✅ **Solution 3: Créer les Fichiers Manquants**

Si le diagnostic montre des fichiers manquants, créez-les :

**includes/helpers.php :**
```php
<?php
function handleError($message, $status = 500) {
    http_response_code($status);
    echo json_encode(['error' => $message, 'success' => false], JSON_PRETTY_PRINT);
    exit;
}
?>
```

**classes/Database.php :**
```php
<?php
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
        $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}
?>
```

### ✅ **Solution 4: Créer la Table et les Données**

Si la table `master_data` n'existe pas ou est vide :

**Créer la table :**
```sql
CREATE TABLE IF NOT EXISTS master_data (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    idtype INTEGER,
    code VARCHAR(50),
    nom VARCHAR(200),
    description TEXT,
    iconeii VARCHAR(100),
    couleur VARCHAR(7),
    solde NUMERIC(12,2) DEFAULT 0.00,
    actif BOOLEAN DEFAULT true,
    ordre_affichage INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

**Insérer des données de test :**
```sql
INSERT INTO master_data (idtype, code, nom, description, iconeii, couleur, solde) VALUES
(1, 'FOURN-001', 'Fournitures de Bureau', 'Papier, stylos, classeurs', 'fas fa-briefcase', '#3B82F6', 2500.75),
(1, 'EQUIP-001', 'Équipement Informatique', 'Ordinateurs, imprimantes', 'fas fa-laptop', '#10B981', 15420.00),
(1, 'MAINT-001', 'Maintenance et Réparation', 'Services de maintenance', 'fas fa-tools', '#F59E0B', 875.50);
```

## 🧪 **Test de Validation**

Après avoir appliqué les corrections :

1. **Testez l'API directement :**
   ```
   http://localhost:8080/TRESORERIE/api/master_data_fixed.php
   ```

2. **Vérifiez que vous obtenez une réponse JSON :**
   ```json
   {
       "success": true,
       "data": [...],
       "total": 3,
       "timestamp": "2025-11-10 21:11:51"
   }
   ```

3. **Testez l'onglet "Type"** dans votre application

## 🚨 **Erreurs Courantes et Solutions**

| Erreur | Cause | Solution |
|--------|-------|----------|
| `config.php not found` | Fichier de config manquant | Créer `config/config.php` |
| `helpers.php not found` | Fonctions utilitaires manquantes | Créer `includes/helpers.php` |
| `Database.php not found` | Classe de connexion manquante | Créer `classes/Database.php` |
| `Connection failed` | Paramètres PostgreSQL incorrects | Vérifier host, user, password |
| `Table master_data doesn't exist` | Table non créée | Exécuter le CREATE TABLE |
| `No data found` | Table vide | Insérer des données avec idtype = 1 |

## 📞 **Support**

Si le problème persiste :

1. **Exécutez le diagnostic** et copiez le résultat
2. **Testez l'API debug** et copiez l'erreur
3. **Vérifiez les logs PHP** dans le répertoire `logs/`

## ✅ **Résultat Attendu**

Après correction, l'onglet "Type" devrait afficher :
- ✅ Cartes modernes avec couleurs
- ✅ Soldes formatés en euros
- ✅ Icônes et descriptions
- ✅ Aucune erreur de chargement