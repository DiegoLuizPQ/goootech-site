# Guia do código da Goootech

[Voltar ao README](../README.md)

## Da primeira visita à página institucional

1. [index.php](../index.php) renderiza a vitrine e escolhe o cabeçalho de acordo com a sessão local. O título, a descrição e o link do CasaPlanejada já estão no HTML.
2. [goootech-themes.js](../assets/js/goootech-themes.js) fornece as paletas. [app.js](../assets/js/app.js) escolhe o animal, aplica as cores e carrega a marca apropriada para o modo claro ou escuro.
3. [styles.css](../assets/css/styles.css) define a composição da cena, as animações e as adaptações para telas menores. O diálogo pode ser fechado antes do fim.
4. [conta.js](../assets/js/conta.js) coordena a verificação da conta com a visibilidade da aba e a abertura. Ao retornar a uma aba autenticada, o navegador consulta [estado.php](../estado.php) antes de voltar a exibir o menu.

### Por que separar a escolha do tema da exibição da abertura?

Uma aba pode ser aberta em segundo plano. Se o sorteio já contasse como uma exibição, a pessoa poderia perder a cena inteira. O site guarda a escolha na sessão da aba e só marca a abertura como vista quando a marca aparece, a cena termina ou a pessoa decide pular. A preferência de tema e o último animal sorteado podem persistir entre visitas.

## Da entrada à saída

- [entrar.php](../entrar.php) inicia o login manual ou silencioso. Um sinal de sessão no Quati permite tentar o fluxo silencioso. A identidade é confirmada no servidor.
- [oidc/callback.php](../oidc/callback.php) conclui o fluxo com o [cliente OIDC](../lib/Quati.php) e renova o identificador da sessão local após o sucesso.
- [Menu.php](../lib/Menu.php) preenche o modelo do Quati com os dados da sessão. [foto.php](../foto.php) entrega a imagem da conta autenticada.
- [sair.php](../sair.php) encerra a sessão local. A pessoa pode entrar novamente pelo botão do cabeçalho.

## Roteiro de verificação

Na [prévia local](../README.md#execução-local), use uma janela privada para começar com o armazenamento vazio.

| Ação | Resultado esperado |
| --- | --- |
| Abrir a página, assistir até o fim e recarregar | A marca e as cores permanecem. A cena não recomeça automaticamente. |
| Acionar **Rever abertura** pelo teclado e pressionar Esc | A cena fecha e o foco volta ao botão. |
| Mudar de claro para escuro | O animal permanece e a marca, o fundo e os botões mudam de cor. |
| Abrir com movimento reduzido | O conteúdo principal aparece diretamente. |
| Limitar a velocidade de rede e recarregar em uma sessão nova | A duração da cena começa depois que a imagem está pronta. |
| Desativar o JavaScript e recarregar | A descrição e o link para o CasaPlanejada continuam disponíveis. |

Em ambiente integrado, confira também a entrada de visitante, o reconhecimento da conta do Quati e a saída local. Use uma conta de teste e evite registrar dados do perfil em capturas.
