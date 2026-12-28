---
title: Endereço e pasta do manual
description: Troque /manual por outro endereço e guarde os arquivos onde preferir.
order: 2
key: connect.location
---

# Endereço e pasta do manual

## Escolher o endereço do manual

O manual abre em `/manual`. Para usar outro endereço, mude `route_prefix`:

```php
'route_prefix' => 'ajuda',
```

A página inicial agora é `/ajuda`, e as outras acompanham: `/ajuda/notas/emitir-uma-nota`. Os links entre as páginas e os criados com `route()` se ajustam sozinhos.

> [!NOTE]
> Se a aplicação usa `php artisan route:cache`, rode o comando de novo depois dessa mudança.

## Usar o manual como o site inteiro

Se a aplicação existe só para mostrar a documentação, deixe o prefixo vazio:

```php
'route_prefix' => '',
```

O manual passa a abrir em `/`. As rotas da sua aplicação continuam valendo primeiro, e o manual fica com o que sobra. Por isso, apague a rota `/` que vem em `routes/web.php` em uma aplicação nova.

Um endereço que não é de nenhuma página mostra o erro 404 da aplicação. Uma rota criada com `Route::fallback()` deixa de ser chamada.

## Guardar os arquivos em outra pasta

Os arquivos ficam em `docs/manual`. Para mudar, escreva em `source_path` uma pasta da aplicação:

```php
'source_path' => 'content/ajuda',
```

Ou um caminho completo, se os arquivos estão fora dela ou são enviados por outro sistema:

```php
'source_path' => storage_path('manual'),
```

Mova os arquivos que você já tem para a pasta nova. Os comandos `manual:init` e `manual:make` passam a criar as páginas ali.
