---
title: Links
description: Aponte para páginas, seções e telas da aplicação sem escrever endereços.
order: 4
key: writing.links
---

# Links

## Para uma página

Aponte para o arquivo, a partir do atual. O pacote escreve o endereço:

```md
[Cancelar uma nota](cancelar-uma-nota.md)
[Cadastrar um cliente](../clientes/cadastrar-um-cliente.md)
```

Esses links também funcionam no seu editor e no GitHub.

Se quiser, deixe de fora os dois dígitos da [ordem](organizing.md#ordem): `cancelar-uma-nota.md` encontra `02-cancelar-uma-nota.md`.

Quando o nome do arquivo tem espaços, coloque o endereço entre `<` e `>`: `[Passos](<primeiros passos.md>)`. Escreva `#` como `%23`: `[C#](C%23.md)`.

## Para uma parte do texto

Acrescente `#` e o título em letras minúsculas, sem acentos e com hifens no lugar dos espaços:

```md
[Quando o botão está desativado](emitir-uma-nota.md#quando-o-botao-esta-desativado)
```

## Para uma tela do sistema

Use o nome da rota, e o link acompanha a aplicação se o endereço mudar:

```md
Abra os [pedidos]({{ route('orders.index') }}).
```

## Para um arquivo que pode mudar de lugar

Dê à página uma [`key`](front-matter.md#key), como `key: notas.emitir`, e use no link:

```md
[Emitir uma nota]({{ doc('notas.emitir') }})
```

Ele continua funcionando quando o arquivo é movido ou renomeado.

`doc_public()` faz o mesmo com o endereço da página dentro do manual, para páginas sem chave:

```md
[Emitir uma nota]({{ doc_public('notas/emitir-uma-nota') }})
```

## Links quebrados

| Link | O que acontece |
|---|---|
| Para um arquivo ou uma seção que não existe | A página abre, com o link sublinhado em vermelho enquanto `APP_DEBUG` está ligado. `manual:build` lista como aviso |
| `route()`, `doc()` ou `doc_public()` sem correspondência | A página fica de fora, como em qualquer [erro nos dados da página](front-matter.md#erros), e `manual:build` falha |

Dentro de códigos, `{{ }}` aparece como foi escrito, como nos exemplos acima.
