---
description: Entenda por que as páginas estão sempre atualizadas e quando vale a pena mudar o padrão.
order: 2
icon: database-zap
---

# Cache

Converter Markdown em HTML leva algum tempo, então o pacote converte cada página uma vez e guarda o resultado em cache. Você não precisa se preocupar com ele: ao salvar, criar ou apagar um arquivo, o próximo acesso já mostra a versão nova.

Para saber se algo mudou, o pacote compara o nome, o tamanho e a data de modificação dos arquivos.

O cache não depende do domínio, então o que o `manual:build` gera serve para todos os domínios da aplicação. Mas ele diferencia `http` de `https`, e por isso é importante que o `APP_URL` esteja correto.

O padrão atende à maioria das aplicações. O restante desta página trata das exceções.

## Aplicações com mais de um servidor

Use um cache compartilhado entre os servidores, como o Redis. Se todos tiverem cópias idênticas dos arquivos, com o mesmo caminho e a mesma data de modificação, cada página é processada uma única vez:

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

Cada página fica uma hora em cache e depois é processada de novo, mesmo que não tenha mudado. Se o conteúdo quase nunca muda, você pode remover esse prazo em `config/manual.php`:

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
