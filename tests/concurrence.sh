#!/usr/bin/env bash
# Usage : bash tests/concurrence.sh <adresse du site> <capacité> [commande de vidage]
#
# Envoie des inscriptions simultanées (emails différents) et vérifie que seules
# <capacité> d'entre elles réussissent. Le site doit tourner avec cette capacité
# et la table `registration` doit être vide au départ.
#
# Une seule manche peut réussir par hasard même sans verrou : la fenêtre de
# collision est de quelques millisecondes. Avec une <commande de vidage> (qui
# vide la table, ex. un TRUNCATE via docker compose exec), le script rejoue
# CONCURRENCE_MANCHES manches (10 par défaut), en vidant la table avant chacune.
# Après la dernière manche, la table contient les <capacité> inscrits.
#
# Compatible bash 3.2 (macOS) et Ubuntu. Demande curl 7.71 ou plus (--parallel-immediate, --retry-all-errors).
set -u

site="${1:?Usage : bash tests/concurrence.sh http://localhost:8080 3 [commande de vidage]}"
capacite="${2:?Indiquez la capacité attendue}"
vidage="${3:-}"
envois="${CONCURRENCE_ENVOIS:-10}"
delai="${CONCURRENCE_DELAI:-60}"
if [ -n "$vidage" ]; then
  manches="${CONCURRENCE_MANCHES:-10}"
else
  manches=1
fi
site="${site%/}"

dossier="$(mktemp -d)"
trap 'rm -rf "$dossier"' EXIT

# Le site doit répondre avant de lancer la rafale.
curl --retry 10 --retry-delay 2 --retry-all-errors --max-time 10 -fsS -o /dev/null "$site/inscription" \
  || { echo "ÉCHEC : $site/inscription ne répond pas." >&2; exit 1; }

# Une seule commande curl envoie toutes les requêtes en même temps, chacune sur sa
# propre connexion (--parallel-immediate). `next` remet à zéro les options propres à
# chaque requête : url, max-time, en-tête et données sont donc répétés dans chaque bloc.
# Jeton fixe + en-tête Origin : c'est la protection CSRF sans état de Symfony.
config="$dossier/curl.conf"
: > "$config"
for i in $(seq 1 "$envois"); do
  {
    echo "url = \"$site/inscription\""
    echo "max-time = $delai"
    echo 'output = "/dev/null"'
    echo "write-out = \"$i %{http_code}\\n\""
    echo "header = \"Origin: $site\""
    echo "data-urlencode = \"registration[fullName]=Personne $i\""
    echo "data-urlencode = \"registration[email]=personne$i@exemple.fr\""
    echo 'data-urlencode = "registration[ticket]=regular"'
    echo 'data-urlencode = "registration[companions]=0"'
    echo 'data-urlencode = "registration[acceptTerms]=1"'
    echo 'data-urlencode = "registration[_token]=csrf-token"'
    [ "$i" -lt "$envois" ] && echo "next"
  } >> "$config"
done

for manche in $(seq 1 "$manches"); do
  if [ -n "$vidage" ]; then
    bash -c "$vidage" > /dev/null || { echo "ÉCHEC : la commande de vidage a échoué." >&2; exit 1; }
  fi

  curl --silent --show-error --parallel --parallel-immediate --parallel-max "$envois" \
    --config "$config" > "$dossier/codes" 2> "$dossier/erreurs"

  acceptes=0
  refuses=0
  inattendus=$envois
  while read -r numero code; do
    case "$code" in
      303) acceptes=$((acceptes + 1)); inattendus=$((inattendus - 1)) ;;
      422) refuses=$((refuses + 1)); inattendus=$((inattendus - 1)) ;;
      *) echo "Manche $manche, envoi $numero : statut inattendu '$code'" >&2 ;;
    esac
  done < "$dossier/codes"
  [ -s "$dossier/erreurs" ] && cat "$dossier/erreurs" >&2

  echo "Manche $manche/$manches : $envois envois, $acceptes inscrits (303), $refuses refusés (422), $inattendus inattendus."

  if [ "$inattendus" -ne 0 ]; then
    echo "ÉCHEC : statuts inattendus (5xx, 403, connexion perdue)." >&2
    exit 1
  fi
  if [ "$acceptes" -ne "$capacite" ]; then
    echo "ÉCHEC : $acceptes inscrits au lieu de $capacite." >&2
    exit 1
  fi
done

echo "OK : exactement $capacite inscrits à chaque manche."
