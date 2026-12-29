<?php http_response_code(404); exit; __halt_compiler();
# goootech-site 2.3.1 | Ativar a main já aprovada e encerrar branches.
# Padrão Muse: um comando SSH sem upload, com continuações curtas. O lançador busca o commit imutável, confere
# o SHA-256 deste arquivo inteiro e executa o Bash da linha 2 em systemd-run
# como goootech. Não executar via PHP. Verificar o journal e o retorno.
set -Eeuo pipefail
umask 077
export HOME=/home/goootech LC_ALL=C GIT_TERMINAL_PROMPT=0 GIT_NO_REPLACE_OBJECTS=1
export GIT_SSH_COMMAND='ssh -o BatchMode=yes -o StrictHostKeyChecking=yes'
root=$HOME/web/goootech.net/public_html
domain=goootech.net
base=bb56d71f1c56f65d2f220ddee98a16914412e632
approved=59cc6d6491fba7e95b5987f8a11960046857cfad
feature=feature/menu-quati-compartilhado
retired=feature/conta-quati-no-topo
legacy=fa23bc2b7fc5a4e3179d7ae7f9418546ac4aeaef
target=$1
main=refs/heads/main
tracking=refs/remotes/origin/main
repo=DiegoLuizPQ/goootech-site.git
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
origin=$(git config --get-all remote.origin.url)
canonical=git@github.com:$repo
host=github.com
[[ $origin == "git@github-goootech:$repo" ]] || fail "Origem divergente"
export GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0="url.$canonical.insteadOf" GIT_CONFIG_VALUE_0="$origin"
[[ $(git remote get-url --all origin) == "$canonical" ]] || fail "URL de leitura"
[[ $(git remote get-url --push --all origin) == "$canonical" ]] || fail "URL de escrita"
cfg=$(ssh -G "git@$host")
grep -Exq 'hostname (github\.com|ssh\.github\.com)' <<< "$cfg" || fail "Host SSH"
echo "Destino efetivo | $canonical"

# Não remover diretórios de trabalho nem podar registros de worktrees.
worktrees(){
    git worktree list --porcelain -z > "$dir/trees"
    python3 -I - "$dir/trees" <<'PY'
import os, pathlib, subprocess, sys
data = pathlib.Path(sys.argv[1]).read_bytes()
rows = [dict(os.fsdecode(field).partition(' ')[::2] for field in row.split(b'\0'))
        for row in data.split(b'\0\0') if row]
if not rows or rows[0].get('worktree') != os.getcwd():
    sys.exit('WORKTREE | raiz divergente')
for row in rows[1:]:
    path = pathlib.Path(row['worktree'])
    print('WORKTREE |', ascii(str(path)), '|', ascii(row.get('branch','detached')), flush=True)
    if ('detached' not in row or {'locked','prunable','branch','bare'} & row.keys()
            or not (path/'.git').is_file() or path.resolve() != path):
        sys.exit('WORKTREE | registro divergente preservado')
    if subprocess.check_output(['git','-C',str(path),'status','--porcelain','-uall']):
        sys.exit('WORKTREE | alterações preservadas')
PY
    echo "WORKTREES OK | $1"
}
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
initial=$(git branch --show-current)
echo "HEAD_INICIAL=$old | BRANCH_INICIAL=${initial:-detached}"
case "$initial" in main|"$feature"|"") ;; *) fail "Branch inesperada" ;; esac
[[ $old == "$approved" || $old == "$target" ]] || fail "HEAD fora da publicacao aprovada"
dir=$(mktemp -d "$HOME/.muse-goootech-231.XXXXXXXX")
echo "INVENTARIO=$dir"
trap 'rm -f -- "$dir/body" "$dir/h" "$dir/response"' EXIT
[[ $(git rev-list --parents -1 "$target") == "$target $approved" ]] || fail "Pai da main"
[[ $(git rev-list --parents -1 "$approved") == "$approved $base" ]] || fail "Base publicada"
[[ $(git diff --no-renames --name-status "$approved" "$target") == $'M\tops/main.php' ]] || fail "Mudanca fora do script"
git diff --check "$approved" "$target"
[[ $(git symbolic-ref -q "$main" || :) == "" ]] || fail "Main simbolica"
heads(){ git for-each-ref --format='%(objectname) %(refname) %(symref)' refs/heads/; }
remote(){ git ls-remote --heads origin | sort -k2; }
echo "LOCAIS ANTES"
heads | tee "$dir/locais"
echo "GITHUB ANTES"
remote | tee "$dir/remotas"
only="$target"$'\t'"$main"
grep -Fxq "$only" "$dir/remotas" || fail "Main remota divergente"
# O primeiro desenho foi substituído. Nunca incorporá-lo à main.
allowed(){
    case "$1" in
        "$feature") [[ $2 == "$approved" ]] || fail "Menu divergente: $2" ;;
        "$retired") [[ $2 == "$legacy" ]] || fail "Tentativa 2.3.0 divergente: $2" ;;
        *) fail "Branch inesperada preservada: $1 $2" ;;
    esac
}
leases=()
drop=()
archive_ref=''
fetch_legacy=0
while read -r oid ref; do
    [[ $ref != "$main" ]] || continue
    allowed "${ref#refs/heads/}" "$oid"
    if [[ $ref == "refs/heads/$retired" ]]; then fetch_legacy=1; fi
    leases+=("--force-with-lease=$ref:$oid")
    drop+=(":$ref")
