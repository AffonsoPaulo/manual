---
title: Configuração
description: Cada chave de config/manual.php, com os valores que aceita e onde aprender a usá-la.
order: 1
key: options.configuration
---

# Configuração

O manual funciona sem nenhuma configuração. Quando quiser mudar algo, crie o arquivo, mude a chave e recarregue a página.

## Criar o arquivo de configuração

```bash
php artisan vendor:publish --tag=manual-config
```

O comando cria `config/manual.php` com todas as chaves e uma explicação de cada uma. Você pode apagar as que não mudar, também dentro de grupos como `theme`. Este é um arquivo completo e válido:

```php
<?php

return [
    'site_title' => 'Central de ajuda',
    'middleware' => ['web', 'auth'],
    'theme' => [
        'logo' => 'img/logo.svg',
    ],
];
```

As chaves que faltam usam o valor padrão, inclusive as que forem criadas em versões futuras.

> [!NOTE]
> Se a aplicação usa `config:cache` e `route:cache`, rode os dois comandos de novo depois de cada mudança.

Nas tabelas abaixo, o nome de cada grupo vem antes do ponto: `theme.logo` é a chave `logo` dentro de `theme`, como no exemplo. A última coluna leva à página que ensina a usar a opção.

## Conteúdo e acesso

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `source_path` | Caminho | `'docs/manual'` | [Pasta dos arquivos](../connect/location.md#guardar-os-arquivos-em-outra-pasta) |
| `route_prefix` | Texto, ou `''` | `'manual'` | [Endereço do manual](../connect/location.md#escolher-o-endereço-do-manual) |
| `middleware` | Lista de middleware | `['web']` | [Quem pode ler](../connect/access.md) |

## Interface

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `site_title` | Texto | `APP_NAME` | [Nome do manual](../style/appearance.md#mostrar-o-seu-nome) |
| `site_short_title` | Texto ou `null` | `null` | [Sigla ou nome curto](../style/appearance.md#mostrar-o-seu-nome) |
| `links` | `'Texto' => 'endereço'` | `[]` | [Links abaixo do menu](../connect/links.md#voltar-do-manual-para-o-sistema) |
| `edit_url` | Endereço com `{path}`, ou `null` | `MANUAL_EDIT_URL` | [Link "Editar esta página"](../connect/links.md#deixar-as-pessoas-sugerirem-correções) |
| `view` | Nome de uma view | `'manual::page'` | [View das páginas](../style/screens.md#usar-a-sua-própria-view-nas-páginas) |

## Idiomas

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, o código de outra tradução ou `null` | `MANUAL_LOCALE` | [Idioma da interface](../style/texts.md#escolher-o-idioma). `null` segue a aplicação |
| `languages` | `['pt_BR', 'es']` ou `['pt_BR' => 'Português', 'es' => 'Español']` | `[]` | [Idiomas das páginas](../organize/languages.md). Vazio para um só |
| `language_switcher` | `true` ou `false` | `true` | [Menu de idiomas](../organize/languages.md#usar-o-menu-de-idiomas-da-sua-aplicação) |

## Aparência

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` ou `'dark'` | `'auto'` | [Tema inicial](../style/appearance.md#escolher-entre-claro-e-escuro). `'auto'` segue o sistema da pessoa |
| `theme.toggle` | `true` ou `false` | `true` | [Botão de tema](../style/appearance.md#escolher-entre-claro-e-escuro) |
| `theme.logo` | Caminho dentro de `public/`, endereço ou `null` | `null` | [Logo](../style/appearance.md#usar-o-seu-logo). `null` usa o símbolo padrão |
| `theme.colors` | `'nome' => 'cor'` ou `'nome' => ['claro', 'escuro']` | `[]` | Cores com nome para as seções |
| `theme.tokens` | `'token' => 'valor'` ou `'token' => ['claro', 'escuro']` | `[]` | [Cores, letras e medidas](../style/appearance.md#tokens) |
| `section_colors` | `true` ou `false` | `true` | Cor de cada seção, definida com `color` no `index.md` dela |
| `assets.enabled` | `true` ou `false` | `true` | [Estilos e scripts do pacote](../style/css-and-scripts.md#começar-do-zero) |
| `assets.css` | Lista de caminhos dentro de `public/` ou endereços | `[]` | [Seus estilos](../style/css-and-scripts.md#incluir-um-arquivo-css) |
| `assets.js` | Lista de caminhos dentro de `public/` ou endereços | `[]` | [Seus scripts](../style/css-and-scripts.md#incluir-um-script) |

## Busca

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `search.enabled` | `true` ou `false` | `true` | [Ligar ou desligar a busca](../connect/search.md#mudar-o-endereço-ou-desligar) |
| `search.endpoint` | Texto | `'_manual/search.json'` | [Endereço do arquivo de busca](../connect/search.md#mudar-o-endereço-ou-desligar) |

## Imagens

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `images.enabled` | `true` ou `false` | `true` | Servir as imagens do manual |
| `images.path` | Caminho dentro de `source_path` | `'_images'` | Pasta das imagens |
| `images.extensions` | Lista de extensões de imagem | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico` | [Arquivos aceitos](../write/images.md#quais-arquivos-funcionam) |

Por exemplo, para guardar as imagens em uma pasta chamada `telas` e aceitar só dois tipos:

```php
'images' => [
    'path' => 'telas',
    'extensions' => ['png', 'webp'],
],
```

Nas páginas, `@image/` continua igual e passa a procurar na pasta nova.

Se as suas imagens estão todas em outro site, desligue essa parte do pacote. `@image/` deixa de funcionar:

```php
'images' => [
    'enabled' => false,
],
```

## Markdown

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `markdown.extensions` | Lista de classes | `[]` | [Incluir recursos ao Markdown](#incluir-recursos-ao-markdown) |
| `markdown.options` | Opções do league/commonmark | `[]` | [Permitir HTML](#permitir-html-nas-páginas) e outros ajustes |

### Incluir recursos ao Markdown

O pacote usa o [league/commonmark](https://commonmark.thephpleague.com/), que tem extensões para notas de rodapé, listas de definição e outros recursos. Para usar uma, inclua a classe. Este exemplo liga as notas de rodapé:

```php
'markdown' => [
    'extensions' => [
        League\CommonMark\Extension\Footnote\FootnoteExtension::class,
    ],
],
```

Agora você pode escrever em qualquer página:

```md
O prazo é de 24 horas[^1].

[^1]: Contadas a partir da emissão.
```

### Permitir HTML nas páginas

Por padrão, o HTML escrito em uma página é removido. A opção `html_input` muda isso:

```php
'markdown' => [
    'options' => [
        'html_input' => 'allow',
    ],
],
```

`'allow'` mantém o HTML, `'escape'` mostra as marcas como texto, e `'strip'`, o padrão, remove.

> [!CAUTION]
> Com `'allow'`, quem edita os arquivos pode executar scripts no navegador de quem lê. Use só se confia em todas essas pessoas.

Outras duas opções têm um valor seguro definido pelo pacote. `allow_unsafe_links` é `false` e remove links como `javascript:`. `max_nesting_level` é `100` e limita quantas listas e citações podem ficar umas dentro das outras. As demais estão na [documentação do league/commonmark](https://commonmark.thephpleague.com/2.x/configuration/).

## Guardar as páginas prontas

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `cache_store` | Nome de um store de `config/cache.php`, ou `null` | `MANUAL_CACHE_STORE` | [Onde guardar](../publish/cache.md#se-a-aplicação-roda-em-mais-de-um-servidor). `null` usa o padrão da aplicação |
| `cache_ttl` | Segundos, `null` ou `0` | `3600` | [Por quanto tempo](../publish/cache.md#se-as-páginas-quase-nunca-mudam). `null` é sem prazo, e `0` desliga |

## Variáveis de ambiente

Estas quatro podem ser definidas no `.env`, sem criar o arquivo de configuração:

```env
APP_NAME="Sistema de cobrança"
MANUAL_LOCALE=pt_BR
MANUAL_EDIT_URL=https://github.com/sua-empresa/sistema/edit/main/docs/manual/{path}
MANUAL_CACHE_STORE=redis
```
