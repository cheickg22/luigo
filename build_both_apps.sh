#!/bin/bash

# Script de build automatique pour Luigo User et Luigo Driver
# Génère les App Bundles pour soumission Google Play

echo "🚀 Build automatique des applications Luigo"
echo "=============================================="
echo ""

# Couleurs pour l'affichage
GREEN='\033[0;32m'
BLUE='\033[0;34m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Fonction pour afficher les erreurs
error_exit() {
    echo -e "${RED}❌ Erreur: $1${NC}" 1>&2
    exit 1
}

# Fonction pour afficher les succès
success() {
    echo -e "${GREEN}✅ $1${NC}"
}

# Fonction pour afficher les infos
info() {
    echo -e "${BLUE}ℹ️  $1${NC}"
}

# Vérifier que nous sommes dans le bon répertoire
if [ ! -d "luigo_user" ] || [ ! -d "luigo_driver" ]; then
    error_exit "Ce script doit être exécuté depuis le répertoire luigo/"
fi

echo "📱 BUILD LUIGO USER"
echo "==================="
cd luigo_user || error_exit "Impossible d'accéder au répertoire luigo_user"

info "Nettoyage du projet..."
flutter clean || error_exit "Échec du nettoyage de luigo_user"
success "Nettoyage terminé"

info "Récupération des dépendances..."
flutter pub get || error_exit "Échec de flutter pub get pour luigo_user"
success "Dépendances récupérées"

info "Build de l'App Bundle (cela peut prendre quelques minutes)..."
flutter build appbundle --release || error_exit "Échec du build de luigo_user"
success "App Bundle généré"

# Vérifier que le fichier existe
if [ -f "build/app/outputs/bundle/release/app-release.aab" ]; then
    USER_SIZE=$(du -h "build/app/outputs/bundle/release/app-release.aab" | cut -f1)
    success "Luigo User AAB créé : $USER_SIZE"
    info "Emplacement : luigo_user/build/app/outputs/bundle/release/app-release.aab"
else
    error_exit "Le fichier AAB de luigo_user n'a pas été créé"
fi

cd ..
echo ""

echo "🚗 BUILD LUIGO DRIVER"
echo "====================="
cd luigo_driver || error_exit "Impossible d'accéder au répertoire luigo_driver"

info "Nettoyage du projet..."
flutter clean || error_exit "Échec du nettoyage de luigo_driver"
success "Nettoyage terminé"

info "Récupération des dépendances..."
flutter pub get || error_exit "Échec de flutter pub get pour luigo_driver"
success "Dépendances récupérées"

info "Build de l'App Bundle (cela peut prendre quelques minutes)..."
flutter build appbundle --release || error_exit "Échec du build de luigo_driver"
success "App Bundle généré"

# Vérifier que le fichier existe
if [ -f "build/app/outputs/bundle/release/app-release.aab" ]; then
    DRIVER_SIZE=$(du -h "build/app/outputs/bundle/release/app-release.aab" | cut -f1)
    success "Luigo Driver AAB créé : $DRIVER_SIZE"
    info "Emplacement : luigo_driver/build/app/outputs/bundle/release/app-release.aab"
else
    error_exit "Le fichier AAB de luigo_driver n'a pas été créé"
fi

cd ..
echo ""

echo "🎉 BUILD TERMINÉ AVEC SUCCÈS !"
echo "=============================="
echo ""
echo "📦 Fichiers générés :"
echo "  • Luigo User   : luigo_user/build/app/outputs/bundle/release/app-release.aab ($USER_SIZE)"
echo "  • Luigo Driver : luigo_driver/build/app/outputs/bundle/release/app-release.aab ($DRIVER_SIZE)"
echo ""
echo "📤 Prochaines étapes :"
echo "  1. Allez sur https://play.google.com/console"
echo "  2. Sélectionnez chaque application"
echo "  3. Créez une nouvelle version en production"
echo "  4. Téléchargez les fichiers AAB correspondants"
echo "  5. Ajoutez les notes de version"
echo "  6. Examinez et publiez"
echo ""
echo "✅ Les deux applications ciblent Android 15 (API 35)"
echo ""