done < "$dir/remotas"
prior=''
while read -r oid ref sym; do
    [[ -z $sym ]] || fail "Ref simbolica preservada: $ref"
    case "$ref" in
        "$main") [[ $oid == "$base" || $oid == "$approved" || $oid == "$target" ]] || fail "Main local divergente"
                 prior=$oid ;;
        *)
            allowed "${ref#refs/heads/}" "$oid"
            if [[ $oid == "$legacy" ]]; then archive_ref=$ref; fi
            echo "delete $ref $oid" >> "$dir/excluir" ;;
    esac
done < "$dir/locais"
git for-each-ref --format='%(objectname) %(refname) %(symref)' refs/remotes/origin/ > "$dir/tracking"
while read -r oid ref sym; do
    case "$ref" in
        refs/remotes/origin/HEAD) [[ $sym == "$tracking" ]] || fail "origin/HEAD divergente" ;;
        "$tracking") [[ -z $sym && ( $oid == "$base" || $oid == "$approved" || $oid == "$target" ) ]] || fail "origin/main divergente" ;;
        *)
            [[ -z $sym ]] || fail "Rastreamento simbolico inesperado"
            allowed "${ref#refs/remotes/origin/}" "$oid"
            if [[ $oid == "$legacy" ]]; then archive_ref=$ref; fi ;;
    esac
done < "$dir/tracking"
worktrees antes
git fetch --no-auto-maintenance --no-tags --no-prune --no-recurse-submodules origin "$main:$tracking"
[[ $(git rev-parse "$tracking") == "$target" ]] || fail "Fetch divergente"
if ((fetch_legacy)); then
    archive_ref=refs/remotes/origin/$retired
    git fetch --no-auto-maintenance --no-tags --no-prune --no-recurse-submodules origin "refs/heads/$retired:$archive_ref"
fi
if [[ -n $archive_ref ]]; then
    [[ $(git rev-parse "$archive_ref") == "$legacy" ]] || fail "Referencia 2.3.0 mudou"
    [[ $(git rev-list --parents -1 "$legacy") == "$legacy $base" ]] || fail "Base da 2.3.0"
    bundle=$dir/versao-2.3.0.bundle
    git bundle create "$bundle" "$archive_ref" "^$base"
    git bundle verify "$bundle" > "$dir/bundle-check"
    [[ $(git bundle list-heads "$bundle") == "$legacy $archive_ref" ]] || fail "Copia da 2.3.0"
    echo "BACKUP PRIVADO | $bundle | base $base"
