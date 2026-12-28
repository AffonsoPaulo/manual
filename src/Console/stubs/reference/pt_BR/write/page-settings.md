---
description: Defina a descrição, a posição no menu, a URL e a visibilidade de cada página.
order: 6
icon: settings-2
---

# Configurações da página

Uma página funciona só com o texto. Quando precisar ajustar algo, como a posição no menu, adicione um bloco de configurações no início do arquivo, entre duas linhas `---`:

```md
---
description: Do pedido até a nota chegar ao e-mail do cliente.
order: 1
---

# Emitir uma nota
```

Esse bloco, conhecido como *front matter*, é escrito em YAML e precisa ser a primeira coisa do arquivo. Todos os campos são opcionais, e a maioria das páginas só usa `description`.

## Descrição

Em `description`, escreva uma frase que ajude o leitor a saber se está na página certa:

```yaml
description: Do pedido até a nota chegar ao e-mail do cliente.
```

Ela aparece abaixo do título, nos cartões, nos resultados da busca do manual e em buscadores como o Google. Se for preencher um campo só, que seja este.

## Datas

Para mostrar se o conteúdo está em dia, informe quando a página foi publicada e quando foi atualizada pela última vez:

```yaml
published: 2026-03-12
updated: 2026-12-03
```

As datas aparecem abaixo da descrição, no formato do idioma da página. No arquivo, escreva sempre ano, mês e dia. Os dois campos são opcionais e independentes. Se as duas datas forem iguais, só a de publicação é exibida.

## Ícone ou imagem do cartão

A página de uma seção mostra um cartão para cada uma de suas páginas. O cartão pode ter um ícone (`icon: download`), uma imagem (`image: instalacao.svg`) ou apenas texto.

```yaml
icon: download
```

[!CARDS columns=2]
- [!ICON download] [](../create/installation.md)
[/CARDS]

Para usar uma imagem no lugar do ícone:

```yaml
image: instalacao.svg
```

