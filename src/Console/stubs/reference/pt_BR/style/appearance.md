---
title: Cores, letras e logo
description: Dê ao manual a aparência da sua marca só com a configuração.
order: 1
key: style.appearance
---

# Cores, letras e logo

Com poucas linhas de configuração, o manual passa a parecer parte do seu sistema. Você não precisa escrever CSS para o que está nesta página.

Se ainda não tem o arquivo `config/manual.php`, crie-o:

```bash
php artisan vendor:publish --tag=manual-config
```

## Mostrar o seu nome

No topo da barra lateral aparece o nome da aplicação, que vem de `APP_NAME`. Para dar outro nome ao manual, mude `site_title`:

```php
'site_title' => 'Central de ajuda',
```

Um nome longo ocupa muito espaço na barra lateral e é cortado nas telas pequenas. Nesse caso, defina também uma sigla ou um nome curto:

```php
'site_title' => 'Secretaria de Educação e Cultura',
'site_short_title' => 'SEC',
```

A barra lateral mostra "SEC". O nome completo continua na aba do navegador, aparece ao passar o mouse e é lido pelos leitores de tela.

## Usar o seu logo

Coloque o arquivo dentro de `public/` e escreva o caminho em `theme.logo`:

```php
'theme' => [
    'logo' => 'img/logo.svg',
],
```

O logo substitui o símbolo ao lado do nome. Um endereço completo, como `https://cdn.example.com/logo.svg`, também funciona. Escolha uma versão que apareça bem sobre fundo claro e escuro.

## Mudar a cor principal

A cor dos links, dos botões e do item ativo do menu é o token `accent`. Escreva duas cores, a do tema claro e a do escuro:

```php
'theme' => [
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
    ],
],
```

Recarregue, e tudo o que era azul está verde. As variações, como o fundo do item ativo, são calculadas a partir dela.

Para o tema escuro, prefira um tom mais claro da mesma cor, que é mais fácil de ler sobre o fundo. Se a cor clara deixar o texto dos botões difícil de ler, mude também `on-accent`, a cor desse texto.

Um valor único, em vez de um par, vale para os dois temas.

## Mudar as letras

`font` é a letra dos textos, `font-heading` a dos títulos e `font-mono` a dos códigos:

```php
'theme' => [
    'tokens' => [
        'font' => 'Inter, sans-serif',
        'font-heading' => 'Inter, sans-serif',
    ],
],
```

> [!NOTE]
> O nome sozinho só funciona se a letra estiver instalada no computador de quem lê. Para garantir, carregue-a em um [arquivo CSS seu](css-and-scripts.md#incluir-um-arquivo-css).

## Ajustar as medidas

Se as suas páginas têm tabelas grandes, aumente a largura do texto. Se os títulos do menu são longos, aumente a barra lateral:

```php
'theme' => [
    'tokens' => [
        'content-max' => '860px',
        'sidebar-w' => '300px',
        'radius' => '4px',
    ],
],
```

`radius` é o arredondamento dos cantos. Use `0px` para cantos retos.

## Escolher entre claro e escuro

O manual começa no tema do sistema da pessoa, e um botão permite trocar. Para começar sempre no claro, use `light`. Para começar sempre no escuro, use `dark`. O padrão é `auto`:

```php
'theme' => [
    'mode' => 'light',
],
```

A escolha de cada pessoa continua valendo. Se o manual deve ter um tema só, tire também o botão:

```php
'theme' => [
    'mode' => 'light',
    'toggle' => false,
],
```

## Tokens

Você viu os mais usados. Estes são todos eles:

| Token | Onde aparece |
|---|---|
| `accent`, `on-accent` | Links, botões e itens ativos, e o texto sobre eles |
| `accent-strong`, `accent-subtle` | Variações de `accent`, calculadas a partir dela |
| `bg`, `surface`, `surface-hover` | Fundo da página, da barra lateral e dos itens sob o mouse |
| `text`, `muted`, `subtle`, `border` | Textos, do mais forte ao mais fraco, e linhas |
| `code-bg`, `code-text`, `code-border`, `inline-code-bg` | Códigos |
| `note`, `tip`, `important`, `warning`, `caution` | Caixas de aviso |
| `font`, `font-heading`, `font-mono` | Textos, títulos e códigos |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Barra lateral, sumário, texto, barra do topo e cantos |

E estes são os valores padrão. Copie só as linhas que quiser mudar para `tokens`, dentro de `theme`:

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
> As cores do código foram escolhidas para um fundo escuro. Se quiser um `code-bg` claro, troque também o arquivo `manual.css`. Veja [Trocar um arquivo do pacote](css-and-scripts.md#trocar-um-arquivo-do-pacote).
