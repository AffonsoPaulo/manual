---
title: Deploy e cache
description: O que rodar em cada deploy e por que as páginas nunca ficam desatualizadas.
order: 1
key: production.deploy
---

# Deploy e cache

## Em cada deploy

Defina `APP_URL` com o `https` de produção e rode, depois dos comandos que guardam a configuração e as rotas em cache:

```bash
php artisan manual:build
```

Ele prepara todas as páginas e interrompe o deploy quando uma página é inválida. Veja [o que ele confere](../reference/commands.md#manualbuild).

Nada mais é obrigatório: os estilos, os scripts e as letras são servidos pelo pacote. Para o servidor web entregar esses arquivos, o que é um pouco mais rápido, publique-os em cada deploy:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

## Como o cache funciona

O pacote guarda a lista de páginas e o HTML de cada uma. A chave do cache vem do caminho, do tamanho e da data de alteração dos arquivos, então basta salvar, incluir ou apagar um arquivo para a próxima visita ver a mudança. Você não precisa limpar nada enquanto escreve.

O cache não depende do domínio, então o que o `manual:build` prepara vale para todos os domínios da aplicação. Ele depende de ser `http` ou `https`, e por isso `APP_URL` importa.

## Ajustes

| Situação | Configuração |
|---|---|
| Mais de um servidor | Aponte `cache_store` para um cache compartilhado, como `redis` |
| Evitar que páginas sem mudança sejam preparadas de novo | `cache_ttl` como `null`, e `manual:clear` antes do `manual:build` no deploy, para remover o que é de versões antigas |
| Desligar o cache | `cache_ttl` como `0`. Raramente é preciso, porque as mudanças são sempre notadas |

Para separar o cache do manual do cache da aplicação, crie um store em `config/cache.php` e defina `MANUAL_CACHE_STORE=manual`:

```php
'stores' => [
    'manual' => [
        'driver' => 'redis',
        'connection' => 'default',
        'prefix' => 'manual_',
    ],
],
```
