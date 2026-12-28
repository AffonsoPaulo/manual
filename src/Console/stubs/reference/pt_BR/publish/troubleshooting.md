---
title: Problemas comuns
description: O que fazer quando uma página some, um link quebra ou os estilos não carregam.
order: 3
key: publish.troubleshooting
---

# Problemas comuns

Comece sempre por este comando. Ele encontra a maioria dos problemas e diz em qual arquivo estão:

```bash
php artisan manual:build
```

Se ele não apontar nada, procure abaixo o que você está vendo.

## Uma página mostra uma tela de erro

Algum valor no topo do arquivo não é válido, ou um `route()`, `doc()` ou `doc_public()` aponta para algo que não existe. Para saber qual, ligue `APP_DEBUG` e recarregue. Em produção, veja o log da aplicação, que tem os mesmos detalhes.

Quase sempre é um [texto com `:` sem aspas](../write/page-settings.md#quando-uma-página-tem-um-erro).

## Uma página não aparece no menu

Abra o endereço dela. O que aparece mostra a causa:

- **Uma tela de erro**: veja o item anterior.
- **A página normal**: ela está com `hidden: true`.
- **Página não encontrada**: em um manual com [vários idiomas](../organize/languages.md), o arquivo está fora das pastas dos idiomas. Se não for isso, confira se o nome termina em `.md`.

Se a página abre em outro idioma, ela ainda não foi traduzida.

## Um link está sublinhado em vermelho

O arquivo não existe. Compare o link com o nome do arquivo, inclusive a pasta. A marca só aparece enquanto `APP_DEBUG` está ligado.

## Uma imagem não aparece

Confira se ela está na pasta `_images` e se tem uma das [extensões aceitas](../write/images.md#quais-arquivos-funcionam).

Se aparece no seu computador e não no servidor, compare as letras maiúsculas e minúsculas do nome. Se estiverem iguais, veja o próximo item.

## No servidor, o manual aparece sem estilo ou sem imagens

O servidor web pode estar procurando em `public/` tudo o que termina em `.css`, `.js` ou `.png`, sem perguntar ao Laravel. No Nginx, a regra desses arquivos precisa desta linha:

```nginx
try_files $uri /index.php?$query_string;
```

## Os links começam com `http` em um site com `https`

Coloque o `https` no `APP_URL`. Se há um proxy ou balanceador de carga na frente da aplicação, [diga ao Laravel para confiar nele](https://laravel.com/docs/requests#configuring-trusted-proxies). Depois, rode `manual:build` de novo.

## O HTML que escrevi sumiu

O pacote remove o HTML das páginas por segurança. Se só pessoas de confiança editam os arquivos, você pode [permitir](../options/configuration.md#permitir-html-nas-páginas).

## O manual ficou estranho depois de uma atualização

Você provavelmente tem cópias antigas de arquivos do pacote. Olhe nestas pastas:

- `public/vendor/manual`
- `resources/views/vendor/manual`

Apague os arquivos que você não mudou. Compare os que mudou com os do pacote, em `vendor/affonsopaulo/manual/resources`.

## O menu mostra `es` em vez de `Español`

O PHP do servidor não tem a extensão `intl`. Instale-a ou [escreva os nomes](../organize/languages.md#mudar-os-nomes-no-menu) na configuração.
