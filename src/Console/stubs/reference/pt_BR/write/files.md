---
description: Ofereça PDFs, planilhas e outros arquivos para o leitor abrir ou baixar.
order: 4
icon: paperclip
---

# Arquivos

Um modelo de planilha, um contrato, um guia para imprimir: tudo o que o leitor precisa abrir ou baixar pode ficar junto com o manual. Imagens e vídeos que aparecem na página têm [outra pasta](images.md). Os arquivos desta página são de verdade, então clique neles à vontade.

## Adicionar um arquivo

Salve o arquivo na pasta `_files`, na raiz do manual. Se quiser, crie subpastas:

```
docs/manual/
├── _files/
│   ├── guia-rapido.pdf
│   └── modelo-de-importacao.xlsx
└── index.md
```

Depois, em qualquer página, use `@file/` seguido do caminho dentro dessa pasta:

```md
[!FILE url="@file/guia-rapido.pdf" title="Guia rápido"]
```

[!FILE url="@file/guia-rapido.pdf" title="Guia rápido"]

O ícone, o tipo e o tamanho vêm do próprio arquivo. Se você trocar o arquivo, eles mudam junto. Sem `title`, aparece o nome do arquivo.

## No meio do texto

Quando o arquivo faz parte de uma frase, use um link comum:

```md
Preencha o [modelo de importação](@file/modelo-de-importacao.xlsx) e envie pela tela de clientes.
```

Preencha o [modelo de importação](@file/modelo-de-importacao.xlsx) e envie pela tela de clientes.

[!TIP]
Se o nome do arquivo tiver espaços, coloque o caminho entre `<` e `>`: `[Contrato](<@file/contrato 2026.pdf>)`. No `[!FILE]`, as aspas já bastam: `url="@file/contrato 2026.pdf"`.
[/TIP]

## Como botão

Para chamar mais atenção, coloque `[!BUTTON]` antes do link:

```md
[!BUTTON] [Baixar o modelo](@file/modelo-de-importacao.xlsx)
```

[!BUTTON] [Baixar o modelo](@file/modelo-de-importacao.xlsx)

## O que abre e o que é baixado

| Tipo | O que acontece ao clicar |
|---|---|
| PDF | Abre em outra aba |
| Imagens, menos SVG | Abrem em outra aba |
| Áudios e vídeos | Tocam em outra aba |
| Todos os outros | São baixados |

No `[!FILE]`, o ícone à direita mostra se o arquivo abre ou é baixado, como nesta planilha:

[!FILE url="@file/modelo-de-importacao.xlsx" title="Modelo de importação"]

Para exibir um vídeo dentro da página, [escreva-o como uma imagem](images.md#vídeos).

## Arquivos de outros lugares

O `[!FILE]` também aceita o endereço de outro site ou um arquivo da pasta `public` da aplicação. Nesses casos, o tamanho não aparece:

```md
[!FILE url="https://example.com/tabela.pdf" title="Tabela de preços"]

[!FILE url="/downloads/contrato.pdf" title="Contrato"]
```

## Um arquivo para cada idioma

Em manuais com vários idiomas, a pasta `_files` da raiz vale para todos. Para oferecer uma versão traduzida, salve-a com o mesmo nome, na pasta `_files` do idioma:

```
docs/manual/
├── _files/
│   └── guia-rapido.pdf      todos os idiomas
├── es/
│   └── _files/
│       └── guia-rapido.pdf  só espanhol
└── pt_BR/
```

Nas páginas, o endereço continua `@file/guia-rapido.pdf`, e cada leitor recebe o arquivo do seu idioma.

## Quem pode baixar

Todos os que podem abrir o manual. Para restringir uma pasta ou um arquivo, crie um `index.md` com a regra:

```yaml
---
files:
  contrato.pdf: auth
---
```

Veja como em [Restringir arquivos, imagens e vídeos](../connect/access.md#restringir-arquivos-imagens-e-vídeos).

[!WARNING]
A regra de uma seção ou de uma página não protege os arquivos que aparecem nela. Sem uma regra própria, quem tem o endereço de um arquivo consegue abri-lo.
[/WARNING]

Para desligar os arquivos ou mudar o nome da pasta, veja a [configuração](../options/configuration.md#arquivos).

## Encontrar arquivos que faltam

O `manual:build` avisa quando uma página usa um arquivo que não existe:

```
write/files.md: missing file in line 24: @file/guia-rapdo.pdf. Did you mean "@file/guia-rapido.pdf"?
```

Com `APP_DEBUG` ativo, o mesmo aviso aparece no topo da página. Maiúsculas e minúsculas fazem diferença.
