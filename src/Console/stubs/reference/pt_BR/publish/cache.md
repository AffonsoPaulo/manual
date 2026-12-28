---
description: Quando limpar o cache e como ajustá-lo à sua aplicação.
order: 2
icon: database-zap
---

# Cache

O manual guarda as páginas prontas em cache para abrir mais rápido. Você não precisa se preocupar com isso: ao salvar, criar ou apagar um arquivo, o próximo acesso já mostra a versão nova.

O padrão atende à maioria das aplicações, e esta página trata das exceções.

## Aplicações com mais de um servidor

Use um cache compartilhado entre os servidores, como o Redis:

```env
MANUAL_CACHE_STORE=redis
```

O valor é o nome de um store definido em `config/cache.php`. Sem essa linha, o manual usa o cache padrão da aplicação.

## Cache exclusivo para o manual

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

Depois, defina `MANUAL_CACHE_STORE=manual`.

## Tempo de duração

Cada página fica uma hora em cache. Se o conteúdo quase nunca muda, você pode remover esse prazo em `config/manual.php`:

```php
'cache_ttl' => null,
```

Sem prazo, as versões antigas não são removidas automaticamente. Por isso, limpe o cache no deploy antes de gerar as páginas:

```bash
php artisan manual:clear
php artisan manual:build
```

Para definir outro prazo, informe o valor em segundos: `86400` equivale a um dia. Com `0`, nada é guardado em cache, o que raramente é uma boa ideia.

## Quando limpar o cache

Mudanças nos arquivos do manual nunca exigem limpeza. Rode `manual:clear` quando alterar algo que o pacote não tem como detectar, como o código de uma [extensão do Markdown](../options/configuration.md#adicionar-extensões-do-markdown) ou a view de um [bloco](../write/blocks.md#criar-um-bloco). O comando limpa só o que é do manual, sem afetar o restante do cache da aplicação.
