<?php http_response_code(404); exit; __halt_compiler();
# O lançador confere o SHA-256 do arquivo inteiro e executa a partir da segunda linha.
set +x
set -Eeuo pipefail
umask 077
export HOME=/home/goootech GIT_TERMINAL_PROMPT=0 GIT_NO_REPLACE_OBJECTS=1
export GIT_SSH_COMMAND='ssh -o BatchMode=yes -o StrictHostKeyChecking=yes'
repo=goootech-site
branch=feature/portal-goootech
candidate=f7dd57aa1af5e273cbab7b19de8973f17b16418e
base=663aa8f0d3e68d7593cd1ef9f518cd1ae4cbcf9a
root=$HOME/web/goootech.net/public_html
domain=goootech.net
target=${1:?Informe o commit aprovado}
fail(){ echo "INTERROMPIDO | $*" >&2; exit 1; }
[[ $(id -un) == goootech && $target =~ ^[0-9a-f]{40}$ ]] || fail "Usuário ou commit incorreto."
cd "$root"
[[ $(pwd -P) == "$root" && $(git rev-parse --show-toplevel) == "$root" && -d .git && ! -L .git ]] || fail "Clone incorreto."
case "$(git remote get-url origin)" in
    git@github.com:DiegoLuizPQ/"$repo".git|ssh://git@ssh.github.com:443/DiegoLuizPQ/"$repo".git) ;;
    *) fail "Origem incorreta." ;;
esac
exec 9>>.git/goootech-publish.lock
flock -n 9 || fail "Outro publicador está ativo."
clean(){
    [[ -z $(git status --porcelain --untracked-files=normal) ]] || fail "Há arquivos locais. Preservados."
    for op in rebase-apply rebase-merge MERGE_HEAD CHERRY_PICK_HEAD REVERT_HEAD sequencer index.lock; do
        [[ ! -e .git/$op ]] || fail "Operação Git pendente."
    done
}
clean
old=$(git rev-parse HEAD)
previous=$(git branch --show-current)
echo "INÍCIO | $repo | $old | ${previous:-destacado}"
[[ $old == "$base" || $old == "$target" ]] || fail "HEAD diferente da base prevista."
[[ $(git rev-parse "$target^") == "$candidate" && $(git rev-parse "$candidate^") == "$base" && $(git rev-parse "refs/remotes/origin/$branch") == "$target" ]] || fail "Destino divergente."
git diff --check "$base" "$target"
stage=$(mktemp -d "$HOME/.publish-$repo.XXXXXXXX")
active=0
recover(){ :; }
finish(){
    local rc=$?
    trap - EXIT
    if ((rc && active)); then
        echo "FALHA | Voltando ao código $old"
        if [[ $(git rev-parse HEAD) == "$target" ]] && git diff --quiet && git diff --cached --quiet; then
            if [[ -n $previous ]]; then git switch -q "$previous"; else git switch -q --detach "$old"; fi
            [[ $(git rev-parse HEAD) == "$old" ]] || fail "Revise o HEAD anterior."
            recover
            echo "CÓDIGO RESTAURADO | $old"
        else echo "ATENÇÃO | Mudança concorrente. Confira o clone." >&2; fi
    fi
    rm -rf -- "$stage"
    exit "$rc"
}
trap finish EXIT
activate(){
    clean
    [[ $(git rev-parse HEAD) == "$old" ]] || fail "HEAD mudou."
    if [[ $old != "$target" ]]; then
        umask 022
        git switch -q --detach "$target"
        active=1
        umask 077
    fi
    [[ $(git rev-parse HEAD) == "$target" ]] || fail "Checkout divergente."
}
https(){
    curl -fsS --proto '=https' --connect-timeout 6 --max-time 25 -H 'Cache-Control: no-cache' "https://$domain$1" -o "$stage/body"
}
git show "$target:index.php" > "$stage/index.php"
php8.3 -l "$stage/index.php"
activate
for attempt in 1 2 3 4; do
    https "/?v=$target"
    if cmp -s "$stage/body" "$stage/index.php"; then break; fi
    sleep 3
done
grep -Fq 'https://casaplanejada.goootech.net/' "$stage/body"
grep -Fq 'https://quati.goootech.net/entrar' "$stage/body"
for asset in css/styles.css js/app.js js/goootech-themes.js casa.webp logo.svg; do
    https "/assets/$asset?v=2.0.1"
    cmp "$stage/body" "assets/$asset"
done
https /
cmp "$stage/body" "$stage/index.php"
grep -Fq 'https://quati.goootech.net/entrar' "$stage/body"
clean
[[ $(git rev-parse HEAD) == "$target" ]] || fail "HEAD mudou durante a verificação."
echo "PUBLICAÇÃO VERIFICADA | $repo | $target | HTTPS OK | Git limpo"
