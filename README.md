# Goootech · 2.1.0

Página institucional do CasaPlanejada com acesso ao Quati. O site usa arquivos locais e dispensa banco de dados. A versão 2.1.0 parte da 2.0.1 publicada.

## Fauna brasileira

As marcas vêm do pacote goootech-brand-pack em Identidade visual / falna-brasileira / Documentação e packs para sistemas. As 20 variantes transparentes do Drive correspondem aos arquivos animais/{slug}/site-ready/{light,dark}/logo-transparent.png. A versão web usa a marca inteira, sem mudar proporções, transparência ou paleta, em assets/marcas/{slug}-{modo}.webp (até 560 × 520, qualidade 91). O PNG local é a reserva. Os ícones e as cores usam o pacote da mesma espécie. O tom aplicado aos textos e às ações é ajustado para manter contraste com o fundo.

A cada nova sessão de aba, sorteamos um tema entre os disponíveis, excluindo o último animal salvo quando possível. sessionStorage mantém a escolha em recargas e no retorno do login. localStorage guarda o último sorteio e a preferência de modo. O padrão acompanha o sistema operacional. Nenhum identificador é enviado ao servidor.

A abertura dura 1,78 s. O usuário pode pular com o botão ou Esc e rever no rodapé. A abertura automática é dispensada em recarga, retorno pelo histórico, com movimento reduzido ou sem armazenamento de sessão. Uma imagem lenta ou indisponível libera a página. O conteúdo e os dois links principais funcionam sem JavaScript.

## Conferência

Execute `php -S 127.0.0.1:8080` na raiz do projeto. Confira a abertura em uma aba nova, recarregue, alterne claro/escuro e teste os links. No modo de movimento reduzido a página deve aparecer diretamente. Verifique em celular e desktop. Para conferir cada espécie, defina a chave goootech-visit de sessionStorage com um slug de assets/js/goootech-themes.js, recarregue e escolha Rever abertura.

O publicador em ops/publicar.php exige o commit de base ou o destino fixado, verifica o site e compara as 20 logos servidas por HTTPS com os arquivos do checkout. O lançador V3 faz a resolução temporária do alias SSH antes de consultar o GitHub.
