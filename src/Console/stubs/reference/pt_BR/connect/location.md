---
description: Troque o /manual por outro caminho e guarde os arquivos onde preferir.
order: 2
icon: map-pin
---

# URL e pasta do manual

## URL do manual

Por padrão, o manual abre em `/manual`. Para usar outro caminho, altere `route_prefix`:

```php
'route_prefix' => 'ajuda',
```

A página inicial passa a ser `/ajuda`, e as demais acompanham: `/ajuda/notas/emitir-uma-nota`. Os links entre as páginas e os criados com `route()` se ajustam sozinhos.

[!NOTE]
Se a aplicação usa `config:cache` e `route:cache`, rode os dois de novo depois dessa alteração, nessa ordem.
[/NOTE]

## Usar o manual na raiz do site

Se a aplicação existe apenas para exibir a documentação, deixe o prefixo vazio:

```php
'route_prefix' => '',
```

O manual passa a abrir em `/`. As rotas da aplicação continuam tendo prioridade, e o manual responde pelas demais. Por isso, em um projeto novo, remova a rota `/` que vem em `routes/web.php`.

URLs que não correspondem a nenhuma página mostram o erro 404 da aplicação. Nesse modo, rotas definidas com `Route::fallback()` deixam de ser chamadas.

## Pasta dos arquivos

Os arquivos ficam em `docs/manual`. Para usar outra pasta do projeto, altere `source_path`:

```php
'source_path' => 'content/ajuda',
```

Se os arquivos ficam fora do projeto ou são enviados por outro sistema, informe o caminho completo:

```php
'source_path' => storage_path('manual'),
```

Mova os arquivos existentes para a nova pasta. A partir daí, `manual:init` e `manual:make` criam as páginas nela.
