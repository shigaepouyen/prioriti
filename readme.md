![Status: Stable](https://img.shields.io/badge/status-Stable-brightgreen)

# 📊 Prioriti - Application de Priorisation Collaborative

Prioriti est une application web minimaliste et auto-hébergeable conçue pour aider les petites équipes, associations ou groupes à lister et prioriser des idées de manière collaborative. Elle utilise la matrice Impact/Effort pour calculer, classer et visualiser les actions, transformant une simple liste d'idées en un véritable plan stratégique.

L'accès pour les participants se fait via un simple lien partageable, sans aucune inscription requise.

## ✨ Fonctionnalités

- **Création de Tableaux Instantanée** : Nommez votre tableau et obtenez un lien unique à partager.  
- **Collaboration Simple** : N'importe qui disposant du lien peut ajouter des actions et voter.  
- **Notation Impact/Effort** : Chaque participant note chaque action sur une échelle de 1 à 10 pour l'impact et l'effort. Les votes sont mémorisés pour chaque utilisateur.  
- **Classement Stratégique** : Un tri intelligent qui classe les actions par catégorie (*Victoires faciles > Projets majeurs > Tâches de remplissage*) puis par score.  
- **Code Couleur Visuel** : Chaque action est colorée (vert, jaune, gris, rouge) en fonction de sa position dans la matrice Impact/Effort pour une analyse instantanée.  
- **Mise à Jour Manuelle** : Les scores se mettent à jour en temps réel, mais le tri visuel n'est appliqué que sur clic pour une interface stable.  
- **Gestion des Actions** : Modifiez le libellé d'une action ou supprimez-la directement depuis l'interface.  
- **Administration de Tableau** : Supprimez un tableau entier et toutes ses données lorsque la session de priorisation est terminée.
- **Vue Matrice d'Analyse** : Visualisez toutes vos actions sur un graphique à 4 quadrants pour une prise de décision éclairée.  
- **Léger et Portable** : Conçu avec PHP et SQLite, il peut être déployé sur la plupart des hébergements web par un simple glisser-déposer.  

## 🛠️ Technologies Utilisées

- **Back-end** : PHP 8+ (sans framework)  
- **Base de Données** : SQLite 3  
- **Front-end** : HTML5, CSS3, JavaScript (Vanilla JS)  

## 🚀 Installation (en 2 minutes)

**Prérequis** : Un serveur web avec PHP 8 ou supérieur et le module SQLite activé.  

1. **Copier les Fichiers** : Copiez tous les fichiers du projet dans un dossier sur votre serveur web.  
2. **Lancer l'Installation** : Ouvrez votre navigateur et accédez au script `setup.php` (ex : https://votresite.com/prioriti/setup.php).  
3. **Sécuriser l'Application (Important !)** : Une fois le message de succès affiché, supprimez impérativement le fichier `setup.php` de votre serveur.  
4. **C’est prêt !** Votre application est opérationnelle à l’adresse racine de votre dossier.  

## 📖 Comment Utiliser

1. **Créez un tableau** et partagez le lien avec votre équipe.  
2. **Consultez les règles** : Le cadre rétractable *"Comment prioriser nos actions ?"* explique la logique de notation et la signification des couleurs.  
3. **Ajoutez, Modifiez, Supprimez** : Chaque participant peut ajouter des actions. Au survol, des icônes permettent de modifier le titre ou de supprimer une action (avec confirmation).  
4. **Votez** : Pour chaque action, utilisez les curseurs pour donner votre note d'Impact et d'Effort. L'application se souviendra de vos votes.  
5. **Analysez les Indicateurs** : Les scores, moyennes et le nombre de votants se mettent à jour en temps réel sans perturber l'affichage.  
6. **Mettez à jour les Priorités** : Lorsque vous êtes prêt, cliquez sur le bouton *"🔄 Mettre à jour l'ordre des priorités"*. La liste se réorganisera visuellement selon le classement stratégique, avec une animation pour signaler le changement.  
7. **Visualisez la Stratégie** : Cliquez sur le bouton *"📊 Voir la Matrice d'Analyse"* pour ouvrir un graphique interactif positionnant chaque action dans les quadrants stratégiques.  

## 📁 Structure des Fichiers

```
/prioriti/
├── .htaccess           # (Optionnel) Pour des URLs propres sur Apache
├── api.php             # Le back-end qui gère toutes les données (API)
├── board.php           # La page principale d'un tableau de priorisation
├── index.php           # La page d'accueil pour créer un tableau
├── prioriti-matrix.html# La page de la vue Matrice
├── setup.php           # Script d'installation (à supprimer après usage)
├── prioriti.db         # Fichier de la base de données SQLite
└── assets/
    ├── style.css       # Styles (majoritairement géré via JS maintenant)
    └── app.js          # Logique JavaScript du client
```

## ⚖️ Licence

Ce projet est distribué sous la [licence MIT](LICENSE).