fi
site=$root
private=$HOME/web/goootech.net/private/portal
verify_runtime(){
    [[ $(realpath "$private") == "$private" && -d $private/sessions && -f $private/config.json ]] || fail "Instalacao privada"
    [[ $(stat -c %a "$private/config.json") == 600 && ! -L $private/config.json && -f $private/vendor/autoload.php ]] || fail "Configuracao privada"
    echo "66d2494199f8f8e3ea8693599046e0ff0a991fce749475401b19cfdde1d99331  ops/publicar.php" | sha256sum -c -
    local p
    for p in lib/Menu.php lib/Quati.php lib/bootstrap.php index.php entrar.php foto.php estado.php sair.php oidc/callback.php; do
        git cat-file blob "$approved:$p" | cmp - "$p" || fail "Arquivo divergente: $p"
    done
}
https(){
    local code
    code=$(curl -qfsS --proto '=https' --connect-timeout 6 --max-time 25 \
        -H 'Cache-Control: no-cache' "$1" -o "$dir/body" -w '%{http_code}') || fail "HTTPS $1"
    [[ $code == 200 ]] || fail "Status inesperado $code em $1"
}
menu(){
    local ext=$1 hash=$2 dest
    dest=$site/assets/quati-$hash.$ext
    if [[ $ext == html ]]; then dest=$private/menu-$hash.html; fi
    [[ -f $dest && ! -L $dest ]] || fail "Menu ausente ou link: $ext"
    echo "$hash  $dest" | sha256sum -c -
    https "https://quati.goootech.net/assets/conta-v1/menu.$ext"
    cmp -s "$dir/body" "$dest" || fail "Menu do Quati divergente: $ext"
    if [[ $ext != html ]]; then
        https "https://$domain/assets/quati-$hash.$ext"
        cmp -s "$dir/body" "$dest" || fail "Recurso do menu divergente: $ext"
    fi
}
animals=(arara-azul boto-cor-de-rosa capivara jacare-do-pantanal lobo-guara mico-leao-dourado onca-pintada tamandua-bandeira tatu-bola tucano)
status(){
    curl -qsS --proto '=https' --connect-timeout 6 --max-time 25 -o "$dir/response" -D "$dir/h" -w '%{http_code}' "https://$domain/$1"
}
web(){
    local url needle asset animal theme path
    for url in / "/?v=$target"; do
        https "https://$domain$url"
        for needle in 'app.js?v=2.3.1' 'conta.js?v=2.3.1' 'class="intro"' 'Rever abertura' '<span>2.3.1</span>' \
            'https://casaplanejada.goootech.net/' 'href="/entrar.php"' 'Entrar com Quati' 'data-check="1"'; do
            grep -Fq "$needle" "$dir/body" || fail "Home anonima: $needle"
        done
        if grep -Eq 'data-account-menu|access_token|refresh_token|client_secret' "$dir/body"; then fail "Home anonima"; fi
    done
    for asset in css/styles.css js/app.js js/conta.js js/goootech-themes.js casa.webp logo.svg; do
        url="https://$domain/assets/$asset"
        case "$asset" in *.css|*.js) url="$url?v=2.3.1" ;; esac
        https "$url"
        cmp -s "$dir/body" "assets/$asset" || fail "Asset divergente: $asset"
    done
    grep -Fq 'animation:lightField 3.8s' assets/css/styles.css || fail "Abertura 3.8s"
    for animal in "${animals[@]}"; do
        for theme in light dark; do
            path="assets/marcas/$animal-$theme.webp"
            https "https://$domain/$path"
            cmp -s "$dir/body" "$path" || fail "Logo divergente: $path"
        done
    done
    echo "HTTPS OK | Goootech 2.3.1 | abertura 3.8s, CasaPlanejada e 20 logos"
[[ $(status '') == 200 ]] || fail "Home"
grep -Eiq '^cache-control:.*no-store' "$dir/h" || fail "Cache da home"
[[ $(status estado.php) == 200 && ! -s $dir/response ]] || fail "Estado anonimo"
[[ $(status foto.php) == 401 ]] || fail "Foto desprotegida"
[[ $(status sair.php) == 403 ]] || fail "Saída por GET"
[[ $(status entrar.php) == 303 ]] || fail "Início do login"
php8.3 -r '
$headers = file_get_contents($argv[1]);
if (!preg_match("~^Location: (https://quati\.goootech\.net/oidc/[^\\r\\n]+)~mi", $headers, $m)) exit(1);
parse_str(parse_url($m[1], PHP_URL_QUERY), $q);
if (($q["client_id"]??"")!=="goootech-web" || ($q["redirect_uri"]??"")!=="https://goootech.net/oidc/callback.php"
    || ($q["scope"]??"")!=="openid email profile goootech:avatar goootech:session"
    || ($q["code_challenge_method"]??"")!=="S256" || empty($q["state"]) || empty($q["nonce"])
    || empty($q["code_challenge"]) || isset($q["client_secret"])) exit(1);
