---
title: Imagens
description: Mostre as telas do sistema, com legendas, ícones no texto e imagens que ampliam.
order: 3
key: write.images
---

# Imagens

Uma captura de tela explica em um segundo o que levaria um parágrafo. Nesta página, você inclui a primeira e aprende o que mais dá para fazer.

## Incluir uma imagem

Salve o arquivo na pasta `_images`, na raiz do manual. Você pode criar pastas dentro dela:

```
docs/manual/
└── _images/
    ├── login.png
    └── notas/
        └── botao-emitir.png
```

Depois, mostre a imagem em qualquer página com `@image/` e o caminho dentro dessa pasta:

```md
![O botão Emitir nota, no canto direito do pedido](@image/notas/botao-emitir.png)
```

O texto entre colchetes é lido para quem não enxerga a imagem e aparece se ela não carregar. Descreva o que importa nela, e não só "captura de tela".

`@images/` também funciona. Você pode usar um caminho relativo, como `../_images/login.png`, que aparece no seu editor e no GitHub, mas ele quebra quando a página muda de pasta.

> [!TIP]
> Se o nome do arquivo tem espaços, coloque o caminho entre `<` e `>`: `![Login](<@image/tela de login.png>)`.

## Incluir uma legenda

Escreva a legenda entre aspas, depois do caminho:

```md
![Tela de login](@image/login.png "O que você vê no primeiro acesso")
```

A legenda aparece embaixo da imagem. Isso vale para imagens sozinhas no parágrafo.

## Mostrar um ícone no meio do texto

Uma imagem dentro de uma frase fica na linha, junto com as palavras. Use para mostrar o ícone que a pessoa precisa procurar:

```md
Selecione ![o ícone de lixeira](@image/lixeira.png) para apagar o rascunho.
```

## Deixar ampliar

Para que as pessoas vejam os detalhes de uma imagem grande, faça dela um link para si mesma:

```md
[![Tela de login](@image/login.png "Selecione para ampliar")](@image/login.png)
```

## Quais arquivos funcionam

O manual mostra `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico`. Para aceitar menos tipos, mude a [lista de extensões](../options/configuration.md#imagens).

Só a pasta `_images` é servida, então o resto da pasta do manual não fica exposto. Imagens de outros sites (`https://…`), caminhos absolutos (`/logo.png`) e endereços `data:` continuam como você escreveu.

As imagens seguem as mesmas regras de acesso das páginas: em um manual restrito, elas também são. Antes de servir, o pacote confere se o arquivo está mesmo na pasta de imagens, inclusive quando há links simbólicos, e se o conteúdo é uma imagem. Um arquivo SVG aberto diretamente é baixado em vez de exibido, porque pode conter scripts.

## Encontrar imagens que faltam

O `manual:build` avisa quando uma página usa uma imagem que não existe:

```
Missing image in "notas/emitir-uma-nota.md": @image/notas/Botao-emitir.png
```

> [!WARNING]
> Letras maiúsculas e minúsculas fazem diferença. `Login.PNG` e `login.png` são o mesmo arquivo no Windows, mas não no Linux, onde a maioria das aplicações roda. O `manual:build` aponta essa diferença antes de ela chegar à produção.
