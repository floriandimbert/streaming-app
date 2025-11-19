# 🇫🇷 Système VF UQLOAD - FloFlix

## ✅ Ce qui a été installé

### 1. API Python French Stream (Port 8092)
- **Localisation** : `C:\Users\Public\french-stream-downloader`
- **Fonction** : Scrape french-streaming.tv pour récupérer les sources UQLOAD VF
- **Technologie** : Python/FastAPI + Selenium

### 2. Services PHP Symfony
- **FrenchStreamBridgeService** : Pont entre Symfony et l'API Python
- **VFSpecializedService** : Service principal qui récupère les sources VF
- **Fichiers** :
  - `src/Service/FrenchStreamBridgeService.php`
  - `src/Service/VFSpecializedService.php`
  - `src/Service/StreamSourceService.php`

## 🚀 Comment démarrer le système

### Étape 1 : Démarrer l'API Python (OBLIGATOIRE)
```bash
cd C:\Users\Public\french-stream-downloader
python -c "import uvicorn; from api import app; uvicorn.run(app, host='0.0.0.0', port=8092)"
```

⚠️ **IMPORTANT** : Cette commande doit TOUJOURS tourner en arrière-plan pour que FloFlix puisse récupérer les sources VF.

### Étape 2 : Démarrer le serveur Symfony
```bash
cd C:\Users\Public\streaming
php -S localhost:8000 -t public
```

### Étape 3 : Accéder au site
Ouvre ton navigateur : **http://localhost:8000**

## 🎬 Comment ça fonctionne

1. **L'utilisateur cherche un film** (ex: "Deadpool")
2. **FloFlix récupère le titre depuis TMDB** (ex: "Deadpool & Wolverine")
3. **FloFlix interroge l'API Python** sur le port 8092
4. **L'API Python scrape french-streaming.tv** pour trouver le film
5. **L'API retourne les liens UQLOAD TRUEFRENCH VF**
6. **FloFlix affiche les sources** avec le drapeau 🇫🇷

## 📺 Sources disponibles

### ✅ Sources qui fonctionnent :
- **UQLOAD 🇫🇷 VF** - Sources TRUEFRENCH récupérées depuis french-streaming.tv

### ❌ Sources retirées (ne marchaient pas) :
- VidSrc.to (connexion impossible)
- Embed.su (connexion refusée)

## ⚙️ Configuration

### Ports utilisés :
- **8000** : Serveur Symfony (FloFlix)
- **8092** : API Python (French Stream scraper)

### Dépendances Python :
```bash
# Déjà installées
pip install fastapi uvicorn selenium uqload_dl webdriver-manager
```

## 🔍 Détection VF automatique

Le système détecte automatiquement la VF grâce aux mots-clés :
- TRUEFRENCH
- VFF, VFI, VFQ, VF2
- FRENCH, FR

Les sources VF sont marquées avec 🇫🇷 et affichées en premier.

## 📝 Logs

### Logs Python (API) :
Les logs s'affichent directement dans le terminal où l'API tourne.

### Logs Symfony :
```bash
tail -f var/log/dev.log
```

Recherche les lignes avec :
- `🎬 Getting VF sources`
- `🔍 Searching French Stream`
- `✅ Found X UQLOAD sources`

## ⚠️ Limitations

### Qualité vidéo :
- UQLOAD est un service **gratuit** qui compresse les vidéos
- La qualité est généralement **720p-1080p** mais avec compression
- C'est une limitation du service gratuit, pas de FloFlix

### Disponibilité :
- Tous les films/séries ne sont **pas** disponibles en VF
- Si aucune source VF n'est trouvée, FloFlix affiche un message
- French Stream change parfois de domaine

### Pubs :
- UQLOAD affiche des **pubs** (popups au clic)
- Recommandation : Installer **uBlock Origin** pour bloquer les pubs

## 🛠️ Dépannage

### L'API Python ne démarre pas :
```bash
# Vérifier que Python est installé
python --version

# Réinstaller les dépendances
cd C:\Users\Public\french-stream-downloader
pip install -r requirements.api.txt
```

### Aucune source VF trouvée :
1. Vérifier que l'API Python tourne sur le port 8092
2. Tester manuellement l'API :
```bash
curl "http://localhost:8092/search?query=Deadpool"
```
3. Vider le cache Symfony :
```bash
cd C:\Users\Public\streaming
php bin/console cache:clear
```

### Erreur "sandbox" :
✅ Déjà corrigé - L'attribut `sandbox` a été retiré des iframes.

## 📊 Statistiques d'utilisation

Pour voir ce que l'API Python fait en temps réel :
```bash
# Les logs s'affichent automatiquement dans le terminal de l'API
# Exemple :
# INFO: 127.0.0.1:63124 - "GET /search?query=Deadpool HTTP/1.1" 200 OK
# Looking for video...
# INFO: 127.0.0.1:60193 - "POST /get-videos HTTP/1.1" 200 OK
```

## 🎯 Améliorations futures possibles

1. **Cache des résultats** : Éviter de scraper plusieurs fois le même film
2. **Support de Coflix** : Ajouter d'autres sites de streaming VF
3. **Téléchargement UQLOAD** : Utiliser l'API `/download` pour télécharger les films
4. **Qualité multiple** : Si French Stream propose plusieurs qualités
5. **Notifications** : Alerter quand une nouvelle source VF est trouvée

## 📞 Support

Si tu as des problèmes :
1. Vérifie que l'API Python tourne
2. Vérifie les logs Symfony
3. Vide le cache Symfony
4. Redémarre les deux serveurs

---

**Créé le** : 17 Novembre 2025
**Système** : FloFlix + French Stream API + UQLOAD VF
**Statut** : ✅ Fonctionnel
