---
title: Aparência
description: Logo, cores, letras, medidas e os seus estilos e scripts.
order: 1
key: customizing.appearance
---

# Aparência

Comece pela configuração, que não se perde nas atualizações do pacote. [Publique](../reference/configuration.md) e mude `theme`:

```php
'theme' => [
    'logo' => 'img/logo.svg',
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
        'font' => 'Inter, sans-serif',
        'content-max' => '800px',
    ],
],
```

O logo é um caminho dentro de `public/` ou um endereço completo. Em `tokens`, um par guarda o valor do tema claro e o do escuro.

## Nome longo

A barra lateral mostra o `site_title` inteiro, e a barra do topo das telas pequenas o corta. Se o título for longo, defina uma sigla ou um nome curto para as duas:

```php
'site_title' => 'Secretaria de Educação e Cultura',
'site_short_title' => 'SEC',
```

A aba do navegador mantém o título completo, que também aparece ao passar o mouse sobre o curto e é lido pelos leitores de tela.

## Tokens

| Token | Usado em |
|---|---|
| `accent`, `on-accent` | Links, itens ativos e botões, e o texto sobre eles. `accent-strong` e `accent-subtle` acompanham |
| `bg`, `surface`, `surface-hover` | Página, barra lateral e itens sob o mouse |
| `text`, `muted`, `subtle`, `border` | Textos, do mais forte ao mais fraco, e linhas |
| `code-bg`, `code-text`, `code-border`, `inline-code-bg` | Códigos |
| `note`, `tip`, `important`, `warning`, `caution` | Avisos |
| `font`, `font-heading`, `font-mono` | Textos, títulos e códigos |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Medidas |

Estes são todos, com os valores padrão. Defina só os que quiser mudar:

```php
'tokens' => [
    'accent'         => ['#2563eb', '#7aa2ff'],
    'accent-strong'  => 'color-mix(in oklab, var(--accent), var(--text) 25%)',
    'accent-subtle'  => 'color-mix(in srgb, var(--accent) 9%, var(--bg))',
    'on-accent'      => ['#ffffff', '#0b1120'],
    'bg'             => ['#ffffff', '#0f1420'],
    'surface'        => ['#f8f9fb', '#151b29'],
    'surface-hover'  => ['#eef0f4', '#1e2637'],
    'text'           => ['#111827', '#e5e9f0'],
    'muted'          => ['#4b5563', '#a9b3c4'],
    'subtle'         => ['#646c7a', '#8d98ab'],
    'border'         => ['#e2e5ea', '#283246'],
    'code-bg'        => ['#0d1117', '#0a0e17'],
    'code-text'      => '#abb2bf',
    'code-border'    => ['#0d1117', '#283246'],
    'inline-code-bg' => ['#f1f3f6', '#1e2637'],
    'note'           => ['#1d4ed8', '#7aa2ff'],
    'tip'            => ['#047857', '#4ade9f'],
    'important'      => ['#6d28d9', '#b79cff'],
    'warning'        => ['#92400e', '#fbbf4d'],
    'caution'        => ['#b91c1c', '#ff8f8f'],
    'font'           => "'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif",
    'font-heading'   => "'Outfit', system-ui, -apple-system, 'Segoe UI', sans-serif",
    'font-mono'      => "'JetBrains Mono', 'Cascadia Code', Consolas, monospace",
    'sidebar-w'      => '272px',
    'toc-w'          => '208px',
    'content-max'    => '736px',
    'topbar-h'       => '56px',
    'radius'         => '10px',
],
```

> [!NOTE]
> Uma letra que não está instalada no computador do leitor precisa ser carregada por um estilo seu. As cores dos códigos combinam com um `code-bg` escuro: para um claro, troque também o `manual.css`.

## Claro e escuro

Por padrão, o manual segue o sistema, e um botão permite trocar. Defina `theme.mode` como `light` ou `dark` para escolher o tema inicial, e `theme.toggle` como `false` para tirar o botão.

## Seu CSS e JavaScript

Estes arquivos são carregados depois dos do pacote. Os caminhos partem de `public/`:

```php
'assets' => [
    'css' => ['css/manual.css'],
    'js' => ['js/manual.js'],
],
```

As classes do pacote começam com `manual-`. Por exemplo, para esconder o atalho na caixa de busca:

```css
.manual-search-kbd { display: none; }
```

Defina `assets.enabled` como `false` para tirar todos os estilos e scripts do pacote e começar do zero.

Para editar os arquivos do pacote, publique-os em `public/vendor/manual`. **Mantenha só os que você mudar**, para os outros continuarem acompanhando o pacote. A exceção é `fonts.css`, que precisa da pasta `fonts` ao lado:

```bash
php artisan vendor:publish --tag=manual-assets
```

A interface do pacote funciona no Chrome e no Edge 123, no Firefox 121, no Safari 17.5 e nas versões seguintes.
