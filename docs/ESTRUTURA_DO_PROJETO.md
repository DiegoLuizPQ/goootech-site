# Estrutura do projeto

```txt
goootech-landing-page/
├── index.html
├── README.md
├── animais/
│   ├── README.md
│   └── {slug}/site-ready/{light|dark}/
├── assets/
│   ├── css/styles.css
│   ├── js/app.js
│   └── js/goootech-themes.js
└── docs/ESTRUTURA_DO_PROJETO.md
```

## Observação importante

A pasta `animais/` está preparada com os slugs e subpastas necessárias, mas sem as imagens reais.
Isso foi proposital: o projeto espera que você cole nela os arquivos do seu Goootech Brand Pack.

## Arquivos que a página tenta carregar

Para cada animal e modo visual:

- `logo.png`: logo completa da Goootech.
- `icon.png`: símbolo do animal.
- `favicon.ico`: favicon do navegador.

Se uma imagem ainda não existir, a página mostra um fallback visual em texto para não quebrar o layout.
