---
title: Links
description: Leve as pessoas a outra página, a uma parte dela ou a uma tela da aplicação.
order: 2
key: write.links
---

# Links

Em um manual, você não precisa escrever endereços. Aponte para o arquivo, para a rota ou para o nome da página, e o pacote descobre o endereço. Assim, os links continuam certos quando o manual muda de lugar.

## Levar a outra página

Escreva o caminho do arquivo, a partir do arquivo em que você está:

```md
Se algo estiver errado, [cancele a nota](cancelar-uma-nota.md).
```

Para uma página de outra pasta, suba com `../`:

```md
Antes, [cadastre o cliente](../clientes/cadastrar-um-cliente.md).
```

Esses links também funcionam no seu editor e no GitHub, porque são caminhos de arquivos de verdade.

Se você usa [números para ordenar](../organize/sections.md#escolher-a-ordem) as páginas, pode deixá-los de fora: `cancelar-uma-nota.md` encontra `02-cancelar-uma-nota.md`. Os links não quebram quando você muda a ordem.

> [!TIP]
> Um nome de arquivo com espaços precisa ficar entre `<` e `>`: `[Passos](<primeiros passos.md>)`. O caractere `#` em um nome vira `%23`: `[C#](C%23.md)`.

## Levar a uma parte da página

Acrescente `#` e o título da parte, em letras minúsculas e com hifens no lugar dos espaços:

```md
Veja [o que fazer se o botão estiver desativado](emitir-uma-nota.md#quando-o-botão-está-desativado).
```

Na mesma página, basta o `#`: `[Emitir](#emitir)`.

Você pode manter os acentos, como no GitHub, ou tirar.

## Levar a uma tela da aplicação

Em vez de "abra o menu Pedidos", você pode levar a pessoa até lá. Use o nome da rota, como em uma view Blade:

```md
Abra os [pedidos]({{ route('orders.index') }}) e escolha um.
```

Se o endereço da tela mudar, o link acompanha.

As rotas com parâmetros não funcionam aqui, porque a página é a mesma para todos e não sabe qual pedido a pessoa quer ver. Leve à tela que lista os pedidos.

## Levar a uma página que pode mudar de lugar

Se você move muito os arquivos, os caminhos precisam ser corrigidos a cada mudança. Para evitar isso, dê à página um nome que não muda, a `key`:

```md
---
key: notas.emitir
---

# Emitir uma nota
```

Depois, use `doc()` com esse nome, em qualquer página:

```md
[Emitir uma nota]({{ doc('notas.emitir') }})
```

Agora o arquivo pode mudar de nome e de pasta, e o link continua certo.

Para uma página sem `key`, use `doc_public()` com o endereço dela dentro do manual:

```md
[Emitir uma nota]({{ doc_public('notas/emitir-uma-nota') }})
```

Dentro de códigos, como nos exemplos desta página, `{{ }}` aparece como foi escrito.

## Encontrar links quebrados

Enquanto você escreve, com `APP_DEBUG` ligado, um link para um arquivo que não existe aparece sublinhado em vermelho. Para conferir o manual inteiro, inclusive os links para partes de uma página, rode:

```bash
php artisan manual:build
```

```
Broken link in "notas/emitir-uma-nota.md": cancelar.md
```

Um link assim não impede a página de abrir. Já um erro em `route()`, `doc()` ou `doc_public()`, como o nome de uma rota que não existe, é mais grave: a página fica fora do manual até ser corrigida, e o `manual:build` falha. Veja [Quando uma página tem um erro](page-settings.md#quando-uma-página-tem-um-erro).
