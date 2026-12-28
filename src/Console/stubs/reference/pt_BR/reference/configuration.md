---
title: Configuração
description: Todas as chaves de config/manual.php.
order: 1
key: reference.configuration
---

# Configuração

```bash
php artisan vendor:publish --tag=manual-config
```

O comando cria `config/manual.php`. Toda chave tem um padrão, também dentro de grupos como `theme`, então mantenha só as que você mudar.

## Conteúdo e endereço

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `source_path` | Caminho | `'docs/manual'` | Pasta com os arquivos Markdown, a partir da aplicação ou absoluta |
| `route_prefix` | Texto, ou `''` | `'manual'` | Base dos endereços. `''` serve o manual [na raiz](../customizing/integration.md#trocar-o-prefixo) |
| `middleware` | Lista de middleware | `['web']` | Vale para páginas, imagens e busca. Inclua `'auth'` para [restringir o acesso](../customizing/integration.md#restringir-o-acesso) |

## Interface

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `site_title` | Texto | `APP_NAME` | Título na barra lateral e na aba do navegador |
| `site_short_title` | Texto ou `null` | `null` | Sigla ou nome curto no lugar de um [título longo](../customizing/appearance.md#nome-longo) |
| `links` | `'Texto' => 'endereço ou caminho'` | `[]` | Links abaixo do menu |
| `edit_url` | Endereço com `{path}`, ou `null` | `MANUAL_EDIT_URL` | Link "Editar esta página". `{path}` é o caminho do arquivo dentro de `source_path`, com a pasta do idioma quando há vários |
| `view` | Nome de uma view | `'manual::page'` | View Blade das páginas. As [views](../customizing/views.md) publicadas não precisam dela |

## Idiomas

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, outra [tradução](../customizing/texts.md#incluir-um-idioma) ou `null` | `MANUAL_LOCALE` | Idioma da interface. `null` segue a aplicação. Com vários `languages`, é o idioma inicial dos leitores |
| `languages` | `['pt_BR', 'es']` ou `['pt_BR' => 'Português', 'es' => 'Español']` | `[]` | [Idiomas das páginas](../writing/languages.md). Vazio para um só |
| `language_switcher` | `true` ou `false` | `true` | `true` deixa os leitores escolherem entre os `languages`. `false` segue só a aplicação |

## Tema e arquivos

Veja exemplos em [Aparência](../customizing/appearance.md).

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` ou `'dark'` | `'auto'` | Tema inicial dos leitores. `'auto'` segue o sistema deles |
| `theme.toggle` | `true` ou `false` | `true` | Botão para trocar entre claro e escuro |
| `theme.logo` | Caminho, endereço ou `null` | `null` | Logo, dentro de `public/` ou de outro endereço. `null` usa o símbolo padrão |
| `theme.tokens` | `'token' => 'valor'` ou `'token' => ['claro', 'escuro']` | `[]` | Cores, letras e medidas. Veja [todos os tokens](../customizing/appearance.md#tokens) |
| `assets.enabled` | `true` ou `false` | `true` | `false` tira todos os estilos e scripts do pacote |
| `assets.css` | Lista de caminhos ou endereços | `[]` | Estilos carregados depois dos do pacote |
| `assets.js` | Lista de caminhos ou endereços | `[]` | Scripts carregados depois dos do pacote |

## Busca

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `search.enabled` | `true` ou `false` | `true` | `false` tira a caixa de busca e o índice |
| `search.endpoint` | Texto | `'_manual/search.json'` | Endereço do [índice](search-index.md), depois do prefixo. Nenhuma página pode usá-lo |

## Imagens

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `images.enabled` | `true` ou `false` | `true` | `false` deixa de servir imagens, e `@image/` não é mais substituído |
| `images.path` | Caminho relativo | `'_images'` | Pasta das imagens dentro de `source_path` |
| `images.extensions` | Lista de extensões | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg` e `ico` | Arquivos que podem ser servidos. Precisam ser imagens |

## Markdown

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `markdown.extensions` | Lista de classes | `[]` | Extensões adicionais do [league/commonmark](https://commonmark.thephpleague.com/) |
| `markdown.options` | Opções do league/commonmark | `[]` | Somadas aos padrões seguros abaixo |

As opções mais importantes:

| Opção | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `html_input` | `'strip'`, `'escape'` ou `'allow'` | `'strip'` | Remove o HTML dos arquivos, mostra como texto ou mantém |
| `allow_unsafe_links` | `true` ou `false` | `false` | `true` mantém links como `javascript:` |
| `max_nesting_level` | Número inteiro | `100` | Limite de listas e citações umas dentro das outras |

As outras estão na [documentação do league/commonmark](https://commonmark.thephpleague.com/2.x/configuration/).

Por exemplo, para usar notas de rodapé:

```php
'markdown' => [
    'extensions' => [League\CommonMark\Extension\Footnote\FootnoteExtension::class],
    'options' => [],
],
```

> [!CAUTION]
> `'options' => ['html_input' => 'allow']` mantém o HTML dos arquivos. Quem os edita passa a poder executar scripts no navegador dos leitores.

## Cache

Veja em [Deploy e cache](../production/deploy.md) quando mudar.

| Chave | Valores aceitos | Padrão | Descrição |
|---|---|---|---|
| `cache_store` | Nome de um store de `config/cache.php`, ou `null` | `MANUAL_CACHE_STORE` | `null` usa o padrão da aplicação |
| `cache_ttl` | Segundos, `null` ou `0` | `3600` | `null` nunca expira, e `0` desliga o cache. As mudanças nos arquivos são notadas em todos os casos |
