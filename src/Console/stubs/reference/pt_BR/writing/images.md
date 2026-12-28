---
title: Imagens
description: Onde colocar as imagens, como mostrá-las e quais arquivos são aceitos.
order: 5
key: writing.images
---

# Imagens

Coloque os arquivos em `_images`, na raiz do manual, e use `@image/` em qualquer página:

```
docs/manual/
└── _images/
    ├── login.png
    └── notas/
        └── botao-emitir.png
```

```md
![Botão Emitir nota](@image/notas/botao-emitir.png)
```

`@images/` também funciona. Caminhos relativos, como `../_images/login.png`, são aceitos, mas quebram quando a página muda de pasta.

Quando o nome tem espaços, coloque o endereço entre `<` e `>`:

```md
![Tela de login](<@image/tela de login.png>)
```

## Legendas

Uma imagem sozinha no parágrafo vira uma figura, e o texto entre aspas é a legenda:

```md
![Tela de login](@image/login.png "Tela de login no primeiro acesso")
```

Uma imagem no meio de uma frase fica na linha, o que serve para ícones e botões.

Para abrir a imagem inteira quando as pessoas a selecionam, crie um link para ela:

```md
[![Tela de login](@image/login.png "Selecione para ampliar")](@image/login.png)
```

> [!TIP]
> O texto entre colchetes é lido para quem não vê a imagem. Descreva o que importa nela, e não apenas "captura de tela".

## Arquivos aceitos

`jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico`. Mude a lista em [`images.extensions`](../reference/configuration.md#imagens).

Só a pasta de imagens é servida. `manual:build` lista as imagens que não encontra, inclusive nomes com diferença entre letras maiúsculas e minúsculas, que funcionariam no Windows e falhariam no Linux.

Imagens de outros sites (`https://…`), caminhos absolutos (`/logo.png`) e endereços `data:` ficam como foram escritos.

## Segurança

As imagens seguem o mesmo `middleware` das páginas, então em um manual restrito elas também são restritas. O pacote ainda confere se o arquivo está dentro da pasta de imagens, mesmo com links simbólicos, e se o conteúdo é uma imagem. Arquivos SVG abertos diretamente são baixados em vez de exibidos, porque podem conter scripts.
