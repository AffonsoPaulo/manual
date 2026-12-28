---
description: O que conferir antes de publicar, o que rodar em cada deploy e como evitar que erros cheguem à produção.
order: 1
icon: cloud-upload
---

# Deploy

O manual é publicado junto com a aplicação, já que os arquivos fazem parte do código. Só é preciso acrescentar um comando ao deploy.

## Antes do primeiro deploy

Confira três pontos:

1. **Acesso.** Por padrão, o manual é público. Se o seu não deve ser, [restrinja o acesso](../connect/access.md).
2. **URL da aplicação.** No `.env` de produção, `APP_URL` precisa ter a URL real, com `https`.
3. **Modo de depuração.** Com `APP_DEBUG=false`, os visitantes não veem os alertas de links quebrados nem os detalhes dos erros.

## Em cada deploy

Adicione o `manual:build` ao final do script, depois dos comandos de cache do Laravel:

```bash
php artisan config:cache
php artisan route:cache
php artisan manual:build
```

Ele verifica todas as páginas e já as deixa em cache, para que ninguém espere no primeiro acesso:

```
Manual build complete: 23 documents scanned, 23 visible, 23 cached pages, 23 search documents.
```

Se alguma página tiver erro, o comando falha, o que interrompe o deploy na maioria das ferramentas. Links quebrados, imagens que faltam e blocos sem fechamento geram apenas avisos. Se preferir que eles também interrompam o deploy, use `--strict`. Veja [tudo o que é verificado](../options/commands.md#verificar-o-manual).

## Detectar erros antes do deploy

É melhor descobrir um problema ainda no pull request. Para isso, adicione o manual aos testes da aplicação:

```php
public function test_the_manual_has_no_errors(): void
{
    $this->artisan('manual:build --strict')->assertSuccessful();
}
```

Com `--strict`, o teste falha também quando há apenas um aviso, como um link quebrado.

## Servir os estilos pelo servidor web

Os estilos, scripts e fontes são servidos pelo próprio pacote, sem que você precise publicar nada. Se quiser que o Nginx ou o Apache entregue esses arquivos sem passar pelo PHP, o que é um pouco mais rápido, publique-os em cada deploy:

```bash
php artisan vendor:publish --tag=manual-assets --force
```

[!WARNING]
O `--force` sobrescreve qualquer alteração feita nesses arquivos. Se você [substituiu algum deles](../style/css-and-scripts.md#substituir-um-arquivo-do-pacote), não use essa opção.
[/WARNING]
