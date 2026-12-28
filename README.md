# Goootech · 2.2.0

Página institucional do CasaPlanejada com acesso ao Quati. O site usa arquivos locais e dispensa banco de dados. A versão 2.2.0 parte da 2.1.0 publicada.

## Fauna brasileira

As marcas vêm do pacote goootech-brand-pack em Identidade visual / falna-brasileira / Documentação e packs para sistemas. As 20 variantes transparentes do Drive correspondem aos arquivos animais/{slug}/site-ready/{light,dark}/logo-transparent.png. A versão web usa a marca inteira, sem mudar proporções, transparência ou paleta, em assets/marcas/{slug}-{modo}.webp (até 560 × 520, qualidade 91). O PNG local é a reserva. Os ícones e as cores usam o pacote da mesma espécie. O tom aplicado aos textos e às ações é ajustado para manter contraste com o fundo.

A cada nova sessão de aba, sorteamos um tema entre os disponíveis, excluindo o último animal salvo quando possível. sessionStorage mantém a escolha em recargas e no retorno do login. localStorage guarda o último sorteio e a preferência de modo. O padrão acompanha o sistema operacional. Nenhum identificador é enviado ao servidor.

A abertura dura 3,8 s a partir da decodificação da imagem com a aba visível. O animal entra em zoom e a marca aparece a partir de 1,28 s. A saída começa em 3,18 s. O botão Pular, Esc ou um clique em qualquer ponto encerram a cena. Rever abertura no rodapé permite repetir a cena com o mesmo animal.

A chave `goootech-visit` registra apenas a escolha do tema. A chave `goootech-intro-seen` registra a apresentação do nome ou a ação de pular. Se a aba ficar oculta antes disso, a cena pode começar novamente ao voltar. Se sessionStorage falhar, a entrada de histórico mantém os dados quando possível. Com movimento reduzido, o visitante vai direto à página. Se a imagem falhar ou levar mais de 4 s, a página é liberada. Há também um limite de 4,3 s para encerrar uma animação travada. Sem JavaScript, o conteúdo e os links principais continuam disponíveis.

## Conferência

Execute `php -S 127.0.0.1:8080` na raiz do projeto. Confira a abertura em uma aba nova, recarregue, alterne claro/escuro e teste os links. No modo de movimento reduzido a página deve aparecer diretamente. Verifique em celular e desktop. Para conferir cada espécie, defina a chave goootech-visit de sessionStorage com um slug de assets/js/goootech-themes.js, recarregue e escolha Rever abertura.

Em nova sessão, atrase o carregamento de app.js ou da marca em 1,2 s e confirme que a duração da animação continua integral. Abra a página em segundo plano e só depois ative a aba. Verifique também a volta do foco ao botão Rever abertura após Esc e o acesso à página com o WebP bloqueado.

O publicador em ops/publicar.php exige o commit de base ou o destino fixado, verifica o site e compara as 20 logos servidas por HTTPS com os arquivos do checkout. O bloco de publicação faz a resolução temporária do alias SSH antes de consultar o GitHub.
