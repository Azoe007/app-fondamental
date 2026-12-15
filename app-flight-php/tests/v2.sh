#!/bin/bash
# Tests de l'API v2 (TP Webservices, partie 7) : les six changements du cahier v2.
#
# Enregistre la réponse (corps + code HTTP) de chaque appel dans un dossier, pour comparer avec diff :
#   bash tests/v2.sh /tmp/v2_reference     # une fois, quand la v2 est validée
#   bash tests/v2.sh /tmp/v2_apres         # après chaque modification
#   diff -r /tmp/v2_reference /tmp/v2_apres && echo "v2 inchangée"
#
# Le serveur doit tourner : php -S localhost:8000 -t public
# Le livre créé au test 12 est mis à la corbeille au test 15 (il reste visible dans /admin/corbeille).

BASE=${BASE:-http://localhost:8000/api/v2}
SORTIE=${1:-/tmp/v2_reference}
ID_PUBLIE=${ID_PUBLIE:-10}   # un livre publié de la base de démonstration

mkdir -p "$SORTIE"

# appel <fichier> <curl args...> : corps de la réponse puis code HTTP sur la dernière ligne
appel() {
    local fichier=$1
    shift
    curl -s -w '\n%{http_code}\n' "$@" > "$SORTIE/$fichier"
}

# L'id et la date d'un livre créé changent à chaque lancement : on les masque avant d'enregistrer
masquer() {
    sed -E 's/"id":[0-9]+/"id":ID/; s/"date_creation":"[^"]*"/"date_creation":"DATE"/'
}

JSON=(-H 'Content-Type: application/json')
LIVRE='"nb_exemplaires":2,"categorie_id":4,"auteur_id":2,"statut":"publie"'

# Lecture : enveloppe { data, meta }, pagination, filtre, nouveaux champs
appel 01_liste_defaut.json        "$BASE/livres"                              # page 1, limite 10
appel 02_liste_page1.json         "$BASE/livres?page=1&limite=2"
appel 03_liste_page2.json         "$BASE/livres?page=2&limite=2"
appel 04_liste_statut.json        "$BASE/livres?page=1&limite=5&statut=publie"
appel 05_liste_brouillon.json     "$BASE/livres?statut=brouillon"             # API publique : liste vide
appel 06_un.json                  "$BASE/livres/$ID_PUBLIE"                   # data seul, avec resume

# Erreurs au format v2 : { "erreur": { "code", "message", "champs" } }
appel 07_parametres_invalides.json "$BASE/livres?page=0&limite=abc&statut=payee"   # 400 VALIDATION
appel 08_introuvable.json         "$BASE/livres/99999"                        # 404 INTROUVABLE
appel 09_route_inconnue.json      "$BASE/inexistant"                          # 404 ROUTE_INTROUVABLE
appel 10_json_invalide.json       -X POST "${JSON[@]}" -d '{pas du json' "$BASE/livres"            # 400 JSON_INVALIDE
appel 11_validation.json          -X POST "${JSON[@]}" -d '{"titre":"","nb_exemplaires":0}' "$BASE/livres"  # 400 VALIDATION

# 12 : création réussie (201)
reponse=$(curl -s -w '\n%{http_code}' -X POST "${JSON[@]}" -d "{\"titre\":\"Livre de test v2\",$LIVRE}" "$BASE/livres")
id=$(printf '%s' "$reponse" | head -n 1 | grep -oE '"id":[0-9]+' | head -n 1 | cut -d: -f2)
printf '%s\n' "$reponse" | masquer > "$SORTIE/12_creation.json"

# 13 : modification réussie (200)
curl -s -w '\n%{http_code}\n' -X PUT "${JSON[@]}" -d "{\"titre\":\"Livre de test v2 modifié\",$LIVRE}" \
    "$BASE/livres/$id" | masquer > "$SORTIE/13_modification.json"

# 14 : modification invalide (400 VALIDATION avec le détail par champ)
appel 14_modification_invalide.json -X PUT "${JSON[@]}" \
    -d '{"titre":"x","nb_exemplaires":2,"categorie_id":9999,"auteur_id":2,"statut":"autre"}' "$BASE/livres/$id"

# 15 et 16 : suppression (204 sans corps), puis le livre n'existe plus (404)
appel 15_suppression.json         -X DELETE "$BASE/livres/$id"
appel 16_suppression_bis.json     -X DELETE "$BASE/livres/$id"

echo "Réponses enregistrées dans $SORTIE"
