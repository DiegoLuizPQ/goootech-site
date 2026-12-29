<?php http_response_code(404); exit; __halt_compiler();
# Goootech 2.2.0 | Ativar a main já aprovada e encerrar branches.
# Padrão Muse: uma chamada SSH. O lançador busca o commit imutável, confere
# o SHA-256 deste arquivo inteiro e executa o Bash da linha 2 em systemd-run
# como goootech. Não executar via PHP. Verificar o journal e o retorno.
set -Eeuo pipefail
umask 077
export HOME=/home/goootech LC_ALL=C GIT_TERMINAL_PROMPT=0 GIT_NO_REPLACE_OBJECTS=1
export GIT_SSH_COMMAND='ssh -o BatchMode=yes -o StrictHostKeyChecking=yes'
root=$HOME/web/goootech.net/public_html
previous=a87e5cad22b8b85817e001a43082e0b6adbf44d6
target=$1
main=refs/heads/main
tracking=refs/remotes/origin/main
alias_url=git@github-goootech:DiegoLuizPQ/goootech-site.git
canonical=git@github.com:DiegoLuizPQ/goootech-site.git
fail(){ echo "ERRO | $*" >&2; exit 1; }
trap 'echo "ERRO | linha $LINENO" >&2' ERR
[[ $target =~ ^[a-f0-9]{40}$ && $(id -un) == goootech ]] || fail "Commit ou usuario"
cd "$root"
[[ $(pwd -P) == "$root" && $(git rev-parse --show-toplevel) == "$root" ]] || fail "Raiz do clone"
[[ -d .git && ! -L .git ]] || fail "Diretorio Git"
exec 9>>.git/goootech-publish.lock
flock -n 9 || fail "Outro publicador ativo"
for op in MERGE_HEAD rebase-apply rebase-merge CHERRY_PICK_HEAD REVERT_HEAD sequencer index.lock BISECT_START; do
    [[ ! -e .git/$op ]] || fail "Git ocupado: $op"
done
work=$(git worktree list --porcelain)
[[ $(grep -c '^worktree ' <<< "$work") == 1 ]] || fail "Worktrees adicionais"
[[ $(git config --get-all remote.origin.url) == "$alias_url" ]] || fail "Origem divergente"
export GIT_CONFIG_COUNT=1
export GIT_CONFIG_KEY_0="url.$canonical.insteadOf"
export GIT_CONFIG_VALUE_0="$alias_url"
[[ $(git remote get-url --all origin) == "$canonical" ]] || fail "URL de leitura"
[[ $(git remote get-url --push --all origin) == "$canonical" ]] || fail "URL de escrita"
cfg=$(ssh -G git@github.com)
grep -Exq 'hostname (github\.com|ssh\.github\.com)' <<< "$cfg" || fail "Host SSH"
echo "Destino efetivo | $canonical"

clean(){
    local changes
    changes=$(git status --porcelain -uall) || fail Status
    [[ -z $changes ]] || fail "Clone com alteracoes"
}
check(){
    clean
    [[ $(git symbolic-ref HEAD) == "$main" ]] || fail "Branch atual"
    [[ $(git rev-parse HEAD) == "$target" && $(git rev-parse "$tracking") == "$target" ]] || fail "HEAD ou origin/main"
}
clean
old=$(git rev-parse HEAD)
echo "HEAD_INICIAL=$old"
[[ $old == "$previous" || $old == "$target" ]] || fail "HEAD inesperado"
dir=$(mktemp -d "$HOME/.muse-goootech-220.XXXXXXXX")
echo "INVENTARIO=$dir"
echo "LOCAIS ANTES"
git for-each-ref --format='%(objectname) %(refname)' refs/heads/ | tee "$dir/locais"
echo "GITHUB ANTES"
git ls-remote --heads origin | sort -k2 | tee "$dir/remotas"
only="$target"$'\t'"$main"
grep -Fxq "$only" "$dir/remotas" || fail "Main remota divergente"
# Aceita também a repetição após uma limpeza já concluída.
lease=()
drop=()
while read -r oid ref; do
    [[ $ref != "$main" ]] || continue
    case "$ref@$oid" in
        refs/heads/feature/abertura-cinematografica@$previous|\
        refs/heads/feature/abertura-fauna-brasileira@7d6254139ba971fc24c64733a69cca768ed239e0|\
        refs/heads/feature/portal-goootech@4595a08dfa0beaea93e5de5516461e727b26d66c|\
        refs/heads/testeIa@663aa8f0d3e68d7593cd1ef9f518cd1ae4cbcf9a) ;;
        *) fail "GitHub mudou desde o inventario: $ref $oid" ;;
    esac
    lease+=("--force-with-lease=$ref:$oid")
    drop+=(":$ref")
done < "$dir/remotas"

git fetch --no-tags --no-prune --no-recurse-submodules origin "$main:$tracking"
[[ $(git rev-parse "$tracking") == "$target" ]] || fail "Fetch divergente"
[[ $(git rev-list --parents -1 "$target") == "$target $previous" ]] || fail "Commit pai"
[[ $(git diff --no-renames --name-status "$previous" "$target") == $'A\tops/main.php' ]] || fail "Mudanca fora do script"
git diff --check "$previous" "$target"
while read -r oid ref; do
    [[ $ref == "$main" ]] || git merge-base --is-ancestor "$oid" "$target" || fail "Branch remota fora da main: $ref"
done < "$dir/remotas"
[[ $(git rev-parse HEAD) == "$old" ]] || fail "HEAD mudou"
clean
# Evitar checkout intermediário da antiga versão de main.
umask 022
if [[ $(git branch --show-current) == main ]]; then
    git merge --ff-only --no-edit "$target"
