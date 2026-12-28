---
title: Cache
description: Por que as páginas nunca ficam desatualizadas e quando vale a pena mudar algo.
order: 2
key: publish.cache
---

# Cache

Transformar Markdown em uma página leva um pouco de tempo, então o pacote faz isso uma vez e guarda o resultado. Você não precisa cuidar disso: ao salvar, criar ou apagar um arquivo, a próxima visita já vê a mudança.

Isso funciona porque o pacote compara o nome, o tamanho e a data de alteração dos arquivos. Se algo mudou, ele refaz as páginas.

O resultado não depende do domínio, então o que o `manual:build` prepara vale para todos os domínios da aplicação. Ele depende de o endereço ser `http` ou `https`, e por isso o `APP_URL` precisa estar certo.

O padrão serve para a maioria das aplicações. As próximas partes são para os outros casos.

## Se a aplicação roda em mais de um servidor

Use um cache que todos os servidores enxergam, como o Redis. Assim, cada página é preparada uma vez só:

```env
MANUAL_CACHE_STORE=redis
```

O valor é o nome de um store de `config/cache.php`. Sem ele, o manual usa o cache padrão da aplicação.

## Se você quer um cache só para o manual

Crie um store em `config/cache.php`:

```php
'stores' => [
    'manual' => [
        'driver' => 'redis',
        'connection' => 'default',
        'prefix' => 'manual_',
    ],
],
```

E defina `MANUAL_CACHE_STORE=manual`.

## Se as páginas quase nunca mudam

Uma página guardada vale por uma hora e depois é refeita, mesmo sem mudança. Para guardar sem prazo, mude `cache_ttl` em `config/manual.php`:

```php
'cache_ttl' => null,
```

O que é de versões antigas deixa de sair sozinho, então limpe no deploy, antes de preparar as páginas:

```bash
php artisan manual:clear
php artisan manual:build
```

Um número define o prazo em segundos: `86400` é um dia. Com `0`, nada é guardado, o que raramente é útil.

## Quando limpar

As mudanças nos arquivos nunca precisam de limpeza. Rode `manual:clear` quando mudar algo que o pacote não consegue ver, como o código de uma [extensão de Markdown](../options/configuration.md#incluir-recursos-ao-markdown) sua. Ele apaga só o que é do manual e não toca no resto do cache da aplicação.
