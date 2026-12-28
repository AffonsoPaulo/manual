---
description: Adicione um rodapé, altere partes da página ou use uma view Blade própria.
order: 4
icon: layout-template
---

# Views

As páginas do manual são montadas com views Blade, e você pode substituir qualquer uma delas. Antes disso, veja se a [configuração](layout.md) ou o [CSS](css-and-scripts.md) resolvem o seu caso, porque dão menos trabalho na hora de atualizar o pacote. Use as views para acrescentar ou remover partes da página.

## Adicionar um rodapé

É o caso mais comum, e o pacote já reserva um lugar para isso. Crie o arquivo `resources/views/vendor/manual/partials/footer.blade.php`:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Dúvidas? Escreva para <a href="mailto:ajuda@example.com">ajuda@example.com</a>.
</footer>
```

O rodapé aparece no fim de todas as páginas. Funciona porque o Laravel dá preferência aos arquivos dessa pasta em relação aos de mesmo nome do pacote.

## Alterar uma parte da página

Para mudar algo que já existe, parta da view original. Publique as views:

```bash
php artisan vendor:publish --tag=manual-views
```

Depois, edite a que precisar em `resources/views/vendor/manual`. **Mantenha apenas as que você alterar** e apague as demais. Para essas, vale a versão do pacote, sempre atualizada.

Por exemplo, para mostrar um selo ao lado do nome do manual, acrescente uma linha ao final de `partials/brand.blade.php`:

```blade
<span class="selo">Beta</span>
```

Estes são os arquivos disponíveis:

| Arquivo | O que exibe |
|---|---|
| `layout.blade.php` | A estrutura de todas as páginas |
| `page.blade.php` | Uma página do manual |
| `home.blade.php` | A página inicial com `layout: home` |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | Página não encontrada, página com erro e manual sem páginas |
| `partials/head.blade.php` | Estilos, scripts e meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | A barra do topo e a barra lateral |
| `partials/brand.blade.php`, `partials/links.blade.php` | O logo com o nome e os links abaixo do menu |
| `partials/social.blade.php` | As redes sociais |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | O seletor de idioma e o botão de tema |
| `partials/reading-settings.blade.php`, `partials/shortcuts.blade.php` | Os ajustes de leitura e a lista de atalhos |
| `partials/navigation.blade.php` | O menu |
| `partials/search-button.blade.php`, `partials/search.blade.php` | O botão e a janela de busca |
| `partials/search-keys.blade.php` | O atalho da busca, como Ctrl + K |
| `partials/breadcrumbs.blade.php`, `partials/dates.blade.php` | O caminho de navegação e as datas |
| `partials/toc.blade.php`, `partials/page-actions.blade.php` | O sumário e os botões da página |
| `partials/pagination.blade.php` | Os botões *Anterior* e *Próxima* |
| `partials/children.blade.php` | Os cartões das páginas de uma seção |
| `partials/cards.blade.php` | Cada cartão, em todas as páginas que têm cartões |
| `partials/video.blade.php` | O player de cada [vídeo](../write/images.md#vídeos) |
| `partials/problems.blade.php` | Os avisos no topo da página, exibidos com `APP_DEBUG` ativo |
| `partials/footer.blade.php` | Nada. É o espaço do seu rodapé |
| `blocks/` | Uma view para cada [bloco](../write/blocks.md#criar-um-bloco), como `blocks/hero.blade.php` |

## Usar uma view própria

Se você prefere montar a página do zero em vez de editar a do pacote, crie uma view na aplicação. Este exemplo, em `resources/views/manual/page.blade.php`, mostra o título, o conteúdo, os cartões de uma seção sem texto e um link para a próxima página:

```blade
@extends('manual::layout')

@section('title', $document->title . ' · ' . $siteTitle)

@section('content')
<div class="manual-page">
    <h1>{{ $document->title }}</h1>

    <article class="manual-article">
        {!! $page->articleHtml() !!}
    </article>

    @includeWhen($page->children !== [] && trim($page->articleHtml()) === '', 'manual::partials.children', ['children' => $page->children])

    @if ($nextPage)
        <a href="{{ $nextPage['url'] }}">Próxima página: {{ $nextPage['title'] }}</a>
    @endif
</div>
@endsection
```

Depois, informe a view na configuração:

```php
'view' => 'manual.page',
```

Como ela estende `manual::layout`, o menu e a busca continuam disponíveis. A página inicial com `layout: home` não usa essa view: para alterá-la, edite `home.blade.php`. Se preferir usar o layout da sua aplicação, troque a primeira linha.

A view recebe estas variáveis:

| Variável | O que contém |
|---|---|
| `$document` | Os dados da página, em um `DocumentDescriptor`: `title`, `description`, `headings` e outros |
| `$page` | O conteúdo renderizado, em um `RenderedManualPage`: `articleHtml()`, `tableOfContents()`, `titleAnchor()`, `$page->children` com as páginas da seção, `$page->actions` com os botões escolhidos, `markdown()` com o texto original e `$page->editUrl` com o link de edição |
| `$breadcrumbs` | O caminho de navegação, em uma lista de `BreadcrumbItem` com `title` e `url` |
| `$previousPage`, `$nextPage` | As páginas anterior e próxima, com `title` e `url`, ou `null` |

Além delas, estas variáveis estão disponíveis em todas as views:

| Variável | O que contém |
|---|---|
| `$siteTitle` | O nome do manual |
| `$navigation` | Os itens do menu |
| `$searchEndpoint` | A URL do arquivo de [busca](../connect/search.md), ou `null` se a busca estiver desativada |
| `$assetsEnabled` | Indica se os estilos do pacote estão ativos |
| `$problems`, `$warnings` | As páginas com erro e os avisos da página aberta, somente com `APP_DEBUG` ativo |

## Carregar arquivos pela view

O layout tem dois stacks do Blade: `manual-head`, no fim do `<head>`, e `manual-scripts`, no fim do `<body>`. Use-os na sua view para carregar um arquivo só nas páginas em que ela é usada:

```blade
@push('manual-scripts')
    <script src="{{ asset('js/avaliar-pagina.js') }}"></script>
@endpush
```

## Alterar o modelo das novas páginas

O `manual:make` cria as páginas a partir de um modelo. Se todas elas devem ter a mesma estrutura, edite esse modelo:

```bash
php artisan vendor:publish --tag=manual-stubs
```

O arquivo fica em `stubs/manual/make-doc.md`:

```md
---
{{ front_matter }}
---

# {{ title }}

{{ content }}

## Quem pode fazer

## Passo a passo
```

As próximas páginas já serão criadas com essas duas partes. Use `{{ title }}` somente no título do texto: o valor é preparado para Markdown e pode invalidar o YAML do início do arquivo.
