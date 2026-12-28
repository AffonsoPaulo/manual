---
title: Views
description: Inclua um rodapé, mude a estrutura das telas ou troque a view das páginas.
order: 2
key: customizing.views
---

# Views

Publique as views quando a [configuração](appearance.md) não bastar:

```bash
php artisan vendor:publish --tag=manual-views
```

Os arquivos em `resources/views/vendor/manual` substituem os do pacote. **Mantenha só os que você mudar** e apague os outros, para continuarem acompanhando as atualizações.

## Exemplo: um rodapé

`partials/footer.blade.php` é vazio de propósito e aparece no fim de todas as telas:

```blade
<footer style="padding: 1.5rem; text-align: center">
    Dúvidas? Escreva para <a href="mailto:ajuda@example.com">ajuda@example.com</a>.
</footer>
```

## Arquivos

| View | Para que serve |
|---|---|
| `layout.blade.php` | Estrutura de todas as telas |
| `page.blade.php` | Página do manual |
| `not-found.blade.php`, `error.blade.php`, `empty.blade.php` | 404, erro e manual sem páginas |
| `partials/head.blade.php` | Estilos, scripts e meta tags |
| `partials/topbar.blade.php`, `partials/sidebar.blade.php` | Barra do topo das telas pequenas e barra lateral |
| `partials/brand.blade.php`, `partials/links.blade.php` | Logo e título, e os links abaixo do menu |
| `partials/language-switcher.blade.php`, `partials/theme-toggle.blade.php` | Menu de idiomas e botão de tema |
| `partials/navigation.blade.php`, `partials/search.blade.php` | Menu e busca |
| `partials/breadcrumbs.blade.php`, `partials/toc.blade.php`, `partials/pagination.blade.php` | Partes da página em volta do conteúdo |
| `partials/children.blade.php` | Lista de páginas de uma seção |
| `partials/problems.blade.php` | Aviso com as páginas inválidas, enquanto `APP_DEBUG` está ligado |
| `partials/footer.blade.php` | Vazio, para o seu rodapé |

O layout também tem os stacks do Blade `manual-head` e `manual-scripts`.

## Variáveis

Todas as telas recebem:

| Variável | Conteúdo |
|---|---|
| `$siteTitle` | Título do manual |
| `$navigation` | Itens do menu |
| `$searchEndpoint` | Endereço do [índice de busca](../reference/search-index.md), ou `null` com a busca desligada |
| `$assetsEnabled` | Valor de `assets.enabled` |
| `$problems` | Páginas inválidas, só enquanto `APP_DEBUG` está ligado |

`page.blade.php` também recebe:

| Variável | Tipo | Conteúdo |
|---|---|---|
| `$page` | `RenderedManualPage` | A página, com `articleHtml()`, `titleAnchor()`, `tableOfContents()`, `$children` e `$editUrl` |
| `$document` | `DocumentDescriptor` | Título, endereço, títulos das seções e dados da página |
| `$breadcrumbs` | `list<BreadcrumbItem>` | Itens com `title` e `url` |
| `$previousPage`, `$nextPage` | `array{title: string, url: string}\|null` | Páginas vizinhas na ordem de leitura |

Para usar uma view com outro nome nas páginas, defina na configuração:

```php
'view' => 'manual.page',  // resources/views/manual/page.blade.php
```

## Conteúdo das páginas novas

`manual:make` escreve as páginas novas a partir de um modelo. Publique-o para incluir, por exemplo, as seções que toda página sua deve ter:

```bash
php artisan vendor:publish --tag=manual-stubs
```

Edite `stubs/manual/make-doc.md`. As marcas são `{{ front_matter }}`, `{{ title }}` e `{{ content }}`. O título já vem preparado para Markdown, então use no título do texto e não nos dados da página.
