---
title: Telas
description: Inclua um rodapé, mude partes da página ou use a sua própria view Blade.
order: 3
key: style.screens
---

# Telas

As telas do manual são views Blade, e você pode trocar qualquer uma. Comece pela configuração e pelo CSS, que dão menos trabalho nas atualizações, e venha para cá quando quiser incluir ou tirar partes da tela.

## Incluir um rodapé

Este é o caso mais comum, e o pacote já tem um lugar para ele. Crie o arquivo `resources/views/vendor/manual/partials/footer.blade.php`:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Dúvidas? Escreva para <a href="mailto:ajuda@example.com">ajuda@example.com</a>.
</footer>
```

O rodapé aparece no fim de todas as telas. Isso funciona porque o Laravel usa um arquivo dessa pasta no lugar do arquivo de mesmo nome do pacote.

## Mudar uma parte da tela

Para mudar algo que já existe, comece pela versão original. Publique as views:

```bash
php artisan vendor:publish --tag=manual-views
```

Agora edite a que precisa em `resources/views/vendor/manual`. **Mantenha só as que você mudar** e apague as outras, para que continuem recebendo as atualizações do pacote.

Por exemplo, para mostrar um selo ao lado do nome do manual, inclua uma linha no fim de `partials/brand.blade.php`:

```blade
<span class="selo">Beta</span>
```

Estes são os arquivos:

| Arquivo | O que mostra |
|---|---|
| `layout.blade.php` | A estrutura de todas as telas |
| `page.blade.php` | Uma página do manual |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | Página não encontrada, página com erro e manual ainda sem páginas |
| `partials/head.blade.php` | Estilos, scripts e meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | A barra do topo, nas telas pequenas, e a barra lateral |
| `partials/brand.blade.php`, `partials/links.blade.php` | O logo com o nome e os links abaixo do menu |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | O menu de idiomas e o botão de tema |
| `partials/navigation.blade.php`, `partials/search.blade.php` | O menu e a caixa de busca |
| `partials/breadcrumbs.blade.php`, `partials/toc.blade.php`, `partials/pagination.blade.php` | A trilha de navegação, o sumário e os links de anterior e próxima |
| `partials/children.blade.php` | A lista de páginas de uma seção |
| `partials/problems.blade.php` | O aviso com as páginas que têm erro, enquanto `APP_DEBUG` está ligado |
| `partials/footer.blade.php` | Nada. É o lugar do seu rodapé |

## Usar a sua própria view nas páginas

Se você quer montar a página do seu jeito, em vez de editar a do pacote, crie uma view na aplicação. Este exemplo, em `resources/views/manual/page.blade.php`, mostra o título, o texto e um link para a próxima página:

```blade
@extends('manual::layout')

@section('title', $document->title . ' · ' . $siteTitle)

@section('content')
<div class="manual-page">
    <h1>{{ $document->title }}</h1>

    <article class="manual-article">
        {!! $page->articleHtml() !!}
    </article>

    @if ($nextPage)
        <a href="{{ $nextPage['url'] }}">Continue em {{ $nextPage['title'] }}</a>
    @endif
</div>
@endsection
```

Depois, diga ao manual para usá-la:

```php
'view' => 'manual.page',
```

Ao herdar de `manual::layout`, a página mantém o menu e a busca. Se preferir o layout da sua aplicação, troque a primeira linha.

A view recebe estas variáveis:

| Variável | O que contém |
|---|---|
| `$document` | A página, um `DocumentDescriptor`: `title`, `description`, `headings` e o resto dos dados |
| `$page` | O conteúdo pronto, um `RenderedManualPage`: `articleHtml()`, `tableOfContents()`, `titleAnchor()`, `$page->children` com as páginas da seção e `$page->editUrl` com o link de edição |
| `$breadcrumbs` | A trilha de navegação, uma lista de `BreadcrumbItem` com `title` e `url` |
| `$previousPage`, `$nextPage` | As páginas vizinhas, com `title` e `url`, ou `null` |

E estas, disponíveis em todas as telas:

| Variável | O que contém |
|---|---|
| `$siteTitle` | O nome do manual |
| `$navigation` | Os itens do menu |
| `$searchEndpoint` | O endereço da [busca](../connect/search.md), ou `null` se ela estiver desligada |
| `$assetsEnabled` | Se os estilos do pacote estão ligados |
| `$problems` | As páginas com erro, só enquanto `APP_DEBUG` está ligado |

## Incluir algo só em uma tela

O layout tem dois stacks do Blade: `manual-head`, no fim do `<head>`, e `manual-scripts`, no fim do `<body>`. Use-os na sua view para carregar algo só ali:

```blade
@push('manual-scripts')
    <script src="{{ asset('js/avaliar-pagina.js') }}"></script>
@endpush
```

## Mudar o modelo das páginas novas

`manual:make` cria as páginas a partir de um modelo. Se todas as suas páginas devem ter as mesmas partes, coloque-as nele:

```bash
php artisan vendor:publish --tag=manual-stubs
```

Edite `stubs/manual/make-doc.md`:

```md
---
{{ front_matter }}
---

# {{ title }}

{{ content }}

## Quem pode fazer

## Passo a passo
```

A próxima página que você criar já vem com as duas partes. Use `{{ title }}` só no título do texto, porque ele vem preparado para Markdown e pode quebrar os dados do topo.
