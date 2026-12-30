#!/usr/bin/env bash
# 2026-12-30: deja al servidor bajar el código con una llave propia de solo lectura, para poder poner el repositorio en privado.
# La llama el piloto en cada vuelta; no hace nada si ya quedó. La llave privada nunca sale del servidor.
#  1) Crea la llave y muestra la parte PÚBLICA en el reporte de estado (esa se pega en GitHub → Settings → Deploy keys).
#  2) Cuando GitHub la acepta, cambia producción y pruebas a esa llave. Mientras tanto todo sigue como estaba.
set -uo pipefail
RAIZ="${1:?}"; EST=/var/lib/localpro; BASE=/etc/localpro-github; REPO="git@github.com:jhosetmejia/localpro.produccion.git"
[ "$(cat "$EST/llave-github" 2>/dev/null)" = "lista" ] && exit 0
mkdir -p "$BASE" "$EST"; chmod 700 "$BASE"
[ -s "$BASE/llave" ] || ssh-keygen -q -t ed25519 -N '' -C 'servidor-localpro' -f "$BASE/llave" || exit 1
# Identidad publicada por GitHub: evita que otro servidor se haga pasar por él
echo 'github.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl' > "$BASE/conocidos"
CARPETAS=("$RAIZ")
RAIZP=""; [ -f /etc/localpro-pruebas.conf ] && . /etc/localpro-pruebas.conf
[ -n "${RAIZP:-}" ] && [ -d "$RAIZP/.git" ] && CARPETAS+=("$RAIZP")

SSHS=(); OK=1
for C in "${CARPETAS[@]}"; do
  U="$(stat -c %U "$C")"; H="$(getent passwd "$U" | cut -d: -f6)"; D="$H/.ssh"
  install -d -m 700 -o "$U" -g "$U" "$D"
  install -m 600 -o "$U" -g "$U" "$BASE/llave" "$D/localpro_github"
  install -m 644 -o "$U" -g "$U" "$BASE/conocidos" "$D/localpro_github_conocidos"
  S="ssh -i $D/localpro_github -o IdentitiesOnly=yes -o BatchMode=yes -o ConnectTimeout=10 -o StrictHostKeyChecking=yes -o UserKnownHostsFile=$D/localpro_github_conocidos"
  SSHS+=("$S")
  (cd "$C" && sudo -u "$U" env GIT_SSH_COMMAND="$S" timeout 30 git ls-remote -q "$REPO" refs/heads/master 2>/dev/null | grep -q refs/heads/master) || OK=0
done
[ "$OK" = 1 ] || { echo "esperando que se pegue en GitHub" > "$EST/llave-github"; exit 0; }
for i in "${!CARPETAS[@]}"; do
  C="${CARPETAS[$i]}"; U="$(stat -c %U "$C")"
  (cd "$C" && sudo -u "$U" git config core.sshCommand "${SSHS[$i]}" && sudo -u "$U" git remote set-url origin "$REPO" && sudo -u "$U" timeout 60 git fetch -q origin) \
    || { (cd "$C" && sudo -u "$U" git remote set-url origin https://github.com/jhosetmejia/localpro.produccion); echo "falló al cambiar $C" > "$EST/llave-github"; exit 0; }
done
echo "lista" > "$EST/llave-github"
