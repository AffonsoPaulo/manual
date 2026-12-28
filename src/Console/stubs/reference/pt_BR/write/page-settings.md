---
title: Ajustes da página
description: Defina o resumo, a posição, o endereço e a visibilidade de uma página no topo do arquivo.
order: 4
key: write.page-settings
---

# Ajustes da página

Uma página funciona só com o texto. Quando precisar ajustar algo, como a posição no menu, escreva um bloco no topo do arquivo, entre duas linhas `---`:

```md
---
description: Do pedido à nota na caixa de entrada do cliente.
order: 1
---

# Emitir uma nota
```

O bloco, também chamado de *front matter*, é escrito em YAML e precisa ser a primeira coisa do arquivo. Todos os campos são opcionais, e a maioria das páginas só usa `description`.

## Resumir a página

Escreva em `description` uma frase que ajude a pessoa a decidir se é ali que ela quer estar:

```yaml
description: Do pedido à nota na caixa de entrada do cliente.
```

Ela aparece em quatro lugares: abaixo do título da página, na lista da seção, nos resultados da busca e nos buscadores, como o Google. Por isso, é o campo que mais vale a pena preencher.

## Mostrar um título mais curto no menu

O menu usa o primeiro título do texto. Se ele for longo, defina outro em `title`:

```md
---
title: Emitir
---

# Emitir uma nota para um cliente
```

O menu, a trilha de navegação, a busca e a aba do navegador mostram "Emitir". Na página, aparecem os dois: o `title` no topo e o título do texto logo abaixo.

Sem `title` e sem nenhum `#` no texto, a página usa o nome do arquivo.

## Escolher a posição no menu

`order` é um número inteiro, e os menores vêm primeiro:

```yaml
order: 1
```

Também é possível ordenar pelo nome dos arquivos, que costuma ser mais prático. Veja as duas formas em [Escolher a ordem](../organize/sections.md#escolher-a-ordem).

## Esconder uma página

Enquanto escreve um rascunho, ou para uma página que só deve ser aberta por um link, use `hidden`:

```yaml
hidden: true
```

A página sai do menu, da busca e dos links de anterior e próxima, mas o endereço continua funcionando. Para mostrar de novo, use `false` ou apague a linha.

> [!CAUTION]
> Uma página escondida não é privada: quem tiver o endereço consegue abrir. Para proteger o conteúdo, [escolha quem pode ler](../connect/access.md).

## Mudar o endereço

O endereço vem do nome do arquivo e das pastas. Se quiser outro, há dois campos:

```yaml
slug: nova            # muda só o fim: /manual/notas/nova
url: ajuda/notas      # muda tudo: /manual/ajuda/notas
```

Use um deles, não os dois. Em [Endereços das páginas](../organize/addresses.md), você vê quando cada um ajuda.

## Dar um nome fixo à página

`key` é um nome que não muda quando o arquivo muda de lugar:

```yaml
key: notas.emitir
```

Com ele, os links escritos com [`doc('notas.emitir')`](links.md#levar-a-uma-página-que-pode-mudar-de-lugar) nunca quebram. Cada nome pertence a uma única página, ou a uma página e suas [traduções](../organize/languages.md).

## Criar a página já ajustada

O comando `manual:make` aceita os mesmos campos como opções, então você não precisa lembrar a sintaxe:

```bash
php artisan manual:make "notas/Emitir uma nota" --order=1 --description="Do pedido à nota na caixa de entrada."
```

Veja todas em [Comandos](../options/commands.md#criar-uma-página).

## Quando uma página tem um erro

Se um valor não for válido, só aquela página sai do manual. As outras continuam funcionando. No endereço dela aparece uma tela de erro, que mostra o arquivo e o motivo enquanto `APP_DEBUG` está ligado. O `manual:build` lista todas as páginas com erro e falha.

O caso mais comum é um texto com `:`, que o YAML entende como outro campo. Coloque aspas:

```yaml
description: "Impostos: como são calculados"
```

Confira também se `order` é um número inteiro, se `hidden` é `true` ou `false` e se `slug`, `url` e `key` não estão vazios. O `slug` não pode ter `/`: para mudar o caminho inteiro, use `url`.
