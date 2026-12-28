---
description: Aplique a identidade visual da sua empresa só com a configuração.
order: 1
icon: swatch-book
---

# Cores, fontes e logo

Tudo o que está nesta página é feito em `config/manual.php`, sem escrever CSS. Se você ainda não tem esse arquivo, crie-o com o comando:

```bash
php artisan vendor:publish --tag=manual-config
```

## Nome do manual

No topo do menu aparece o nome da aplicação, definido em `APP_NAME`. Para usar outro nome, altere `site_title`:

```php
'site_title' => 'Central de ajuda',
```

Nomes longos ocupam muito espaço e são cortados em telas pequenas. Nesse caso, defina também uma sigla ou um nome curto:

```php
'site_title' => 'Secretaria de Educação e Cultura',
'site_short_title' => 'SEC',
```

O menu passa a mostrar "SEC". O nome completo continua na aba do navegador, aparece ao passar o mouse e é lido pelos leitores de tela.

## Logo

Salve o arquivo na pasta `_media` do manual e informe o caminho em `theme.logo`:

```php
'theme' => [
    'logo' => '@media/logo.svg',
],
```

O logo substitui o símbolo ao lado do nome. Se a aplicação já tem o arquivo na pasta `public/`, use o caminho dentro dela, como `img/logo.svg`. Uma URL completa também funciona. Escolha uma versão que fique legível tanto no fundo claro quanto no escuro.

## Favicon

O ícone da aba do navegador fica em `theme.favicon` e aceita os mesmos caminhos do logo:

```php
'theme' => [
    'favicon' => '@media/favicon.svg',
],
```

Use uma imagem quadrada e simples, em `svg`, `png` ou `ico`, que continue reconhecível em tamanho pequeno. Para a aba do navegador, uma só já basta.

Se as pessoas salvam o manual na tela inicial do celular, informe uma imagem para cada lugar. Use só as que você tiver:

```php
'theme' => [
    'favicon' => [
        'ico' => '@media/favicon.ico',
        'svg' => '@media/favicon.svg',
        'png' => '@media/favicon-32.png',
        'apple-touch' => '@media/apple-touch-icon.png',
        'icon-192' => '@media/icon-192.png',
        'icon-512' => '@media/icon-512.png',
        'icon-mask' => '@media/icon-mask.png',
    ],
],
```

| Imagem | Onde aparece | Tamanho |
|---|---|---|
| `ico` | Aba, em navegadores antigos | 32 × 32 |
| `svg` | Aba, nítida em qualquer tela | Qualquer um |
| `png` | Aba, em navegadores que não usam SVG | 32 × 32 |
| `apple-touch` | Tela inicial do iPhone e do iPad | 180 × 180 |
| `icon-192` | Tela inicial do Android | 192 × 192 |
| `icon-512` | Abertura do manual instalado como aplicativo | 512 × 512 |
| `icon-mask` | Android que recorta o ícone em círculo ou em outra forma. Deixe uma margem em volta do desenho | 512 × 512 |

Sem essa opção, o navegador mostra o `favicon.ico` da sua aplicação.

## Cor principal

A cor dos links, dos botões e do item ativo do menu é definida pelo token `accent`. Informe duas cores, uma para o tema claro e outra para o escuro:

```php
'theme' => [
    'tokens' => [
        'accent' => ['#0f766e', '#2dd4bf'],
    ],
],
```

