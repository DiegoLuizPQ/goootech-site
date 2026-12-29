<?php http_response_code(404); exit; __halt_compiler();
# O lançador confere o SHA-256 do arquivo inteiro e executa a partir da segunda linha.
set +x
set -Eeuo pipefail
umask 077
export HOME=/home/goootech GIT_TERMINAL_PROMPT=0 GIT_NO_REPLACE_OBJECTS=1
export GIT_SSH_COMMAND='ssh -o BatchMode=yes -o StrictHostKeyChecking=yes'
repo=goootech-site
branch=feature/menu-quati-compartilhado
base=bb56d71f1c56f65d2f220ddee98a16914412e632
root=$HOME/web/goootech.net/public_html
domain=goootech.net
target=${1:?Informe o commit aprovado}
fail(){ echo "INTERROMPIDO | $*" >&2; exit 1; }
[[ $(id -un) == goootech && $target =~ ^[0-9a-f]{40}$ ]] || fail "Usuário ou commit incorreto."
cd "$root"
[[ $(pwd -P) == "$root" && $(git rev-parse --show-toplevel) == "$root" && -d .git && ! -L .git ]] || fail "Clone incorreto."
original=$(git config --get-all remote.origin.url)
url=git@github.com:DiegoLuizPQ/$repo.git
case "$original" in
    "$url") ;;
    ssh://git@ssh.github.com:443/DiegoLuizPQ/"$repo".git) url=$original ;;
    git@github-goootech:DiegoLuizPQ/"$repo".git|git@github-quati:DiegoLuizPQ/Quati.git)
        [[ $original == *"/$repo.git" ]] || fail Origem
        export GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0="url.$url.insteadOf" GIT_CONFIG_VALUE_0="$original" ;;
    *) fail "Origem incorreta." ;;
esac
[[ $(git remote get-url --all origin) == "$url" ]] || fail URL
host=github.com
[[ $url != ssh:* ]] || host=ssh.github.com
cfg=$(ssh -G "git@$host")
grep -Exq 'hostname (github\.com|ssh\.github\.com)' <<< "$cfg" || fail SSH
echo "Destino efetivo | $url"
exec 9>>.git/goootech-publish.lock
flock -n 9 || fail "Outro publicador está ativo."
clean(){
    local changes
    changes=$(git status --porcelain --untracked-files=normal) || fail Git
    [[ -z $changes ]] || fail "Há arquivos locais. Preservados."
    for op in rebase-apply rebase-merge MERGE_HEAD CHERRY_PICK_HEAD REVERT_HEAD sequencer index.lock; do
        [[ ! -e .git/$op ]] || fail "Operação Git pendente."
    done
}
clean
old=$(git rev-parse HEAD)
previous=$(git branch --show-current)
echo "INÍCIO | $repo | $old | ${previous:-destacado}"
[[ $old == "$base" || $old == "$target" ]] || fail "HEAD diferente da base prevista."
ref=refs/heads/$branch
[[ $(git ls-remote --exit-code origin "$ref") == "$target"$'\t'"$ref" ]] || fail "Branch divergente"
git fetch --no-auto-maintenance --no-tags --no-prune origin "$ref:refs/remotes/origin/$branch"
[[ $(git rev-parse "$target^") == "$base" && $(git rev-parse "refs/remotes/origin/$branch") == "$target" ]] || fail "Destino divergente."
git diff --check "$base" "$target"
stage=$(mktemp -d "$HOME/.publish-$repo.XXXXXXXX")
active=0
installed=()
recover(){
    local path
    for path in "${installed[@]}"; do
        if [[ ! -L $path ]] && cmp -s "$path" "$stage/menu.${path##*.}"; then rm -- "$path"; fi
    done
}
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
    curl -qfsS --proto '=https' --connect-timeout 6 --max-time 25 -H 'Cache-Control: no-cache' "https://$domain$1" -o "$stage/body"
}
git show "$target:index.php" > "$stage/index.php"
php8.3 -l "$stage/index.php"
grep -Fq 'class="intro"' "$stage/index.php"
grep -Fq 'Rever abertura' "$stage/index.php"
grep -Fq 'app.js?v=2.3.1' "$stage/index.php"
grep -Fq 'class="wordmark"' "$stage/index.php"
animals=(arara-azul boto-cor-de-rosa capivara jacare-do-pantanal lobo-guara mico-leao-dourado onca-pintada tamandua-bandeira tatu-bola tucano)
marks=()
for animal in "${animals[@]}"; do
    for theme in light dark; do
        file="marcas/$animal-$theme.webp"
        git cat-file -e "$target:assets/$file"
        git cat-file -e "$target:animais/$animal/site-ready/$theme/favicon.ico"
        git cat-file -e "$target:animais/$animal/site-ready/$theme/apple-touch-icon.png"
        marks+=("$file")
    done
