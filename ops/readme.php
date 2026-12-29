<?php http_response_code(404); exit; __halt_compiler();
# O lançador confere o SHA-256 do arquivo inteiro e executa a partir da segunda linha.
set +x
set -Eeuo pipefail
umask 077
export HOME=/home/goootech GIT_TERMINAL_PROMPT=0 GIT_NO_REPLACE_OBJECTS=1
export GIT_SSH_COMMAND='ssh -o BatchMode=yes -o StrictHostKeyChecking=yes'
repo=goootech-site
branch=docs/readme-portfolio
base=790311b74e08de7b14e8403d51878fc02a75b6ff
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
    git@github-goootech:DiegoLuizPQ/"$repo".git)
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
    changes=$(git status --porcelain --untracked-files=normal) || fail "Falha ao consultar o Git."
    [[ -z $changes ]] || fail "Há arquivos locais. Preservados."
    for op in rebase-apply rebase-merge MERGE_HEAD CHERRY_PICK_HEAD REVERT_HEAD sequencer index.lock BISECT_START; do
        [[ ! -e .git/$op ]] || fail "Operação Git pendente."
    done
}
clean
old=$(git rev-parse HEAD)
previous=$(git branch --show-current)
echo "INÍCIO | $repo | $old | ${previous:-destacado}"
[[ $old == "$base" || $old == "$target" ]] || fail "HEAD diferente da base prevista."
[[ ($old == "$base" && $previous == main) || ($old == "$target" && -z $previous) ]] || fail "Checkout inesperado."
verify_main(){
    [[ $(git rev-parse refs/heads/main) == "$base" ]] || fail "Main local divergente."
    [[ $(git ls-remote --exit-code origin refs/heads/main) == "$base"$'\trefs/heads/main' ]] || fail "Main remota divergente."
}
verify_main
ref=refs/heads/$branch
[[ $(git ls-remote --exit-code origin "$ref") == "$target"$'\t'"$ref" ]] || fail "Branch divergente"
git fetch --no-recurse-submodules --no-auto-maintenance --no-tags --no-prune origin "$ref:refs/remotes/origin/$branch"
[[ $(git rev-parse "$target^") == "$base" &&
   $(git rev-parse "refs/remotes/origin/$branch") == "$target" ]] || fail "Destino divergente."
[[ $(git rev-list --parents -1 "$target") == "$target $base" ]] || fail "Historico divergente."
[[ $(git diff --no-renames --name-status "$base" "$target") == $'M\tREADME.md\nM\tdocs/ESTRUTURA_DO_PROJETO.md\nA\tdocs/abertura.jpg\nA\tdocs/vitrine.jpg\nA\tops/readme.php' ]] || fail "Mudanca fora do escopo."
git diff --check "$base" "$target"
checks='6818353734a011ed068d9e557c8ce625e25b4043ace27a704794bb1c963fbc2e  README.md
874ae542bae0d18b7e7417284265f3491f8f667f34eaf123cfc0e9ff573d51ac  docs/ESTRUTURA_DO_PROJETO.md
5e73b49f6487a04c40a60fb572bd81190477080444ab7476dec47be03d1691e4  docs/abertura.jpg
e4c3911062a9dc9b66b4b8cebc0b92bae82ab5dda699816ea971fce3117e9f40  docs/vitrine.jpg'
while read -r digest path; do
    git cat-file blob "$target:$path" | sha256sum -c <(echo "$digest  -") || fail "Divergência em $path."