Em `icon`, use o nome de um [ícone do Lucide](https://lucide.dev/icons). Em `image`, informe um arquivo da pasta `_images`. Se os dois campos estiverem preenchidos, a imagem é usada. Para que os cartões fiquem com a mesma altura, use a mesma opção em todas as páginas da seção.

## Título curto para o menu

O menu usa o título da página. Se ele for longo, defina uma versão mais curta em `title`:

```md
---
title: Emitir
---

# Emitir uma nota para um cliente
```

O menu, o caminho de navegação, a busca e a aba do navegador passam a mostrar "Emitir". Na página, os dois aparecem: o `title` no topo e o título do texto logo abaixo.

Se a página não tem `title` nem um título com `#`, o nome do arquivo é usado.

## Posição no menu

Em `order`, informe um número inteiro. Os menores vêm primeiro:

```yaml
order: 1
```

Também é possível ordenar pelo nome dos arquivos, o que costuma ser mais prático. Veja as duas formas em [Ordem das páginas](../organize/sections.md#ordem-das-páginas).

## Ocultar uma página

Use `hidden` para páginas que só devem ser abertas por um link direto:

```yaml
hidden: true
```

A página some do menu, dos cartões, da busca e dos botões *Anterior* e *Próxima*, mas a URL continua funcionando. Para voltar a exibi-la, use `false` ou apague a linha.

No `index.md` de uma pasta, `hidden` vale só para essa página. Para ocultar a seção inteira, use-o em todas as páginas.

[!CAUTION]
Ocultar não é proteger: quem tiver a URL consegue abrir a página. Para restringir o conteúdo, defina [quem pode ler](#quem-pode-ler).
[/CAUTION]

## Rascunho

Enquanto a página não está pronta, use `draft`:

```yaml
draft: true
```

Com `APP_DEBUG` ativo, ela funciona como qualquer outra, com um aviso no topo. Em produção, é como se o arquivo não existisse: a URL dá *Página não encontrada*. Assim, você pode enviar a página para o repositório antes de terminar. Para publicá-la, apague a linha.

Em manuais com vários idiomas, uma tradução em rascunho dá lugar à página do outro idioma até ficar pronta.

## Quem pode ler

Para restringir a página, use `middleware`, como em uma rota do Laravel:

```yaml
middleware: [auth, can:ler-notas]
```

No `index.md` de uma pasta, a regra vale para a seção inteira. Veja como funciona em [Controle de acesso](../connect/access.md).

## URL

A URL vem do nome do arquivo e das pastas. Há dois campos para alterá-la:

```yaml
slug: nova            # troca só o final: /manual/notas/nova
url: ajuda/notas      # troca o caminho todo: /manual/ajuda/notas
```

Use um ou outro, nunca os dois. Se a página já teve outra URL, informe-a em [`redirect_from`](../organize/addresses.md#mudar-a-url-sem-perder-os-links-antigos), e quem usar a antiga será levado à atual. Em [URLs das páginas](../organize/addresses.md), você vê quando cada um é útil.

## Identificador fixo

`key` é um identificador que não muda quando o arquivo muda de lugar:

```yaml
key: notas.emitir
```

Com ele, os links escritos com [`doc('notas.emitir')`](links.md#link-que-não-depende-do-caminho-do-arquivo) nunca quebram. Cada identificador pertence a uma única página, ou à página e às suas [traduções](../organize/languages.md).

## Botões da página

Cada página tem botões para copiar o conteúdo como Markdown, copiar o link e, se a [URL de edição](../connect/links.md#botão-editar-esta-página) estiver definida, editar. Para escolher quais aparecem em uma página específica, use `page_actions`:

```yaml
page_actions: [link]
```

As opções são `markdown`, `link` e `edit`. Para não mostrar nenhum, use `[]`. Para alterar o manual inteiro de uma vez, use a [configuração](../style/layout.md#botões-da-página).

## Definir tudo ao criar a página

O comando `manual:make` aceita os campos mais comuns como opções, e você não precisa decorar a sintaxe:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1 --description="Do pedido até a nota chegar ao e-mail do cliente."
```

Veja a lista completa em [Comandos](../options/commands.md#criar-uma-página).

## Erros na página

Se algum valor for inválido, só aquela página sai do ar. O restante do manual continua funcionando. No lugar dela aparece uma tela de erro que, com `APP_DEBUG` ativo, mostra o arquivo e o motivo. O `manual:build` lista todas as páginas com erro e falha.

O caso mais comum é a falta do espaço depois dos dois-pontos:

```yaml
order:1    # errado
order: 1   # certo
```

Em `title` e `description`, você pode escrever à vontade, inclusive com dois-pontos, `#` ou uma palavra entre aspas no começo. Nos outros campos, um texto com dois-pontos ou `#` precisa de aspas.

Confira também se:

- `order` é um número inteiro;
- `hidden` e `draft` são `true` ou `false`;
- as datas têm ano, mês e dia;
- `middleware` está em minúsculas e tem um valor;
- `slug`, `url` e `key` não estão vazios;
- `slug` não tem `/`. Para trocar o caminho todo, use `url`;
- `url` é só o caminho, como `ajuda/notas`, e não `https://…`;
- datas e números decimais em `redirect_from` estão entre aspas;
- os arquivos usados em `[!INCLUDE]` existem;
- o arquivo tem menos de 1 MB e não é um link simbólico para fora da pasta do manual.

Um nome errado, como `titel` no lugar de `title`, não derruba a página, mas o campo não tem efeito. Nesse caso, com `APP_DEBUG` ativo, um aviso no topo da página mostra o nome certo. A exceção é `middleware`: escrito errado, ele derruba a página, para que ela nunca fique aberta por engano.

## Todos os campos

| Campo | Valores aceitos | Para que serve |
|---|---|---|
| `title` | Texto | [Título curto para o menu](#título-curto-para-o-menu) |
| `description` | Texto | [Descrição](#descrição) |
| `published`, `updated` | Data, como `2026-12-03` | [Datas](#datas) |
| `order` | Número inteiro | [Posição no menu](#posição-no-menu) |
| `hidden` | `true` ou `false` | [Ocultar a página](#ocultar-uma-página) |
| `draft` | `true` ou `false` | [Rascunho](#rascunho) |
| `middleware` | Nome ou lista de middlewares | [Quem pode ler](#quem-pode-ler) |
| `slug`, `url` | Texto | [URL](#url) |
| `redirect_from` | URL antiga ou lista de URLs | [Mudar a URL sem perder os links antigos](../organize/addresses.md#mudar-a-url-sem-perder-os-links-antigos) |
| `key` | Texto | [Identificador fixo](#identificador-fixo) |
| `icon` | Nome de um ícone | Ícone do [cartão](#ícone-ou-imagem-do-cartão) ou da [seção](../organize/sections.md#ícone-e-cor-da-seção) |
| `image` | Arquivo da pasta `_images` | Imagem do [cartão](#ícone-ou-imagem-do-cartão) |
| `page_actions` | Lista com `markdown`, `link` e `edit` | [Botões da página](#botões-da-página) |
| `color` | Nome, como `teal`; hex, `rgb()`, `hsl()` ou `oklch()`; ou uma lista com a cor do tema claro e a do escuro | [Cor da seção](../organize/sections.md#ícone-e-cor-da-seção). Só no `index.md` de uma pasta |
| `layout` | `home` | [Página inicial](blocks.md#montar-a-página-inicial). Só no `index.md` da raiz |
