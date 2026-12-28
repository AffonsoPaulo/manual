---
title: Solução de problemas
description: Os problemas mais comuns e como resolvê-los.
order: 2
key: production.troubleshooting
---

# Solução de problemas

Comece com `php artisan manual:build`. Ele encontra a maioria dos problemas e diz o arquivo.

## Uma página mostra um erro

Os dados da página são inválidos, ou um `route()`, `doc()` ou `doc_public()` não tem correspondência. Ligue `APP_DEBUG` e recarregue, ou veja o log da aplicação: os dois mostram o arquivo e o motivo. A causa mais comum é um [texto com `:` sem aspas](../writing/front-matter.md#erros).

## Uma página não está no menu

- Ela tem `hidden: true`.
- Ela tem um erro. Veja acima.
- O manual tem [vários idiomas](../writing/languages.md), e a página está fora das pastas deles ou só existe em outro idioma.

## Um link está sublinhado em vermelho

O arquivo ou a seção não existe. Compare o endereço com o nome do arquivo e, para uma seção, com o endereço do título dela. A marca só aparece enquanto `APP_DEBUG` está ligado.

## Uma imagem não aparece

- Ela precisa estar em `_images`, com uma das [extensões aceitas](../writing/images.md#arquivos-aceitos).
- As letras maiúsculas e minúsculas precisam ser iguais. `Login.PNG` e `login.png` são o mesmo arquivo no Windows, mas não no Linux.
- Se funciona no seu computador e não em produção, veja o próximo item.

## Em produção, a página fica sem estilo ou as imagens dão 404

O servidor web pode estar procurando um arquivo com esse nome em `public/` em vez de perguntar ao Laravel. Isso acontece com regras para `.css`, `.js` ou `.png` sem uma alternativa. No Nginx, a regra precisa de:

```nginx
try_files $uri /index.php?$query_string;
```

## Os links começam com `http` em um site com `https`

Defina `APP_URL` com `https`. Atrás de um proxy ou balanceador de carga, também [configure os proxies confiáveis](https://laravel.com/docs/requests#configuring-trusted-proxies) do Laravel. Depois rode `manual:build` de novo.

## O HTML some da página

Ele é removido de propósito, porque poderia executar scripts no navegador dos leitores. Se só pessoas de confiança editam os arquivos, você pode [permitir](../reference/configuration.md#markdown).

## O manual ficou estranho depois de uma atualização

Você pode ter publicado cópias de arquivos antigos. Compare com os do pacote ou apague os que não mudou:

- `public/vendor/manual`
- `resources/views/vendor/manual`

## O menu de idiomas mostra `es` em vez de `Español`

O servidor não tem a extensão `intl` do PHP. Instale ou [escreva os nomes](../writing/languages.md#o-menu-de-idiomas) na configuração.
