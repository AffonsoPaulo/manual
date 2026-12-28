---
description: Ofereça ajuda em cada tela, volte do manual para o sistema e receba sugestões de correção.
order: 3
icon: arrow-left-right
---

# Links com a aplicação

Ninguém gosta de procurar ajuda. Quanto mais perto da dúvida o link estiver, mais o manual será usado.

## Links de ajuda nas telas

A rota `manual.document` recebe o caminho da página, sem o `/manual`:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

Para a página inicial, omita o caminho:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
```

Também dá para abrir a página em uma parte específica. Use o link exibido pelo `#` ao lado de cada título:

```blade
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}#o-botao-esta-desabilitado">
    Por que não consigo emitir?
</a>
```

## Links do manual para o sistema

Em `links`, liste os links que devem aparecer abaixo do menu, em todas as páginas:

```php
'links' => [
    'Voltar ao sistema' => '/dashboard',
    'Falar com o suporte' => 'https://example.com/suporte',
],
```

No texto de uma página, você também pode criar [links para telas específicas](../write/links.md#link-para-uma-tela-da-aplicação).

## Botão "Editar esta página"

Se o código está no GitHub, no GitLab ou em outro serviço com edição pelo navegador, você pode mostrar em cada página o botão "Editar esta página". No `.env`, informe a URL de edição com `{path}` no lugar do arquivo:

```env
MANUAL_EDIT_URL=https://github.com/sua-empresa/sistema/edit/main/docs/manual/{path}
```

Na página *Emitir uma nota*, por exemplo, o botão abre `…/docs/manual/notas/1.emitir-uma-nota.md`, pronto para edição. Em manuais com vários idiomas, `{path}` inclui a pasta do idioma.

Sem essa linha, o botão não aparece. Para mostrá-lo só em algumas páginas, veja [Botões da página](../write/page-settings.md#botões-da-página).
