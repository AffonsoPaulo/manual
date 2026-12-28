---
description: Troque o /manual por outro caminho ou domínio e guarde os arquivos onde preferir.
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

## Usar um domínio próprio

Para abrir o manual em um endereço só dele, como `ajuda.example.com`, informe o domínio no `.env`:

```env
MANUAL_DOMAIN=ajuda.example.com
```

O `route_prefix` continua valendo. Deixe-o vazio para que o manual abra na raiz do domínio:

| `route_prefix` | `domain` | URL da página |
|---|---|---|
| `'manual'` | `null` | `example.com/manual/notas` |
| `''` | `'ajuda.example.com'` | `ajuda.example.com/notas` |
| `'manual'` | `'ajuda.example.com'` | `ajuda.example.com/manual/notas` |

O domínio precisa apontar para a mesma aplicação, tanto no DNS quanto no servidor web, e ter um certificado `https`. O manual deixa de abrir nos outros domínios, sem redirecionar quem usa a URL antiga.

Os links para as telas da aplicação, inclusive os de `links`, passam a usar o `APP_URL`. Confira se ele tem a URL real do sistema.

### Manter o login entre os domínios

Se o manual [exige login](access.md), compartilhe a sessão com o sistema. No `.env`, informe o domínio principal com um ponto na frente:

```env
SESSION_DOMAIN=.example.com
```

Com o prefixo vazio, a tela de login também precisa ser aberta no domínio do sistema, porque no do manual só existem páginas do manual. Em `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->redirectGuestsTo(fn () => config('app.url') . '/login');
})
```

Depois do login, a pessoa volta para a página que tentou abrir.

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
