# 📋 API Master Data Add - Documentation

## Vue d'ensemble

L'API `master_data_add.php` a été créée pour gérer l'ajout de nouveaux types d'achats dans la table PostgreSQL `master_data`. Elle utilise automatiquement les champs par défaut spécifiés et assure la cohérence des données.

## URL de l'API

```
POST /api/master_data_add.php
```

## Paramètres requis

### Corps de la requête (JSON)

```json
{
    "nom": "Nom du nouveau type",
    "description": "Description optionnelle du type"
}
```

### Détails des paramètres

| Paramètre | Type | Requis | Description |
|-----------|------|--------|-------------|
| `nom` | string | ✅ Oui | Nom du nouveau type (obligatoire) |
| `description` | string | ❌ Non | Description optionnelle (max 1000 caractères) |

## Champs par défaut automatiques

Lors de l'insertion, les champs suivants sont automatiquement remplis :

| Champ | Valeur | Description |
|-------|--------|-------------|
| `idtype` | `1` | Type d'achat |
| `actif` | `true` | Type actif par défaut |
| `couleur` | `#3B82F6` | Couleur bleue par défaut |
| `solde` | `0.00` | Solde initial à zéro |
| `ordre_affichage` | `dernier + 1` | Ordre automatique |

## Fonctionnalités de l'API

### ✅ Validation des données

- **Nom obligatoire** : Vérifie que le nom est fourni
- **Longueur maximale** : Le nom ne peut pas dépasser 255 caractères
- **Description limitée** : Maximum 1000 caractères
- **Nom unique** : Vérifie qu'un type avec ce nom n'existe pas déjà (idtype = 1)

### ✅ Génération automatique

- **Code unique** : Génère automatiquement un code basé sur le nom
- **Ordre d'affichage** : Calcule automatiquement le prochain numéro d'ordre
- **Timestamps** : Remplit automatiquement `created_at` et `updated_at`

### ✅ Gestion d'erreurs

- Code HTTP approprié pour chaque type d'erreur
- Messages d'erreur clairs et descriptifs
- Validation des données d'entrée
- Protection contre les doublons

## Exemples d'utilisation

### ✅ Requête réussie

```json
POST /api/master_data_add.php
Content-Type: application/json

{
    "nom": "Fournitures de bureau",
    "description": "Achats de matériel de bureau et papeterie"
}
```

### ✅ Réponse de succès

```json
{
    "success": true,
    "message": "Type créé avec succès",
    "data": {
        "id": 42,
        "nom": "Fournitures de bureau",
        "code": "FOURNITUR",
        "idtype": 1,
        "description": "Achats de matériel de bureau et papeterie",
        "couleur": "#3B82F6",
        "actif": true,
        "solde": 0.00,
        "ordre_affichage": 15,
        "created_at": "2025-11-12 16:48:34"
    }
}
```

### ❌ Erreur - Nom manquant

```json
{
    "success": false,
    "error": true,
    "message": "Le nom du type est obligatoire"
}
```

### ❌ Erreur - Nom déjà existant

```json
{
    "success": false,
    "error": true,
    "message": "Un type avec ce nom existe déjà"
}
```

## Codes de statut HTTP

| Code | Signification | Usage |
|------|---------------|-------|
| `200` | OK | Type créé avec succès |
| `400` | Bad Request | Données invalides ou manquantes |
| `409` | Conflict | Nom de type déjà existant |
| `500` | Internal Server Error | Erreur serveur |

## Intégration JavaScript

### Exemple d'utilisation dans l'interface

```javascript
async function saveNewType() {
    const nom = document.getElementById('nomType').value.trim();
    const description = document.getElementById('descriptionType').value.trim();
    
    try {
        const response = await fetch('api/master_data_add.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                nom: nom,
                description: description
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Type créé avec succès
            console.log('ID du nouveau type:', data.data.id);
            console.log('Code généré:', data.data.code);
            
            // Actualiser l'interface
            loadAchatsTypes();
        } else {
            // Gérer l'erreur
            console.error('Erreur:', data.message);
        }
    } catch (error) {
        console.error('Erreur de connexion:', error);
    }
}
```

## Notes techniques

### Base de données

- **Table** : `master_data`
- **Connexion** : PostgreSQL via PDO
- **Sécurité** : Utilise des requêtes préparées pour éviter les injections SQL

### Configuration

L'API utilise la configuration de base de données définie dans :
- `config/database.php`
- `classes/Database.php`

### Sécurité

- ✅ Requêtes préparées (protection SQL injection)
- ✅ Validation des entrées
- ✅ Nettoyage du buffer de sortie
- ✅ Headers CORS configurés
- ✅ Gestion d'erreurs appropriée

## Tests

Un fichier de test est disponible : `test_api_master_data_add.php`

Ce fichier permet de :
- Vérifier la connexion à la base de données
- Tester la création d'un nouveau type
- Valider les champs par défaut
- Vérifier l'insertion en base de données

## Dépannage

### Problèmes courants

1. **"Le nom du type est obligatoire"**
   - Vérifiez que le champ `nom` est fourni dans la requête

2. **"Un type avec ce nom existe déjà"**
   - Choisissez un nom différent pour le nouveau type

3. **Erreur de connexion base de données**
   - Vérifiez la configuration dans `config/database.php`
   - Assurez-vous que PostgreSQL est accessible

4. **Erreur 500**
   - Consultez les logs PHP pour plus de détails
   - Vérifiez les permissions de fichiers

### Logs

Les erreurs sont automatiquement enregistrées dans les logs PHP avec le préfixe : `Erreur API master_data_add:`

## Évolution future

Cette API peut être étendue pour :
- Ajouter d'autres types de données (catégories, fournisseurs)
- Implémenter la modification et la suppression
- Ajouter des validations métier personnalisées
- Intégrer un système de permissions

---

*Documentation générée le 2025-11-12 16:48:34*