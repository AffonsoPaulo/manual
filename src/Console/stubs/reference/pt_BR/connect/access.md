---
title: Quem pode ler
description: Deixe o manual aberto, só para quem tem conta ou só para um grupo.
order: 1
key: connect.access
---

# Quem pode ler

O manual começa aberto: qualquer pessoa que chegue ao endereço pode ler. Isso é bom para uma central de ajuda pública e ruim para um manual interno. Decida antes de publicar.

O acesso é controlado pelos middleware da aplicação, os mesmos que você usa nas rotas, na chave `middleware` de `config/manual.php`.

## Só para quem tem conta

Acrescente `auth`:

```php
'middleware' => ['web', 'auth'],
```

Abra o manual em uma janela anônima. Em vez da página, você vai para a tela de login da aplicação. Mantenha o `web` em primeiro lugar, porque é ele que reconhece a sessão da pessoa.

## Só para um grupo

Se nem todos os usuários podem ler, crie uma permissão, no método `boot` de `app/Providers/AppServiceProvider.php`:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('read-manual', fn (User $user) => $user->is_admin);
}
```

E exija essa permissão no manual:

```php
'middleware' => ['web', 'auth', 'can:read-manual'],
```

Quem tem conta, mas não a permissão, recebe um erro 403. Qualquer outro middleware da aplicação funciona do mesmo jeito.

## O que fica protegido

As páginas, as imagens e o índice da busca seguem a mesma regra, então nenhum deles revela o conteúdo a quem não pode ler.

Os arquivos de estilo e de script do pacote continuam públicos. Eles não têm nada do seu manual.

> [!CAUTION]
> A regra vale para o manual inteiro. Usar [`hidden`](../write/page-settings.md#esconder-uma-página) em uma página só a tira do menu e da busca, e não impede ninguém de abrir.