' "$dir/h"
    echo "HTTPS OK | visitante, login Quati com PKCE, foto protegida e saída"
    menu html a276fea5125e70e9f6748fdbb5bd23a4275faabf78be229624468e418fef4c66
    menu css c4a796815d2ca871ab6ade13d48b14cc8071dc07789a2a252965c8c46fe33ffa
    menu js 0a3104a28d3a4b61151c61ff812193c478bacc064f0d669853468a7e1656981e
    echo "HTTPS OK | menu do Quati | HTML, CSS e JS conferidos"
    rm -f "$dir/body"
}
verify_runtime
web
worktrees pre-checkout
[[ $(git rev-parse HEAD) == "$old" && $(git branch --show-current) == "$initial" ]] || fail "Checkout mudou"
heads | cmp - "$dir/locais" || fail "Inventario local mudou"
clean
umask 022
if [[ $initial == main ]]; then
    git merge --ff-only --no-edit "$target"
else
    if [[ -n $prior ]]; then
        git merge-base --is-ancestor "$prior" "$target" || fail "Historico divergente"
        git update-ref --no-deref -m 'goootech-site 2.3.1 main' "$main" "$target" "$prior"
    else
        git branch main "$target"
    fi
    git switch main
fi
umask 077
git branch --set-upstream-to=origin/main main
check
git cat-file blob "$target:ops/main.php" | cmp - ops/main.php
php8.3 -l ops/main.php
verify_runtime
web
check
echo "MAIN ATIVA | $target"
remote | cmp - "$dir/remotas" || fail "Inventario remoto mudou"
worktrees pre-push
heads > "$dir/ativos"
grep -v ' refs/heads/main ' "$dir/ativos" > "$dir/outros" || [[ $? == 1 ]]
grep -v ' refs/heads/main ' "$dir/locais" > "$dir/esperados" || [[ $? == 1 ]]
cmp "$dir/outros" "$dir/esperados" || fail "Branches locais mudaram"
check
if ((${#drop[@]})); then
    git push --atomic --no-follow-tags "${leases[@]}" origin "${drop[@]}" || fail "Limpeza remota recusada"
    for spec in "${drop[@]}"; do echo "REMOVIDA NO GITHUB | ${spec#:refs/heads/}"; done
fi
echo "GITHUB DEPOIS"
remote | tee "$dir/final"
[[ $(cat "$dir/final") == "$only" ]] || fail "GitHub divergente"
check
worktrees pre-exclusao-local
if [[ -s $dir/excluir ]]; then
    { echo "verify $main $target"; cat "$dir/excluir"; } | git update-ref --no-deref --stdin
    sed 's/^delete /REMOVIDA LOCAL | /' "$dir/excluir"
fi
git remote set-head origin main
for branch in "$feature" "$retired"; do
    ref=refs/remotes/origin/$branch
    if git show-ref --verify --quiet "$ref"; then
        oid=$(git rev-parse "$ref")
        allowed "$branch" "$oid"
        [[ $(git for-each-ref --format='%(objectname):%(symref)' "$ref") == "$oid:" ]] || fail "Rastreamento divergente"
        git update-ref --no-deref -d "$ref" "$oid"
    fi
done
git for-each-ref --format='%(refname)' refs/remotes/origin/ | sort > "$dir/rastreamento-final"
printf '%s\n' refs/remotes/origin/HEAD "$tracking" | cmp -s - "$dir/rastreamento-final" || fail "Rastreamento"
[[ $(git symbolic-ref refs/remotes/origin/HEAD) == "$tracking" ]] || fail "origin/HEAD"
echo "LOCAIS DEPOIS"
git show-ref --heads
[[ $(git for-each-ref --format='%(refname)' refs/heads/) == "$main" ]] || fail "Branches locais restantes"
git branch -r
worktrees final
verify_runtime
git ls-remote --heads origin | cmp -s - "$dir/final" || fail "Main mudou"
web
check
unset GIT_CONFIG_COUNT GIT_CONFIG_KEY_0 GIT_CONFIG_VALUE_0
[[ $(git config --get-all remote.origin.url) == "$origin" ]] || fail "Origin alterado"
echo "ORIGIN PRESERVADO"
echo "BRANCH=main"
echo "HEAD=$target"
echo "SOMENTE MAIN | local e GitHub"

echo "PUBLICAÇÃO VERIFICADA | goootech-site | $target | HTTPS OK | Git limpo"
