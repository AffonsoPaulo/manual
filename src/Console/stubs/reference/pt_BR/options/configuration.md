---
description: Todas as chaves de config/manual.php, com os valores aceitos e links para as explicações.
order: 1
icon: settings
---

# Configuração

O manual funciona sem nenhuma configuração. Quando quiser mudar algo, crie o arquivo, altere a chave e recarregue a página.

## Criar o arquivo de configuração

```bash
php artisan vendor:publish --tag=manual-config
```

O comando cria o `config/manual.php` com todas as chaves e uma explicação de cada uma. Você pode apagar as que não for alterar, inclusive dentro de grupos como `theme`. Este, por exemplo, é um arquivo completo e válido:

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

As chaves omitidas usam o valor padrão, inclusive as que forem criadas em versões futuras.

[!NOTE]
Se a aplicação usa `config:cache` e `route:cache`, rode os dois comandos novamente depois de cada alteração.
[/NOTE]

Nas tabelas a seguir, o ponto separa o grupo da chave: `theme.logo` é a chave `logo` dentro de `theme`, como no exemplo acima. A última coluna leva à explicação de cada opção.

## Conteúdo e acesso

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `source_path` | Caminho | `'docs/manual'` | [Pasta dos arquivos](../connect/location.md#pasta-dos-arquivos) |
| `route_prefix` | Texto ou `''` | `'manual'` | [URL do manual](../connect/location.md#url-do-manual) |
| `domain` | Domínio ou `null` | `MANUAL_DOMAIN` | [Domínio próprio](../connect/location.md#usar-um-domínio-próprio). `null` abre em todos os da aplicação |
| `middleware` | Lista de middlewares | `['web']` | [Controle de acesso](../connect/access.md) |

## Interface

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `site_title` | Texto | `APP_NAME` | [Nome do manual](../style/appearance.md#nome-do-manual) |
| `site_short_title` | Texto ou `null` | `null` | [Sigla ou nome curto](../style/appearance.md#nome-do-manual) |
| `header` | `'split'` ou `'bar'` | `'split'` | [Cabeçalho](../style/layout.md#cabeçalho) |
| `layout` | `'wide'` ou `'centered'` | `'wide'` | [Largura da página](../style/layout.md#largura-da-página) |
| `links` | `'Texto' => 'URL'` | `[]` | [Links abaixo do menu](../connect/links.md#links-do-manual-para-o-sistema) |
| `social` | `'rede' => 'URL'` ou `['label' => …, 'icon' => …, 'url' => …]` | `[]` | [Redes sociais](../style/layout.md#redes-sociais) |
| `social_position` | `'end'` ou `'search'` | `'end'` | [Posição das redes sociais](../style/layout.md#redes-sociais) |
| `page_actions` | Lista com `'markdown'`, `'link'` e `'edit'` | Os três | [Botões da página](../style/layout.md#botões-da-página) |
| `video_controls` | Lista com `'skip'`, `'volume'`, `'subtitles'`, `'speed'`, `'download'`, `'pip'` e `'fullscreen'` | Todos | [Controles do vídeo](../write/images.md#controles-do-vídeo) |
| `edit_url` | URL com `{path}` ou `null` | `MANUAL_EDIT_URL` | [Botão "Editar esta página"](../connect/links.md#botão-editar-esta-página) |
| `editor` | Nome de um editor, endereço com `{file}` e `{line}` ou `null` | `MANUAL_EDITOR` | [Abrir um aviso no editor](commands.md#abrir-um-aviso-no-editor) |
| `view` | Nome de uma view | `'manual::page'` | [View das páginas](../style/screens.md#usar-uma-view-própria) |

## Idiomas

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `locale` | `'en'`, `'pt_BR'`, o código de outra tradução ou `null` | `MANUAL_LOCALE` | [Idioma da interface](../style/texts.md#definir-o-idioma). `null` usa o da aplicação |
| `languages` | `['pt_BR', 'es']` ou `['pt_BR' => 'Português', 'es' => 'Español']` | `[]` | [Idiomas das páginas](../organize/languages.md). Deixe vazio se houver um só |
| `language_switcher` | `true` ou `false` | `true` | [Seletor de idioma](../organize/languages.md#usar-o-seletor-de-idioma-da-aplicação) |

## Aparência

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `theme.mode` | `'auto'`, `'light'` ou `'dark'` | `'auto'` | [Tema inicial](../style/appearance.md#tema-claro-e-escuro). `'auto'` segue o sistema operacional |
| `theme.toggle` | `true` ou `false` | `true` | [Botão de tema](../style/appearance.md#tema-claro-e-escuro) |
| `theme.logo` | `'@media/logo.svg'`, caminho dentro de `public/`, URL ou `null` | `null` | [Logo](../style/appearance.md#logo). `null` usa o símbolo padrão |
| `theme.favicon` | Como em `theme.logo`, ou uma lista com uma imagem para cada lugar | `null` | [Favicon](../style/appearance.md#favicon). `null` usa o da aplicação |
| `theme.colors` | `'nome' => 'cor'` ou `'nome' => ['claro', 'escuro']` | `[]` | [Cores com nome](../style/appearance.md#cores-com-nome) para as seções |
| `theme.tokens` | `'token' => 'valor'` ou `'token' => ['claro', 'escuro']` | `[]` | [Cores, fontes e medidas](../style/appearance.md#tokens) |
| `section_colors` | `true` ou `false` | `true` | [Cores por seção](../organize/sections.md#ícone-e-cor-da-seção) |
| `code_overflow` | `'scroll'`, `'wrap'` ou `'wide'` | `'scroll'` | [Códigos mais largos que a página](../style/layout.md#conteúdo-mais-largo-que-a-página) |
| `table_overflow` | `'scroll'` ou `'wide'` | `'scroll'` | [Tabelas mais largas que a página](../style/layout.md#conteúdo-mais-largo-que-a-página) |
| `animations` | `true` ou `false` | `true` | [Animações](../style/layout.md#animações) |
| `assets.enabled` | `true` ou `false` | `true` | [Estilos e scripts do pacote](../style/css-and-scripts.md#usar-só-o-seu-css) |
| `assets.css` | Lista de caminhos dentro de `public/` ou URLs | `[]` | [Seus estilos](../style/css-and-scripts.md#adicionar-um-arquivo-css) |
| `assets.js` | Lista de caminhos dentro de `public/` ou URLs | `[]` | [Seus scripts](../style/css-and-scripts.md#adicionar-um-script) |

## Busca

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `search.enabled` | `true` ou `false` | `true` | [Ativar ou desativar a busca](../connect/search.md#alterar-a-url-ou-desativar-a-busca) |
| `search.endpoint` | Texto | `'_manual/search.json'` | [URL do arquivo de busca](../connect/search.md#alterar-a-url-ou-desativar-a-busca) |

## Imagens e vídeos

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `media.enabled` | `true` ou `false` | `true` | Servir as imagens e os vídeos do manual |
| `media.path` | Caminho dentro de `source_path` | `'_media'` | Pasta das imagens e dos vídeos |
| `media.extensions` | Lista de extensões de imagem e de vídeo | `jpg`, `jpeg`, `png`, `gif`, `webp`, `avif`, `svg`, `ico`, `mp4`, `webm`, `ogv`, `mov` e `m4v` | [Formatos aceitos](../write/images.md#formatos-aceitos) |

Por exemplo, para guardar as imagens em uma pasta chamada `telas` e aceitar só dois formatos:

```php
'media' => [
    'path' => 'telas',
    'extensions' => ['png', 'webp'],
],
```

Nas páginas, nada muda: `@media/` passa a apontar para a nova pasta.

Se todas as suas imagens e vídeos ficam em outro site, você pode desativar esse recurso. Com isso, `@media/` deixa de funcionar:

```php
'media' => [
    'enabled' => false,
],
```

## Arquivos

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `files.enabled` | `true` ou `false` | `true` | Servir os [arquivos para baixar](../write/files.md) |
| `files.path` | Caminho dentro de `source_path` | `'_files'` | Pasta dos arquivos |

## Markdown

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `markdown.extensions` | Lista de classes | `[]` | [Adicionar extensões do Markdown](#adicionar-extensões-do-markdown) |
| `markdown.options` | Opções do league/commonmark | `[]` | [Permitir HTML](#permitir-html-nas-páginas) e outros ajustes |

### Adicionar extensões do Markdown

O pacote usa o [league/commonmark](https://commonmark.thephpleague.com/), que oferece extensões para notas de rodapé, listas de definição e outros recursos. Para usar uma delas, informe a classe. Este exemplo ativa as notas de rodapé:

```php
'markdown' => [
    'extensions' => [
        League\CommonMark\Extension\Footnote\FootnoteExtension::class,
    ],
],
```

A partir daí, você pode escrever em qualquer página:

```md
O prazo é de 24 horas[^1].

[^1]: Contadas a partir da emissão.
```

### Permitir HTML nas páginas

Por padrão, o HTML escrito nas páginas é removido. Para mudar isso, use a opção `html_input`:

```php
'markdown' => [
    'options' => [
        'html_input' => 'allow',
    ],
],
```

Com `'allow'`, o HTML é mantido, exceto algumas tags, como `<script>`, `<style>` e `<iframe>`, que aparecem como texto. Com `'escape'`, as tags aparecem como texto. Com `'strip'`, que é o padrão, são removidas.

[!CAUTION]
Com `'allow'`, quem edita os arquivos ainda pode executar scripts no navegador dos leitores, por atributos como `onclick`. Use apenas se você confia em todos que editam o manual.
[/CAUTION]

O pacote também define um valor seguro para outras duas opções. `allow_unsafe_links` é `false` e remove links como `javascript:`. `max_nesting_level` é `100` e limita quantas listas e citações podem ficar umas dentro das outras. As demais opções estão na [documentação do league/commonmark](https://commonmark.thephpleague.com/2.x/configuration/).

## Cache

| Chave | Valores aceitos | Padrão | Para que serve |
|---|---|---|---|
| `cache_store` | Nome de um store de `config/cache.php` ou `null` | `MANUAL_CACHE_STORE` | [Onde guardar o cache](../publish/cache.md#aplicações-com-mais-de-um-servidor). `null` usa o padrão da aplicação |
| `cache_ttl` | Segundos, `null` ou `0` | `3600` | [Tempo de duração](../publish/cache.md#tempo-de-duração). `null` remove o prazo e `0` desativa o cache |

## Variáveis de ambiente

Estas opções podem ser definidas no `.env`, sem criar o arquivo de configuração:

```env
APP_NAME="Sistema de cobrança"
MANUAL_LOCALE=pt_BR
MANUAL_DOMAIN=ajuda.example.com
MANUAL_EDIT_URL=https://github.com/sua-empresa/sistema/edit/main/docs/manual/{path}
MANUAL_EDITOR=phpstorm
MANUAL_CACHE_STORE=redis
```
