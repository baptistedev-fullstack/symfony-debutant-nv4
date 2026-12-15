#!/usr/bin/env bash
# Usage : bash tests/concurrence.sh <adresse du site> <capacité attendue>
# Envoie des inscriptions simultanées (emails différents) et vérifie que
# seules <capacité> d'entre elles réussissent. Compatible bash 3.2 (macOS) et Ubuntu.
set -u

site="${1:?Usage : bash tests/concurrence.sh http://localhost:8080 3}"
capacite="${2:?Indiquez la capacité attendue}"
envois="${CONCURRENCE_ENVOIS:-10}"
site="${site%/}"

dossier="$(mktemp -d)"
trap 'rm -rf "$dossier"' EXIT

# Le site doit répondre avant de lancer la rafale.
curl --retry 10 --retry-delay 2 --retry-all-errors --max-time 10 -fsS -o /dev/null "$site/inscription" \
  || { echo "ÉCHEC : $site/inscription ne répond pas." >&2; exit 1; }

# Une valeur fixe de jeton et l'en-tête Origin : c'est la protection CSRF sans état de Symfony.
for i in $(seq 1 "$envois"); do
  curl --silent --show-error --max-time 60 --output /dev/null --write-out '%{http_code}' \
    --header "Origin: $site" \
    --data-urlencode "registration[fullName]=Personne $i" \
    --data-urlencode "registration[email]=personne$i@exemple.fr" \
    --data-urlencode 'registration[ticket]=regular' \
    --data-urlencode 'registration[companions]=0' \
    --data-urlencode 'registration[acceptTerms]=1' \
    --data-urlencode 'registration[_token]=csrf-token' \
    "$site/inscription" > "$dossier/$i" 2> "$dossier/$i.err" &
done
wait

acceptes=0
refuses=0
inattendus=0
for i in $(seq 1 "$envois"); do
  code="$(cat "$dossier/$i")"
  case "$code" in
    303) acceptes=$((acceptes + 1)) ;;
    422) refuses=$((refuses + 1)) ;;
    *)
      inattendus=$((inattendus + 1))
      echo "Envoi $i : statut inattendu '${code:-aucun}' $(cat "$dossier/$i.err")" >&2
      ;;
  esac
done

echo "$envois envois : $acceptes inscrits (303), $refuses refusés (422), $inattendus inattendus."

if [ "$inattendus" -ne 0 ]; then
  echo "ÉCHEC : statuts inattendus (5xx, 403, connexion perdue)." >&2
  exit 1
fi
if [ "$acceptes" -ne "$capacite" ]; then
  echo "ÉCHEC : $acceptes inscrits au lieu de $capacite." >&2
  exit 1
fi
echo "OK : exactement $capacite inscrits."
