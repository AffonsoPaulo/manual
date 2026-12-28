---
description: Facilite a busca pelas suas páginas e use-a em outras partes do sistema.
order: 4
icon: search
---

# Busca

A busca já vem pronta. Em qualquer página do manual, pressione `Ctrl + K` (`⌘ + K` no Mac) e comece a digitar.

Antes mesmo de você digitar, a janela mostra a última página que você leu e algumas sugestões. Os resultados levam à página ou direto à parte em que as palavras aparecem. Dentro de uma seção, também é possível limitar a busca a ela.

## Como melhorar os resultados

A busca encontra as páginas que contêm todas as palavras digitadas. Maiúsculas e acentos não fazem diferença: "emissao" encontra "Emissão". O singular encontra o plural e vice-versa, como em "botão" e "botões".

Pequenos erros de digitação também são aceitos em palavras de quatro letras ou mais: uma letra que falta, que sobra, trocada ou fora de ordem. Isso só acontece quando nenhuma palavra do manual começa com o que foi digitado.

Primeiro aparecem as páginas com as palavras no título. Em seguida, as que têm as palavras nos subtítulos, na descrição e, por último, no texto. Palavras que começam com o termo digitado vêm antes das que apenas o contêm.

Para que uma página seja fácil de encontrar, use no título e na [`description`](../write/page-settings.md#descrição) as palavras que os usuários usam, e não as do código. Páginas [ocultas](../write/page-settings.md#ocultar-uma-página) não aparecem na busca.

## Usar a busca em uma tela da aplicação

O conteúdo das páginas está disponível em um arquivo JSON. Com ele, você pode criar, por exemplo, um campo de ajuda dentro do sistema:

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

[!NOTE]
Se o manual tem um [domínio próprio](location.md#usar-um-domínio-próprio), use a URL completa no `fetch` e inclua `*_manual/search.json` em `paths`, no `config/cors.php`, que é criado com `php artisan config:publish cors`. Sem isso, o navegador bloqueia o pedido, porque ele vai para outro domínio.
[/NOTE]

Cada item de `documents` corresponde a uma página:

```json
{
  "generated_at": "2026-01-15T14:32:00+00:00",
  "documents": [
    {
      "title": "Emitir uma nota",
      "description": "Do pedido até a nota chegar ao e-mail do cliente.",
      "sections": [
        { "title": "Emitir uma nota", "anchor": "emitir-uma-nota", "start": 0 },
        { "title": "O botão está desabilitado", "anchor": "o-botao-esta-desabilitado", "start": 412 }
      ],
      "content": "Emitir uma nota Acesse Pedidos e abra o pedido…",
      "path": "notas/emitir-uma-nota",
      "url": "https://example.com/manual/notas/emitir-uma-nota"
    }
  ]
}
```

Sobre os campos:

- `description` é `null` quando a página não tem descrição.
- `sections` traz o título e os subtítulos da página. Para criar um link direto, junte `url`, `#` e `anchor`. `start` é a posição de `content` em que aquela parte começa.
- `content` é o texto sem a formatação do Markdown.
- `path` é o valor esperado pela rota [`manual.document`](links.md#links-de-ajuda-nas-telas).

O arquivo segue as mesmas [regras de acesso](access.md) das páginas. Em manuais com [vários idiomas](../organize/languages.md), ele traz apenas o idioma do leitor. Para pedir outro, use `search.json?manual_language=es`.

## Alterar a URL ou desativar a busca

Se a URL do arquivo entrar em conflito com algo da sua aplicação, altere a parte que vem depois de `/manual`:

```php
'search' => [
    'endpoint' => 'busca.json',
],
```

Nenhuma página pode usar essa mesma URL. Para desativar a busca e o arquivo:

```php
'search' => [
    'enabled' => false,
],
```