done <<< "$checks"
[[ $(git ls-tree "$target" README.md docs/ESTRUTURA_DO_PROJETO.md docs/abertura.jpg docs/vitrine.jpg ops/readme.php | grep -c '^100644 blob ') == 5 ]] || fail "Modo inválido."
stage=$(mktemp -d "$HOME/.publish-$repo.XXXXXXXX")
active=0
finish(){
    local rc=$?
    trap - EXIT
    if ((rc && active)); then
        echo "FALHA | Voltando ao código $old"
        if [[ $(git rev-parse HEAD) == "$target" && $(git rev-parse refs/heads/main) == "$base" && -z $(git branch --show-current) ]] && git diff --quiet && git diff --cached --quiet; then
            if [[ -n $previous ]]; then git switch -q "$previous"; else git switch -q --detach "$old"; fi
            [[ $(git rev-parse HEAD) == "$old" ]] || fail "Revise o HEAD anterior."
            echo "CÓDIGO RESTAURADO | $old"
        else echo "ATENÇÃO | Mudança concorrente. Confira o clone." >&2; fi
    fi
    rm -rf -- "$stage"
    exit "$rc"
}
trap finish EXIT
activate(){
    clean
    [[ $(git rev-parse HEAD) == "$old" && $(git branch --show-current) == "$previous" ]] || fail "HEAD mudou."
    if [[ $old != "$target" ]]; then
        umask 022
        git switch -q --detach "$target"
        active=1
        umask 077
    fi
    [[ $(git rev-parse HEAD) == "$target" ]] || fail "Checkout divergente."
}
site=$root
private=$HOME/web/goootech.net/private/portal
verify_runtime(){
    [[ $(realpath "$private") == "$private" && -d $private/sessions && -f $private/config.json ]] || fail "Instalacao privada"
    [[ $(stat -c %a "$private/config.json") == 600 && ! -L $private/config.json && -f $private/vendor/autoload.php ]] || fail "Configuracao privada"
    echo "66d2494199f8f8e3ea8693599046e0ff0a991fce749475401b19cfdde1d99331  ops/publicar.php" | sha256sum -c -
    local p
    for p in lib/Menu.php lib/Quati.php lib/bootstrap.php index.php entrar.php foto.php estado.php sair.php oidc/callback.php; do
        git cat-file blob "$base:$p" | cmp - "$p" || fail "Arquivo divergente: $p"
    done
}
https(){
    local code
    code=$(curl -qfsS --proto '=https' --connect-timeout 6 --max-time 25 \
        -H 'Cache-Control: no-cache' "$1" -o "$stage/body" -w '%{http_code}') || fail "HTTPS $1"
    [[ $code == 200 ]] || fail "Status inesperado $code em $1"
}
menu(){
    local ext=$1 hash=$2 dest
    dest=$site/assets/quati-$hash.$ext
    if [[ $ext == html ]]; then dest=$private/menu-$hash.html; fi
    [[ -f $dest && ! -L $dest ]] || fail "Menu ausente ou link: $ext"
    echo "$hash  $dest" | sha256sum -c -
    https "https://quati.goootech.net/assets/conta-v1/menu.$ext"
    cmp -s "$stage/body" "$dest" || fail "Menu do Quati divergente: $ext"
    if [[ $ext != html ]]; then
        https "https://$domain/assets/quati-$hash.$ext"
        cmp -s "$stage/body" "$dest" || fail "Recurso do menu divergente: $ext"
    fi
}
animals=(arara-azul boto-cor-de-rosa capivara jacare-do-pantanal lobo-guara mico-leao-dourado onca-pintada tamandua-bandeira tatu-bola tucano)
status(){
    curl -qsS --proto '=https' --connect-timeout 6 --max-time 25 -o "$stage/response" -D "$stage/h" -w '%{http_code}' "https://$domain/$1"
}
web(){
    local url needle asset animal theme path
    for url in / "/?v=$target"; do
        https "https://$domain$url"
        for needle in 'app.js?v=2.3.1' 'conta.js?v=2.3.1' 'class="intro"' 'Rever abertura' '<span>2.3.1</span>' \
            'https://casaplanejada.goootech.net/' 'href="/entrar.php"' 'Entrar com Quati' 'data-check="1"'; do
            grep -Fq "$needle" "$stage/body" || fail "Home anonima: $needle"
        done
        if grep -Eq 'data-account-menu|access_token|refresh_token|client_secret' "$stage/body"; then fail "Home anonima"; fi
    done
    for asset in css/styles.css js/app.js js/conta.js js/goootech-themes.js casa.webp logo.svg; do
        url="https://$domain/assets/$asset"
        case "$asset" in *.css|*.js) url="$url?v=2.3.1" ;; esac
        https "$url"
        cmp -s "$stage/body" "assets/$asset" || fail "Asset divergente: $asset"
    done
    grep -Fq 'animation:lightField 3.8s' assets/css/styles.css || fail "Abertura 3.8s"
    for animal in "${animals[@]}"; do
        for theme in light dark; do
            path="assets/marcas/$animal-$theme.webp"
            https "https://$domain/$path"
            cmp -s "$stage/body" "$path" || fail "Logo divergente: $path"
        done
    done
    echo "HTTPS OK | Goootech 2.3.1 | abertura 3.8s, CasaPlanejada e 20 logos"
[[ $(status '') == 200 ]] || fail "Home"
grep -Eiq '^cache-control:.*no-store' "$stage/h" || fail "Cache da home"
[[ $(status estado.php) == 200 && ! -s $stage/response ]] || fail "Estado anonimo"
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
    echo "HTTPS OK | visitante, login Quati com PKCE, foto protegida e saída"
    menu html a276fea5125e70e9f6748fdbb5bd23a4275faabf78be229624468e418fef4c66
    menu css c4a796815d2ca871ab6ade13d48b14cc8071dc07789a2a252965c8c46fe33ffa
    menu js 0a3104a28d3a4b61151c61ff812193c478bacc064f0d669853468a7e1656981e
    echo "HTTPS OK | menu do Quati | HTML, CSS e JS conferidos"
    rm -f "$stage/body"
}
verify_runtime
web
activate
sha256sum -c - <<< "$checks"
git cat-file blob "$target:ops/readme.php" | cmp - ops/readme.php
verify_runtime
web
clean
verify_main
[[ $(git ls-remote --exit-code origin "$ref") == "$target"$'\t'"$ref" ]] || fail "Branch mudou."
[[ $(git rev-parse HEAD) == "$target" && -z $(git branch --show-current) ]] || fail "Checkout final divergente."
[[ $(git config --get-all remote.origin.url) == "$original" ]] || fail "Origem mudou."
echo "ORIGIN PRESERVADO"
echo "README VERIFICADO | $branch | main preservada"
echo "HEAD=$target | detached"
echo "PUBLICAÇÃO VERIFICADA | $repo | $target | HTTPS OK | Git limpo"