Recarregue a página: o que era azul agora está verde. As variações, como o fundo do item ativo e o brilho no topo das páginas, são calculadas a partir dessa cor. Seções com [cor própria](../organize/sections.md#ícone-e-cor-da-seção) não são afetadas.

No tema escuro, prefira um tom mais claro da mesma cor, para manter o contraste. Se o texto dos botões ficar difícil de ler, ajuste também o `on-accent`, que é a cor desse texto.

Se você informar um valor só, ele é usado nos dois temas.

## Cores com nome

Se a mesma cor aparece em várias seções, dê um nome a ela em `theme.colors`:

```php
'theme' => [
    'colors' => [
        'financeiro' => ['#0f766e', '#2dd4bf'],
        'suporte' => '#b45309',
    ],
],
```

Depois, use o nome no `index.md` das seções:

```yaml
color: financeiro
```

Quando a cor mudar, você altera em um lugar só. As regras são as mesmas das [cores de seção](../organize/sections.md#ícone-e-cor-da-seção): com um valor, o tom é ajustado em cada tema; com dois, cada um é usado como está.

Também dá para alterar uma cor que já vem pronta. Basta usar o nome dela, como `teal`, com o seu valor.

## Fontes

O token `font` define a fonte do texto, `font-heading` a dos títulos e `font-mono` a dos códigos:

```php
'theme' => [
    'tokens' => [
        'font' => 'Inter, sans-serif',
        'font-heading' => 'Inter, sans-serif',
    ],
],
```

[!NOTE]
Informar o nome não basta: a fonte precisa estar instalada no computador do leitor ou ser carregada pela página. Para carregá-la, use um [arquivo CSS próprio](css-and-scripts.md#adicionar-um-arquivo-css).
[/NOTE]

## Medidas

Se os títulos do menu são longos, aumente a largura da barra lateral. Se as linhas de texto parecem compridas demais, diminua a largura do conteúdo:

```php
'theme' => [
    'tokens' => [
        'sidebar-w' => '300px',
        'content-max' => '760px',
        'radius' => '4px',
    ],
],
```

O `radius` controla o arredondamento dos cantos. Para cantos retos, use `0px`.

Se o problema são tabelas e códigos largos, não é preciso mexer na largura do conteúdo. Veja [Conteúdo mais largo que a página](layout.md#conteúdo-mais-largo-que-a-página).

## Tema claro e escuro

Por padrão, o manual segue o tema do sistema operacional. O botão no topo alterna entre claro, escuro e sistema. O padrão é `auto`. Para definir o tema inicial, use `light` ou `dark`:

```php
'theme' => [
    'mode' => 'light',
],
```

Quem já escolheu um tema continua com o que escolheu. Se o manual deve ter um tema só, remova também o botão:

```php
'theme' => [
    'mode' => 'light',
    'toggle' => false,
],
```

## Tokens

Além dos tokens vistos até aqui, há outros. Esta é a lista completa:

| Token | Onde é usado |
|---|---|
| `accent`, `on-accent`, `accent-subtle` | Links, botões e itens ativos; o texto sobre eles; o fundo do item ativo |
| `bg`, `surface`, `surface-raised`, `surface-hover` | Fundo da página, do menu, dos cartões e janelas e dos itens com o mouse em cima |
| `text`, `body`, `muted` | Títulos, texto e texto secundário |
| `border`, `border-strong` | Linhas; a borda dos controles com o mouse em cima |
| `code-bg` | Fundo dos códigos |
| `code-keyword`, `code-string`, `code-number`, `code-name`, `code-comment` | Realce de sintaxe |
| `note`, `tip`, `important`, `warning`, `caution` | Avisos |
| `font`, `font-heading`, `font-mono` | Fontes do texto, dos títulos e dos códigos |
| `sidebar-w`, `toc-w`, `content-max`, `topbar-h`, `radius` | Largura do menu, do sumário e do conteúdo, altura da barra do topo e cantos |

Estes são os valores padrão. Copie para `tokens`, dentro de `theme`, só as linhas que quiser alterar:

```php
'tokens' => [
    'accent'         => ['#2456d6', '#8fb0ff'],
    'on-accent'      => ['#ffffff', '#0c0f18'],
    'accent-subtle'  => 'color-mix(in srgb, var(--accent) 9%, var(--bg))',
    'bg'             => ['#ffffff', 'color-mix(in oklab, var(--accent) 3%, #121317)'],
    'surface'        => ['color-mix(in oklab, var(--accent) 1.2%, #f8f9fb)', 'color-mix(in oklab, var(--accent) 2.5%, #0b0c0f)'],
    'surface-raised' => ['#ffffff', 'color-mix(in oklab, var(--accent) 4%, #17191e)'],
    'surface-hover'  => ['color-mix(in oklab, var(--accent) 2%, #f1f2f5)', 'color-mix(in oklab, var(--accent) 5%, #1c1e24)'],
    'text'           => ['#14161c', '#f1f2f6'],
    'body'           => ['#343843', '#ced1da'],
    'muted'          => ['#585d6b', '#a3a8b6'],
    'border'         => ['color-mix(in oklab, var(--accent) 4%, #e3e5ea)', 'color-mix(in oklab, var(--accent) 6%, #25272e)'],
    'border-strong'  => ['#83879a', '#737889'],
    'code-bg'        => ['color-mix(in oklab, var(--accent) 1%, #f8f9fb)', 'color-mix(in oklab, var(--accent) 2.5%, #0c0d10)'],
    'code-keyword'   => ['#a5308f', '#e39bd5'],
    'code-string'    => ['#1d6f42', '#8dd0a6'],
    'code-number'    => ['#96500b', '#e8b384'],
    'code-name'      => ['#2456d6', '#9dbaff'],
    'code-comment'   => ['#66666f', '#8f9099'],
    'note'           => ['#4c5a75', '#a9b6d0'],
    'tip'            => ['#1d7a4c', '#7ccf9f'],
    'important'      => ['#2456d6', '#8fb0ff'],
    'warning'        => ['#a16207', '#e6b450'],
    'caution'        => ['#c0322b', '#ff8f86'],
    'font'           => "'Geist', system-ui, 'Segoe UI', sans-serif",
    'font-heading'   => 'var(--font)',
    'font-mono'      => "'JetBrains Mono', Consolas, monospace",
    'sidebar-w'      => '272px',
    'toc-w'          => '212px',
    'content-max'    => '880px',
    'topbar-h'       => '60px',
    'radius'         => '8px',
],
```

As cores de fundo e as linhas levam um toque da cor principal. Se preferir um cinza neutro, defina cores fixas para esses tokens.
