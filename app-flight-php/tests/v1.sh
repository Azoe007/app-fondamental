#!/bin/bash
# Test de non-régression de l'API v1 (TP Webservices, partie 7).
#
# Enregistre la réponse (corps + code HTTP) de chaque appel dans un dossier, pour comparer avec diff :
#   bash tests/v1.sh /tmp/v1_reference     # une fois, AVANT de toucher au code
#   bash tests/v1.sh /tmp/v1_apres         # après chaque modification
#   diff -r /tmp/v1_reference /tmp/v1_apres && echo "v1 inchangée"
#
# Le serveur doit tourner : php -S localhost:8000 -t public
# Le livre créé au test 9 est mis à la corbeille au test 10 (il reste visible dans /admin/corbeille).

BASE=${BASE:-http://localhost:8000/api/v1}
SORTIE=${1:-/tmp/v1_reference}
ID_PUBLIE=${ID_PUBLIE:-10}   # un livre publié de la base de démonstration

mkdir -p "$SORTIE"

# appel <fichier> <curl args...> : corps de la réponse puis code HTTP sur la dernière ligne
appel() {
    local fichier=$1
    shift
    curl -s -w '\n%{http_code}\n' "$@" > "$SORTIE/$fichier"
}

JSON=(-H 'Content-Type: application/json')

appel 01_liste.json            "$BASE/livres"
appel 02_un.json               "$BASE/livres/$ID_PUBLIE"
appel 03_introuvable.json      "$BASE/livres/99999"
appel 04_route_inconnue.json   "$BASE/inexistant"
appel 05_json_invalide.json    -X POST "${JSON[@]}" -d '{pas du json' "$BASE/livres"
appel 06_validation.json       -X POST "${JSON[@]}" -d '{"titre":"","nb_exemplaires":0}' "$BASE/livres"
appel 07_put_introuvable.json  -X PUT "${JSON[@]}" -d '{}' "$BASE/livres/99999"
appel 08_delete_introuvable.json -X DELETE "$BASE/livres/99999"

# 09 : création réussie. L'id et les dates changent à chaque lancement : on les masque avant d'enregistrer.
reponse=$(curl -s -w '\n%{http_code}' -X POST "${JSON[@]}" \
    -d '{"titre":"Livre de test v1","nb_exemplaires":1,"categorie_id":4,"auteur_id":2,"statut":"publie"}' \
    "$BASE/livres")
id=$(printf '%s' "$reponse" | head -n 1 | grep -oE '"id":[0-9]+' | head -n 1 | cut -d: -f2)
printf '%s\n' "$reponse" \
    | sed -E 's/"id":[0-9]+/"id":ID/; s/"(cree_le|maj_le)":"[^"]*"/"\1":"DATE"/g' \
    > "$SORTIE/09_creation.json"

# 10 : suppression du livre créé (corbeille) : 204 sans corps
appel 10_suppression.json -X DELETE "$BASE/livres/$id"

echo "Réponses enregistrées dans $SORTIE"