done
git archive "$target" lib entrar.php estado.php sair.php foto.php oidc/callback.php | tar -x -C "$stage"
for f in "$stage"/{lib/*.php,*.php,oidc/callback.php}; do php8.3 -l "$f"; done
site=$root
private=$HOME/web/goootech.net/private/portal
[[ $(realpath "$private") == "$private" && -d $private/sessions && -f $private/config.json ]] || fail "Primeiro publique Quati"
[[ $(stat -c %a "$private/config.json") == 600 && ! -L $private/config.json && ! -L $private/vendor ]] || fail "Permissões privadas"
composer=$HOME/.local/share/quati-tools/composer-2.10.3.phar
casa=$HOME/web/casaplanejada.goootech.net/private/casaplanejada
# Reproduz exatamente a biblioteca JWT homologada, em diretório próprio fora da raiz pública.
mkdir "$stage/deps"
for f in composer.json composer.lock; do
    git -C "$casa" show "fe0b9d2b7e1753f1fa1d979933a59cb9304e7c6d:$f" > "$stage/deps/$f"
done
(
    cd "$stage/deps"
    echo 'fb95c2f8e31b205edb7de53d9c6f9fc7de8a2816cf1306228de9795bf612ca58  composer.json' | sha256sum -c -
    echo '18dae82ba91f94ce4617eb5e8388426c114fc23bba5c7c0fc72f28ec4d220013  composer.lock' | sha256sum -c -
    if [[ ! -e $private/vendor ]]; then
        php8.3 "$composer" install --no-dev --no-plugins --no-scripts --no-interaction --prefer-dist --no-progress
        mv -Tn vendor "$private/vendor"
    fi
    php8.3 -r 'require $argv[1]."/vendor/autoload.php";
        if (!class_exists("Firebase\JWT\JWT") || Composer\InstalledVersions::getPrettyVersion("firebase/php-jwt")!=="v7.3.1") exit(1);' "$private"
)
# O .gitignore da versão nova admite apenas os dois arquivos com hash.
activate
install_menu(){
    local ext=$1 hash=$2 dest mode=0644 tmp
    dest=$site/assets/quati-$hash.$ext
    if [[ $ext == html ]]; then dest=$private/menu-$hash.html; mode=0600; fi
    curl -qfsS --proto '=https' --max-time 20 "https://quati.goootech.net/assets/conta-v1/menu.$ext" -o "$stage/menu.$ext"
    echo "$hash  $stage/menu.$ext" | sha256sum -c -
    [[ ! -L $dest ]] || fail "Link inesperado"
    if [[ ! -e $dest ]]; then
        tmp=$(mktemp "$(dirname "$dest")/.conta-XXXXXXXX")
        install -m "$mode" "$stage/menu.$ext" "$tmp"
        mv -n "$tmp" "$dest"
        if [[ $ext != html && ! -e $tmp ]]; then installed+=("$dest"); fi
    fi
    cmp "$stage/menu.$ext" "$dest"
    if [[ $ext != html ]]; then
        https "/assets/quati-$hash.$ext"
        cmp "$stage/body" "$dest"
    fi
}
install_menu html a276fea5125e70e9f6748fdbb5bd23a4275faabf78be229624468e418fef4c66
install_menu css c4a796815d2ca871ab6ade13d48b14cc8071dc07789a2a252965c8c46fe33ffa
install_menu js 0a3104a28d3a4b61151c61ff812193c478bacc064f0d669853468a7e1656981e
echo "HTTPS OK | menu do Quati | HTML, CSS e JS fixados"
home(){
    https "$1" || return 1
    local needle
    for needle in 'app.js?v=2.3.1' 'conta.js?v=2.3.1' 'class="intro"' 'Rever abertura' \
        'https://casaplanejada.goootech.net/' 'href="/entrar.php"' 'Entrar com Quati' 'data-check="1"'; do
        grep -Fq "$needle" "$stage/body" || return 1
    done
    if grep -Eq 'data-account-menu|access_token|refresh_token|client_secret' "$stage/body"; then return 1; fi
}
for attempt in 1 2 3 4; do
    if home "/?v=$target"; then break; fi
    sleep 3
done
home / || fail "Home anônima"
for asset in css/styles.css js/app.js js/conta.js js/goootech-themes.js casa.webp logo.svg "${marks[@]}"; do
    case "$asset" in
        *.css|*.js) https "/assets/$asset?v=2.3.1" ;;
        *) https "/assets/$asset" ;;
    esac
    cmp "$stage/body" "assets/$asset"
done
echo "OK | 10 animais e 20 logos WebP conferidas por HTTPS"
status(){
    curl -qsS --proto '=https' --max-time 25 -o "$stage/response" -D "$stage/h" -w '%{http_code}' "https://$domain/$1"
}
[[ $(status '') == 200 ]] || fail "Home"
grep -Eiq '^cache-control:.*no-store' "$stage/h" || fail "Cache da home"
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
' "$stage/h"
echo "HTTPS OK | Goootech 2.3.1 | abertura, visitante, PKCE, foto protegida e saída"

clean
[[ $(git rev-parse HEAD) == "$target" ]] || fail "HEAD mudou durante a verificação."
[[ $(git config --get-all remote.origin.url) == "$original" ]] || fail Origin
echo "ORIGIN PRESERVADO | HEAD=$target | sem merge"
echo "PUBLICAÇÃO VERIFICADA | $repo | $target | HTTPS OK | Git limpo"
