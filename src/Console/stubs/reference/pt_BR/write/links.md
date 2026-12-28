---
description: Crie links para outras páginas, para as telas da aplicação e para arquivos que o leitor pode baixar.
order: 2
icon: link
---

# Links

No manual, você não precisa escrever URLs. Aponte para o arquivo, para a rota ou para o identificador da página, e o pacote monta a URL certa. Assim, os links continuam funcionando mesmo que o manual mude de endereço.

## Link para outra página

Para uma página da mesma pasta, use o nome do arquivo:

```md
Se houver algum erro, [cancele a nota](cancelar-uma-nota.md).
```

Para uma página de outra pasta, comece com `@/`, que é a raiz do manual:

```md
Antes, [cadastre o cliente](@/clientes/cadastrar-um-cliente.md) ou veja [tudo sobre clientes](@/clientes).
```

O `.md` é opcional, e uma pasta leva ao `index.md` dela. O caminho é o mesmo em qualquer página, então o link continua certo se você mudar de pasta a página em que ele está.

Caminhos com `../`, como `../clientes/cadastrar-um-cliente.md`, também funcionam. Eles abrem no editor e no GitHub, o que não acontece com `@/`, mas quebram se a página mudar de pasta.

Sem o `@`, `/clientes` é uma URL da sua aplicação, e não do manual.

Se você [numera os arquivos](../organize/sections.md#ordem-das-páginas) para ordenar as páginas, pode omitir o número: `cancelar-uma-nota.md` encontra `2.cancelar-uma-nota.md`. Com isso, mudar a ordem não quebra os links do manual. No editor e no GitHub, porém, links sem o número não funcionam.

[!TIP]
Se o nome do arquivo tiver espaços, coloque o caminho entre `<` e `>`: `[Passos](<primeiros passos.md>)`. Se tiver `#`, use `%23`: `[C#](C%23.md)`.
[/TIP]

## Link para uma parte da página

Acrescente `#` e o título da parte, em minúsculas e com hifens no lugar dos espaços:

```md
Veja [o que fazer quando o botão está desabilitado](emitir-uma-nota.md#o-botão-está-desabilitado).
```

Se for na mesma página, basta o `#`: `[Emissão](#emissão)`.

Os acentos são opcionais. Você pode escrever com eles, como no GitHub, ou sem.

Se o título mudar, o link também muda. Para mantê-lo sempre igual, defina-o depois do título. Ele não aparece na página:

```md
## O que fazer quando o botão está desabilitado {#botao-desabilitado}
```

## Link para uma tela da aplicação

Em vez de escrever "acesse o menu Pedidos", leve o usuário direto para lá. Use o nome da rota, como em uma view Blade:

```md
Acesse os [pedidos]({{ route('orders.index') }}) e escolha um.
```

Se a URL da tela mudar, o link acompanha.

Rotas com parâmetros obrigatórios não funcionam aqui: a página é a mesma para todo mundo, então não há como saber qual pedido o usuário quer ver. Nesse caso, use a tela de listagem.

## Arquivos para baixar

Planilhas, PDFs e outros arquivos ficam na pasta `_files`, na raiz do manual:

```
docs/manual
├── _files/
│   └── modelo-de-importacao.xlsx
└── index.md
```

Em qualquer página, use `@file/`:

```md
Preencha o [modelo de importação](@file/modelo-de-importacao.xlsx) e envie pela tela de clientes.
```

PDFs, imagens (menos SVG), áudios e vídeos abrem no navegador, e os outros arquivos são baixados. Todos os tipos são aceitos, então deixe nessa pasta só o que o leitor pode ter. Quem pode baixar são as mesmas pessoas que podem ver as [imagens](../connect/access.md).

## Link que não depende do caminho do arquivo

Se os arquivos mudam de pasta com frequência, os links por caminho precisam ser corrigidos a cada mudança. Para evitar isso, dê à página um identificador fixo com `key`:

```md
---
key: notas.emitir
---

# Emitir uma nota
```

Depois, em qualquer página, use esse identificador com `doc()`:

```md
[Emitir uma nota]({{ doc('notas.emitir') }})
```

A partir daí, o arquivo pode mudar de nome e de pasta sem quebrar o link.

Se a página não tem `key`, use `doc_public()` com o caminho dela na URL do manual:

```md
[Emitir uma nota]({{ doc_public('notas/emitir-uma-nota') }})
```

Dentro de blocos de código, como os desta página, `{{ }}` é exibido como foi escrito.

## Encontrar links quebrados

Com `APP_DEBUG` ativo, links para páginas que não existem aparecem sublinhados em vermelho, e um aviso no topo da página mostra quais são. Para verificar o manual inteiro, incluindo os links para partes de uma página, rode:

```bash
php artisan manual:build
```

```
notas/emitir-uma-nota.md: broken link in line 12: cancelar-nota.md. Did you mean "cancelar-uma-nota.md"?
notas/emitir-uma-nota.md: missing file in line 18: @file/modelo.xlsx
```

Um link quebrado não impede a página de abrir. Já um erro em `route()`, `doc()` ou `doc_public()`, como o nome de uma rota que não existe, é mais sério: a página sai do ar até ser corrigida, e o `manual:build` falha. Veja [Erros na página](page-settings.md#erros-na-página).
