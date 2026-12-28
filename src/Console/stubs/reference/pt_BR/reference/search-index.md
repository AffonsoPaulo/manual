---
title: Índice de busca
description: Como a busca encontra as páginas e o JSON que você pode usar em outros lugares.
order: 3
key: reference.search-index
---

# Índice de busca

A caixa de busca abre com `Ctrl K` (`⌘ K` no Mac) e não precisa de um servidor de busca: o navegador baixa um índice e procura nele. Todas as palavras precisam ser encontradas, sem diferença entre maiúsculas e minúsculas nem acentos. Os títulos das páginas vêm primeiro, depois os títulos das seções, as descrições e o conteúdo, e o começo de uma palavra vem antes do meio.

## O endereço

`/manual/_manual/search.json`, com o mesmo [`middleware`](../customizing/integration.md#restringir-o-acesso) das páginas. Você pode usá-lo em outros lugares, como uma caixa de ajuda dentro de uma tela da aplicação:

```js
const { documents } = await fetch('/manual/_manual/search.json').then(response => response.json());

const results = documents.filter(page => page.title.toLowerCase().includes('nota'));
```

Com [vários idiomas](../writing/languages.md), o índice só tem as páginas no idioma do leitor. Acrescente `?manual_language=es` para escolher.

## O conteúdo

```json
{
  "generated_at": "2026-01-15T14:32:00+00:00",
  "documents": [
    {
      "title": "Emitir uma nota",
      "description": "Do pedido à nota na caixa de entrada do cliente.",
      "sections": [{ "title": "Quando o botão está desativado", "anchor": "quando-o-botao-esta-desativado" }],
      "content": "Abra Pedidos e escolha o pedido…",
      "path": "notas/emitir-uma-nota",
      "url": "https://example.com/manual/notas/emitir-uma-nota"
    }
  ]
}
```

| Campo | Conteúdo |
|---|---|
| `title` | Título da página |
| `description` | A `description` dos dados da página, ou `null` |
| `sections` | Títulos da página. Acrescente `#` e a `anchor` à `url` para apontar para um deles |
| `content` | O texto, sem o Markdown |
| `path` | Endereço dentro do manual |
| `url` | Endereço completo |

As páginas [ocultas](../writing/front-matter.md#hidden) ficam de fora. O índice é feito dos arquivos atuais a cada pedido, então nunca fica desatualizado.
