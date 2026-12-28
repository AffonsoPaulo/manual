---
title: Integração
description: Restrinja quem pode ler, mude o endereço e ligue o manual à aplicação.
order: 4
key: customizing.integration
---

# Integração

## Restringir o acesso

O manual é público por padrão. `middleware` vale para as páginas, as imagens e a busca:

```php
'middleware' => ['web', 'auth'],
```

Qualquer middleware da aplicação funciona, por exemplo para abrir o manual só para um perfil:

```php
'middleware' => ['web', 'auth', 'role:editor'],
```

Os estilos e scripts do pacote continuam públicos. Eles não têm conteúdo do manual.

## Trocar o prefixo

```php
'route_prefix' => 'ajuda',  // /ajuda, /ajuda/notas...
'route_prefix' => '',       // o manual é a página inicial do site
```

Com o prefixo vazio, as rotas da sua aplicação vêm primeiro, e o manual recebe o que sobra. Endereços desconhecidos mostram a página 404 da aplicação, e `Route::fallback()` deixa de ser chamada.

Se você usa `route:cache`, rode de novo depois de mudar o prefixo.

## Criar links para o manual

Use a rota `manual.document` com o endereço da página dentro do manual, ou sem ele para a página inicial:

```blade
<a href="{{ route('manual.document') }}">Manual</a>
<a href="{{ route('manual.document', 'notas/emitir-uma-nota') }}">Precisa de ajuda?</a>
```

## Criar links de volta para a aplicação

`links` aparecem abaixo do menu, em todas as páginas:

```php
'links' => ['Voltar ao sistema' => '/dashboard'],
```

Dentro do texto, use [`route()`](../writing/links.md#para-uma-tela-do-sistema).

## Deixar as pessoas sugerirem mudanças

`edit_url` acrescenta um link "Editar esta página", que abre o arquivo no seu repositório:

```env
MANUAL_EDIT_URL=https://github.com/you/app/edit/main/docs/manual/{path}
```

## Guardar os arquivos em outro lugar

`source_path` aceita uma pasta da aplicação ou um caminho absoluto:

```php
'source_path' => 'content/ajuda',
'source_path' => storage_path('manual'),
```

## Content Security Policy

Se a aplicação usa o nonce de `Vite::useCspNonce()`, os scripts e o estilo embutido do manual também o recebem. Os arquivos de estilo vêm do mesmo domínio, então `style-src 'self'` os cobre.
