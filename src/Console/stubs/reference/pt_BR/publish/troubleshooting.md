---
description: O que fazer quando uma página some, um link quebra ou o manual aparece sem estilo.
order: 3
icon: life-buoy
---

# Solução de problemas

Comece sempre por este comando. Ele detecta a maioria dos problemas e mostra em qual arquivo estão:

```bash
php artisan manual:build
```

Se ele não apontar nada, procure o seu caso abaixo.

## A página mostra uma tela de erro

Há um valor inválido nas configurações da página, ou um `route()`, `doc()`, `doc_public()` ou `[!INCLUDE]` aponta para algo que não existe. Para ver o motivo, ative o `APP_DEBUG` e recarregue. Em produção, consulte o log da aplicação, que tem os mesmos detalhes.

Na maioria das vezes, é a [falta do espaço depois dos dois-pontos](../write/page-settings.md#erros-na-página).

## A página não aparece no menu

Abra a URL dela. O resultado indica a causa:

- **Tela de erro**: veja o item anterior.
- **A página abre normalmente**: ela está com `hidden: true`.
- **Login ou erro 403**: a página ou a seção dela tem uma [regra de acesso](../connect/access.md). Se ninguém consegue abrir, rode o `manual:build`: ele aponta os middlewares que não existem. A permissão do `can:` ele não tem como verificar, então compare-a com a da sua aplicação.
- **Página não encontrada**: em produção, ela pode ser um [rascunho](../write/page-settings.md#rascunho). Em manuais com [vários idiomas](../organize/languages.md), o arquivo está fora das pastas dos idiomas. Se não for isso, confira se o nome termina em `.md`: o Windows pode esconder um `.txt` no final, e o `manual:build` avisa quando isso acontece.

Se a página abrir em outro idioma, é porque ainda não foi traduzida.

## O link está sublinhado em vermelho

O arquivo de destino não existe. Confira o nome e a pasta. Arquivos para baixar precisam estar na pasta `_files`, com [`@file/`](../write/links.md#arquivos-para-baixar) no link. Esse destaque só aparece com `APP_DEBUG` ativo.

## A imagem não aparece

Confira se ela está na pasta `_images` e se tem um dos [formatos aceitos](../write/images.md#formatos-aceitos).

Se ela aparece no seu computador, mas não no servidor, compare as maiúsculas e minúsculas do nome. Se estiverem iguais, veja o próximo item.

## No servidor, o manual aparece sem estilo ou sem imagens

O servidor web pode estar procurando em `public/` todos os arquivos `.css`, `.js` e `.png`, sem repassar a requisição ao Laravel. No Nginx, a regra desses arquivos precisa desta linha:

```nginx
try_files $uri /index.php?$query_string;
```

## Os links começam com `http` em um site com `https`

Defina o `APP_URL` com `https`. Se há um proxy ou balanceador de carga na frente da aplicação, [configure o Laravel para confiar nele](https://laravel.com/docs/requests#configuring-trusted-proxies). Depois, rode o `manual:build` novamente.

## O bloco aparece como texto

Se a página mostra `[!CARDS]` em vez dos cartões, confira se:

- a marcação está sozinha na linha, e as opções estão escritas como `nome="valor"`;
- o nome está correto. Com `APP_DEBUG` ativo, um aviso no topo da página mostra o que não foi reconhecido;
- a [view do bloco](../write/blocks.md#criar-um-bloco) está na pasta certa, se foi você quem o criou.

Se o conteúdo aparece, mas sem a formatação do bloco, faltou fechá-lo com `[/CARDS]`.

## O HTML que escrevi sumiu

Por segurança, o pacote remove o HTML das páginas. Se só pessoas de confiança editam os arquivos, você pode [liberar o uso de HTML](../options/configuration.md#permitir-html-nas-páginas).

## O visual quebrou depois de uma atualização

Provavelmente há cópias antigas de arquivos do pacote no seu projeto. Verifique estas pastas:

- `public/vendor/manual`
- `resources/views/vendor/manual`

Apague os arquivos que você não alterou. Compare os outros com as versões atuais, em `vendor/affonsopaulo/manual/resources`.

## O seletor de idioma mostra `es` em vez de `Español`

O PHP do servidor não tem a extensão `intl`, e a interface não foi traduzida para esse idioma. Instale a extensão ou [defina os nomes](../organize/languages.md#nomes-dos-idiomas) na configuração.
