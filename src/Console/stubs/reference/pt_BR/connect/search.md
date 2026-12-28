---
title: Busca
description: Como a busca encontra as páginas e como usá-la em outras partes do sistema.
order: 4
key: connect.search
---

# Busca

A busca já vem pronta. Pressione `Ctrl K` (`⌘ K` no Mac) em qualquer página do manual e digite.

## Ajudar as pessoas a encontrar

Todas as palavras digitadas precisam estar na página. Letras maiúsculas e acentos não fazem diferença, então "emissao" encontra "Emissão".

Os resultados vêm nesta ordem: páginas com as palavras no título, nos títulos das partes, na descrição e, por último, no texto. Uma palavra que começa com o que foi digitado vem antes de outra que só o contém. Para que uma página seja encontrada, use no título e na [`description`](../write/page-settings.md#resumir-a-página) as palavras que as pessoas usam, e não as do código.

Páginas [escondidas](../write/page-settings.md#esconder-uma-página) não aparecem na busca.

## Usar a busca em uma tela da aplicação

O navegador baixa um arquivo com o conteúdo das páginas e procura nele, sem precisar de um servidor de busca. Você pode usar o mesmo arquivo para fazer, por exemplo, uma caixa de ajuda dentro do sistema:

```blade
<input type="search" id="ajuda" placeholder="Como podemos ajudar?">
<ul id="resultados"></ul>

<script type="module">
    const response = await fetch('/manual/_manual/search.json');
    const { documents } = await response.json();

    document.querySelector('#ajuda').addEventListener('input', event => {
        const text = event.target.value.toLowerCase();
        const found = text ? documents.filter(page => page.title.toLowerCase().includes(text)) : [];

        document.querySelector('#resultados').replaceChildren(...found.map(page => {
            const link = Object.assign(document.createElement('a'), { href: page.url, textContent: page.title });
            const item = document.createElement('li');
            item.append(link);

            return item;
        }));
    });
</script>
```

Cada item de `documents` é uma página:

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

Alguns detalhes ajudam a usar esses dados:

- `description` é `null` quando a página não tem uma.
- `sections` são os títulos da página. Junte `url`, `#` e `anchor` para levar direto a um deles.
- `content` é o texto sem as marcas do Markdown.
- `path` é o que a rota [`manual.document`](links.md#oferecer-ajuda-em-uma-tela) recebe.

O arquivo segue as mesmas [regras de acesso](access.md) das páginas e é feito dos arquivos atuais, então nunca fica desatualizado. Em um manual com [vários idiomas](../organize/languages.md), ele traz só o idioma da pessoa. Para escolher um, use `search.json?manual_language=es`.

## Mudar o endereço ou desligar

Se o endereço do arquivo atrapalhar algo na sua aplicação, mude o final dele, a parte que vem depois de `/manual`:

```php
'search' => [
    'endpoint' => 'busca.json',
],
```

Nenhuma página pode ter o mesmo endereço. Para tirar a caixa de busca e o arquivo:

```php
'search' => [
    'enabled' => false,
],
```
