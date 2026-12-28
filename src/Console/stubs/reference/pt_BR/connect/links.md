---
title: Entre o manual e a aplicação
description: Ofereça ajuda em cada tela, volte do manual para o sistema e receba sugestões de quem lê.
order: 3
key: connect.links
---

# Entre o manual e a aplicação

Um manual que as pessoas precisam procurar é pouco lido. Leve-as até a página certa a partir da tela em que a dúvida aparece.

## Oferecer ajuda em uma tela

A rota `manual.document` recebe o endereço de uma página, sem o `/manual`:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

Para a página inicial, deixe o endereço de fora:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
```

Você também pode levar a uma parte da página, com o endereço que o `#` ao lado de cada título mostra:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}#quando-o-botao-esta-desativado">
    Por que não consigo emitir?
</a>
```

## Voltar do manual para o sistema

Inclua em `links` os lugares para onde as pessoas voltam. Eles aparecem abaixo do menu, em todas as páginas:

```php
'links' => [
    'Voltar ao sistema' => '/dashboard',
    'Falar com o suporte' => 'https://example.com/suporte',
],
```

Dentro do texto de uma página, você pode [levar a uma tela específica](../write/links.md#levar-a-uma-tela-da-aplicação).

## Deixar as pessoas sugerirem correções

Se o código está no GitHub, no GitLab ou em outro lugar com edição pela web, mostre em cada página um link "Editar esta página". Defina no `.env` o endereço de edição, com `{path}` no lugar do arquivo:

```env
MANUAL_EDIT_URL=https://github.com/sua-empresa/sistema/edit/main/docs/manual/{path}
```

Na página *Emitir uma nota*, o link abre `…/docs/manual/notas/01-emitir-uma-nota.md`, pronto para editar. Em um manual com vários idiomas, `{path}` inclui a pasta do idioma.

Sem essa linha, o link não aparece.