else
    if git show-ref --verify --quiet "$main"; then
        prior=$(git rev-parse "$main")
        git merge-base --is-ancestor "$prior" "$target" || fail "Main local divergente"
        git update-ref -m 'Goootech 2.2.0 main' "$main" "$target" "$prior"
    else
        git branch main "$target"
    fi
    git switch main
fi
umask 077
if ! git branch --set-upstream-to=origin/main main; then
    # Um clone --single-branch pode rastrear apenas a antiga feature.
    git remote set-branches --add origin main
    git branch --set-upstream-to=origin/main main
fi
check
git cat-file blob "$target:ops/main.php" | cmp -s - ops/main.php || fail "Script no disco"
php8.3 -l ops/main.php
php8.3 -l index.php
grep -Fq 'Goootech <span>2.2.0</span>' index.php
grep -Fq 'class="intro"' index.php
grep -Fq 'class="wordmark"' index.php
grep -Fq 'Rever abertura' index.php
grep -Fq 'Entrar com Quati' index.php
grep -Fq 'https://quati.goootech.net/entrar' index.php
grep -Fq 'https://casaplanejada.goootech.net/' index.php
grep -Fq 'lightField 3.8s' assets/css/styles.css
grep -Fq 'goootech-intro-seen' assets/js/app.js
grep -Fq 'startWhenVisible();' assets/js/app.js

https(){
    local code
    code=$(curl -qfsS --proto '=https' --connect-timeout 6 --max-time 25 \
        -H 'Cache-Control: no-cache' "https://goootech.net$1" -o "$dir/body" -w '%{http_code}') || fail "HTTPS $1"
    [[ $code == 200 ]] && cmp -s "$dir/body" "$2" || fail "Resposta divergente $1 HTTP $code"
}
https "/?v=$target" index.php
https / index.php
for asset in css/styles.css js/app.js js/goootech-themes.js; do
    https "/assets/$asset?v=2.2.0" "assets/$asset"
done
for asset in casa.webp logo.svg; do https "/assets/$asset" "assets/$asset"; done
for name in arara-azul boto-cor-de-rosa capivara jacare-do-pantanal lobo-guara mico-leao-dourado onca-pintada tamandua-bandeira tatu-bola tucano; do
    for theme in light dark; do
        path="assets/marcas/$name-$theme.webp"
        https "/$path" "$path"
    done
done
echo "HTTPS OK | home 2.2.0, abertura 3.8s, Quati, CasaPlanejada e 20 logos"
check
echo "MAIN ATIVA | $target"
# Descarte local autorizado, inclusive branches exclusivas, só se o ID ainda coincidir.
while read -r oid ref; do
    [[ $ref != "$main" ]] || continue
    if git merge-base --is-ancestor "$oid" "$target"; then
        echo "MESCLADA | $ref"
    else
        rc=$?
        [[ $rc == 1 ]] || fail "Historico local"
        echo "DESCARTE AUTORIZADO | $ref | $oid"
    fi
    echo "delete $ref $oid" >> "$dir/excluir"
done < "$dir/locais"
if [[ -s $dir/excluir ]]; then
    git update-ref --no-deref --stdin < "$dir/excluir"
fi
check
git ls-remote --heads origin | sort -k2 | cmp -s - "$dir/remotas" || fail "Inventario remoto mudou"
if (( ${#drop[@]} )); then
    git push --atomic --no-follow-tags "${lease[@]}" origin "${drop[@]}" || fail "Limpeza remota recusada"
fi
echo "GITHUB DEPOIS"
git ls-remote --heads origin | tee "$dir/final"
[[ $(cat "$dir/final") == "$only" ]] || fail "GitHub divergente"
# Prune normal não vê refs antigas fora do refspec de um clone restrito.
git remote set-head origin main
git for-each-ref --format='%(objectname) %(refname)' refs/remotes/origin/ > "$dir/rastreamento"
while read -r oid ref; do
    [[ $ref != "$tracking" && $ref != refs/remotes/origin/HEAD ]] || continue
    git update-ref --no-deref -d "$ref" "$oid"
    echo "RASTREAMENTO OBSOLETO REMOVIDO | $ref"
done < "$dir/rastreamento"
git for-each-ref --format='%(refname)' refs/remotes/origin/ | sort > "$dir/rastreamento-final"
printf '%s\n' refs/remotes/origin/HEAD "$tracking" | cmp -s - "$dir/rastreamento-final" || fail "Rastreamento"
[[ $(git symbolic-ref refs/remotes/origin/HEAD) == "$tracking" ]] || fail "origin/HEAD"
echo "LOCAIS DEPOIS"
git show-ref --heads
[[ $(git for-each-ref --format='%(refname)' refs/heads/) == "$main" ]] || fail "Branches locais restantes"
git branch -r
git ls-remote --heads origin | cmp -s - "$dir/final" || fail "Main mudou"
https / index.php
rm -f "$dir/body"
check
unset GIT_CONFIG_COUNT GIT_CONFIG_KEY_0 GIT_CONFIG_VALUE_0
[[ $(git config --get-all remote.origin.url) == "$alias_url" ]] || fail "Origin alterado"
echo "ORIGIN PRESERVADO"
echo "BRANCH=main"
echo "HEAD=$target"
echo "SOMENTE MAIN | local e GitHub"
echo "PUBLICAÇÃO VERIFICADA | goootech-site | $target | HTTPS OK | Git limpo"
