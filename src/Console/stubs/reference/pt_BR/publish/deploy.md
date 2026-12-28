---
title: Publicar
description: O que conferir antes, o que rodar em cada deploy e como evitar que um erro chegue ao ar.
order: 1
key: publish.deploy
---

# Publicar

O manual vai ao ar junto com a aplicação, porque os arquivos fazem parte do código. Falta só um comando no seu deploy.

## Antes da primeira vez

Confira três coisas:

1. **Quem pode ler.** O manual é público por padrão. Se não deve ser, [restrinja o acesso](../connect/access.md).
2. **O endereço da aplicação.** No `.env` de produção, `APP_URL` precisa ter o endereço de verdade, com `https`.
3. **O modo de desenvolvimento.** Com `APP_DEBUG=false`, os visitantes não veem avisos de links quebrados nem detalhes de erros.

## Em cada deploy

Acrescente `manual:build` ao fim do seu script, depois dos comandos de cache do Laravel:

```bash
php artisan config:cache
php artisan route:cache
php artisan manual:build
```

Ele confere todas as páginas e as deixa prontas, para que ninguém espere na primeira visita. Se uma página tiver um erro, o comando termina com falha, e a maioria das ferramentas de deploy para ali:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

Links quebrados e imagens que faltam aparecem como avisos e não interrompem o deploy. Veja [tudo o que ele confere](../options/commands.md#conferir-o-manual).

## Descobrir o erro antes do deploy

É melhor saber de um problema no pull request. Inclua o manual nos testes da aplicação:

```php
public function test_the_manual_has_no_errors(): void
{
    $this->artisan('manual:build')
        ->doesntExpectOutputToContain('Broken link')
        ->assertSuccessful();
}
```

Com a segunda linha, o teste também falha quando alguém deixa um link quebrado.

## Deixar o servidor web entregar os estilos

Os estilos, os scripts e as letras são servidos pelo pacote, e você não precisa publicar nada. Se quiser que o Nginx ou o Apache os entregue sem passar pelo PHP, o que é um pouco mais rápido, publique-os em cada deploy:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

> [!WARNING]
> Com `--force`, as mudanças que você tiver feito nesses arquivos são perdidas. Se você [trocou algum](../style/css-and-scripts.md#trocar-um-arquivo-do-pacote), não use esta opção.
