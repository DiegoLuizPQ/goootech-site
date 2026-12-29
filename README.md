<h1 align="center">Goootech</h1>
<p align="center"><strong>Site institucional com dez temas da fauna brasileira e login único pelo Quati.</strong></p>
<p align="center">
  <a href="https://goootech.net/">Visitar o site</a> ·
  <a href="#arquitetura">Arquitetura</a> ·
  <a href="#segurança">Segurança</a> ·
  <a href="#execução-local">Execução local</a>
</p>

A **Goootech** apresenta o [CasaPlanejada](https://casaplanejada.goootech.net/), um editor para desenhar plantas em 2D e testar o encaixe de construções no terreno. O visitante pode conhecer o produto sem criar uma conta. Quem já entrou pelo [Quati](https://quati.goootech.net/entrar) pode acessar o menu de conta diretamente no cabeçalho.

<p align="center">
  <img src="docs/abertura.jpg" width="49%" alt="Abertura em modo escuro com a arara-azul, a marca Goootech e o botão Pular">
  <img src="docs/vitrine.jpg" width="49%" alt="Página em modo claro com o tema da onça-pintada, apresentação do CasaPlanejada e botão Entrar com Quati">
</p>
<p align="center"><em>Duas visitas à vitrine pública. Arara-azul em modo escuro e onça-pintada em modo claro.</em></p>

## Experiência de navegação

- **Identidade por visita.** A cada nova sessão de aba, o site sorteia um animal. Se o navegador guardou a última escolha, ela fica fora do sorteio. A paleta acompanha a marca, os botões, o fundo e os ícones.
- **Abertura de 3,8 segundos.** A cena começa com a aba visível e a imagem pronta. Recarregar a página após assistir ou pular mantém o animal e leva direto à vitrine. O rodapé oferece **Rever abertura**.
- **Acessibilidade.** É possível pular a cena com Esc, clique ou toque. Com a preferência de movimento reduzido, o site abre diretamente na página principal. O tema acompanha o sistema até que a pessoa escolha o modo claro ou escuro.
- **Conta integrada.** O cabeçalho mostra **Entrar com Quati** para visitantes. Com a sessão confirmada, exibe foto, nome, e-mail e a opção de sair.

## Arquitetura

**PHP · JavaScript nativo · HTML · CSS · OpenID Connect**

O PHP entrega o conteúdo da vitrine e resolve a sessão. O JavaScript controla a apresentação e acompanha o estado da conta. O site serve os recursos visuais localmente, sem CDN, e dispensa um banco de dados próprio.

| Decisão | Como funciona |
| --- | --- |
| Preservar a duração da cena em conexões lentas | [app.js](assets/js/app.js) aguarda a imagem. O sorteio e a exibição da marca são registrados separadamente. Se a animação falhar, a página continua disponível. |
| Manter a leitura em dez paletas | O navegador calcula a luminância das cores e ajusta o tom dos botões em relação ao fundo. As [variáveis CSS](assets/css/styles.css) aplicam a paleta à página. |
| Reconhecer uma conta sem interromper a abertura | [conta.js](assets/js/conta.js) consulta o Quati sobre a existência de uma sessão. Se houver uma, espera a abertura terminar antes de iniciar o login silencioso. O [servidor](lib/Quati.php) valida a identidade. |

### Como os três sistemas se conectam

| Sistema | Responsabilidade |
| --- | --- |
| [Goootech](https://goootech.net/) | Apresenta o produto, encaminha o visitante para o editor e mantém a sessão da vitrine. |
| [Quati](https://quati.goootech.net/entrar) | Autentica a pessoa e fornece o componente compartilhado do menu de conta. |
| [CasaPlanejada](https://casaplanejada.goootech.net/) | Executa a edição das plantas e controla o acesso aos projetos de cada conta. |

## Segurança

- O login usa o fluxo de código de autorização com **PKCE**. O servidor verifica a assinatura, o emissor, o destinatário, a validade e a associação da resposta à tentativa de login.
- Os tokens de acesso e renovação ficam cifrados na sessão do servidor. A página usa cookie seguro e inacessível ao JavaScript, com instruções para evitar o armazenamento em cache de conteúdo personalizado.
- O [menu](lib/Menu.php) verifica a integridade do modelo compartilhado e escapa os dados antes de inserir o perfil no HTML. A [foto](foto.php) exige sessão autenticada.
- [Sair](sair.php) exige POST com proteção contra CSRF. A saída encerra a sessão da vitrine e impede que o login automático a reabra logo em seguida.

## Estrutura do projeto

| Caminho | Conteúdo |
| --- | --- |
| [index.php](index.php) | Página institucional, abertura e cabeçalho. |
| [assets/js/](assets/js/) · [assets/css/](assets/css/) | Temas, animação, layout responsivo e acompanhamento da sessão. |
| [assets/marcas/](assets/marcas/) · [animais/](animais/) | Vinte marcas WebP e pacotes visuais dos dez animais. |
| [lib/](lib/) · [oidc/](oidc/) | Sessão PHP, cliente do Quati, menu de conta e retorno do login. |
| [ops/](ops/) | Publicação e verificações de integridade por HTTPS. |

[Ver o guia do código e os cenários de teste](docs/ESTRUTURA_DO_PROJETO.md)

## Execução local

Para experimentar a **vitrine pública**, use PHP 8.3 e Bash em Linux ou macOS. Na raiz do repositório, gere uma cópia estática temporária do HTML de visitante. O comando informa o domínio esperado apenas ao processo PHP que renderiza a página.

```bash
previa=$(mktemp -d)
ln -s "$PWD/animais" "$PWD/assets" "$previa/"
php -r '$_SERVER["HTTP_HOST"]="goootech.net"; require "index.php";' > "$previa/index.html"
php -S 127.0.0.1:8080 -t "$previa"
```

Abra [127.0.0.1:8080](http://127.0.0.1:8080/) para testar a abertura, o tema e o layout. Encerre com Ctrl+C.

A prévia não inclui login nem endpoints PHP. Para testar a área autenticada, é preciso um ambiente HTTPS integrado ao Quati, com cliente OIDC registrado, dependências PHP, configuração privada e componente de conta compatível.
