# Goootech Landing Page

Landing page estática para a Goootech, com vídeo de fundo no topo, tema dinâmico por animall e modo claro/escuro.

Slogan usado no hero:

> Transformamos processos chatos em sistemas simples.

## Como usar

1. Descompacte o projeto.
2. Abra `index.html` no navegador ou coloque a pasta dentro do Apache/XAMPP.
3. Copie o conteúdo real do seu Brand Pack para dentro da pasta `animais/`.
4. Edite o e-mail de destino em `assets/js/app.js`, na constante `CONTACT_EMAIL`.

## Onde colocar as imagens

A página usa exatamente o padrão `site-ready` do Brand Pack:

```txt
animais/{slug}/site-ready/light/logo.png
animais/{slug}/site-ready/light/icon.png
animais/{slug}/site-ready/light/favicon.ico
animais/{slug}/site-ready/dark/logo.png
animais/{slug}/site-ready/dark/icon.png
animais/{slug}/site-ready/dark/favicon.ico
```

Slugs configurados:

- `mico-leao-dourado`
- `onca-pintada`
- `tamandua-bandeira`
- `tatu-bola`
- `tucano`
- `arara-azul`
- `boto-cor-de-rosa`
- `capivara`
- `jacare-do-pantanal`
- `lobo-guara`

## Como funciona o tema

O arquivo `assets/js/goootech-themes.js` contém as cores de cada animal.
O arquivo `assets/js/app.js` escolhe um animal por sessão, detecta/troca modo claro e escuro, atualiza logo, ícone, favicon e variáveis CSS.

## Vídeo de fundo

O hero usa este vídeo do YouTube como iframe de fundo:

```txt
https://www.youtube.com/watch?v=4h8GHEjdCW8
```

O vídeo está configurado para autoplay, mudo, sem controles e em loop.

## Bootstrap Icons

Para evitar dependência externa, os ícones usados na página estão como símbolos SVG inline no próprio `index.html`, usando nomes e estilo visual compatíveis com Bootstrap Icons.

## Personalizações rápidas

- Textos principais: `index.html`
- Cores/animais: `assets/js/goootech-themes.js`
- Contato e comportamento: `assets/js/app.js`
- Visual completo: `assets/css/styles.css`


## Ajustes da V2

- A landing page agora prioriza `logo-transparent.png` no cabeçalho e no rodapé.
- O vídeo do hero foi refeito com fallback visual: em `http://localhost` / XAMPP ele tenta tocar como fundo; em `file://` o YouTube pode bloquear o autoplay/embed, então a página mostra o frame estático e o link para abrir o vídeo.
- Removidas as menções públicas a “identidade dinâmica” para não expor esse detalhe aos clientes.


## Ajustes da V3

- Hero inicial simplificado: mantém apenas o título principal e o parágrafo principal.
- O animal visual agora muda automaticamente a cada recarregamento completo da página, atualizando logo, favicon e cores sem exibir isso para o visitante.
- O player do vídeo ganhou tentativas extras de autoplay e de retomada para funcionar melhor como fundo.


## Ajustes da V4

- Mantida a primeira dobra limpa da V3.
- Vídeo do hero trocado para iframe direto usando `youtube-nocookie.com`.
- Adicionado `referrerpolicy="strict-origin-when-cross-origin"` no iframe e `<meta name="referrer" content="strict-origin-when-cross-origin">` no head para evitar erro de configuração do player.
- Removida a lógica antiga que dependia da YouTube IFrame API e caía para imagem estática.
- O animal continua mudando a cada recarregamento completo da página, atualizando logo, favicon e cores sem comunicar isso ao visitante.

Observação: para autoplay de vídeo do YouTube, teste pelo XAMPP/localhost ou em servidor publicado. Abrir por `file://` pode impedir o envio correto de origem/referrer e bloquear o player.


## Ajustes da V5 - vídeo local

A primeira dobra não usa mais YouTube como fundo. Agora o hero usa um arquivo local MP4.

Coloque o vídeo baixado exatamente neste caminho:

```txt
assets/video/video-bg.mp4
```

Ou seja, depois de descompactar o projeto, a estrutura deve ficar assim:

```txt
goootech-landing-page/
  index.html
  assets/
    video/
      video-bg.mp4
```

O nome precisa ser exatamente `video-bg.mp4`. Se mudar o nome, altere o caminho no `index.html` nesta linha:

```html
<source src="assets/video/video-bg.mp4" type="video/mp4">
```

Para melhor resultado, use um MP4 leve, de preferência com duração curta, sem áudio ou com áudio irrelevante, porque o site força `muted` para permitir autoplay.


## Ajustes da V6

- Removidas as seções “Onde podemos ajudar” e “Exemplo prático”.
- Na seção “Como funciona”, foi adicionada uma marca d'água grande com o animal visual carregado no momento.
- A marca d'água usa o mesmo `icon.png` do animal ativo, com baixa opacidade, aparecendo só parcialmente no fundo.


## Ajustes da V7

- Existem dois fronts dentro do mesmo `index.html`:
  - `desktop-front`: mantém a experiência de PC que já estava aprovada.
  - `mobile-front`: uma experiência criada só para smartphone.
- O front mobile aparece automaticamente em telas de até 760px.
- O vídeo local continua sendo usado no início da página. Coloque o arquivo em `assets/video/video-bg.mp4`.
- O formulário, o tema claro/escuro, a logo, o animal aleatório e a marca d’água funcionam tanto no desktop quanto no mobile.


## Ajustes da V8

- Adicionada uma animação inicial de abertura, estilo splash screen.
- A animação mostra a logo atual da Goootech, respeitando o animal/tema carregado.
- Depois da apresentação, a tela faz uma abertura horizontal revelando o site.
- Funciona no front desktop e no front mobile.
- A animação usa a mesma logo carregada de `animais/{slug}/site-ready/{modo}/logo-transparent.png`, com fallback para `logo.png`.
